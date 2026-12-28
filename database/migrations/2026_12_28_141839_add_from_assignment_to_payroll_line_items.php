<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['payroll_earnings', 'payroll_deductions'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->boolean('from_assignment')->default(false);
            });
        }

        /* Lines on editable details without manual adjustments were all generated from assignments. */
        $generated = DB::table('payroll_details')
            ->join('payroll_runs', 'payroll_runs.payroll_run_id', '=', 'payroll_details.payroll_run_id')
            ->whereIn('payroll_runs.status', ['DRAFT', 'RETURNED', 'REJECTED'])
            ->where('payroll_details.manual_adjustments', false)
            ->select('payroll_details.payroll_detail_id');

        foreach (['payroll_earnings', 'payroll_deductions'] as $table) {
            DB::table($table)->whereIn('payroll_detail_id', clone $generated)->update(['from_assignment' => true]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['payroll_earnings', 'payroll_deductions'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->dropColumn('from_assignment');
            });
        }
    }
};
