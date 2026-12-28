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
        Schema::table('payroll_runs', function (Blueprint $table): void {
            $table->foreignId('copied_from_payroll_run_id')->nullable()->constrained('payroll_runs', 'payroll_run_id')->nullOnDelete();
            $table->text('replacement_reason')->nullable();
        });

        /* A replacement was always copied from the run it replaced. */
        DB::table('payroll_runs')->whereNotNull('replaces_payroll_run_id')
            ->update(['copied_from_payroll_run_id' => DB::raw('replaces_payroll_run_id')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payroll_runs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('copied_from_payroll_run_id');
            $table->dropColumn('replacement_reason');
        });
    }
};
