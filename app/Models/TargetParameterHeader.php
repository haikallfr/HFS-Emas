<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['site_id', 'code', 'name', 'metric_key', 'is_active'])]
class TargetParameterHeader extends Model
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
        return $this->hasMany(TargetParameterVersion::class);
    }

    public function currentVersion(): HasOne
    {
        return $this->hasOne(TargetParameterVersion::class)->where('is_current', true)->latestOfMany('effective_from');
    }
}
