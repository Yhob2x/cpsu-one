<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property Carbon|null $last_login_at
 * @property-read Pivot $pivot set only when loaded through a BelongsToMany relation
 */
#[Fillable(['name', 'email', 'hris_employee_id', 'password', 'status'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    public const STATUSES = ['active' => 'Active', 'inactive' => 'Inactive'];

    /** Mirrors the column default so new, unrefreshed models are active too. */
    protected $attributes = ['status' => 'active'];

    /** @var list<string>|null */
    private ?array $permissionSlugs = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /** @return HasOne<EmployeeProfile, $this> */
    public function employeeProfile(): HasOne
    {
        return $this->hasOne(EmployeeProfile::class);
    }

    /** @return BelongsToMany<Role, $this> */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withTimestamps();
    }

    /** @return BelongsToMany<UniversitySystem, $this> */
    public function favoriteSystems(): BelongsToMany
    {
        return $this->belongsToMany(UniversitySystem::class, 'user_favorites', 'user_id', 'system_id')
            ->withPivot('created_at');
    }

    /** @return BelongsToMany<UniversitySystem, $this> */
    public function recentSystems(): BelongsToMany
    {
        return $this->belongsToMany(UniversitySystem::class, 'user_recent_systems', 'user_id', 'system_id')
            ->withPivot(['last_accessed_at', 'access_count'])
            ->orderByPivot('last_accessed_at', 'desc');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isSuperAdmin(): bool
    {
        return in_array(Role::SUPER_ADMIN, $this->roleSlugs(), true);
    }

    /** @return list<string> */
    public function roleSlugs(): array
    {
        return array_values($this->roles->map(fn (Role $r) => $r->slug)->all());
    }

    /** @return list<string> */
    public function permissionSlugs(): array
    {
        return $this->permissionSlugs ??= array_values(Permission::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('roles.id', $this->roles()->select('roles.id')))
            ->get(['slug'])
            ->map(fn (Permission $p) => $p->slug)
            ->all());
    }

    public function hasPermission(string $slug): bool
    {
        return $this->isSuperAdmin() || in_array($slug, $this->permissionSlugs(), true);
    }
}
