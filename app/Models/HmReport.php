<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'equipment_model',
    'hm_input',
    'photo_path',
    'photo_hash',
    'device_fingerprint',
    'time_opened',
    'time_submitted',
    'shift_type',
    'fraud_score',
    'fraud_flags',
])]
class HmReport extends Model
{
    protected function casts(): array
    {
        return [
            'hm_input' => 'decimal:2',
            'time_opened' => 'datetime',
            'time_submitted' => 'datetime',
            'fraud_flags' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
