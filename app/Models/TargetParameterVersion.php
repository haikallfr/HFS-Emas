<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'target_parameter_header_id',
    'target_value',
    'target_band',
    'effective_from',
    'effective_to',
    'is_current',
    'change_reason',
    'approved_by',
])]
class TargetParameterVersion extends Model
{
    protected function casts(): array
    {
        return [
            'target_value' => 'decimal:4',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_current' => 'boolean',
        ];
    }

    public function header(): BelongsTo
    {
        return $this->belongsTo(TargetParameterHeader::class, 'target_parameter_header_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
