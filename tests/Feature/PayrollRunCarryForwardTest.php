<?php

namespace Tests\Feature;

use App\Models\CompensationProfile;
use App\Models\ContributionRate;
use App\Models\DeductionType;
use App\Models\EarningType;
use App\Models\EmployeeDeductionAssignment;
use App\Models\EmployeeEarningAssignment;
use App\Models\PayrollDetail;
use App\Models\PayrollPeriod;
use App\Models\PayrollRun;
use App\Models\PayrollRunExclusion;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DeductionTypeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\StatutoryConfigSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PayrollRunCarryForwardTest extends TestCase
{
    use RefreshDatabase;

    private function signInOfficer(): User
    {
        $this->seed(RolePermissionSeeder::class);
        $officer = User::factory()->create();
        $officer->roles()->attach(Role::where('role_name', Role::PAYROLL_OFFICER)->value('role_id'), ['assigned_at' => now()]);
        $this->actingAs($officer);

        return $officer;
    }

    public function test_creation_carries_forward_the_latest_matching_finalized_run_as_an_independent_draft(): void
    {
        $officer = $this->signInOfficer();
        $this->seed(DeductionTypeSeeder::class);
        $period = PayrollPeriod::factory()->create(['start_date' => '2026-02-01', 'end_date' => '2026-02-28']);
        $previousPeriod = PayrollPeriod::factory()->create(['start_date' => '2026-01-01', 'end_date' => '2026-01-31']);
        $previous = PayrollRun::factory()->create(['payroll_period_id' => $previousPeriod->getKey(), 'status' => 'FINALIZED', 'finalized_at' => '2026-01-31 12:00:00']);
        $inputRecorder = User::factory()->create();
        $detail = PayrollDetail::factory()->create([
            'payroll_run_id' => $previous->getKey(), 'input_recorded_by' => $inputRecorder->getKey(),
            'input_reference' => 'Approved summary HR-123', 'input_confirmed_at' => '2026-01-30 09:00:00',
        ]);
        $detail->earnings()->create(['earning_type_id' => EarningType::factory()->create()->getKey(), 'earning_name_snapshot' => 'Allowance', 'amount' => 500, 'is_taxable' => false]);
        $detail->deductions()->create(['deduction_type_id' => DeductionType::factory()->create(['is_statutory' => false, 'deduction_category' => 'LOAN'])->getKey(), 'deduction_name_snapshot' => 'Loan', 'amount' => 100]);
        $detail->employerContributions()->create(['contribution_rate_id' => ContributionRate::factory()->create()->getKey(), 'contribution_type_snapshot' => 'Employer contribution', 'amount' => 200]);
        $older = PayrollRun::factory()->create(['payroll_period_id' => $previousPeriod->getKey(), 'run_number' => 4, 'status' => 'FINALIZED', 'finalized_at' => '2026-01-30']);
        PayrollDetail::factory()->create(['payroll_run_id' => $older->getKey(), 'net_pay' => 123]);
        $futurePeriod = PayrollPeriod::factory()->create(['start_date' => '2026-03-01', 'end_date' => '2026-03-31']);
        PayrollRun::factory()->create(['payroll_period_id' => $futurePeriod->getKey(), 'status' => 'FINALIZED', 'finalized_at' => '2026-03-31']);
        PayrollRun::factory()->create(['payroll_period_id' => $previousPeriod->getKey(), 'run_number' => 2, 'status' => 'DRAFT']);
        PayrollRun::factory()->create(['payroll_period_id' => $previousPeriod->getKey(), 'run_number' => 3, 'run_type' => 'SUPPLEMENTAL', 'status' => 'FINALIZED', 'finalized_at' => '2026-02-01']);

        $this->post(route('payroll-runs.store'), ['payroll_period_id' => $period->getKey(), 'run_type' => 'REGULAR'])->assertRedirect();

        $run = PayrollRun::where('payroll_period_id', $period->getKey())->firstOrFail();
        $copy = $run->details()->sole();
        $this->assertSame('DRAFT', $run->status);
        $this->assertNull($run->finalized_at);
        $this->assertSame($detail->employee_id, $copy->employee_id);
        $this->assertSame('45000.00', $copy->net_pay);
        $this->assertNull($copy->input_confirmed_at);
        $this->assertNull($copy->input_reference);
        $this->assertNull($copy->payable_days);
        $this->assertNull($copy->input_recorded_by);
        $this->assertSame('INPUT_REQUIRED', $copy->payroll_status);
        $this->assertFalse($copy->manual_adjustments);
        $this->assertSame('500.00', $copy->earnings()->sole()->amount);
        $this->assertSame('100.00', $copy->deductions()->sole()->amount);
        $this->assertSame('200.00', $copy->employerContributions()->sole()->amount);
        $this->get(route('payroll-runs.show', $run))->assertOk()->assertViewHas('canSubmit', false);
        $this->postJson(route('payroll-runs.submit', $run))->assertUnprocessable();
        $this->seed(StatutoryConfigSeeder::class);
        CompensationProfile::factory()->create(['employment_id' => $copy->employment_id, 'basic_rate' => 45000, 'effective_from' => '2024-01-01']);
        $this->put(route('payroll-details.update', [$run, $copy]), [
            'payable_days' => 20, 'inputs_confirmed' => 1,
            'earnings' => [$detail->earnings()->sole()->earning_type_id => 500],
            'deductions' => [$detail->deductions()->sole()->deduction_type_id => 100],
        ])->assertRedirect();
        /* The older run's employee is still active but not in the copied run, so the omission is documented. */
        PayrollRunExclusion::factory()->create(['payroll_run_id' => $run->getKey(), 'employment_id' => $older->details()->sole()->employment_id, 'excluded_by' => $officer->getKey()]);
        $this->post(route('payroll-runs.submit', $run))->assertRedirect();
        $this->assertSame('PENDING_APPROVAL', $run->refresh()->status);
        $this->assertSame($officer->getKey(), $run->submitted_by);
        $this->assertSame('FINALIZED', $previous->fresh()->status);
        $copy->earnings()->delete();
        $this->assertSame(1, $detail->earnings()->count());
        $this->assertNotNull($detail->fresh()->input_confirmed_at);
    }

    public function test_creation_without_a_previous_finalized_run_keeps_the_empty_run_workflow(): void
    {
        $this->signInOfficer();
        $period = PayrollPeriod::factory()->create();

        $this->post(route('payroll-runs.store'), ['payroll_period_id' => $period->getKey(), 'run_type' => 'REGULAR'])->assertRedirect();

        $this->assertSame(0, PayrollRun::where('payroll_period_id', $period->getKey())->sole()->details()->count());
    }

    public function test_carried_forward_inputs_without_a_reference_require_fresh_confirmation(): void
    {
        $this->signInOfficer();
        $previousPeriod = PayrollPeriod::factory()->create(['start_date' => '2026-01-01', 'end_date' => '2026-01-31']);
        $period = PayrollPeriod::factory()->create(['start_date' => '2026-02-01', 'end_date' => '2026-02-28']);
        $previous = PayrollRun::factory()->create([
            'payroll_period_id' => $previousPeriod->getKey(), 'status' => 'FINALIZED', 'finalized_at' => '2026-01-31 12:00:00',
        ]);
        PayrollDetail::factory()->create(['payroll_run_id' => $previous->getKey(), 'input_reference' => null]);

        $this->post(route('payroll-runs.store'), ['payroll_period_id' => $period->getKey(), 'run_type' => 'REGULAR'])->assertRedirect();

        $run = PayrollRun::where('payroll_period_id', $period->getKey())->sole();
        $this->assertNull($run->details()->sole()->input_reference);
        $this->assertSame('INPUT_REQUIRED', $run->details()->sole()->payroll_status);
        $this->get(route('payroll-runs.show', $run))->assertOk()->assertViewHas('canSubmit', false);
        $this->post(route('payroll-runs.compute', $run))->assertRedirect();
        $this->assertNull($run->details()->sole()->input_confirmed_at);
        $this->postJson(route('payroll-runs.submit', $run))->assertUnprocessable();
        $this->assertSame('DRAFT', $run->fresh()->status);
    }

    /** A finalized January with one employee on a 40,000 salary, ready to be copied into February. */
    private function finalizedJanuary(): PayrollDetail
    {
        $this->signInOfficer();
        $this->seed([DeductionTypeSeeder::class, StatutoryConfigSeeder::class]);
        $january = PayrollPeriod::factory()->create(['start_date' => '2026-01-01', 'end_date' => '2026-01-31']);
        $run = PayrollRun::factory()->create(['payroll_period_id' => $january->getKey(), 'status' => 'FINALIZED', 'finalized_at' => '2026-01-31 12:00:00']);
        $detail = PayrollDetail::factory()->create(['payroll_run_id' => $run->getKey()]);
        CompensationProfile::factory()->create(['employment_id' => $detail->employment_id, 'basic_rate' => 40000, 'effective_from' => '2024-01-01']);

        return $detail;
    }

    /** @param array<string, mixed> $attributes */
    private function allowance(PayrollDetail $detail, EarningType $type, array $attributes): EmployeeEarningAssignment
    {
        return EmployeeEarningAssignment::create([
            'employment_id' => $detail->employment_id, 'earning_type_id' => $type->getKey(),
            'frequency' => 'MONTHLY', 'effective_from' => '2024-01-01', ...$attributes,
        ]);
    }

    private function loanType(): DeductionType
    {
        return DeductionType::factory()->create(['is_statutory' => false, 'deduction_category' => 'LOAN']);
    }

    /** @param array<string, mixed> $attributes */
    private function loanAssignment(PayrollDetail $detail, DeductionType $type, array $attributes): EmployeeDeductionAssignment
    {
        return EmployeeDeductionAssignment::create([
            'employment_id' => $detail->employment_id, 'deduction_type_id' => $type->getKey(),
            'status' => 'ACTIVE', 'effective_from' => '2024-01-01', ...$attributes,
        ]);
    }

    private function paidLine(PayrollDetail $detail, EarningType $type, float $amount, bool $fromAssignment = false): void
    {
        $detail->earnings()->create([
            'earning_type_id' => $type->getKey(), 'earning_name_snapshot' => $type->earning_name,
            'amount' => $amount, 'is_taxable' => false, 'from_assignment' => $fromAssignment,
        ]);
    }

    private function createFebruary(array $attributes = []): PayrollRun
    {
        $february = PayrollPeriod::firstOrCreate(
            ['start_date' => '2026-02-01', 'end_date' => '2026-02-28', 'payroll_type' => 'MONTHLY'],
            ['period_name' => 'February 2026', 'pay_date' => '2026-02-28', 'status' => 'OPEN'],
        );
        $this->post(route('payroll-runs.store'), ['payroll_period_id' => $february->getKey(), 'run_type' => 'REGULAR', ...$attributes])
            ->assertSessionHasNoErrors()->assertRedirect();

        return PayrollRun::where('payroll_period_id', $february->getKey())->orderByDesc('run_number')->firstOrFail();
    }

    public function test_a_new_period_uses_the_assignments_effective_now_instead_of_last_months_amounts(): void
    {
        $source = $this->finalizedJanuary();
        $allowance = EarningType::factory()->create(['is_taxable' => false]);
        $this->allowance($source, $allowance, ['amount' => 2000, 'effective_to' => '2026-01-31']);
        $this->allowance($source, $allowance, ['amount' => 3500, 'effective_from' => '2026-02-01']);
        $loan = $this->loanType();
        $this->loanAssignment($source, $loan, ['amount' => 1500, 'effective_from' => '2026-02-01']);
        $this->paidLine($source, $allowance, 2000, fromAssignment: true);

        $copy = $this->createFebruary()->details()->sole();

        $this->assertSame('3500.00', $copy->earnings()->sole()->amount);
        $this->assertSame('1500.00', $copy->deductions()->where('deduction_type_id', $loan->getKey())->sole()->amount);
        $this->assertSame('3500.00', $copy->gross_pay);
        $this->assertSame((string) $copy->deductions()->sum('amount'), $copy->total_deductions);
        $this->assertSame('INPUT_REQUIRED', $copy->payroll_status);
        $this->assertFalse($copy->manual_adjustments);
    }

    public function test_a_percentage_assignment_follows_the_current_salary(): void
    {
        $source = $this->finalizedJanuary();
        $allowance = EarningType::factory()->create(['is_taxable' => false]);
        $this->allowance($source, $allowance, ['percentage' => 10]);
        $this->paidLine($source, $allowance, 4000, fromAssignment: true);
        CompensationProfile::where('employment_id', $source->employment_id)->update(['effective_to' => '2026-01-31']);
        CompensationProfile::factory()->create(['employment_id' => $source->employment_id, 'basic_rate' => 50000, 'effective_from' => '2026-02-01']);

        $run = $this->createFebruary();
        $copy = $run->details()->sole();
        $this->put(route('payroll-details.update', [$run, $copy]), [
            'payable_days' => 22, 'inputs_confirmed' => 1, 'earnings' => [$allowance->getKey() => null],
        ])->assertSessionHasNoErrors();

        $this->assertSame('50000.00', $copy->fresh()->basic_pay);
        $this->assertSame('5000.00', $copy->earnings()->sole()->amount);
    }

    public function test_a_line_entered_by_hand_is_carried_flagged_and_kept_on_recompute(): void
    {
        $source = $this->finalizedJanuary();
        $allowance = EarningType::factory()->create(['earning_name' => 'Field Allowance', 'is_taxable' => false]);
        $this->paidLine($source, $allowance, 750);
        $run = $this->createFebruary();

        $this->get(route('payroll-runs.show', $run))->assertOk()
            ->assertSeeText('Copied from an earlier run, check: Field Allowance ₱750.00');

        $this->post(route('payroll-runs.compute', $run))->assertSessionHasNoErrors();

        $this->assertSame('750.00', $run->details()->sole()->earnings()->sole()->amount);
    }

    public function test_an_assignment_added_after_the_run_is_created_is_applied_on_recompute(): void
    {
        $source = $this->finalizedJanuary();
        $run = $this->createFebruary();
        $loan = $this->loanType();
        $this->loanAssignment($source, $loan, ['amount' => 900]);

        $this->post(route('payroll-runs.compute', $run))->assertSessionHasNoErrors();

        $this->assertSame('900.00', $run->details()->sole()->deductions()->where('deduction_type_id', $loan->getKey())->sole()->amount);
    }

    public function test_a_line_from_an_assignment_that_was_since_deleted_is_not_carried(): void
    {
        $source = $this->finalizedJanuary();
        $this->paidLine($source, EarningType::factory()->create(), 2000, fromAssignment: true);

        $copy = $this->createFebruary()->details()->sole();

        $this->assertSame(0, $copy->earnings()->count());
    }

    public function test_a_replacement_run_keeps_the_reviewed_amounts(): void
    {
        $source = $this->finalizedJanuary();
        $allowance = EarningType::factory()->create(['is_taxable' => false]);
        $assignment = $this->allowance($source, $allowance, ['amount' => 2000]);
        $this->paidLine($source, $allowance, 2000, fromAssignment: true);
        $original = $this->createFebruary();
        $original->update(['status' => 'RETURNED']);
        $original->approvals()->create(['approval_step' => 'RETURNED', 'action' => 'RETURNED', 'acted_by' => User::factory()->create()->getKey(), 'acted_at' => now()]);
        $assignment->update(['amount' => 3500]);

        $replacement = $this->createFebruary(['replaces_payroll_run_id' => $original->getKey(), 'replacement_reason' => 'Correct the days']);

        $detail = $replacement->details()->sole();
        $this->assertSame('2000.00', $detail->earnings()->sole()->amount);
        $this->assertTrue($detail->manual_adjustments);
    }

    public function test_a_new_period_leaves_attendance_blank_so_it_cannot_be_confirmed_as_copied(): void
    {
        $this->finalizedJanuary();
        $run = $this->createFebruary();
        $copy = $run->details()->sole();

        $this->post(route('payroll-details.confirm', [$run, $copy]), ['inputs_confirmed' => 1])->assertSessionHasErrors('payable_days');

        $this->assertNull($copy->fresh()->payable_days);
        $this->assertNull($copy->fresh()->input_reference);
        $this->assertSame('0.00', $copy->fresh()->basic_pay);
        $this->assertNull($copy->fresh()->input_confirmed_at);
        $this->get(route('payroll-runs.show', $run))->assertOk()->assertDontSee('Confirm and save payroll inputs for');
    }

    public function test_a_copied_bank_loan_amount_is_flagged_for_review_until_the_inputs_are_confirmed(): void
    {
        $this->finalizedJanuary()->update(['lbp_loan_deduction' => 750]);
        $run = $this->createFebruary();
        $copy = $run->details()->sole();
        $warning = 'Copied from an earlier run, check: LBP loan ₱750.00';

        $this->get(route('payroll-runs.show', $run))->assertOk()->assertSeeText($warning);
        $this->get(route('payroll-details.edit', [$run, $copy]))->assertOk()->assertSeeText($warning);

        $this->put(route('payroll-details.update', [$run, $copy]), ['payable_days' => 22, 'inputs_confirmed' => 1, 'lbp_loan_deduction' => 750])
            ->assertSessionHasNoErrors();

        $this->get(route('payroll-runs.show', $run))->assertOk()->assertDontSeeText($warning);
        $this->get(route('payroll-details.edit', [$run, $copy]))->assertOk()->assertDontSeeText($warning);
    }

    public function test_a_replacement_run_keeps_the_attendance_already_reviewed_for_the_same_period(): void
    {
        $this->finalizedJanuary();
        $original = $this->createFebruary();
        $this->put(route('payroll-details.update', [$original, $original->details()->sole()]), [
            'payable_days' => 19, 'input_reference' => 'DTR February 2026', 'inputs_confirmed' => 1,
        ])->assertSessionHasNoErrors();
        $original->update(['status' => 'RETURNED']);
        $original->approvals()->create(['approval_step' => 'RETURNED', 'action' => 'RETURNED', 'acted_by' => User::factory()->create()->getKey(), 'acted_at' => now()]);

        $replacement = $this->createFebruary(['replaces_payroll_run_id' => $original->getKey(), 'replacement_reason' => 'Correct the salary']);

        $detail = $replacement->details()->sole();
        $this->assertSame('19.00', $detail->payable_days);
        $this->assertSame('DTR February 2026', $detail->input_reference);
        $this->assertNull($detail->input_confirmed_at);
    }

    private function finalizedRun(string $month, int $loan, string $finalizedAt, PayrollDetail $sameEmployee): PayrollRun
    {
        $period = PayrollPeriod::factory()->create(['start_date' => $month.'-01', 'end_date' => $month.'-28']);
        $run = PayrollRun::factory()->create(['payroll_period_id' => $period->getKey(), 'status' => 'FINALIZED', 'finalized_at' => $finalizedAt]);
        PayrollDetail::factory()->create(['payroll_run_id' => $run->getKey(), 'employment_id' => $sameEmployee->employment_id, 'lbp_loan_deduction' => $loan]);

        return $run;
    }

    public function test_the_latest_period_is_copied_even_when_an_older_one_was_finalized_after_it(): void
    {
        $this->signInOfficer();
        $employee = PayrollDetail::factory()->create(['payroll_run_id' => PayrollRun::factory()->create(['status' => 'CANCELLED'])->getKey()]);
        $this->finalizedRun('2025-12', 111, '2026-02-10 12:00:00', $employee);
        $january = $this->finalizedRun('2026-01', 999, '2026-01-31 12:00:00', $employee);

        $run = $this->createFebruary();

        $this->assertSame('999.00', $run->details()->sole()->lbp_loan_deduction);
        $this->assertSame($january->getKey(), $run->copied_from_payroll_run_id);
    }

    public function test_the_run_page_names_the_run_it_was_copied_from(): void
    {
        $source = $this->finalizedJanuary()->payrollRun;
        $run = $this->createFebruary();

        $this->get(route('payroll-runs.show', $run))->assertOk()
            ->assertSeeText('Copied from')
            ->assertSeeText($source->payrollPeriod->period_name.' · Run #'.$source->run_number)
            ->assertSee(route('payroll-runs.show', $source))
            ->assertDontSeeText('Replacement reason');
    }

    public function test_a_replacement_keeps_showing_what_it_replaced_and_why_after_it_is_cancelled(): void
    {
        $this->finalizedJanuary();
        $original = $this->createFebruary();
        $original->update(['status' => 'RETURNED']);
        $original->approvals()->create(['approval_step' => 'RETURNED', 'action' => 'RETURNED', 'acted_by' => User::factory()->create()->getKey(), 'acted_at' => now()]);
        $replacement = $this->createFebruary(['replaces_payroll_run_id' => $original->getKey(), 'replacement_reason' => 'Salary step was wrong']);
        $seesLineage = fn () => $this->get(route('payroll-runs.show', $replacement))->assertOk()
            ->assertSeeText('Replaced')
            ->assertSeeText('February 2026 · Run #'.$original->run_number)
            ->assertSeeText('Salary step was wrong')
            ->assertSee(route('payroll-runs.show', $original));

        $seesLineage();
        $this->post(route('payroll-runs.cancel', $replacement), ['cancellation_reason' => 'Not needed'])->assertSessionHasNoErrors();
        $seesLineage();
    }

    public function test_a_run_that_was_not_copied_names_no_source(): void
    {
        $this->signInOfficer();

        $run = $this->createFebruary();

        $this->assertNull($run->copied_from_payroll_run_id);
        $this->get(route('payroll-runs.show', $run))->assertOk()->assertDontSeeText('Copied from');
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function incompleteInputs(): array
    {
        return [
            'missing payable days' => [['payable_days' => null]],
            'missing confirmation' => [['input_confirmed_at' => null]],
        ];
    }

    /** @param array<string, mixed> $inputs */
    #[DataProvider('incompleteInputs')]
    public function test_carrying_forward_incomplete_inputs_does_not_enable_submission(array $inputs): void
    {
        $this->signInOfficer();
        $previousPeriod = PayrollPeriod::factory()->create(['start_date' => '2026-01-01', 'end_date' => '2026-01-31']);
        $period = PayrollPeriod::factory()->create(['start_date' => '2026-02-01', 'end_date' => '2026-02-28']);
        $previous = PayrollRun::factory()->create([
            'payroll_period_id' => $previousPeriod->getKey(), 'status' => 'FINALIZED', 'finalized_at' => '2026-01-31 12:00:00',
        ]);
        PayrollDetail::factory()->create(['payroll_run_id' => $previous->getKey(), ...$inputs]);

        $this->post(route('payroll-runs.store'), ['payroll_period_id' => $period->getKey(), 'run_type' => 'REGULAR'])->assertRedirect();

        $run = PayrollRun::where('payroll_period_id', $period->getKey())->sole();
        $this->assertSame('INPUT_REQUIRED', $run->details()->sole()->payroll_status);
        $this->get(route('payroll-runs.show', $run))->assertOk()->assertViewHas('canSubmit', false);
        $this->postJson(route('payroll-runs.submit', $run))->assertUnprocessable();
        $this->assertSame('DRAFT', $run->fresh()->status);
    }
}
