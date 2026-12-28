<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\PayrollDetail;
use App\Models\PayrollRun;
use App\Models\Role;
use App\Models\User;
use App\Services\PayrollRegisterService;
use Database\Seeders\RolePermissionSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReadingDataTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsRole(string $role): User
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('role_name', $role)->value('role_id'), ['assigned_at' => now()]);
        $this->actingAs($user);

        return $user;
    }

    private function document(string $html): DOMXPath
    {
        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    public function test_audit_detail_shows_changed_fields_first_and_keeps_the_full_record_closed(): void
    {
        $this->actingAsRole(Role::ADMIN);
        $event = AuditLog::factory()->create([
            'old_values' => ['status' => 'OPEN', 'period_name' => 'January 2025'],
            'new_values' => ['status' => 'CLOSED', 'period_name' => 'January 2025'],
        ]);

        $page = $this->document($this->get(route('audit-logs.show', $event))->assertOk()->getContent());

        $this->assertSame(1, $page->query('//section[@aria-labelledby="changes-heading"]//tbody/tr')->length);
        $this->assertSame('Status', trim($page->query('//section[@aria-labelledby="changes-heading"]//tbody/tr/th')->item(0)->textContent));
        $this->assertSame(2, $page->query('//details[not(@open)]//pre')->length);
    }

    /** @return array<string, array{string, bool}> */
    public static function actionColumns(): array
    {
        return [
            'officer on a draft' => [PayrollRun::STATUS_DRAFT, true],
            'officer on a finalized run' => [PayrollRun::STATUS_FINALIZED, false],
        ];
    }

    #[DataProvider('actionColumns')]
    public function test_run_page_has_an_actions_column_only_when_a_row_can_be_acted_on(string $status, bool $hasColumn): void
    {
        $this->actingAsRole(Role::PAYROLL_OFFICER);
        $run = PayrollRun::factory()->create(['status' => $status]);
        PayrollDetail::factory()->create(['payroll_run_id' => $run->getKey()]);

        $page = $this->document($this->get(route('payroll-runs.show', $run))->assertOk()->getContent());

        $this->assertSame($hasColumn ? 1 : 0, $page->query('//section[@aria-labelledby="breakdown-heading"]//th[normalize-space()="Actions"]')->length);
        $this->assertSame(0, $page->query('//*[normalize-space()="Read Only"]')->length);
        /* The next step is offered before the employee table, not after it. */
        $this->assertSame(1, $page->query('//h2[normalize-space()="Payroll actions"]/following::section[@aria-labelledby="breakdown-heading"]')->length);
    }

    public function test_register_group_headings_cover_every_column_in_order(): void
    {
        $headers = [
            'Office', 'Employee Number', 'Name', 'Position', 'Gross Salary', 'PERA', 'Total Earnings', 'Total Compensation',
            'GSIS', 'TOTAL DEDUCTIONS', 'NTHP Before LBP', 'LBP Loan Deduction', 'Net Take Home Pay', 'PhilHealth', 'Net pay reconciliation difference',
        ];

        $groups = app(PayrollRegisterService::class)->columnGroups($headers);

        $this->assertSame(['', 'Earnings', 'Deductions', 'Take-home pay', 'Employer share', 'Reconciliation'], array_column($groups, 'label'));
        $this->assertSame([4, 4, 2, 3, 1, 1], array_column($groups, 'span'));
    }

    public function test_audit_list_keeps_the_module_and_address_in_its_narrower_columns(): void
    {
        $this->actingAsRole(Role::ADMIN);
        AuditLog::factory()->create(['module' => 'Configuration', 'action' => 'DEPARTMENT_UPDATED', 'ip_address' => '10.1.2.3']);

        $page = $this->document($this->get(route('audit-logs.index'))->assertOk()->getContent());

        $this->assertStringContainsString('10.1.2.3', $page->query('//tbody/tr/td[3]')->item(0)->textContent);
        $this->assertStringContainsString('Configuration', $page->query('//tbody/tr/td[4]')->item(0)->textContent);
    }
}
