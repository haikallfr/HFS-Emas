<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'daily_operation_header_id',
    'production_grams',
    'gold_price_reference_version_id',
    'gold_price_override',
    'pricing_source',
    'production_loss_grams',
    'note',
])]
class DailyProductionEntry extends Model
{
    protected function casts(): array
    {
        return [
            'production_grams' => 'decimal:4',
            'gold_price_override' => 'decimal:2',
            'production_loss_grams' => 'decimal:4',
        ];
    }

    public function header(): BelongsTo
    {
        return $this->belongsTo(DailyOperationHeader::class, 'daily_operation_header_id');
    }

    public function goldPriceReferenceVersion(): BelongsTo
    {
        return $this->belongsTo(ReferencePriceVersion::class, 'gold_price_reference_version_id');
    }
}
