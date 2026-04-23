<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['site_id', 'code', 'name', 'price_type', 'unit', 'notes', 'is_active'])]
class ReferencePriceHeader extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ReferencePriceVersion::class);
    }

    public function currentVersion(): HasOne
    {
        return $this->hasOne(ReferencePriceVersion::class)->where('is_current', true)->latestOfMany('effective_from');
    }
}
