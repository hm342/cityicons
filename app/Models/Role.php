<?php

namespace App\Models;

use App\Services\AdminAuditLogger;
use App\Support\AdminPermissions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class Role extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::created(function (Role $role): void {
            if (Auth::check() && Auth::user()?->canAccessAdmin()) {
                AdminAuditLogger::record('role.created', 'role', $role->id, null, [
                    'slug' => $role->slug,
                    'all_cities' => (bool) $role->all_cities,
                    'permissions_count' => count((array) ($role->permissions ?? [])),
                ]);
            }
        });

        static::updated(function (Role $role): void {
            if (Auth::check() && Auth::user()?->canAccessAdmin()) {
                AdminAuditLogger::record('role.updated', 'role', $role->id, null, [
                    'slug' => $role->slug,
                    'all_cities' => (bool) $role->all_cities,
                    'permissions_count' => count((array) ($role->permissions ?? [])),
                ]);
            }
        });

        static::deleted(function (Role $role): void {
            if (Auth::check() && Auth::user()?->canAccessAdmin()) {
                AdminAuditLogger::record('role.deleted', 'role', $role->id, null, [
                    'slug' => $role->slug,
                ]);
            }
        });
    }

    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_system',
        'is_super_admin',
        'permissions',
        'all_cities',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_super_admin' => 'boolean',
            'permissions' => 'array',
            'all_cities' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id');
    }

    public function cities(): BelongsToMany
    {
        return $this->belongsToMany(City::class, 'city_role')->withTimestamps();
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->is_super_admin || $this->slug === 'super_admin') {
            return true;
        }

        return in_array($permission, $this->permissions ?? [], true);
    }

    /**
     * Ensure baseline system roles exist in fresh test or seeded databases.
     */
    public static function ensureDefaults(): void
    {
        if (!Schema::hasTable('roles') || self::count() > 0) {
            return;
        }

        $defaults = [
            [
                'slug' => 'super_admin',
                'name' => 'Super Admin',
                'description' => 'Unrestricted full control across all modules, settings, roles, and city editions.',
                'is_system' => true,
                'is_super_admin' => true,
                'permissions' => AdminPermissions::allKeys(),
                'all_cities' => true,
            ],
            [
                'slug' => 'editor',
                'name' => 'Editor',
                'description' => 'Manage stories, profiles, nominations, categories, tags, partners, and magazine issues.',
                'is_system' => true,
                'is_super_admin' => false,
                'permissions' => AdminPermissions::editorDefaults(),
                'all_cities' => true,
            ],
            [
                'slug' => 'contributor',
                'name' => 'Contributor',
                'description' => 'Draft stories and prepare profile submissions without publishing or system controls.',
                'is_system' => true,
                'is_super_admin' => false,
                'permissions' => AdminPermissions::contributorDefaults(),
                'all_cities' => true,
            ],
        ];

        foreach ($defaults as $item) {
            self::firstOrCreate(
                ['slug' => $item['slug']],
                $item
            );
        }
    }
}
