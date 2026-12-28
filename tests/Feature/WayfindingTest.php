<?php

namespace Tests\Feature;

use App\Models\DeductionType;
use App\Models\Department;
use App\Models\Employee;
use App\Models\PayrollDetail;
use App\Models\PayrollPeriod;
use App\Models\PayrollRun;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WayfindingTest extends TestCase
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

    private function payrollRun(array $attributes = []): PayrollRun
    {
        return PayrollRun::factory()->create($attributes + [
            'payroll_period_id' => PayrollPeriod::factory()->create(['period_name' => 'November 2026 Payroll'])->getKey(),
        ]);
    }

    public function test_pages_about_a_run_link_back_to_it_by_period_and_run_number(): void
    {
        $this->actingAsRole(Role::PAYROLL_OFFICER);
        $run = $this->payrollRun();
        PayrollDetail::factory()->create(['payroll_run_id' => $run->getKey()]);

        foreach (['payroll-runs.register', 'payroll-runs.payslips', 'reports.deductions', 'reports.payroll-summary'] as $route) {
            $page = $this->document($this->get(route($route, $run))->assertOk()->getContent());
            $crumb = $page->query('//nav[@aria-label="Breadcrumb"]//a[@href="'.route('payroll-runs.show', $run).'"]');
            $this->assertSame(1, $crumb->length, $route);
            $this->assertSame('November 2026 Payroll · Run #1', trim($crumb->item(0)->textContent), $route);
        }

        $page = $this->document($this->get(route('payroll-runs.show', $run))->assertOk()->getContent());
        $current = $page->query('//nav[@aria-label="Breadcrumb"]//li[@aria-current="page"]');
        $this->assertSame('November 2026 Payroll · Run #1', trim($current->item(0)->textContent));
    }

    public function test_pending_approvals_shows_what_each_submission_is_worth_and_who_sent_it(): void
    {
        $this->actingAsRole(Role::APPROVER);
        $submitter = User::factory()->create(['username' => 'preparer']);
        $run = $this->payrollRun(['status' => PayrollRun::STATUS_PENDING_APPROVAL, 'submitted_by' => $submitter->getKey(), 'submitted_at' => '2026-11-20 02:00:00']);
        PayrollDetail::factory()->count(2)->create(['payroll_run_id' => $run->getKey(), 'net_pay' => 1000.25]);

        $this->get(route('payroll-runs.index', ['status' => PayrollRun::STATUS_PENDING_APPROVAL]))->assertOk()
            ->assertSee('<title>Pending Approvals', false)
            ->assertSee('2,000.50')->assertSee('by preparer')->assertSee('Nov 20, 2026 10:00 AM');
        $this->get(route('payroll-runs.index'))->assertOk()
            ->assertSee('<title>Monthly Payroll', false)->assertDontSee('2,000.50');
    }

    public function test_run_list_filters_by_period_and_applies_only_on_request(): void
    {
        $this->actingAsRole(Role::PAYROLL_OFFICER);
        $november = $this->payrollRun();
        $other = PayrollRun::factory()->create();

        $response = $this->get(route('payroll-runs.index', ['payroll_period_id' => $november->payroll_period_id]))->assertOk();
        $page = $this->document($response->getContent());

        $this->assertSame(1, $page->query('//table//a[@href="'.route('payroll-runs.show', $november).'"]')->length);
        $this->assertSame(0, $page->query('//table//a[@href="'.route('payroll-runs.show', $other).'"]')->length);
        $this->assertSame(1, $page->query('//select[@name="payroll_period_id"]/option[@selected and normalize-space()="November 2026 Payroll"]')->length);
        $this->assertSame(0, $page->query('//select[@onchange]')->length);
    }

    /** @return array<string, array{string, int}> */
    public static function listRoles(): array
    {
        return [
            'administrator may edit' => [Role::ADMIN, 1],
            'viewer may only read' => [Role::VIEWER, 0],
        ];
    }

    #[DataProvider('listRoles')]
    public function test_record_names_are_links_and_no_menu_hides_a_single_action(string $role, int $editButtons): void
    {
        $this->actingAsRole($role);
        $department = Department::factory()->create();

        $page = $this->document($this->get(route('departments.index'))->assertOk()->getContent());

        $this->assertSame(1, $page->query('//table//a[@href="'.route('departments.show', $department).'"]')->length);
        $this->assertSame($editButtons, $page->query('//table//a[@href="'.route('departments.edit', $department).'" and @aria-label="Edit '.$department->department_name.'"]')->length);
        $this->assertSame(0, $page->query('//button[@data-action-menu-trigger]')->length);
    }

    public function test_an_empty_section_without_filters_does_not_suggest_changing_them(): void
    {
        $this->actingAsRole(Role::ADMIN);

        $this->get(route('blockchain.index'))->assertOk()
            ->assertSee('No versioned payroll registrations yet.')
            ->assertDontSee('No matching records')->assertDontSee('resetting the filters');
        $this->get(route('payroll-runs.index', ['status' => PayrollRun::STATUS_APPROVED]))->assertOk()
            ->assertSee('resetting the filters');
    }

    public function test_employee_list_puts_the_surname_first_and_shows_words_for_stored_codes(): void
    {
        $this->actingAsRole(Role::ADMIN);
        Employee::factory()->create(['first_name' => 'Maria', 'middle_name' => null, 'last_name' => 'Santos', 'suffix' => null, 'sex' => 'FEMALE']);

        $this->get(route('employees.index'))->assertOk()
            ->assertSee('Santos, Maria')->assertSee('Female')->assertDontSee('FEMALE');
    }

    public function test_deductions_report_orders_by_surname_and_hides_component_numbers_that_are_not_needed(): void
    {
        $this->actingAsRole(Role::PAYROLL_OFFICER);
        $run = $this->payrollRun();
        $type = DeductionType::factory()->create();
        foreach ([['Ana', 'Zamora'], ['Zeny', 'Abad']] as [$given, $surname]) {
            $detail = PayrollDetail::factory()->create(['payroll_run_id' => $run->getKey(), 'employee_name_snapshot' => $given.' '.$surname]);
            $detail->employee->update(['first_name' => $given, 'middle_name' => null, 'last_name' => $surname]);
            $detail->deductions()->create(['deduction_type_id' => $type->getKey(), 'deduction_name_snapshot' => 'Union Dues', 'amount' => 100]);
        }

        $this->get(route('reports.deductions', $run))->assertOk()
            ->assertSeeInOrder(['Zeny Abad', 'Ana Zamora'])
            ->assertSee('Union Dues')->assertDontSee('[Deduction #');
    }

    public function test_payslip_list_totals_net_pay_and_offers_no_action_before_publication(): void
    {
        $this->actingAsRole(Role::PAYROLL_OFFICER);
        $run = $this->payrollRun(['status' => PayrollRun::STATUS_FINALIZED]);
        PayrollDetail::factory()->count(2)->create(['payroll_run_id' => $run->getKey(), 'net_pay' => 1500]);

        $page = $this->document($this->get(route('payroll-runs.payslips', $run))->assertOk()->getContent());

        $this->assertStringContainsString('3,000.00', $page->query('//tfoot')->item(0)->textContent);
        $this->assertSame(1, $page->query('//thead//th[normalize-space()="Net Pay (PHP)"]')->length);
        $this->assertSame(0, $page->query('//thead//th[normalize-space()="Actions"]')->length);
    }

    public function test_compensation_form_marks_both_alternative_fields_as_required(): void
    {
        $this->actingAsRole(Role::ADMIN);

        $page = $this->document($this->get(route('compensation-profiles.create'))->assertOk()->getContent());

        foreach (['grade_step_id', 'basic_rate'] as $field) {
            $this->assertStringContainsString('(required)', $page->query('//label[@for="'.$field.'"]')->item(0)->textContent, $field);
            // The script adds the attribute to whichever field is shown; a hidden required field would block saving.
            $this->assertSame(0, $page->query('//*[@id="'.$field.'" and @required]')->length, $field);
        }
    }
}
