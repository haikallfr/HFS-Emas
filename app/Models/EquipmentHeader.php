<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['site_id', 'code', 'name', 'equipment_type', 'category', 'capacity', 'ownership_status', 'is_active'])]
class EquipmentHeader extends Model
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

    public function profileVersions(): HasMany
    {
        return $this->hasMany(EquipmentProfileVersion::class);
    }

    public function currentProfileVersion(): HasOne
    {
        return $this->hasOne(EquipmentProfileVersion::class)->where('is_current', true)->latestOfMany('effective_from');
    }
}
