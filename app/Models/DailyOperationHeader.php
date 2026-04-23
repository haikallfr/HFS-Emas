<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'site_id',
    'accounting_period_id',
    'operation_date',
    'status',
    'prepared_by',
    'reviewed_by',
    'approved_by',
    'notes',
])]
class DailyOperationHeader extends Model
{
    protected function casts(): array
    {
        return [
            'operation_date' => 'date',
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

    public function productionEntry(): HasOne
    {
        return $this->hasOne(DailyProductionEntry::class);
    }

    public function equipmentUsages(): HasMany
    {
        return $this->hasMany(DailyEquipmentUsageEntry::class);
    }

    public function fuelEntries(): HasMany
    {
        return $this->hasMany(DailyFuelEntry::class);
    }

    public function expenseEntries(): HasMany
    {
        return $this->hasMany(DailyExpenseEntry::class);
    }

    public function maintenanceEvents(): HasMany
    {
        return $this->hasMany(MaintenanceEvent::class);
    }

    public function sparepartEvents(): HasMany
    {
        return $this->hasMany(SparepartEvent::class);
    }
}
