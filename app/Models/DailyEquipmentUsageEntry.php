<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'daily_operation_header_id',
    'equipment_header_id',
    'equipment_profile_version_id',
    'working_hours',
    'downtime_hours',
    'note',
])]
class DailyEquipmentUsageEntry extends Model
{
    protected function casts(): array
    {
        return [
            'working_hours' => 'decimal:2',
            'downtime_hours' => 'decimal:2',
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

    public function profileVersion(): BelongsTo
    {
        return $this->belongsTo(EquipmentProfileVersion::class, 'equipment_profile_version_id');
    }
}
