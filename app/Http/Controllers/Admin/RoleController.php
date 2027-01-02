<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Role;
use App\Support\AdminPermissions;
use App\Support\SlugGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    use ScopesToAllowedCities;

    public function index()
    {
        $this->ensureAllCitiesAccess();
        Role::ensureDefaults();

        $roles = Role::with('cities')
            ->withCount('users')
            ->orderByDesc('is_super_admin')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();

        $permissionGroups = AdminPermissions::groups();

        return view('admin.roles.index', compact('roles', 'permissionGroups'));
    }

    public function create()
    {
        $this->ensureAllCitiesAccess();
        $permissionGroups = AdminPermissions::groups();
        $cities = City::orderBy('sort_order')->orderBy('name')->get();

        return view('admin.roles.create', compact('permissionGroups', 'cities'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAllCitiesAccess();
        $validPermissions = AdminPermissions::allKeys();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'all_cities' => ['required', 'in:0,1'],
            'city_ids' => ['nullable', 'array'],
            'city_ids.*' => ['integer', 'exists:cities,id'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in($validPermissions)],
        ]);

        $allCities = $validated['all_cities'] === '1';
        $cityIds = $allCities ? [] : array_map('intval', $validated['city_ids'] ?? []);

        if (!$allCities && empty($cityIds)) {
            return back()
                ->withErrors(['city_ids' => 'Select at least one city edition, or enable All Cities access.'])
                ->withInput();
        }

        $permissions = array_values(array_unique($validated['permissions'] ?? []));
        if (!$allCities) {
            $permissions = array_values(array_diff($permissions, ['cities.manage', 'navigation.manage', 'settings.manage', 'roles.manage', 'users.manage']));
        }
        $actor = Auth::user();
        if ($actor && !$actor->isSuperAdmin()) {
            foreach ($permissions as $perm) {
                if (!$actor->hasPermission($perm)) {
                    abort(403, 'You cannot grant permissions you do not hold.');
                }
            }
        }
        if (empty($permissions)) {
            return back()
                ->withErrors(['permissions' => 'Grant at least one permission so users with this role can access the admin panel.'])
                ->withInput();
        }

        $role = DB::transaction(function () use ($validated, $permissions, $allCities, $cityIds): Role {
            $created = Role::create([
                'name' => $validated['name'],
                'slug' => SlugGenerator::unique(Role::class, $validated['name']),
                'description' => $validated['description'] ?? null,
                'is_system' => false,
                'is_super_admin' => false,
                'permissions' => $permissions,
                'all_cities' => $allCities,
            ]);

            $created->cities()->sync($cityIds);

            return $created;
        });

        return redirect()->route('admin.roles.index')
            ->with('success', "Role \"{$role->name}\" created with custom permissions and city scope.");
    }

    public function edit(int $id)
    {
        $this->ensureAllCitiesAccess();
        $role = Role::with('cities')->findOrFail($id);
        if ($role->is_super_admin && !Auth::user()?->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can manage the Super Admin role.');
        }
        $permissionGroups = AdminPermissions::groups();
        $cities = City::orderBy('sort_order')->orderBy('name')->get();

        return view('admin.roles.edit', compact('role', 'permissionGroups', 'cities'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $this->ensureAllCitiesAccess();
        $role = Role::findOrFail($id);
        $validPermissions = AdminPermissions::allKeys();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'all_cities' => ['required', 'in:0,1'],
            'city_ids' => ['nullable', 'array'],
            'city_ids.*' => ['integer', 'exists:cities,id'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in($validPermissions)],
        ]);

        if ($role->is_super_admin) {
            if (!Auth::user()?->isSuperAdmin()) {
                abort(403, 'Only a Super Admin can modify the Super Admin role.');
            }
            DB::transaction(function () use ($role, $validated, $validPermissions): void {
                $role->update([
                    'name' => $validated['name'],
                    'description' => $validated['description'] ?? $role->description,
                    'permissions' => $validPermissions,
                    'all_cities' => true,
                ]);
                $role->cities()->detach();
            });

            return redirect()->route('admin.roles.index')
                ->with('success', 'Super Admin profile updated (full permissions & all cities preserved).');
        }

        $allCities = $validated['all_cities'] === '1';
        $cityIds = $allCities ? [] : array_map('intval', $validated['city_ids'] ?? []);

        if (!$allCities && empty($cityIds)) {
            return back()
                ->withErrors(['city_ids' => 'Select at least one city edition, or enable All Cities access.'])
                ->withInput();
        }

        $permissions = array_values(array_unique($validated['permissions'] ?? []));
        if (!$allCities) {
            $permissions = array_values(array_diff($permissions, ['cities.manage', 'navigation.manage', 'settings.manage', 'roles.manage', 'users.manage']));
        }
        $actor = Auth::user();
        if ($actor && !$actor->isSuperAdmin()) {
            if ((int) $actor->role_id === (int) $role->id) {
                abort(403, 'You cannot modify permissions of your own assigned role.');
            }
            foreach ($permissions as $perm) {
                if (!$actor->hasPermission($perm)) {
                    abort(403, 'You cannot grant permissions you do not hold.');
                }
            }
        }
        if (empty($permissions)) {
            return back()
                ->withErrors(['permissions' => 'Grant at least one permission so users with this role can access the admin panel.'])
                ->withInput();
        }

        DB::transaction(function () use ($role, $validated, $permissions, $allCities, $cityIds): void {
            $role->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'permissions' => $permissions,
                'all_cities' => $allCities,
            ]);

            $role->cities()->sync($cityIds);
        });

        return redirect()->route('admin.roles.index')
            ->with('success', "Role \"{$role->name}\" updated successfully.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->ensureAllCitiesAccess();
        $role = Role::withCount('users')->findOrFail($id);

        if ($role->is_system || $role->is_super_admin) {
            return back()->with('error', 'Built-in system roles cannot be deleted. You can edit non-super roles instead.');
        }

        if ($role->users_count > 0) {
            return back()->with('error', "Reassign {$role->users_count} user(s) away from \"{$role->name}\" before deleting it.");
        }

        $name = $role->name;
        DB::transaction(function () use ($role): void {
            $role->cities()->detach();
            $role->delete();
        });

        return redirect()->route('admin.roles.index')
            ->with('success', "Role \"{$name}\" deleted.");
    }
}
