<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'site_id',
    'accounting_period_id',
    'bonus_scheme_header_id',
    'bonus_scheme_version_id',
    'basis_value',
    'calculated_bonus',
    'adjusted_bonus',
    'approved_bonus',
    'note',
])]
class MonthlyBonusEntry extends Model
{
    protected function casts(): array
    {
        return [
            'basis_value' => 'decimal:4',
            'calculated_bonus' => 'decimal:2',
            'adjusted_bonus' => 'decimal:2',
            'approved_bonus' => 'decimal:2',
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

    public function bonusScheme(): BelongsTo
    {
        return $this->belongsTo(BonusSchemeHeader::class, 'bonus_scheme_header_id');
    }

    public function bonusSchemeVersion(): BelongsTo
    {
        return $this->belongsTo(BonusSchemeVersion::class, 'bonus_scheme_version_id');
    }
}
