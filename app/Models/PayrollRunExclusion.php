<?php

namespace App\Models;

use Database\Factories\PayrollRunExclusionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An appointment deliberately left out of a regular payroll run, with the reason.
 * Computation skips it and submission treats it as accounted for.
 */
#[Fillable(['payroll_run_id', 'employment_id', 'reason', 'excluded_by'])]
class PayrollRunExclusion extends Model
{
    /** @use HasFactory<PayrollRunExclusionFactory> */
    use HasFactory;

    protected $primaryKey = 'payroll_run_exclusion_id';

    public function payrollRun(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class, 'payroll_run_id', 'payroll_run_id');
    }

    public function employmentRecord(): BelongsTo
    {
        return $this->belongsTo(EmploymentRecord::class, 'employment_id', 'employment_id');
    }

    public function excludedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'excluded_by', 'user_id');
    }
}
