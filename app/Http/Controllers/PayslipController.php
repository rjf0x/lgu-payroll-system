<?php

namespace App\Http\Controllers;

use App\Jobs\GeneratePayslips;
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
            ? 'No new payslips to generate. Existing previews remain unpublished.'
            : "Successfully generated and published {$generated} payslip(s).");
    }

    public function show(Payslip $payslip, PayrollRegisterService $register): Response
    {
        $runId = $payslip->payrollDetail()->value('payroll_run_id');

        return DB::transaction(function () use ($payslip, $register, $runId): Response {
            $run = PayrollRun::query()->lockForUpdate()->findOrFail($runId);
            $payslip = Payslip::query()->lockForUpdate()->findOrFail($payslip->getKey());
            abort_unless($payslip->isViewableFor($run), 422, 'This payslip is withdrawn or its payroll is awaiting approval. Generate a current payslip after finalization.');
            $payslip->load([
                'payrollDetail.earnings',
                'payrollDetail.deductions',
                'payrollDetail.employerContributions',
            ]);
            $run->load('payrollPeriod');
            $payslip->payrollDetail->setRelation('payrollRun', $run);
            $isPublished = $run->status === PayrollRun::STATUS_FINALIZED && $payslip->publication_status === Payslip::STATUS_PUBLISHED;

            return response()->view('payslips.show', compact('payslip', 'register', 'isPublished'))
                ->header('Cache-Control', 'private, no-store, max-age=0');
        });
    }
}
