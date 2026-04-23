<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'equipment_header_id',
    'fuel_liters_per_hour',
    'standard_hours_per_day',
    'maintenance_standard_amount',
    'maintenance_standard_basis',
    'sparepart_standard_amount',
    'sparepart_standard_basis',
    'effective_from',
    'effective_to',
    'is_current',
    'change_reason',
    'approved_by',
])]
class EquipmentProfileVersion extends Model
{
    protected function casts(): array
    {
        return [
            'fuel_liters_per_hour' => 'decimal:2',
            'standard_hours_per_day' => 'decimal:2',
            'maintenance_standard_amount' => 'decimal:2',
            'sparepart_standard_amount' => 'decimal:2',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_current' => 'boolean',
        ];
    }

    public function header(): BelongsTo
    {
        return $this->belongsTo(EquipmentHeader::class, 'equipment_header_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
