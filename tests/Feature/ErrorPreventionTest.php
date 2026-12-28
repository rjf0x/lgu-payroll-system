<?php

namespace Tests\Feature;

use App\Models\CompensationProfile;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmploymentRecord;
use App\Models\PayrollDetail;
use App\Models\PayrollPeriod;
use App\Models\PayrollRun;
use App\Models\Position;
use App\Models\Role;
use App\Models\SalaryGradeStep;
use App\Models\SalarySchedule;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ErrorPreventionTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsStaff(): User
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::whereIn('role_name', [Role::ADMIN, Role::PAYROLL_OFFICER])->pluck('role_id')->all(), ['assigned_at' => now()]);
        $this->actingAs($user);

        return $user;
    }

    private function page(string $url): DOMXPath
    {
        $html = $this->get($url)->assertOk()->getContent();
        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    /** @return array<string, array{string, callable(): array{Model, list<string>}}> */
    public static function deletableRecords(): array
    {
        return [
            'department' => ['departments', fn (): array => [$record = Department::factory()->create(), [$record->department_name]]],
            'position' => ['positions', fn (): array => [$record = Position::factory()->create(), [$record->position_title]]],
            'user account' => ['users', fn (): array => [$record = User::factory()->create(), [$record->username]]],
            'employment record' => ['employment-records', function (): array {
                $record = EmploymentRecord::factory()->create();

                return [$record, [$record->employee->full_name, $record->position->position_title]];
            }],
            'compensation profile' => ['compensation-profiles', function (): array {
                $record = CompensationProfile::factory()->create();

                return [$record, [$record->employmentRecord->employee->full_name]];
            }],
            'salary schedule' => ['salary-schedules', fn (): array => [$record = SalarySchedule::factory()->create(), [$record->schedule_name]]],
            'grade step' => ['salary-grade-steps', function (): array {
                $record = SalaryGradeStep::factory()->create();

                return [$record, [$record->salarySchedule->schedule_name, 'SG '.$record->grade_number.' Step '.$record->step_number]];
            }],
            'employee archive' => ['employees', fn (): array => [$record = Employee::factory()->create(), [$record->full_name, $record->employee_number]]],
        ];
    }

    /** @param callable(): array{Model, list<string>} $make */
    #[DataProvider('deletableRecords')]
    public function test_delete_confirmation_names_the_record_and_is_marked_dangerous(string $resource, callable $make): void
    {
        $this->actingAsStaff();
        [$record, $names] = $make();

        $forms = $this->page(route($resource.'.show', $record))
            ->query('//form[@action="'.route($resource.'.destroy', $record).'"][@data-confirm][@data-confirm-variant="danger"]');

        $this->assertSame(1, $forms->length);
        foreach ($names as $name) {
            $this->assertStringContainsString($name, $forms->item(0)->getAttribute('data-confirm-context'));
        }
    }

    public function test_deleting_an_employment_record_warns_that_its_assignments_go_with_it(): void
    {
        $this->actingAsStaff();
        $record = EmploymentRecord::factory()->create();

        $form = $this->page(route('employment-records.show', $record))
            ->query('//form[@action="'.route('employment-records.destroy', $record).'"]')->item(0);

        $this->assertStringContainsString('compensation profiles, earning and deduction assignments', $form->getAttribute('data-confirm-description'));
    }

    public function test_archive_and_removal_forms_stay_closed_until_asked_for(): void
    {
        $this->actingAsStaff();
        $detail = PayrollDetail::factory()->create();
        $remove = route('payroll-details.destroy', [$detail->payrollRun, $detail]);
        $archive = route('employees.destroy', $detail->employee);

        $edit = $this->page(route('payroll-details.edit', [$detail->payrollRun, $detail]));
        $employee = $this->page(route('employees.show', $detail->employee));

        $this->assertSame(1, $edit->query('//details[not(@open)]//form[@action="'.$remove.'"]//textarea[@name="reason"]')->length);
        $this->assertSame(1, $employee->query('//details[not(@open)]//form[@action="'.$archive.'"]//textarea[@name="reason"]')->length);
    }

    public function test_new_run_form_lists_payroll_already_covering_each_period(): void
    {
        $this->actingAsStaff();
        $covered = PayrollPeriod::factory()->create(['start_date' => '2025-01-01', 'end_date' => '2025-01-31']);
        $overlapping = PayrollPeriod::factory()->create(['start_date' => '2025-01-16', 'end_date' => '2025-02-15']);
        $free = PayrollPeriod::factory()->create(['start_date' => '2025-06-01', 'end_date' => '2025-06-30']);
        PayrollRun::factory()->create(['payroll_period_id' => $covered->getKey(), 'status' => PayrollRun::STATUS_FINALIZED]);
        PayrollRun::factory()->create(['payroll_period_id' => $free->getKey(), 'status' => PayrollRun::STATUS_CANCELLED]);

        $form = $this->page(route('payroll-runs.create'));

        foreach ([$covered, $overlapping] as $period) {
            $warning = $form->query('//div[@data-existing-runs-for="'.$period->getKey().'"]');
            $this->assertSame(1, $warning->length);
            $this->assertStringContainsString('will be blocked at submission', $warning->item(0)->textContent);
        }
        $this->assertSame(0, $form->query('//div[@data-existing-runs-for="'.$free->getKey().'"]')->length);
    }

    public function test_payslip_publishing_is_confirmed_once_and_then_reports_the_publication(): void
    {
        $this->actingAsStaff();
        $run = PayrollRun::factory()->create(['status' => PayrollRun::STATUS_FINALIZED]);
        $detail = PayrollDetail::factory()->create(['payroll_run_id' => $run->getKey()]);
        $generate = '//form[@action="'.route('payroll-runs.payslips.generate', $run).'"]';

        $before = $this->page(route('payroll-runs.payslips', $run));
        $detail->payslip()->create(['payslip_number' => 'PS-1', 'generated_at' => now(), 'published_at' => now(), 'publication_status' => 'PUBLISHED']);
        $after = $this->page(route('payroll-runs.payslips', $run));

        $this->assertStringContainsString('1 payslip(s) to publish', $before->query($generate.'[@data-confirm]')->item(0)->getAttribute('data-confirm-context'));
        $this->assertSame(0, $after->query($generate.'[@data-confirm]')->length);
        $this->assertStringContainsString('All 1 payslips published', $after->query('//main')->item(0)->textContent);
    }

    public function test_employment_form_ties_each_position_to_its_department(): void
    {
        $this->actingAsStaff();
        $position = Position::factory()->create();

        $select = $this->page(route('employment-records.create'))->query('//select[@name="position_id"][@data-filter-by="department_id"]')->item(0);

        $this->assertSame($position->department_id, json_decode($select->getAttribute('data-groups'), true)[$position->getKey()]);
        $this->assertStringContainsString($position->department->department_name, $select->textContent);
    }
}
