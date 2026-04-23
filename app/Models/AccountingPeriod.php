<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'site_id',
    'name',
    'period_year',
    'period_month',
    'start_date',
    'end_date',
    'status',
    'closed_at',
    'locked_at',
])]
class AccountingPeriod extends Model
{
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'closed_at' => 'datetime',
            'locked_at' => 'datetime',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function dailyOperationHeaders(): HasMany
    {
        return $this->hasMany(DailyOperationHeader::class);
    }

    public function monthlyPayrollRuns(): HasMany
    {
        return $this->hasMany(MonthlyPayrollRun::class);
    }
}
