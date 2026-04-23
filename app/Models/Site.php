<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['company_id', 'code', 'name', 'location', 'timezone', 'is_active'])]
class Site extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function accountingPeriods(): HasMany
    {
        return $this->hasMany(AccountingPeriod::class);
    }

    public function equipments(): HasMany
    {
        return $this->hasMany(EquipmentHeader::class);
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
