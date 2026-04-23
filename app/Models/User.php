<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'site_id', 'device_fingerprint', 'equipment_model'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function hmReports(): HasMany
    {
        return $this->hasMany(HmReport::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isOperator(): bool
    {
        return $this->role === 'operator';
    }

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isExecutive(): bool
    {
        return $this->hasAnyRole(['super_admin', 'owner', 'director', 'finance']);
    }

    public function canManageFoundation(): bool
    {
        return $this->hasAnyRole(['super_admin', 'finance']);
    }

    public function canInputOperations(): bool
    {
        return $this->hasAnyRole(['super_admin', 'site_admin', 'supervisor']);
    }

    public function canManageClosing(): bool
    {
        return $this->hasAnyRole(['super_admin', 'finance']);
    }

    public function canApproveStep(string $role): bool
    {
        return $this->isSuperAdmin() || $this->hasRole($role);
    }

    public function landingRoute(): string
    {
        return match ($this->role) {
            'operator' => 'operator.reports.create',
            'site_admin', 'supervisor' => 'admin.operations.index',
            'finance' => 'admin.closing.index',
            'owner', 'director', 'super_admin' => 'admin.dashboard',
            default => 'dashboard',
        };
    }
}
