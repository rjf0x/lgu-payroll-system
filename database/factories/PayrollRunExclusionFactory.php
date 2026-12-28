<?php

namespace Database\Factories;

use App\Models\EmploymentRecord;
use App\Models\PayrollRun;
use App\Models\PayrollRunExclusion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PayrollRunExclusion>
 */
class PayrollRunExclusionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payroll_run_id' => PayrollRun::factory(),
            'employment_id' => EmploymentRecord::factory(),
            'reason' => 'Test exclusion reason',
            'excluded_by' => User::factory(),
        ];
    }
}
