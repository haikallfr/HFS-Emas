<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'position_header_id',
    'default_headcount',
    'basic_salary',
    'allowance',
    'effective_from',
    'effective_to',
    'is_current',
    'change_reason',
    'approved_by',
])]
class PositionSalaryVersion extends Model
{
    protected function casts(): array
    {
        return [
            'basic_salary' => 'decimal:2',
            'allowance' => 'decimal:2',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_current' => 'boolean',
        ];
    }

    public function header(): BelongsTo
    {
        return $this->belongsTo(PositionHeader::class, 'position_header_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
