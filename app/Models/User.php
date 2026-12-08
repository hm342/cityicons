<?php

namespace App\Models;

use App\Support\AdminPermissions;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;

#[Fillable(['name', 'email', 'password', 'role', 'role_id', 'city_scope'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    private ?Role $cachedResolvedRole = null;

    private bool $roleLookupResolved = false;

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

    public function assignedRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function cities(): BelongsToMany
    {
        return $this->belongsToMany(City::class, 'city_user')->withTimestamps();
    }

    /**
     * Resolve the Role model attached via role_id or fallback role slug.
     */
    public function resolvedRole(): ?Role
    {
        if ($this->roleLookupResolved) {
            return $this->cachedResolvedRole;
        }

        $this->roleLookupResolved = true;

        if (!Schema::hasTable('roles')) {
            return null;
        }

        if ($this->role_id) {
            if ($this->relationLoaded('assignedRole') && $this->assignedRole) {
                return $this->cachedResolvedRole = $this->assignedRole->loadMissing('cities');
            }

            $byId = Role::with('cities')->find($this->role_id);
            if ($byId) {
                return $this->cachedResolvedRole = $byId;
            }
        }

        if ($this->role) {
            return $this->cachedResolvedRole = Role::with('cities')->where('slug', $this->role)->first();
        }

        return null;
    }

    public function roleDisplayName(): string
    {
        $resolved = $this->resolvedRole();
        if ($resolved) {
            return $resolved->name;
        }

        return match ($this->role) {
            'super_admin' => 'Super Admin',
            'editor' => 'Editor',
            'contributor' => 'Contributor',
            default => ucwords(str_replace(['_', '-'], ' ', (string) $this->role)),
        };
    }

    public function isSuperAdmin(): bool
    {
        if ($this->role === 'super_admin') {
            return true;
        }

        $resolved = $this->resolvedRole();

        return (bool) ($resolved?->is_super_admin);
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $resolved = $this->resolvedRole();
        if ($resolved) {
            return $resolved->hasPermission($permission);
        }

        // Legacy fallback when roles table is not yet queried/populated
        return match ($this->role) {
            'editor' => in_array($permission, AdminPermissions::editorDefaults(), true),
            'contributor' => in_array($permission, AdminPermissions::contributorDefaults(), true),
            default => false,
        };
    }

    /**
     * Check whether the user holds at least one of the specified permissions.
     *
     * @param array<int, string> $permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if user can access all city editions & national portal.
     */
    public function hasAllCitiesAccess(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($this->city_scope === 'all') {
            return true;
        }

        if ($this->city_scope === 'selected') {
            return false;
        }

        $resolved = $this->resolvedRole();

        return $resolved ? (bool) $resolved->all_cities : true;
    }

    /**
     * Return allowed city IDs for scoped users, or null if user has All-Cities access.
     *
     * @return array<int, int>|null
     */
    public function allowedCityIds(): ?array
    {
        if ($this->hasAllCitiesAccess()) {
            return null;
        }

        if ($this->city_scope === 'selected') {
            $collection = $this->relationLoaded('cities') ? $this->cities : $this->cities()->get(['cities.id']);
            return $collection->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
        }

        $resolved = $this->resolvedRole();
        if ($resolved) {
            return $resolved->cities->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
        }

        return [];
    }

    public function canAccessCity(?int $cityId): bool
    {
        if ($this->hasAllCitiesAccess()) {
            return true;
        }

        if ($cityId === null) {
            return false;
        }

        return in_array((int) $cityId, $this->allowedCityIds() ?? [], true);
    }

    public function isEditor(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->hasAnyPermission([
            'articles.publish',
            'articles.delete',
            'people.publish',
            'people.delete',
            'categories.manage',
            'tags.manage',
            'nominations.manage',
            'brands.manage',
            'magazine.manage',
            'subscribers.view',
        ]);
    }

    public function isContributor(): bool
    {
        return $this->canAccessAdmin();
    }

    public function canAccessAdmin(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $resolved = $this->resolvedRole();
        if ($resolved) {
            return !empty($resolved->permissions);
        }

        return in_array($this->role, ['super_admin', 'editor', 'contributor'], true);
    }
}
