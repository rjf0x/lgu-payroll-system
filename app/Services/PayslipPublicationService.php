<?php

namespace App\Services;

use App\Models\PayrollRun;
use App\Models\Payslip;

class PayslipPublicationService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * Called within the approval transition transaction, with the run already locked.
     */
    public function withdraw(PayrollRun $run, int $userId, ?string $reason, bool $publishedOnly = false): void
    {
        $payslips = Payslip::query()
            ->whereHas('payrollDetail', fn ($query) => $query->where('payroll_run_id', $run->getKey()))
            ->whereIn('publication_status', $publishedOnly ? [Payslip::STATUS_PUBLISHED] : [Payslip::STATUS_GENERATED, Payslip::STATUS_PUBLISHED])
            ->lockForUpdate()->get();

        foreach ($payslips as $payslip) {
            $oldValues = $payslip->getAttributes();
            $payslip->update(['publication_status' => Payslip::STATUS_WITHDRAWN]);
            $this->auditLogger->log('PAYSLIP_WITHDRAWN', 'Payroll', $userId, 'payslips', (string) $payslip->getKey(), $oldValues, [
                ...$payslip->getAttributes(), 'payroll_run_id' => $run->getKey(), 'reason' => $reason,
            ]);
        }
    }
}
