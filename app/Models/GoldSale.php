<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'site_id',
    'accounting_period_id',
    'sale_date',
    'quantity_grams',
    'price_per_gram',
    'total_amount',
    'buyer_name',
    'note',
])]
class GoldSale extends Model
{
    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'quantity_grams' => 'decimal:4',
            'price_per_gram' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(AccountingPeriod::class, 'accounting_period_id');
    }
}
