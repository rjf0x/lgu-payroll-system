<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payroll_run_exclusions', function (Blueprint $table): void {
            $table->id('payroll_run_exclusion_id');
            $table->foreignId('payroll_run_id')->constrained('payroll_runs', 'payroll_run_id')->cascadeOnDelete();
            $table->foreignId('employment_id')->constrained('employment_records', 'employment_id')->restrictOnDelete();
            $table->text('reason');
            $table->foreignId('excluded_by')->constrained('users', 'user_id');
            $table->timestamps();

            $table->unique(['payroll_run_id', 'employment_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payroll_run_exclusions');
    }
};
