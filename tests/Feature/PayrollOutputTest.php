<?php

namespace Tests\Feature;

use App\Models\CompensationProfile;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmploymentRecord;
use App\Models\EmploymentType;
use App\Models\PayrollPeriod;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\Position;
use App\Models\Role;
use App\Models\SalaryGradeStep;
use App\Models\SalarySchedule;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\PayrollComputationService;
use App\Services\PayrollRegisterService;
use Database\Seeders\DeductionTypeSeeder;
use Database\Seeders\EarningTypeSeeder;
use Database\Seeders\EmploymentTypeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\StatutoryConfigSeeder;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PayrollOutputTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolePermissionSeeder::class,
            EmploymentTypeSeeder::class,
            EarningTypeSeeder::class,
            DeductionTypeSeeder::class,
            StatutoryConfigSeeder::class,
        ]);

        $department = Department::factory()->create();
        $position = Position::factory()->create(['department_id' => $department->department_id, 'salary_grade' => 15]);
        $type = EmploymentType::where('employment_type_name', EmploymentType::PERMANENT)->firstOrFail();
        $record = EmploymentRecord::factory()->create([
            'employee_id' => Employee::factory()->create()->employee_id,
            'department_id' => $department->department_id,
            'position_id' => $position->position_id,
            'employment_type_id' => $type->employment_type_id,
        ]);

        $schedule = SalarySchedule::factory()->create(['effective_from' => '2024-01-01', 'status' => 'ACTIVE']);
        $step = SalaryGradeStep::factory()->create([
            'salary_schedule_id' => $schedule->salary_schedule_id,
            'grade_number' => 15,
            'step_number' => 1,
            'monthly_salary' => 45000,
        ]);

        CompensationProfile::factory()->create([
            'employment_id' => $record->employment_id,
            'grade_step_id' => $step->grade_step_id,
            'basic_rate' => null,
            'effective_from' => '2024-01-01',
        ]);
    }

    private function officer(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('role_name', Role::PAYROLL_OFFICER)->value('role_id'), ['assigned_at' => now()]);

        return $user;
    }

    private function makeRun(string $status = PayrollRun::STATUS_DRAFT): PayrollRun
    {
        $period = PayrollPeriod::factory()->create([
            'start_date' => '2025-01-01',
            'end_date' => '2025-01-31',
            'pay_date' => '2025-01-31',
        ]);

        $run = PayrollRun::factory()->create([
            'payroll_period_id' => $period->payroll_period_id,
            'created_by' => User::factory()->create()->user_id,
        ]);

        app(PayrollComputationService::class)->computeRun($run);
        foreach ($run->details as $detail) {
            $detail->update(['payable_days' => 22, 'input_reference' => 'Approved test summary', 'input_confirmed_at' => now()]);
        }
        app(PayrollComputationService::class)->computeRun($run);

        $run->update(['status' => $status]);

        return $run->fresh();
    }

    public function test_register_renders_employee_rows(): void
    {
        $run = $this->makeRun();

        $this->actingAs($this->officer())
            ->get(route('payroll-runs.register', $run))
            ->assertOk()
            ->assertSee('Employee Number')
            ->assertSee('Net Take Home Pay');
    }

    public function test_register_pdf_download_records_a_generated_report(): void
    {
        $run = $this->makeRun();
        $run->payrollPeriod->update(['period_name' => 'November 2026']);
        $run->update(['run_number' => 2]);

        $response = $this->actingAs($this->officer())
            ->get(route('payroll-runs.register.download', $run))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload('payroll-register-november-2026-run-2.pdf');

        $this->assertStringStartsWith('%PDF-', $response->streamedContent());
        $this->assertDatabaseHas('generated_reports', [
            'report_type' => 'PAYROLL_REGISTER',
        ]);
    }

    public function test_register_pdf_is_built_from_the_same_rows_and_totals_as_the_register(): void
    {
        $run = $this->makeRun(PayrollRun::STATUS_FINALIZED);
        $printed = [];
        View::composer('payroll-runs.register-pdf', function (ViewContract $view) use (&$printed): void {
            $printed = $view->getData();
        });

        $register = $this->actingAs($this->officer())->get(route('payroll-runs.register', $run))->assertOk();
        $this->get(route('payroll-runs.register.download', $run))->assertOk();

        $this->assertSame($register->viewData('rows'), $printed['rows']);
        $this->assertSame($register->viewData('totals'), $printed['totals']);
        $this->assertSame($register->viewData('headings'), $printed['headings']);
    }

    #[DataProvider('registerStatuses')]
    public function test_printed_register_identifies_the_run_and_flags_one_that_is_not_final(string $status, string $label, bool $isFinal): void
    {
        SystemSetting::query()->where('setting_key', 'organization_name')->update(['value' => 'Municipality of Sample']);
        $run = $this->makeRun($status);
        $run->payrollPeriod->update(['period_name' => 'January 2025']);
        $printed = [];
        View::composer('payroll-runs.register-pdf', function (ViewContract $view) use (&$printed): void {
            $printed = $view->getData();
        });

        $this->actingAs($this->officer());
        $screen = $this->get(route('payroll-runs.register', $run))->assertOk()->getContent();
        $this->get(route('payroll-runs.register.download', $run))->assertOk();
        $pdf = view('payroll-runs.register-pdf', $printed)->render();

        foreach ([$screen, $pdf] as $document) {
            $this->assertStringContainsString('Municipality of Sample', $document);
            $this->assertStringContainsString('Payroll Register · January 2025 · Run #'.$run->run_number, $document);
            $this->assertStringContainsString('Coverage Jan 01, 2025 – Jan 31, 2025 · Pay date Jan 31, 2025 · Status: '.$label, $document);
            $this->assertSame(! $isFinal, str_contains($document, 'NOT FINAL'));
        }
    }

    public static function registerStatuses(): array
    {
        return [
            'pending approval' => [PayrollRun::STATUS_PENDING_APPROVAL, 'Pending Approval', false],
            'finalized' => [PayrollRun::STATUS_FINALIZED, 'Finalized', true],
        ];
    }

    public function test_register_headings_keep_the_identifier_only_when_two_columns_share_a_name(): void
    {
        $headings = app(PayrollRegisterService::class)->headings(['Name', 'PERA [Earning #1]', 'Loan [Deduction #2]', 'Loan [Deduction #3]']);

        $this->assertSame(['Name', 'PERA', 'Loan', 'Loan'], array_column($headings, 'name'));
        $this->assertSame([false, false, true, true], array_column($headings, 'showsIdentifier'));
        $this->assertSame(' [Deduction #3]', $headings[3]['identifier']);
    }

    public function test_payslips_cannot_be_generated_for_a_draft_run(): void
    {
        $run = $this->makeRun(PayrollRun::STATUS_DRAFT);

        $this->actingAs($this->officer())
            ->post(route('payroll-runs.payslips.generate', $run))
            ->assertRedirect();

        $this->assertDatabaseCount('payslips', 0);
    }

    public function test_payslips_are_generated_and_published_for_a_finalized_run(): void
    {
        $officer = $this->officer();
        $run = $this->makeRun(PayrollRun::STATUS_FINALIZED);

        $this->actingAs($officer)->post(route('payroll-runs.payslips.generate', $run))->assertRedirect();

        $detailCount = $run->details()->count();
        $this->assertDatabaseCount('payslips', $detailCount);

        $payslip = Payslip::firstOrFail();

        $this->actingAs($officer)
            ->get(route('payslips.show', $payslip))
            ->assertOk()
            ->assertSee('data-page-loader data-current-kind="report"', false)
            ->assertSee('data-page-content', false)
            ->assertSee('PAYROLL PAYMENT SLIP')->assertSee('Net Pay')->assertSee('Print or save as PDF');

        $this->assertSame('PUBLISHED', $payslip->fresh()->publication_status);
        $this->assertNotNull($payslip->fresh()->published_at);
    }

    public function test_a_user_without_payroll_view_cannot_open_the_register(): void
    {
        $run = $this->makeRun();
        $user = User::factory()->create(); // no roles

        $this->actingAs($user)->get(route('payroll-runs.register', $run))->assertForbidden();
    }
}
