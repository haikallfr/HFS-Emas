<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'site_id',
    'accounting_period_id',
    'facility_name',
    'interest_amount',
    'installment_amount',
    'note',
])]
class MonthlyInterestEntry extends Model
{
    protected function casts(): array
    {
        return [
            'interest_amount' => 'decimal:2',
            'installment_amount' => 'decimal:2',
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
