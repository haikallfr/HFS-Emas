<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'daily_operation_header_id',
    'equipment_header_id',
    'fuel_price_reference_version_id',
    'liters_actual',
    'liters_default',
    'final_liters_used',
    'price_override',
    'final_price_used',
    'source_type',
    'override_reason',
    'note',
])]
class DailyFuelEntry extends Model
{
    protected function casts(): array
    {
        return [
            'liters_actual' => 'decimal:2',
            'liters_default' => 'decimal:2',
            'final_liters_used' => 'decimal:2',
            'price_override' => 'decimal:2',
            'final_price_used' => 'decimal:2',
        ];
    }

    public function header(): BelongsTo
    {
        return $this->belongsTo(DailyOperationHeader::class, 'daily_operation_header_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(EquipmentHeader::class, 'equipment_header_id');
    }

    public function fuelPriceReferenceVersion(): BelongsTo
    {
        return $this->belongsTo(ReferencePriceVersion::class, 'fuel_price_reference_version_id');
    }
}
