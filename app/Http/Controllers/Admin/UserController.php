<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Role;
use App\Models\User;
use App\Services\AdminAuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    use ScopesToAllowedCities;

    public const ROLES = [
        'super_admin' => 'Super Admin (Full Control)',
        'editor' => 'Editor (Content & Publishing)',
        'contributor' => 'Contributor (Drafts Only)',
    ];

    public function index()
    {
        $this->ensureAllCitiesAccess();
        Role::ensureDefaults();

        $users = User::with(['assignedRole.cities', 'cities'])
            ->orderByRaw("CASE role WHEN 'super_admin' THEN 1 WHEN 'editor' THEN 2 WHEN 'contributor' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->paginate(20);

        $roles = Role::with('cities')->orderByDesc('is_super_admin')->orderBy('name')->get();
        $cityNamesById = City::pluck('name', 'id');

        return view('admin.users.index', compact('users', 'roles', 'cityNamesById'));
    }

    public function create()
    {
        $this->ensureAllCitiesAccess();
        Role::ensureDefaults();

        $rolesList = Role::with('cities')
            ->when(!Auth::user()?->isSuperAdmin(), fn ($q) => $q->where('is_super_admin', false))
            ->orderByDesc('is_super_admin')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();
        $cities = City::orderBy('sort_order')->orderBy('name')->get();

        return view('admin.users.create', compact('rolesList', 'cities'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAllCitiesAccess();
        Role::ensureDefaults();

        $request->merge(['email' => strtolower(trim((string) $request->input('email', '')))]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role_id' => ['nullable', 'exists:roles,id'],
            'role' => ['nullable', 'string', 'exists:roles,slug'],
            'city_scope' => ['nullable', Rule::in(['inherit', 'all', 'selected'])],
            'city_ids' => ['nullable', 'array'],
            'city_ids.*' => ['integer', 'exists:cities,id'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers(), 'confirmed'],
        ]);

        $role = $this->resolveSelectedRole($validated);
        if (!$role) {
            return back()->withErrors(['role_id' => 'Please choose a valid role.'])->withInput();
        }
        $actor = Auth::user();
        if ($role->is_super_admin && !$actor?->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can assign the Super Admin role.');
        }
        if ($actor && !$actor->isSuperAdmin()) {
            foreach ((array) ($role->permissions ?? []) as $perm) {
                if (!$actor->hasPermission($perm)) {
                    abort(403, 'You cannot assign a role containing permissions you do not hold.');
                }
            }
        }

        $cityScope = $validated['city_scope'] ?? 'inherit';
        $cityIds = $cityScope === 'selected' ? array_map('intval', $validated['city_ids'] ?? []) : [];
        if ($cityScope === 'selected' && empty($cityIds)) {
            return back()->withErrors(['city_ids' => 'Choose at least one city for custom city scope.'])->withInput();
        }

        $user = DB::transaction(function () use ($validated, $role, $cityScope, $cityIds): User {
            $created = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $role->slug,
                'role_id' => $role->id,
                'city_scope' => $role->is_super_admin ? 'inherit' : $cityScope,
                'password' => Hash::make($validated['password']),
            ]);

            $created->cities()->sync($role->is_super_admin ? [] : $cityIds);

            return $created;
        });

        AdminAuditLogger::record('user.created', 'user', $user->id, null, [
            'email' => $user->email,
            'role_slug' => $role->slug,
            'city_scope' => $user->city_scope,
        ]);

        return redirect()->route('admin.users.index')->with('success', 'Team user created successfully.');
    }

    public function edit(int $id)
    {
        $this->ensureAllCitiesAccess();
        Role::ensureDefaults();

        $user = User::with(['assignedRole.cities', 'cities'])->findOrFail($id);
        if ($user->isSuperAdmin() && !Auth::user()?->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can manage Super Admin accounts.');
        }

        $rolesList = Role::with('cities')
            ->when(!Auth::user()?->isSuperAdmin(), fn ($q) => $q->where('is_super_admin', false))
            ->orderByDesc('is_super_admin')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();
        $cities = City::orderBy('sort_order')->orderBy('name')->get();

        return view('admin.users.edit', compact('user', 'rolesList', 'cities'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $this->ensureAllCitiesAccess();
        Role::ensureDefaults();

        $user = User::findOrFail($id);
        if ($user->isSuperAdmin() && !Auth::user()?->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can update Super Admin accounts.');
        }

        $request->merge(['email' => strtolower(trim((string) $request->input('email', '')))]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role_id' => ['nullable', 'exists:roles,id'],
            'role' => ['nullable', 'string', 'exists:roles,slug'],
            'city_scope' => ['nullable', Rule::in(['inherit', 'all', 'selected'])],
            'city_ids' => ['nullable', 'array'],
            'city_ids.*' => ['integer', 'exists:cities,id'],
            'password' => ['nullable', 'string', Password::min(8)->letters()->numbers(), 'confirmed'],
        ]);

        $role = $this->resolveSelectedRole($validated);
        if (!$role) {
            return back()->withErrors(['role_id' => 'Please choose a valid role.'])->withInput();
        }
        $actor = Auth::user();
        if ($role->is_super_admin && !$actor?->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can assign the Super Admin role.');
        }

        if ($actor && !$actor->isSuperAdmin()) {
            if ($user->id === $actor->id && ((int) $user->role_id !== (int) $role->id || ($validated['city_scope'] ?? 'inherit') !== ($user->city_scope ?? 'inherit'))) {
                abort(403, 'You cannot modify your own role or city scope.');
            }
            foreach ((array) ($role->permissions ?? []) as $perm) {
                if (!$actor->hasPermission($perm)) {
                    abort(403, 'You cannot assign a role containing permissions you do not hold.');
                }
            }
        }

        if ($user->id === Auth::id() && !$role->is_super_admin && $role->slug !== 'super_admin' && $user->isSuperAdmin()) {
            return back()->with('error', 'You cannot demote your own Super Admin role while logged in.');
        }

        $cityScope = $validated['city_scope'] ?? 'inherit';
        $cityIds = $cityScope === 'selected' ? array_values(array_unique(array_map('intval', $validated['city_ids'] ?? []))) : [];
        if ($cityScope === 'selected' && empty($cityIds)) {
            return back()->withErrors(['city_ids' => 'Choose at least one city for custom city scope.'])->withInput();
        }

        $oldCityIds = $user->cities()->pluck('cities.id')->map(fn ($id): int => (int) $id)->sort()->values()->all();
        $newCityIds = collect($role->is_super_admin ? [] : $cityIds)->sort()->values()->all();

        $privilegeOrPasswordChanged = !empty($validated['password'])
            || (int) $user->role_id !== (int) $role->id
            || ($user->city_scope ?? 'inherit') !== ($role->is_super_admin ? 'inherit' : $cityScope)
            || $oldCityIds !== $newCityIds;

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $role->slug,
            'role_id' => $role->id,
            'city_scope' => $role->is_super_admin ? 'inherit' : $cityScope,
        ];

        if (!empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }
        if ($privilegeOrPasswordChanged && $user->id !== Auth::id()) {
            $payload['remember_token'] = Str::random(60);
        }

        DB::transaction(function () use ($user, $payload, $role, $cityIds, $privilegeOrPasswordChanged): void {
            $user->update($payload);
            $user->cities()->sync($role->is_super_admin ? [] : $cityIds);

            if ($privilegeOrPasswordChanged && Schema::hasTable('sessions')) {
                $sessQuery = DB::table('sessions')->where('user_id', $user->id);
                if ($user->id === Auth::id()) {
                    $sessQuery->where('id', '!=', session()->getId());
                }
                $sessQuery->delete();
            }
        });

        AdminAuditLogger::record('user.updated', 'user', $user->id, null, [
            'email' => $user->email,
            'role_slug' => $role->slug,
            'privilege_or_password_changed' => $privilegeOrPasswordChanged,
        ]);

        return redirect()->route('admin.users.index')->with('success', 'Team user updated.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->ensureAllCitiesAccess();
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot delete your own active account.');
        }

        if ($user->isSuperAdmin() && !Auth::user()?->isSuperAdmin()) {
            abort(403, 'Only a Super Admin can delete a Super Admin account.');
        }

        $superAdminsCount = User::where('role', 'super_admin')
            ->orWhereHas('assignedRole', fn ($q) => $q->where('is_super_admin', true))
            ->count();

        if ($user->isSuperAdmin() && $superAdminsCount <= 1) {
            return back()->with('error', 'Cannot delete the last remaining Super Admin account.');
        }

        AdminAuditLogger::record('user.deleted', 'user', $user->id, null, [
            'email' => $user->email,
            'role' => $user->role,
        ]);

        $user->cities()->detach();
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'Team user removed.');
    }

    /**
     * Resolve selected Role via role_id or legacy role slug.
     *
     * @param array<string, mixed> $validated
     */
    private function resolveSelectedRole(array $validated): ?Role
    {
        if (!empty($validated['role_id'])) {
            return Role::find($validated['role_id']);
        }

        if (!empty($validated['role'])) {
            return Role::where('slug', $validated['role'])->first();
        }

        return null;
    }
}
