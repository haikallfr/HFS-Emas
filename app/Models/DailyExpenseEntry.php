<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'daily_operation_header_id',
    'cost_category_id',
    'vendor_label',
    'amount',
    'source_type',
    'override_reason',
    'description',
    'note',
])]
class DailyExpenseEntry extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function header(): BelongsTo
    {
        return $this->belongsTo(DailyOperationHeader::class, 'daily_operation_header_id');
    }

    public function costCategory(): BelongsTo
    {
        return $this->belongsTo(CostCategory::class);
    }
}
