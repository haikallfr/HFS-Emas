<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'site_id',
    'accounting_period_id',
    'status',
    'total_direct_labor',
    'total_overhead_labor',
    'total_payroll',
    'prepared_by',
    'approved_by',
    'note',
])]
class MonthlyPayrollRun extends Model
{
    protected function casts(): array
    {
        return [
            'total_direct_labor' => 'decimal:2',
            'total_overhead_labor' => 'decimal:2',
            'total_payroll' => 'decimal:2',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(AccountingPeriod::class, 'accounting_period_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(MonthlyPayrollLine::class);
    }
}
