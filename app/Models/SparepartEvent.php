<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'daily_operation_header_id',
    'equipment_header_id',
    'part_name',
    'quantity',
    'amount_actual',
    'vendor_label',
    'note',
])]
class SparepartEvent extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'amount_actual' => 'decimal:2',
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
}
