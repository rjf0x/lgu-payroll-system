<?php

namespace App\Http\Controllers;

use App\Models\PayrollRun;
use App\Models\PayrollRunExclusion;
use App\Services\AuditLogger;
use App\Services\PayrollComputationService;
use App\Services\PayrollEligibilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayrollRunExclusionController extends Controller
{
    /**
     * Reverse an exclusion. An active employee returns to the run straight away; an archived
     * or inactive one still needs a documented eligibility justification to be added.
     */
    public function destroy(Request $request, PayrollRun $payrollRun, PayrollRunExclusion $exclusion, PayrollComputationService $computation, PayrollEligibilityService $eligibility, AuditLogger $auditLogger): RedirectResponse
    {
        DB::transaction(function () use ($request, $payrollRun, $exclusion, $computation, $eligibility, $auditLogger): void {
            $run = PayrollRun::whereKey($payrollRun->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($run->isEditable(), 403, 'Return this payroll for correction before changing employee inclusion.');
            $employment = $exclusion->employmentRecord()->with('employee')->firstOrFail();
            $exclusion->delete();
            if (! $eligibility->requiresException($employment) && $eligibility->overlaps($employment, $run->payrollPeriod)) {
                $computation->computeDetail($run, $employment, $run->payrollPeriod);
            }
            $auditLogger->log('PAYROLL_EXCLUSION_REVERSED', 'Payroll', $request->user()->getKey(), 'payroll_runs', (string) $run->getKey(), $exclusion->getAttributes(), [
                'audit_context' => $auditLogger->context('Reversed an employee exclusion from a payroll run.'),
            ]);
        });

        return redirect()->route('payroll-runs.show', $payrollRun)->with('status', 'Exclusion reversed. Check the employee list and confirm any new payroll inputs.');
    }
}
