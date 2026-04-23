<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'reference_price_header_id',
    'price',
    'effective_from',
    'effective_to',
    'is_current',
    'change_reason',
    'approved_by',
])]
class ReferencePriceVersion extends Model
{
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_current' => 'boolean',
        ];
    }

    public function header(): BelongsTo
    {
        return $this->belongsTo(ReferencePriceHeader::class, 'reference_price_header_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
