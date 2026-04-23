<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['code', 'name', 'job_type', 'labor_class', 'is_active'])]
class PositionHeader extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function salaryVersions(): HasMany
    {
        return $this->hasMany(PositionSalaryVersion::class);
    }

    public function currentSalaryVersion(): HasOne
    {
        return $this->hasOne(PositionSalaryVersion::class)->where('is_current', true)->latestOfMany('effective_from');
    }
}
