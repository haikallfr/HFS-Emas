<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'monthly_payroll_run_id',
    'position_header_id',
    'position_salary_version_id',
    'actual_headcount',
    'actual_basic_salary',
    'actual_allowance',
    'adjustment_amount',
    'labor_class',
])]
class MonthlyPayrollLine extends Model
{
    protected function casts(): array
    {
        return [
            'actual_basic_salary' => 'decimal:2',
            'actual_allowance' => 'decimal:2',
            'adjustment_amount' => 'decimal:2',
        ];
    }

    public function payrollRun(): BelongsTo
    {
        return $this->belongsTo(MonthlyPayrollRun::class, 'monthly_payroll_run_id');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(PositionHeader::class, 'position_header_id');
    }

    public function salaryVersion(): BelongsTo
    {
        return $this->belongsTo(PositionSalaryVersion::class, 'position_salary_version_id');
    }
}
