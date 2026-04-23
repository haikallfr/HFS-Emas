<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'bonus_scheme_header_id',
    'default_percentage',
    'minimum_target',
    'distribution',
    'effective_from',
    'effective_to',
    'is_current',
    'change_reason',
    'approved_by',
])]
class BonusSchemeVersion extends Model
{
    protected function casts(): array
    {
        return [
            'default_percentage' => 'decimal:2',
            'minimum_target' => 'decimal:4',
            'distribution' => 'array',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_current' => 'boolean',
        ];
    }

    public function header(): BelongsTo
    {
        return $this->belongsTo(BonusSchemeHeader::class, 'bonus_scheme_header_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
