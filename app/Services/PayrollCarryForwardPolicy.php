<?php

namespace App\Services;

use App\Models\PayrollDeduction;
use App\Models\PayrollDetail;
use App\Models\PayrollEarning;
use Illuminate\Support\Collection;

class PayrollCarryForwardPolicy
{
    /**
     * Lines a new period may copy: recurring, active ones that were entered by hand, plus
     * statutory deductions, which are recalculated. Anything backed by an assignment is
     * rebuilt from the assignment instead. Copied values remain provisional until confirmed.
     *
     * @return array{earnings: Collection<int, PayrollEarning>, deductions: Collection<int, PayrollDeduction>}
     */
    public function rows(PayrollDetail $source): array
    {
        $source->loadMissing(['earnings.earningType', 'deductions.deductionType', 'employmentRecord.earningAssignments', 'employmentRecord.deductionAssignments']);
        $employment = $source->employmentRecord;

        return [
            'earnings' => $source->earnings->filter(fn (PayrollEarning $row): bool => $row->earningType?->status === 'ACTIVE'
                && $row->earningType->is_recurring && ! $row->from_assignment
                && $employment->earningAssignments->where('earning_type_id', $row->earning_type_id)->isEmpty()),
            'deductions' => $source->deductions->filter(function (PayrollDeduction $row) use ($employment): bool {
                $type = $row->deductionType;
                if ($type === null || $type->status !== 'ACTIVE' || $type->deduction_category === 'LBP') {
                    return false;
                }

                return $type->is_statutory || (! $row->from_assignment
                    && $employment->deductionAssignments->where('deduction_type_id', $row->deduction_type_id)->isEmpty());
            }),
        ];
    }
}
