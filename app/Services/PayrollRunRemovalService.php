<?php

namespace App\Services;

use App\Models\PayrollApproval;
use App\Models\PayrollRun;
use App\Models\User;

/**
 * Takes an editable run out of use. A run that was never submitted can be deleted. One with
 * approval history is cancelled instead, so reviewers' decisions are kept.
 */
class PayrollRunRemovalService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly PayrollAuditSnapshot $auditSnapshots,
        private readonly PayrollDuplicateGuard $duplicates,
    ) {}

    public function delete(PayrollRun $run, User $user): void
    {
        $this->duplicates->transaction($run, 'deletion', function () use ($run, $user): void {
            $locked = PayrollRun::whereKey($run->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($locked->isEditable() && $locked->hasNeverBeenSubmitted(), 422, 'Only payroll runs that were never submitted can be deleted.');
            $before = [...$locked->getAttributes(), 'details' => $this->auditSnapshots->run($locked)];
            $locked->delete();
            $this->auditLogger->log('PAYROLL_DELETED', 'Payroll', $user->getKey(), 'payroll_runs', (string) $locked->getKey(), $before, [
                'audit_context' => $this->auditLogger->context('Deleted an editable payroll run and its financial details.'),
            ]);
            $this->restoreReplacedRun($locked, $user);
        });
    }

    public function cancel(PayrollRun $run, User $user, string $reason): void
    {
        $this->duplicates->transaction($run, 'cancellation', function () use ($run, $user, $reason): void {
            $locked = PayrollRun::whereKey($run->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($locked->isEditable(), 422, 'Only draft, returned, or rejected runs can be cancelled.');
            $before = $locked->getAttributes();
            $locked->update(['status' => PayrollRun::STATUS_CANCELLED]);
            PayrollApproval::create([
                'payroll_run_id' => $locked->getKey(),
                'approval_step' => PayrollApproval::ACTION_CANCELLED,
                'action' => PayrollApproval::ACTION_CANCELLED,
                'acted_by' => $user->getKey(),
                'remarks' => $reason,
                'acted_at' => now(),
            ]);
            /* The link is unique, so it is released for the original to be replaced again. The audit keeps it. */
            if ($this->restoreReplacedRun($locked, $user)) {
                $locked->update(['replaces_payroll_run_id' => null]);
            }
            $this->auditLogger->log('PAYROLL_CANCELLED', 'Payroll', $user->getKey(), 'payroll_runs', (string) $locked->getKey(), $before, [
                'status' => PayrollRun::STATUS_CANCELLED, 'reason' => $reason,
            ]);
        });
    }

    /** Put the run that this one replaced back where its reviewer left it. */
    private function restoreReplacedRun(PayrollRun $replacement, User $user): bool
    {
        if ($replacement->replaces_payroll_run_id === null) {
            return false;
        }

        $original = PayrollRun::whereKey($replacement->replaces_payroll_run_id)->lockForUpdate()->firstOrFail();
        /* Each review action is named after the status it leaves the run in. */
        $status = $original->approvals()->whereIn('action', [PayrollApproval::ACTION_RETURNED, PayrollApproval::ACTION_REJECTED])
            ->orderByDesc('approval_id')->value('action');
        if ($original->status !== PayrollRun::STATUS_CANCELLED || $status === null) {
            return false;
        }

        $original->update(['status' => $status]);
        $this->auditLogger->log('PAYROLL_RESTORED', 'Payroll', $user->getKey(), 'payroll_runs', (string) $original->getKey(), ['status' => PayrollRun::STATUS_CANCELLED], [
            'status' => $status, 'replacement_run_id' => $replacement->getKey(),
        ]);

        return true;
    }
}
