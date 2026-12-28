<?php

namespace Tests\Unit;

use App\Services\DisplayLabel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DisplayLabelTest extends TestCase
{
    /** @return array<string, array{?string, string}> */
    public static function codes(): array
    {
        return [
            'single word' => ['MONTHLY', 'Monthly'],
            'joined words' => ['APPOINTMENT_CREATED', 'Appointment created'],
            'agency acronym' => ['GSIS_LOAN', 'GSIS loan'],
            'brand spelling' => ['PAGIBIG_LOAN', 'Pag-IBIG loan'],
            'phrase of its own' => ['GRADE_STEP', 'Salary grade and step'],
            'typed by a person' => ['PhilHealth', 'PhilHealth'],
            'free text with spaces' => ['Union Dues', 'Union Dues'],
            'nothing stored' => [null, ''],
        ];
    }

    #[DataProvider('codes')]
    public function test_stored_codes_read_as_words_and_typed_text_is_left_alone(?string $stored, string $shown): void
    {
        $this->assertSame($shown, DisplayLabel::for($stored));
    }

    public function test_statuses_networks_and_record_references_have_one_wording(): void
    {
        $this->assertSame('Pending Approval', DisplayLabel::status('PENDING_APPROVAL'));
        $this->assertSame('Simulated (local only)', DisplayLabel::network('simulated:LGU-Simulated-Network'));
        $this->assertSame('Hyperledger Besu', DisplayLabel::network('besu:1337'));
        $this->assertSame('unknown-network', DisplayLabel::network('unknown-network'));
        $this->assertSame('Payroll run #4', DisplayLabel::record('payroll_runs', 4));
        $this->assertSame('Not applicable', DisplayLabel::record(null, null));
    }
}
