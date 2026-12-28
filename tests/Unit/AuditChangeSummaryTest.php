<?php

namespace Tests\Unit;

use App\Services\AuditChangeSummary;
use PHPUnit\Framework\TestCase;

class AuditChangeSummaryTest extends TestCase
{
    /** @return array<string, mixed> */
    private function detail(array $overrides = []): array
    {
        return $overrides + [
            'payroll_detail_id' => 9, 'employee_id' => 1, 'employee_name_snapshot' => 'Ana Cruz', 'employee_number_snapshot' => 'EMP-1',
            'net_pay' => '45000.00', 'updated_at' => '2026-01-01 00:00:00',
            'deductions' => [['payroll_deduction_id' => 1, 'deduction_type_id' => 4, 'deduction_name_snapshot' => 'GSIS', 'amount' => '900.00']],
        ];
    }

    public function test_only_values_that_differ_are_listed_and_line_items_are_matched_by_component(): void
    {
        $after = $this->detail([
            'net_pay' => 44900, 'updated_at' => '2026-02-01 00:00:00',
            /* Recomputation replaces line rows, so the row id differs while the component does not. */
            'deductions' => [['payroll_deduction_id' => 77, 'deduction_type_id' => 4, 'deduction_name_snapshot' => 'GSIS', 'amount' => '1000.00']],
        ]);

        $summary = (new AuditChangeSummary)->summarize($this->detail(), $after);

        $this->assertSame('Ana Cruz · EMP-1', $summary['groups'][0]['title']);
        $this->assertSame([
            ['field' => 'Net pay', 'before' => '45,000.00', 'after' => '44,900.00'],
            ['field' => 'Deduction: GSIS', 'before' => '900.00', 'after' => '1,000.00'],
        ], $summary['groups'][0]['rows']);
    }

    public function test_an_amount_saved_with_a_different_cast_is_not_reported_as_a_change(): void
    {
        $summary = (new AuditChangeSummary)->summarize(['net_pay' => '45000.00'], ['net_pay' => 45000]);

        $this->assertSame([], $summary['groups']);
    }

    public function test_text_that_looks_numeric_is_compared_exactly(): void
    {
        $summary = (new AuditChangeSummary)->summarize(['contact_number' => '09171234567'], ['contact_number' => '9171234567']);

        $this->assertSame('09171234567', $summary['groups'][0]['rows'][0]['before']);
    }

    public function test_run_events_are_grouped_by_employee_and_count_the_unchanged(): void
    {
        $other = ['employee_id' => 2, 'employee_name_snapshot' => 'Ben Uy', 'employee_number_snapshot' => 'EMP-2', 'net_pay' => '10.00'];
        $before = ['net_pay' => 45010.0, 'details' => [$this->detail(), $other]];
        $after = ['net_pay' => 45010.0, 'reason' => 'Recomputed.', 'details' => [$this->detail(['net_pay' => '45100.00']), $other]];

        $summary = (new AuditChangeSummary)->summarize($before, $after);

        $this->assertSame(['Ana Cruz · EMP-1'], array_column($summary['groups'], 'title'));
        $this->assertSame(1, $summary['unchangedEmployees']);
        $this->assertSame(['Recomputed.'], $summary['reasons']);
    }

    public function test_internal_row_ids_of_line_items_are_not_reported_as_changes(): void
    {
        $line = fn (int $row): array => ['employerContributions' => [['employer_contribution_id' => $row, 'contribution_rate_id' => 3, 'contribution_type_snapshot' => 'PhilHealth', 'amount' => '250.00']]];

        $summary = (new AuditChangeSummary)->summarize($line(105), $line(256));

        $this->assertSame([], $summary['groups']);
    }

    public function test_the_operation_description_is_added_only_when_a_person_typed_it_or_nothing_else_is_stated(): void
    {
        $reasons = fn (array $after): array => (new AuditChangeSummary)->summarize([], $after)['reasons'];

        $this->assertSame(['Order 5.'], $reasons(['reason' => 'Order 5.', 'audit_context' => ['reason' => 'Updated.', 'reason_source' => 'operation']]));
        $this->assertSame(['Order 5.', 'Per memo.'], $reasons(['reason' => 'Order 5.', 'audit_context' => ['reason' => 'Per memo.', 'reason_source' => 'user']]));
        $this->assertSame(['Updated.'], $reasons(['audit_context' => ['reason' => 'Updated.', 'reason_source' => 'operation']]));
    }

    public function test_a_deleted_record_lists_what_it_held_without_inventing_new_values(): void
    {
        $summary = (new AuditChangeSummary)->summarize(
            ['department_name' => 'Treasury', 'description' => null],
            ['audit_context' => ['reason' => 'Removed.'], 'deleted' => true],
        );

        $this->assertSame([['field' => 'Department name', 'before' => 'Treasury', 'after' => null]], $summary['groups'][0]['rows']);
        $this->assertSame(['Removed.'], $summary['reasons']);
    }

    public function test_a_line_added_to_a_payroll_detail_is_one_row(): void
    {
        $after = $this->detail();
        $after['deductions'][] = ['payroll_deduction_id' => 2, 'deduction_type_id' => 7, 'deduction_name_snapshot' => 'Loan', 'amount' => 50, 'remarks' => 'Note'];

        $summary = (new AuditChangeSummary)->summarize($this->detail(), $after);

        $this->assertSame([['field' => 'Deduction: Loan', 'before' => null, 'after' => '50.00']], $summary['groups'][0]['rows']);
    }
}
