<?php

namespace App\Http\Controllers;

use App\Jobs\GeneratePayslips;
use App\Models\PayrollDetail;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Services\PayrollRegisterService;
use App\Services\PayslipGenerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PayslipController extends Controller
{
    public function index(PayrollRun $payrollRun): View
    {
        $payrollRun->load(['payrollPeriod', 'details.payslip']);

        return view('payslips.index', [
            'run' => $payrollRun,
            'canGenerate' => $payrollRun->status === PayrollRun::STATUS_FINALIZED,
            'canPrint' => $payrollRun->details->contains(fn (PayrollDetail $detail): bool => $detail->payslip?->isViewableFor($payrollRun) === true),
        ]);
    }

    public function generate(PayrollRun $payrollRun, PayslipGenerationService $generation): RedirectResponse
    {
        if ($payrollRun->status !== PayrollRun::STATUS_FINALIZED) {
            return back()->with('error', 'Payslips can only be generated for a finalized payroll run.');
        }

        if (config('deployment.queue_payslips')) {
            GeneratePayslips::dispatch((int) $payrollRun->getKey(), (int) auth()->id())->onQueue('reports')->afterCommit();

            return back()->with('status', 'Payslip generation and automatic publication queued. Refresh this page after the report worker finishes.');
        }

        $generated = $generation->generate($payrollRun, (int) auth()->id());

        return back()->with('status', $generated === 0
            ? 'No new payslips to generate. Existing payslips are already published.'
            : "Successfully generated and published {$generated} payslip(s).");
    }

    public function show(Payslip $payslip, PayrollRegisterService $register): Response
    {
        $runId = $payslip->payrollDetail()->value('payroll_run_id');

        return DB::transaction(function () use ($payslip, $register, $runId): Response {
            $run = PayrollRun::query()->lockForUpdate()->findOrFail($runId);
            $payslip = Payslip::query()->lockForUpdate()->findOrFail($payslip->getKey());
            abort_unless($payslip->isViewableFor($run), 422, 'This payslip is withdrawn or its payroll is not finalized. Generate a current payslip after finalization.');
            $payslip->load([
                'payrollDetail.earnings',
                'payrollDetail.deductions',
                'payrollDetail.employerContributions',
            ]);
            $run->load('payrollPeriod');
            $payslip->payrollDetail->setRelation('payrollRun', $run);

            return response()->view('payslips.show', compact('payslip', 'register', 'run'))
                ->header('Cache-Control', 'private, no-store, max-age=0');
        });
    }

    public function printAll(PayrollRun $payrollRun, PayrollRegisterService $register): Response
    {
        return DB::transaction(function () use ($payrollRun, $register): Response {
            $run = PayrollRun::query()->lockForUpdate()->findOrFail($payrollRun->getKey());
            $run->load([
                'payrollPeriod',
                'details.payslip',
                'details.earnings',
                'details.deductions',
                'details.employerContributions',
            ]);
            $payslips = $run->details
                ->filter(fn (PayrollDetail $detail): bool => $detail->payslip?->isViewableFor($run) === true)
                ->map(fn (PayrollDetail $detail): Payslip => $detail->payslip->setRelation('payrollDetail', $detail->setRelation('payrollRun', $run)))
                ->values();
            abort_if($payslips->isEmpty(), 422, 'This payroll run has no published payslips to print.');

            return response()->view('payslips.batch', compact('run', 'payslips', 'register'))
                ->header('Cache-Control', 'private, no-store, max-age=0');
        });
    }
}
