<?php

namespace Tests\Feature;

use App\Models\CompensationProfile;
use App\Models\EmploymentRecord;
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
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PayrollRunCompletenessTest extends TestCase
{
    use RefreshDatabase;

    private User $officer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, DeductionTypeSeeder::class, StatutoryConfigSeeder::class]);
        $this->officer = $this->userWithRole(Role::PAYROLL_OFFICER);
        $this->actingAs($this->officer);
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('role_name', $roleName)->value('role_id'), ['assigned_at' => now()]);

        return $user;
    }

    private function employment(): EmploymentRecord
    {
        $employment = EmploymentRecord::factory()->create();
        CompensationProfile::factory()->create([
            'employment_id' => $employment->getKey(), 'basic_rate' => 30000, 'effective_from' => '2024-01-01',
        ]);

        return $employment;
    }

    private function period(string $month): PayrollPeriod
    {
        $start = Carbon::parse($month.'-01');

        return PayrollPeriod::factory()->create([
            'start_date' => $start->toDateString(),
            'end_date' => $start->copy()->endOfMonth()->toDateString(),
            'pay_date' => $start->copy()->endOfMonth()->toDateString(),
        ]);
    }

    private function createRun(PayrollPeriod $period, array $attributes = []): PayrollRun
    {
        $this->post(route('payroll-runs.store'), [
            'payroll_period_id' => $period->getKey(), 'run_type' => 'REGULAR', ...$attributes,
        ])->assertSessionHasNoErrors()->assertRedirect();

        return PayrollRun::query()->orderByDesc('payroll_run_id')->firstOrFail();
    }

    private function computedRun(PayrollPeriod $period): PayrollRun
    {
        $run = $this->createRun($period);
        $this->post(route('payroll-runs.compute', $run))->assertSessionHasNoErrors();

        return $run;
    }

    private function enterInputs(PayrollRun $run): void
    {
        foreach ($run->details()->get() as $detail) {
            $this->put(route('payroll-details.update', [$run, $detail]), ['payable_days' => 22, 'inputs_confirmed' => 1])
                ->assertSessionHasNoErrors();
        }
    }

    private function removeFromRun(PayrollRun $run, EmploymentRecord $employment, string $reason = 'On unpaid leave for the whole month'): void
    {
        $detail = $run->details()->where('employment_id', $employment->getKey())->firstOrFail();

        $this->delete(route('payroll-details.destroy', [$run, $detail]), ['reason' => $reason])->assertSessionHasNoErrors();
    }

    /** @return list<int> */
    private function includedEmploymentIds(PayrollRun $run): array
    {
        return $run->details()->orderBy('employment_id')->pluck('employment_id')->map(fn ($id): int => (int) $id)->all();
    }

    private function finalizedRun(PayrollPeriod $period, EmploymentRecord $employment): PayrollRun
    {
        $run = PayrollRun::factory()->create([
            'payroll_period_id' => $period->getKey(), 'status' => PayrollRun::STATUS_FINALIZED, 'finalized_at' => $period->end_date,
        ]);
        PayrollDetail::factory()->create(['payroll_run_id' => $run->getKey(), 'employment_id' => $employment->getKey()]);

        return $run;
    }

    public function test_submission_is_blocked_until_a_new_hire_is_added_to_a_carried_forward_run(): void
    {
        $existing = $this->employment();
        $this->finalizedRun($this->period('2025-01'), $existing);
        $newHire = $this->employment();
        $run = $this->createRun($this->period('2025-02'));
        $this->enterInputs($run);

        $this->post(route('payroll-runs.submit', $run))->assertSessionHasErrors('completeness');

        $this->assertStringContainsString($newHire->employee->employee_number, session('errors')->first('completeness'));
        $this->assertSame(PayrollRun::STATUS_DRAFT, $run->fresh()->status);
        $this->assertDatabaseMissing('payroll_approvals', ['payroll_run_id' => $run->getKey()]);

        $this->post(route('payroll-runs.compute', $run))->assertSessionHasNoErrors();
        $this->enterInputs($run);
        $this->post(route('payroll-runs.submit', $run))->assertSessionHasNoErrors();

        $this->assertSame(PayrollRun::STATUS_PENDING_APPROVAL, $run->fresh()->status);
        $this->assertSame([$existing->getKey(), $newHire->getKey()], $this->includedEmploymentIds($run));
    }

    public function test_run_page_names_missing_employees_and_withholds_submission(): void
    {
        $this->finalizedRun($this->period('2025-01'), $this->employment());
        $newHire = $this->employment();
        $run = $this->createRun($this->period('2025-02'));
        $this->enterInputs($run);

        $response = $this->get(route('payroll-runs.show', $run));

        $response->assertOk()->assertViewHas('canSubmit', false)->assertSee($newHire->employee->full_name);
        $this->assertSame([$newHire->getKey()], $response->viewData('missingEmployments')->modelKeys());
    }

    public function test_appointments_that_are_not_payable_by_default_do_not_block_submission(): void
    {
        $this->employment();
        EmploymentRecord::factory()->create(['employment_status' => EmploymentRecord::STATUS_INACTIVE]);
        EmploymentRecord::factory()->create(['start_date' => '2025-02-01']);
        EmploymentRecord::factory()->create(['end_date' => '2024-12-31']);
        EmploymentRecord::factory()->create()->employee->delete();
        $run = $this->computedRun($this->period('2025-01'));
        $this->enterInputs($run);

        $this->post(route('payroll-runs.submit', $run))->assertSessionHasNoErrors();

        $this->assertSame(PayrollRun::STATUS_PENDING_APPROVAL, $run->fresh()->status);
    }

    public function test_a_removed_employee_stays_out_when_the_run_is_recomputed(): void
    {
        $stays = $this->employment();
        $removed = $this->employment();
        $run = $this->computedRun($this->period('2025-01'));

        $this->removeFromRun($run, $removed, 'Unpaid leave, approved by HR');
        $this->post(route('payroll-runs.compute', $run))->assertSessionHasNoErrors();

        $this->assertSame([$stays->getKey()], $this->includedEmploymentIds($run));
        $this->assertDatabaseHas('payroll_run_exclusions', [
            'payroll_run_id' => $run->getKey(), 'employment_id' => $removed->getKey(),
            'reason' => 'Unpaid leave, approved by HR', 'excluded_by' => $this->officer->getKey(),
        ]);
    }

    public function test_a_documented_exclusion_allows_submission_and_is_shown_to_the_reviewer(): void
    {
        $this->employment();
        $removed = $this->employment();
        $run = $this->computedRun($this->period('2025-01'));
        $this->removeFromRun($run, $removed, 'Unpaid leave, approved by HR');
        $this->enterInputs($run);

        $this->post(route('payroll-runs.submit', $run))->assertSessionHasNoErrors();

        $this->assertSame(PayrollRun::STATUS_PENDING_APPROVAL, $run->fresh()->status);
        $this->actingAs($this->userWithRole(Role::APPROVER))->get(route('payroll-runs.show', $run))
            ->assertOk()
            ->assertSee('Excluded from this run')
            ->assertSee($removed->employee->full_name)
            ->assertSee('Unpaid leave, approved by HR');
    }

    public function test_an_excluded_employee_can_be_included_again(): void
    {
        $removed = $this->employment();
        $run = $this->computedRun($this->period('2025-01'));
        $this->removeFromRun($run, $removed);
        $exclusion = $run->exclusions()->sole();

        $this->delete(route('payroll-exclusions.destroy', [$run, $exclusion]))
            ->assertRedirect(route('payroll-runs.show', $run))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('payroll_run_exclusions', 0);
        $this->assertSame('INPUT_REQUIRED', $run->details()->where('employment_id', $removed->getKey())->sole()->payroll_status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'PAYROLL_EXCLUSION_REVERSED', 'user_id' => $this->officer->getKey()]);
    }

    public function test_including_an_excluded_employee_who_is_now_inactive_leaves_eligibility_to_be_documented(): void
    {
        $removed = $this->employment();
        $run = $this->computedRun($this->period('2025-01'));
        $this->removeFromRun($run, $removed);
        $removed->update(['employment_status' => EmploymentRecord::STATUS_INACTIVE]);

        $this->delete(route('payroll-exclusions.destroy', [$run, $run->exclusions()->sole()]))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('payroll_run_exclusions', 0);
        $this->assertSame([], $this->includedEmploymentIds($run));
    }

    public function test_adding_an_archived_employee_with_payable_compensation_clears_the_exclusion(): void
    {
        $removed = $this->employment();
        $run = $this->computedRun($this->period('2025-01'));
        $this->removeFromRun($run, $removed);
        $removed->employee->delete();

        $this->post(route('payroll-details.store', $run), [
            'employment_id' => $removed->getKey(), 'reason' => 'Earned compensation before separation',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('payroll_run_exclusions', 0);
        $this->assertSame([$removed->getKey()], $this->includedEmploymentIds($run));
    }

    /** @return array<string, array{string, string}> */
    public static function forbiddenReversals(): array
    {
        return [
            'viewer' => [Role::VIEWER, PayrollRun::STATUS_DRAFT],
            'approver' => [Role::APPROVER, PayrollRun::STATUS_DRAFT],
            'officer after submission' => [Role::PAYROLL_OFFICER, PayrollRun::STATUS_PENDING_APPROVAL],
            'officer after finalization' => [Role::PAYROLL_OFFICER, PayrollRun::STATUS_FINALIZED],
        ];
    }

    #[DataProvider('forbiddenReversals')]
    public function test_exclusions_cannot_be_reversed_without_permission_or_on_a_locked_run(string $role, string $status): void
    {
        $exclusion = PayrollRunExclusion::factory()->create();
        $exclusion->payrollRun->update(['status' => $status]);

        $this->actingAs($this->userWithRole($role))
            ->delete(route('payroll-exclusions.destroy', [$exclusion->payrollRun, $exclusion]))
            ->assertForbidden();

        $this->assertDatabaseCount('payroll_run_exclusions', 1);
    }

    public function test_an_exclusion_belonging_to_another_run_is_not_found(): void
    {
        $exclusion = PayrollRunExclusion::factory()->create();
        $otherRun = PayrollRun::factory()->create();

        $this->delete(route('payroll-exclusions.destroy', [$otherRun, $exclusion]))->assertNotFound();

        $this->assertDatabaseCount('payroll_run_exclusions', 1);
    }

    public function test_a_replacement_run_keeps_the_exclusions_of_the_run_it_replaces(): void
    {
        $stays = $this->employment();
        $removed = $this->employment();
        $period = $this->period('2025-01');
        $original = $this->computedRun($period);
        $this->removeFromRun($original, $removed, 'Unpaid leave, approved by HR');
        $this->enterInputs($original);
        $this->post(route('payroll-runs.submit', $original))->assertSessionHasNoErrors();
        $this->actingAs($this->userWithRole(Role::APPROVER))
            ->post(route('payroll-runs.return', $original), ['remarks' => 'Correct the payable days.']);

        $this->actingAs($this->officer);
        $replacement = $this->createRun($period, [
            'replaces_payroll_run_id' => $original->getKey(), 'replacement_reason' => 'Corrected payable days',
        ]);
        $this->post(route('payroll-runs.compute', $replacement))->assertSessionHasNoErrors();

        $this->assertSame([$stays->getKey()], $this->includedEmploymentIds($replacement));
        $this->assertSame('Unpaid leave, approved by HR', $replacement->exclusions()->sole()->reason);
    }

    public function test_an_exclusion_applies_only_to_its_own_run(): void
    {
        $removed = $this->employment();
        $january = $this->computedRun($this->period('2025-01'));
        $this->removeFromRun($january, $removed);

        $february = $this->computedRun($this->period('2025-02'));

        $this->assertSame([$removed->getKey()], $this->includedEmploymentIds($february));
    }

    public function test_removal_from_a_supplemental_run_records_no_exclusion(): void
    {
        $employment = $this->employment();
        $run = $this->createRun($this->period('2025-01'), ['run_type' => 'SUPPLEMENTAL', 'purpose' => 'Additional hazard pay']);
        $this->post(route('payroll-details.store', $run), [
            'employment_id' => $employment->getKey(), 'reason' => 'Entitled to hazard pay',
        ])->assertSessionHasNoErrors();

        $this->removeFromRun($run, $employment);

        $this->assertDatabaseCount('payroll_run_exclusions', 0);
    }

    public function test_an_appointment_named_by_an_exclusion_cannot_be_deleted(): void
    {
        $exclusion = PayrollRunExclusion::factory()->create();

        $this->delete(route('employment-records.destroy', $exclusion->employmentRecord))->assertSessionHasErrors('delete');

        $this->assertModelExists($exclusion->employmentRecord);
        $this->assertModelExists($exclusion);
    }
}
