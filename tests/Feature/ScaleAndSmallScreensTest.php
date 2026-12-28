<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\EmploymentRecord;
use App\Models\PayrollDetail;
use App\Models\PayrollRun;
use App\Models\Role;
use App\Models\TaxBracket;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ScaleAndSmallScreensTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsRole(string $role): User
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create(['username' => 'acting-user']);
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

    /** @return array<string, array{string}> */
    public static function searchableLists(): array
    {
        return array_map(fn (string $route): array => [$route], array_combine($routes = [
            'departments.index', 'positions.index', 'employment-records.index', 'compensation-profiles.index',
            'employee-earning-assignments.index', 'employee-deduction-assignments.index', 'earning-types.index',
            'deduction-types.index', 'tax-brackets.index', 'contribution-rates.index', 'users.index',
        ], $routes));
    }

    #[DataProvider('searchableLists')]
    public function test_every_record_list_can_be_searched_and_says_when_nothing_matches(string $route): void
    {
        $this->actingAsRole(Role::ADMIN);

        $response = $this->get(route($route, ['q' => 'nothing-called-this']))->assertOk()
            ->assertSee('match your search.')->assertSee('No matching records.');

        $page = $this->document($response->getContent());
        $this->assertSame(1, $page->query('//form[@role="search"]//input[@name="q" and @value="nothing-called-this"]')->length);
        $this->assertSame(1, $page->query('//form[@role="search"]//a[@href="'.route($route).'"]')->length);
    }

    public function test_search_finds_a_person_by_surname_first_and_across_related_records(): void
    {
        $this->actingAsRole(Role::ADMIN);
        $maria = Employee::factory()->create(['first_name' => 'Maria', 'middle_name' => null, 'last_name' => 'Santos', 'suffix' => null]);
        $record = EmploymentRecord::factory()->create(['employee_id' => $maria->getKey()]);
        $other = EmploymentRecord::factory()->create();

        $this->get(route('employees.index', ['q' => 'Santos, Maria']))->assertOk()->assertSee('1 employee matching your search');

        foreach (['santos maria', $record->position->position_title] as $search) {
            $page = $this->document($this->get(route('employment-records.index', ['q' => $search]))->assertOk()->getContent());

            $this->assertSame(1, $page->query('//table//a[@href="'.route('employment-records.show', $record).'"]')->length, $search);
            $this->assertSame(0, $page->query('//table//a[@href="'.route('employment-records.show', $other).'"]')->length, $search);
        }
    }

    public function test_status_filter_narrows_the_list_and_searching_keeps_the_employee_in_view(): void
    {
        $this->actingAsRole(Role::ADMIN);
        $active = Department::factory()->create(['department_name' => 'Treasury', 'status' => 'ACTIVE']);
        $inactive = Department::factory()->create(['department_name' => 'Motor Pool', 'status' => 'INACTIVE']);

        $page = $this->document($this->get(route('departments.index', ['status' => 'INACTIVE']))->assertOk()->getContent());
        $this->assertSame(1, $page->query('//table//a[@href="'.route('departments.show', $inactive).'"]')->length);
        $this->assertSame(0, $page->query('//table//a[@href="'.route('departments.show', $active).'"]')->length);

        $employee = Employee::factory()->create();
        $page = $this->document($this->get(route('compensation-profiles.index', ['employee_id' => $employee->getKey(), 'q' => 'x']))->assertOk()->getContent());
        $this->assertSame(1, $page->query('//form[@role="search"]//input[@type="hidden" and @name="employee_id" and @value="'.$employee->getKey().'"]')->length);
        $this->assertSame(1, $page->query('//form[@role="search"]//a[@href="'.route('compensation-profiles.index').'?employee_id='.$employee->getKey().'"]')->length);
    }

    public function test_long_employee_selects_carry_a_filter_that_is_never_submitted(): void
    {
        $this->actingAsRole(Role::ADMIN);

        foreach (['compensation-profiles.create' => 'employment_id', 'employee-earning-assignments.create' => 'employment_id', 'employee-deduction-assignments.create' => 'employment_id', 'employment-records.create' => 'employee_id', 'users.create' => 'employee_id'] as $route => $field) {
            $page = $this->document($this->get(route($route))->assertOk()->getContent());

            $this->assertSame(1, $page->query('//input[@data-option-filter="'.$field.'" and not(@name) and @hidden]')->length, $route);
        }
    }

    public function test_rate_forms_suggest_stored_values_and_explain_decimal_rates(): void
    {
        $this->actingAsRole(Role::ADMIN);
        TaxBracket::factory()->create(['tax_type' => 'ANNUAL', 'pay_frequency' => 'ANNUAL']);

        $page = $this->document($this->get(route('tax-brackets.create'))->assertOk()->getContent());

        $this->assertSame(1, $page->query('//datalist[@id="tax_type-suggestions"]/option[@value="ANNUAL"]')->length);
        $this->assertSame(1, $page->query('//input[@id="tax_type" and @list="tax_type-suggestions"]')->length);
        $this->assertSame(1, $page->query('//input[@id="marginal_tax_rate" and @data-percent-preview]')->length);
        $this->assertStringContainsString('0.05 means 5%', $page->query('//*[@id="marginal_tax_rate-hint"]')->item(0)->textContent);
    }

    public function test_employee_form_is_grouped_like_a_personal_data_sheet(): void
    {
        $this->actingAsRole(Role::ADMIN);

        $page = $this->document($this->get(route('employees.create'))->assertOk()->getContent());

        $legends = [];
        foreach ($page->query('//form[@data-warn-unsaved]/fieldset/legend') as $legend) {
            $legends[] = trim($legend->textContent);
        }
        $this->assertSame(['Identity', 'Personal details', 'Contact and address'], $legends);
    }

    /** @return array<string, array{string, list<string>}> */
    public static function dashboardOrder(): array
    {
        return [
            'officer sees waiting work first' => [Role::PAYROLL_OFFICER, ['Next actions', 'Recent payroll runs', 'Dashboard statistics', 'Quick actions']],
            'administrator sees recent runs first' => [Role::ADMIN, ['Recent payroll runs', 'Access and configuration', 'Dashboard statistics', 'Quick actions']],
        ];
    }

    /** @param list<string> $headings */
    #[DataProvider('dashboardOrder')]
    public function test_dashboard_puts_payroll_work_before_totals_and_shortcuts(string $role, array $headings): void
    {
        $this->actingAsRole($role);

        $page = $this->document($this->get(route('dashboard'))->assertOk()->assertDontSee('control plane')->getContent());

        $shown = [];
        foreach ($page->query('//main//h2') as $heading) {
            $shown[] = trim($heading->textContent);
        }
        $this->assertSame($headings, array_values(array_intersect($shown, $headings)));
    }

    public function test_breakdown_rows_can_be_summarised_without_losing_a_figure(): void
    {
        $this->actingAsRole(Role::PAYROLL_OFFICER);
        $run = PayrollRun::factory()->create();
        PayrollDetail::factory()->create(['payroll_run_id' => $run->getKey()]);

        $page = $this->document($this->get(route('payroll-runs.show', $run))->assertOk()->getContent());
        $row = '//div[@data-collapsible]//tbody/tr';

        $this->assertSame(1, $page->query($row.'//button[@data-row-toggle and @aria-expanded="false"]')->length);
        foreach (['Basic Pay', 'Earnings', 'Gross', 'Deductions', 'Net pay before LBP', 'LBP deduction', 'Net Pay'] as $label) {
            $this->assertSame(1, $page->query($row.'/td[@data-label="'.$label.'"]')->length, $label);
        }
        $this->assertSame(1, $page->query($row.'/td[@data-label="Net Pay" and contains(@class, "ui-row-summary")]')->length);
    }

    public function test_phone_header_keeps_identity_and_sign_out_in_the_shortcuts_menu(): void
    {
        $this->actingAsRole(Role::VIEWER);

        $page = $this->document($this->get(route('dashboard'))->assertOk()->getContent());
        $menu = '//details[@id="header-activity"]';

        $this->assertStringContainsString('Signed in as acting-user', $page->query($menu)->item(0)->textContent);
        $this->assertSame(1, $page->query($menu.'//form[@action="'.route('logout').'"]')->length);
    }
}
