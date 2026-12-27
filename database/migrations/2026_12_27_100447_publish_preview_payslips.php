<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Retire the preview (GENERATED) payslip status: finalized payroll is published,
     * anything else is withdrawn so that it is regenerated after finalization.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            $timestamp = now()->toDateTimeString();
            $payslips = DB::table('payslips')
                ->join('payroll_details', 'payroll_details.payroll_detail_id', '=', 'payslips.payroll_detail_id')
                ->join('payroll_runs', 'payroll_runs.payroll_run_id', '=', 'payroll_details.payroll_run_id')
                ->where('payslips.publication_status', 'GENERATED')
                ->lockForUpdate()
                ->get(['payslips.payslip_id', 'payslips.published_at', 'payroll_runs.payroll_run_id', 'payroll_runs.status']);

            foreach ($payslips as $payslip) {
                $isFinalized = $payslip->status === 'FINALIZED';
                $changes = $isFinalized
                    ? ['publication_status' => 'PUBLISHED', 'published_at' => $timestamp]
                    : ['publication_status' => 'WITHDRAWN'];

                DB::table('payslips')->where('payslip_id', $payslip->payslip_id)->update($changes);
                DB::table('audit_logs')->insert([
                    'user_id' => null,
                    'action' => $isFinalized ? 'PAYSLIP_PUBLISHED' : 'PAYSLIP_WITHDRAWN',
                    'module' => 'Payroll',
                    'record_table' => 'payslips',
                    'record_id' => (string) $payslip->payslip_id,
                    'old_values' => json_encode(['publication_status' => 'GENERATED', 'published_at' => $payslip->published_at], JSON_THROW_ON_ERROR),
                    'new_values' => json_encode([
                        ...$changes,
                        'payroll_run_id' => $payslip->payroll_run_id,
                        'reason' => 'Preview payslip status retired.',
                        'actor' => 'system migration',
                    ], JSON_THROW_ON_ERROR),
                    'created_at' => $timestamp,
                ]);
            }
        });
    }

    /**
     * Published payslips are not returned to preview on rollback.
     */
    public function down(): void {}
};
