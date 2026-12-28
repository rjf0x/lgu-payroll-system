<?php

namespace App\Http\Controllers;

use App\Http\Requests\PayrollRunRequest;
use App\Models\EmploymentRecord;
use App\Models\PayrollEmployerContribution;
use App\Models\PayrollPeriod;
use App\Models\PayrollRun;
use App\Services\AuditLogger;
use App\Services\PayrollApprovalService;
use App\Services\PayrollAuditSnapshot;
use App\Services\PayrollCarryForwardPolicy;
use App\Services\PayrollComputationService;
use App\Services\PayrollDuplicateGuard;
use App\Services\PayrollEligibilityService;
use App\Services\PayrollRunRemovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PayrollRunController extends Controller
{
    public function __construct(
        private readonly PayrollDuplicateGuard $duplicates,
        private readonly PayrollAuditSnapshot $auditSnapshots,
        private readonly PayrollCarryForwardPolicy $carryForward,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString() ?: null;
        $periodId = $request->filled('payroll_period_id') ? $request->integer('payroll_period_id') : null;
        $awaitingApproval = $status === PayrollRun::STATUS_PENDING_APPROVAL;

        $runs = PayrollRun::query()
            ->with(['payrollPeriod', 'createdBy'])
            ->withCount('details')
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->when($periodId !== null, fn ($query) => $query->where('payroll_period_id', $periodId))
            ->when($awaitingApproval, fn ($query) => $query->with('submittedBy')->withSum('details', 'net_pay'))
            ->orderByDesc('payroll_run_id')
            ->paginate(15)
            ->withQueryString();

        $periods = PayrollPeriod::orderByDesc('start_date')->get();

        return view('payroll-runs.index', compact('runs', 'status', 'periods', 'periodId', 'awaitingApproval'));
    }

    public function create(): View
    {
        $periods = PayrollPeriod::orderByDesc('start_date')->get();
        $runs = PayrollRun::where('status', '!=', PayrollRun::STATUS_CANCELLED)->with('payrollPeriod')->orderBy('payroll_run_id')->get();

        return view('payroll-runs.create', [
            'periods' => $periods,
            /* Advisory only: the duplicate guard still decides at submission and approval. */
            'runsByPeriod' => $periods->mapWithKeys(fn (PayrollPeriod $period): array => [
                $period->getKey() => $runs->filter(fn (PayrollRun $run): bool => $run->payrollPeriod->start_date->lte($period->end_date)
                    && $run->payrollPeriod->end_date->gte($period->start_date)),
            ])->filter->isNotEmpty(),
            'replacements' => PayrollRun::where('run_type', 'REGULAR')->whereIn('status', [PayrollRun::STATUS_RETURNED, PayrollRun::STATUS_REJECTED])->with('payrollPeriod')->get(),
        ]);
    }

    public function store(PayrollRunRequest $request): RedirectResponse
    {
        $periodId = $request->integer('payroll_period_id');
        $run = $this->duplicates->transaction(new PayrollRun, 'creation', function () use ($request, $periodId): PayrollRun {
            $period = PayrollPeriod::whereKey($periodId)->lockForUpdate()->firstOrFail();
            if ($period->status !== 'OPEN') {
                throw ValidationException::withMessages(['payroll_period_id' => 'Choose an open payroll period.']);
            }
            $nextNumber = (int) PayrollRun::where('payroll_period_id', $periodId)->max('run_number') + 1;

            $replacement = null;
            if ($request->filled('replaces_payroll_run_id')) {
                $replacement = PayrollRun::whereKey($request->integer('replaces_payroll_run_id'))->lockForUpdate()->firstOrFail();
                if ($replacement->run_type !== 'REGULAR' || $request->validated('run_type') !== 'REGULAR'
                    || (int) $replacement->payroll_period_id !== $periodId
                    || ! in_array($replacement->status, [PayrollRun::STATUS_RETURNED, PayrollRun::STATUS_REJECTED], true)
                    || ! $replacement->approvals()->whereIn('action', ['RETURNED', 'REJECTED'])->exists()) {
                    throw ValidationException::withMessages(['replaces_payroll_run_id' => 'Replace only a regular run in the same period after an independent reviewer has returned or rejected it. Finalized runs must be corrected using an adjustment.']);
                }
                $replacement->update(['status' => PayrollRun::STATUS_CANCELLED]);
            }

            $previous = $replacement ?? ($request->validated('run_type') === 'REGULAR' ? PayrollRun::query()
                ->where('status', PayrollRun::STATUS_FINALIZED)
                ->where('run_type', 'REGULAR')
                ->whereHas('payrollPeriod', fn ($query) => $query
                    ->where('payroll_type', $period->payroll_type)
                    ->where('end_date', '<', $period->start_date))
                /* The latest period first: an older one may have been finalized after it. */
                ->orderByDesc(PayrollPeriod::select('end_date')->whereColumn('payroll_periods.payroll_period_id', 'payroll_runs.payroll_period_id'))
                ->orderByDesc('finalized_at')
                ->orderByDesc('payroll_run_id')
                ->with(['details.earnings.earningType', 'details.deductions.deductionType', 'details.employerContributions', 'details.employmentRecord.employee', 'details.employmentRecord.earningAssignments', 'details.employmentRecord.deductionAssignments'])
                ->first() : null);

            $run = PayrollRun::create([
                'payroll_period_id' => $periodId, 'run_number' => $nextNumber,
                'run_type' => $request->validated('run_type'), 'status' => PayrollRun::STATUS_DRAFT, 'created_by' => auth()->id(),
                'purpose' => $request->validated('purpose'), 'replaces_payroll_run_id' => $replacement?->getKey(),
                'replacement_reason' => $replacement === null ? null : $request->validated('replacement_reason'),
                'copied_from_payroll_run_id' => $previous?->getKey(),
            ]);
            foreach ($replacement?->exclusions ?? [] as $exclusion) {
                $run->exclusions()->save($exclusion->replicate());
            }
            foreach ($previous?->details ?? [] as $detail) {
                $employment = $detail->employmentRecord;
                $eligibility = app(PayrollEligibilityService::class);
                if ($employment === null || $employment->employee_id !== $detail->employee_id || $eligibility->requiresException($employment) || ! $eligibility->overlaps($employment, $period)) {
                    continue;
                }
                $copy = $detail->replicate(['computation_fingerprint', 'coverage_start', 'coverage_end', 'compensation_reference', 'compensation_reason', 'accounting_basis', 'overlap_justification', 'original_payroll_detail_id']);
                $copy->setRelations([]);
                $copy->fill([
                    'payroll_run_id' => $run->getKey(),
                    'manual_adjustments' => $replacement !== null,
                    'payroll_status' => 'INPUT_REQUIRED',
                    'input_confirmed_at' => null,
                    'input_recorded_by' => null,
                    'eligibility_reason' => null,
                    'eligibility_resolved_by' => null,
                    'eligibility_resolved_at' => null,
                    'eligibility_context' => null,
                    /* Attendance belongs to one period; only a same-period replacement may keep it. */
                    ...($replacement === null ? ['payable_days' => null, 'input_reference' => null] : []),
                ]);
                $copy->save();

                $rows = $replacement === null ? $this->carryForward->rows($detail) : [
                    'earnings' => $detail->earnings, 'deductions' => $detail->deductions,
                ];
                $rows['employerContributions'] = $detail->employerContributions;
                foreach ($rows as $relation => $entries) {
                    foreach ($entries as $row) {
                        $copy->{$relation}()->save($row->replicate());
                    }
                }
                if ($replacement === null) {
                    app(PayrollComputationService::class)->refreshCarriedDetail($copy, $employment, $period);
                }
            }
            app(AuditLogger::class)->log('PAYROLL_CREATED', 'Payroll', (int) auth()->id(), 'payroll_runs', (string) $run->getKey(), newValues: [
                ...$run->getAttributes(), 'details' => $this->auditSnapshots->run($run),
                'audit_context' => app(AuditLogger::class)->context('Created a payroll run with provisional source inputs.'),
            ]);
            if ($replacement !== null) {
                app(AuditLogger::class)->log('PAYROLL_REPLACED', 'Payroll', (int) auth()->id(), 'payroll_runs', (string) $replacement->getKey(), newValues: [
                    'replacement_run_id' => $run->getKey(), 'reason' => $request->validated('replacement_reason'), 'status' => PayrollRun::STATUS_CANCELLED,
                ]);
            }

            return $run;
        });

        return redirect()
            ->route('payroll-runs.show', $run)
            ->with('status', $run->details()->exists()
                ? ($run->replaces_payroll_run_id !== null
                    ? 'Payroll run created with the replaced run’s inputs. Confirm and recompute every employee before submitting.'
                    : 'Payroll run created from the previous one. Enter this period’s payable days for every employee before submitting.')
                : ($run->run_type === 'REGULAR' ? 'Payroll run created. Compute it to generate payroll details.' : 'Payroll run created. Include employees explicitly, then enter additional amounts, coverage, references, and accounting authorization.'));
    }

    public function show(PayrollRun $payrollRun, PayrollApprovalService $approval, PayrollEligibilityService $eligibility): View
    {
        $payrollRun->load([
            'payrollPeriod',
            'createdBy',
            'submittedBy',
            'finalizedBy',
            'copiedFrom.payrollPeriod',
            'details.employmentRecord.position',
            'details.employmentRecord.employee',
            'details.earnings',
            'details.deductions.deductionType',
            'approvals.actedBy',
            'anchor.anchoredBy',
            'anchor.verificationLogs',
            'registration.latestVerification',
            'exclusions.employmentRecord.employee',
            'exclusions.excludedBy',
        ]);

        $detailIds = $payrollRun->details->pluck('payroll_detail_id');
        $user = auth()->user();
        $hasAccountingPolicy = app(PayrollComputationService::class)->hasAccountingPolicy($payrollRun);
        $independent = $approval->isIndependentReviewer($payrollRun, $user);
        $pendingReview = $payrollRun->status === PayrollRun::STATUS_PENDING_APPROVAL && $independent;
        $canReturn = $independent && $user->can('payroll.review')
            && in_array($payrollRun->status, [PayrollRun::STATUS_PENDING_APPROVAL, PayrollRun::STATUS_APPROVED], true);
        $eligibilityIssues = $payrollRun->isEditable()
            ? $payrollRun->details->mapWithKeys(fn ($detail): array => [$detail->getKey() => $eligibility->issue($detail, $payrollRun->payrollPeriod)])->filter()
            : collect();
        $missingEmployments = $payrollRun->isEditable() ? $eligibility->missingEmployments($payrollRun) : collect();

        return view('payroll-runs.show', [
            'run' => $payrollRun,
            'accountingPolicyRequired' => ! $hasAccountingPolicy,
            'eligibilityIssues' => $eligibilityIssues,
            'missingEmployments' => $missingEmployments,
            'exceptionEmployments' => $payrollRun->isEditable() && $user->can('payroll.prepare')
                ? EmploymentRecord::with('employee')->whereNotIn('employment_id', $payrollRun->details->pluck('employment_id'))
                    ->whereDate('start_date', '<=', $payrollRun->payrollPeriod->end_date)
                    ->where(fn ($query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', $payrollRun->payrollPeriod->start_date))
                    ->when($payrollRun->run_type === 'REGULAR', fn ($query) => $query->where(fn ($query) => $query->where('employment_status', '!=', EmploymentRecord::STATUS_ACTIVE)->orWhereHas('employee', fn ($query) => $query->whereNotNull('employees.deleted_at'))))
                    ->orderBy('employment_id')->get()
                : collect(),
            'totalGross' => (float) $payrollRun->details->sum('gross_pay'),
            'totalDeductions' => (float) $payrollRun->details->sum('total_deductions'),
            'totalNet' => (float) $payrollRun->details->sum('net_pay'),
            'employerContributions' => (float) PayrollEmployerContribution::whereIn('payroll_detail_id', $detailIds)->sum('amount'),
            'canSubmit' => $hasAccountingPolicy && $user->can('payroll.submit') && $payrollRun->isEditable() && $payrollRun->details->isNotEmpty()
                && $eligibilityIssues->isEmpty() && $missingEmployments->isEmpty()
                && $payrollRun->details->every(fn ($detail): bool => $detail->payable_days !== null && $detail->input_confirmed_at !== null && $detail->payroll_status === 'COMPUTED'),
            'isIndependentReviewer' => $independent,
            'canApprove' => $hasAccountingPolicy && $pendingReview && $user->can('payroll.approve'),
            'canReject' => $pendingReview && $user->can('payroll.reject'),
            'canReturn' => $canReturn,
            'canReview' => $canReturn || ($pendingReview && ($user->can('payroll.approve') || $user->can('payroll.reject'))),
            'canFinalize' => $hasAccountingPolicy && $user->can('payroll.finalize') && $payrollRun->status === PayrollRun::STATUS_APPROVED,
        ]);
    }

    public function compute(PayrollRun $payrollRun, PayrollComputationService $service): RedirectResponse
    {
        if (! $payrollRun->isEditable()) {
            return back()->with('error', 'This payroll run can no longer be recomputed.');
        }

        $service->computeRun($payrollRun);

        return redirect()
            ->route('payroll-runs.show', $payrollRun)
            ->with('status', 'Payroll computed for '.$payrollRun->details()->count().' employee(s).');
    }

    public function destroy(Request $request, PayrollRun $payrollRun, PayrollRunRemovalService $removal): RedirectResponse
    {
        if (! $payrollRun->isEditable()) {
            return back()->with('error', 'Only draft, returned, or rejected runs can be deleted.');
        }
        if (! $payrollRun->hasNeverBeenSubmitted()) {
            return back()->with('error', 'This run has approval history and cannot be deleted. Cancel it instead so the history is kept.');
        }

        $removal->delete($payrollRun, $request->user());

        return redirect()->route('payroll-runs.index')->with('status', 'Payroll run deleted.');
    }

    public function cancel(Request $request, PayrollRun $payrollRun, PayrollRunRemovalService $removal): RedirectResponse
    {
        $request->validate(['cancellation_reason' => ['required', 'string', 'max:2000']]);

        $removal->cancel($payrollRun, $request->user(), $request->string('cancellation_reason')->toString());

        return redirect()->route('payroll-runs.show', $payrollRun)->with('status', 'Payroll run cancelled. Its details and approval history are kept.');
    }
}
