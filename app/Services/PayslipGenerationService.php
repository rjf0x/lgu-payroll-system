<?php

namespace App\Services;

use App\Models\PayrollDetail;
use App\Models\PayrollRun;
use App\Models\Payslip;
use Illuminate\Support\Facades\DB;

class PayslipGenerationService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function generate(PayrollRun $run, int $requestedBy): int
    {
        return DB::transaction(function () use ($run, $requestedBy): int {
            $run = PayrollRun::query()->lockForUpdate()->findOrFail($run->getKey());
            abort_unless($run->status === PayrollRun::STATUS_FINALIZED, 422, 'Payslips require a finalized run.');
            $run->load('payrollPeriod');
            $timestamp = now();
            $generated = 0;

            foreach ($run->details()->with('payslip')->get() as $detail) {
                if ($detail->payslip !== null && $detail->payslip->publication_status !== Payslip::STATUS_WITHDRAWN) {
                    continue;
                }

                $oldValues = $detail->payslip?->getAttributes();
                $payslip = $detail->payslip ?? new Payslip([
                    'payroll_detail_id' => $detail->payroll_detail_id,
                    'payslip_number' => $this->payslipNumber($run, $detail),
                ]);
                $saved = $payslip->fill([
                    'file_path' => null,
                    'generated_at' => $timestamp,
                    'published_at' => $timestamp,
                    'publication_status' => Payslip::STATUS_PUBLISHED,
                ])->save();
                if (! $saved) {
                    throw new \RuntimeException('Unable to save payslip.');
                }

                $values = [...$payslip->getAttributes(), 'payroll_run_id' => $run->getKey()];
                $this->auditLogger->log('PAYSLIP_GENERATED', 'Payroll', $requestedBy, 'payslips', (string) $payslip->getKey(), $oldValues, $values);
                $this->auditLogger->log('PAYSLIP_PUBLISHED', 'Payroll', $requestedBy, 'payslips', (string) $payslip->getKey(), $oldValues, [
                    ...$values, 'automatic' => true,
                ]);
                $generated++;
            }

            return $generated;
        });
    }

    private function payslipNumber(PayrollRun $run, PayrollDetail $detail): string
    {
        $base = 'PS-'.$run->payrollPeriod->start_date->format('Ym').'-'.$detail->employee_number_snapshot;

        if (Payslip::where('payslip_number', $base)->exists()) {
            $base .= '-'.$detail->payroll_detail_id;
        }

        return $base;
    }
}
