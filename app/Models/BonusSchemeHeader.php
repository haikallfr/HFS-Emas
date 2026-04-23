<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['code', 'name', 'basis_type', 'is_active'])]
class BonusSchemeHeader extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(BonusSchemeVersion::class);
    }

    public function currentVersion(): HasOne
    {
        return $this->hasOne(BonusSchemeVersion::class)->where('is_current', true)->latestOfMany('effective_from');
    }
}
