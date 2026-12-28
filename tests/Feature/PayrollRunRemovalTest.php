<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CompensationProfile;
use App\Models\EmploymentRecord;
use App\Models\PayrollPeriod;
use App\Models\PayrollRun;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DeductionTypeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\StatutoryConfigSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PayrollRunRemovalTest extends TestCase
{
    use RefreshDatabase;

    private User $officer;

    private User $approver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, DeductionTypeSeeder::class, StatutoryConfigSeeder::class]);
        $this->officer = $this->userWithRole(Role::PAYROLL_OFFICER);
        $this->approver = $this->userWithRole(Role::APPROVER);
        $this->actingAs($this->officer);
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('role_name', $roleName)->value('role_id'), ['assigned_at' => now()]);

        return $user;
    }

    private function period(): PayrollPeriod
    {
        return PayrollPeriod::factory()->create(['start_date' => '2026-01-01', 'end_date' => '2026-01-31', 'pay_date' => '2026-01-31']);
    }

    private function createRun(PayrollPeriod $period, array $attributes = []): PayrollRun
    {
        $this->post(route('payroll-runs.store'), ['payroll_period_id' => $period->getKey(), 'run_type' => 'REGULAR', ...$attributes])
            ->assertSessionHasNoErrors()->assertRedirect();

        return PayrollRun::query()->orderByDesc('payroll_run_id')->firstOrFail();
    }

    private function submittedRun(PayrollPeriod $period): PayrollRun
    {
        $employment = EmploymentRecord::factory()->create();
        CompensationProfile::factory()->create(['employment_id' => $employment->getKey(), 'basic_rate' => 30000, 'effective_from' => '2024-01-01']);
        $run = $this->createRun($period);
        $this->post(route('payroll-runs.compute', $run));
        $this->enterDaysAndSubmit($run);

        return $run;
    }

    private function enterDaysAndSubmit(PayrollRun $run): void
    {
        foreach ($run->details()->get() as $detail) {
            $this->put(route('payroll-details.update', [$run, $detail]), ['payable_days' => 22, 'inputs_confirmed' => 1])->assertSessionHasNoErrors();
        }
        $this->post(route('payroll-runs.submit', $run))->assertSessionHasNoErrors();
    }

    /** @param  'return'|'reject'  $decision */
    private function review(PayrollRun $run, string $decision, string $remarks = 'Correct the salary rate'): void
    {
        $this->actingAs($this->approver)->post(route('payroll-runs.'.$decision, $run), ['remarks' => $remarks])->assertSessionHasNoErrors();
        $this->actingAs($this->officer);
    }

    private function cancel(PayrollRun $run, string $reason = 'Prepared for the wrong office'): void
    {
        $this->post(route('payroll-runs.cancel', $run), ['cancellation_reason' => $reason])->assertSessionHasNoErrors();
    }

    private function replacementOf(PayrollRun $original): PayrollRun
    {
        return $this->createRun($original->payrollPeriod, [
            'replaces_payroll_run_id' => $original->getKey(), 'replacement_reason' => 'Corrected inputs',
        ]);
    }

    /** @return array<string, array{'return'|'reject', bool}> */
    public static function reviewedRuns(): array
    {
        return [
            'returned' => ['return', false],
            'rejected' => ['reject', false],
            'returned, then recomputed back to draft' => ['return', true],
        ];
    }

    #[DataProvider('reviewedRuns')]
    public function test_a_run_with_approval_history_cannot_be_deleted(string $decision, bool $recompute): void
    {
        $run = $this->submittedRun($this->period());
        $this->review($run, $decision);
        if ($recompute) {
            $this->post(route('payroll-runs.compute', $run));
            $this->assertSame(PayrollRun::STATUS_DRAFT, $run->fresh()->status);
        }

        $this->delete(route('payroll-runs.destroy', $run))->assertSessionHas('error');

        $this->assertModelExists($run);
        $this->assertSame(2, $run->approvals()->count());
    }

    public function test_cancelling_keeps_the_run_its_details_and_its_history(): void
    {
        $run = $this->submittedRun($this->period());
        $this->review($run, 'reject', 'Wrong salary schedule');

        $this->post(route('payroll-runs.cancel', $run), ['cancellation_reason' => 'Prepared for the wrong office'])
            ->assertRedirect(route('payroll-runs.show', $run))->assertSessionHasNoErrors();

        $this->assertSame(PayrollRun::STATUS_CANCELLED, $run->fresh()->status);
        $this->assertSame(1, $run->details()->count());
        $this->assertSame(['SUBMITTED', 'REJECTED', 'CANCELLED'], $run->approvals()->orderBy('approval_id')->pluck('action')->all());
        $this->assertSame('Prepared for the wrong office', AuditLog::where('action', 'PAYROLL_CANCELLED')->sole()->new_values['reason']);
        $this->get(route('payroll-runs.show', $run))->assertOk()->assertSee('Wrong salary schedule')->assertSee('Prepared for the wrong office');
        $this->post(route('payroll-runs.compute', $run))->assertSessionHas('error');
    }

    public function test_cancelling_requires_a_reason(): void
    {
        $run = $this->submittedRun($this->period());
        $this->review($run, 'return');

        $this->post(route('payroll-runs.cancel', $run), ['cancellation_reason' => ''])->assertSessionHasErrors('cancellation_reason');

        $this->assertSame(PayrollRun::STATUS_RETURNED, $run->fresh()->status);
    }

    /** @return array<string, array{string, string, int}> */
    public static function refusedCancellations(): array
    {
        return [
            'viewer' => [Role::VIEWER, PayrollRun::STATUS_RETURNED, 403],
            'approver' => [Role::APPROVER, PayrollRun::STATUS_RETURNED, 403],
            'awaiting approval' => [Role::PAYROLL_OFFICER, PayrollRun::STATUS_PENDING_APPROVAL, 422],
            'finalized' => [Role::PAYROLL_OFFICER, PayrollRun::STATUS_FINALIZED, 422],
        ];
    }

    #[DataProvider('refusedCancellations')]
    public function test_cancellation_is_refused_without_permission_or_on_a_locked_run(string $role, string $status, int $response): void
    {
        $run = PayrollRun::factory()->create(['status' => $status]);

        $this->actingAs($this->userWithRole($role))
            ->postJson(route('payroll-runs.cancel', $run), ['cancellation_reason' => 'No longer needed'])
            ->assertStatus($response);

        $this->assertSame($status, $run->fresh()->status);
    }

    public function test_the_rejection_reason_is_kept_in_the_audit_log(): void
    {
        $run = $this->submittedRun($this->period());

        $this->review($run, 'reject', 'Wrong salary schedule');

        $this->assertSame('Wrong salary schedule', AuditLog::where('action', 'PAYROLL_REJECTED')->sole()->new_values['reason']);
    }

    /** @return array<string, array{'return'|'reject', string}> */
    public static function reviewDecisions(): array
    {
        return ['returned' => ['return', 'RETURNED'], 'rejected' => ['reject', 'REJECTED']];
    }

    #[DataProvider('reviewDecisions')]
    public function test_deleting_a_replacement_restores_the_original(string $decision, string $status): void
    {
        $original = $this->submittedRun($this->period());
        $this->review($original, $decision);
        $replacement = $this->replacementOf($original);

        $this->delete(route('payroll-runs.destroy', $replacement))->assertSessionHasNoErrors();

        $this->assertModelMissing($replacement);
        $this->assertSame($status, $original->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'PAYROLL_RESTORED', 'record_id' => (string) $original->getKey()]);
        $this->assertNotSame($original->getKey(), $this->replacementOf($original->fresh())->getKey());
    }

    public function test_cancelling_a_reviewed_replacement_restores_the_original_so_it_can_be_replaced_again(): void
    {
        $original = $this->submittedRun($this->period());
        $this->review($original, 'return');
        $replacement = $this->replacementOf($original);
        $this->enterDaysAndSubmit($replacement);
        $this->review($replacement, 'reject');

        $this->cancel($replacement);

        $this->assertSame(PayrollRun::STATUS_RETURNED, $original->fresh()->status);
        $this->assertSame(PayrollRun::STATUS_CANCELLED, $replacement->fresh()->status);
        $this->assertSame($original->getKey(), $this->replacementOf($original->fresh())->replaces_payroll_run_id);
    }

    public function test_run_page_offers_delete_before_submission_and_cancel_afterwards(): void
    {
        $period = $this->period();
        $run = $this->submittedRun($period);
        $this->review($run, 'return');
        $draft = PayrollRun::factory()->create();

        $this->get(route('payroll-runs.show', $run))->assertOk()
            ->assertSee(route('payroll-runs.cancel', $run))->assertDontSee('data-confirm-label="Delete run"', false);
        $this->get(route('payroll-runs.show', $draft))->assertOk()
            ->assertSee('data-confirm-label="Delete run"', false)->assertDontSee(route('payroll-runs.cancel', $draft));
    }
}
