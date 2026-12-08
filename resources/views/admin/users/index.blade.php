@extends('layouts.admin')

@section('header_title', 'Team & Role Assignments')

@section('content')

  <div class="card">
    <div class="card-header" style="flex-wrap:wrap; gap:12px;">
      <div>
        <h2 class="card-title"><i class="fa-solid fa-user-shield" style="color:var(--primary); margin-right:8px;"></i> Team Members</h2>
        <div class="form-text">Manage admin accounts, role assignments, and city-edition scopes.</div>
      </div>
      <div style="display:flex; gap:10px; flex-wrap:nowrap; flex-shrink:0;">
        <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary btn-sm" style="white-space:nowrap;">
          <i class="fa-solid fa-key"></i> Manage Roles
        </a>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm" style="white-space:nowrap;">
          <i class="fa-solid fa-user-plus"></i> Add Team Member
        </a>
      </div>
    </div>

    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Member</th>
            <th>Role</th>
            <th>City Scope</th>
            <th>Joined</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @foreach($users as $user)
            @php
              $roleName = $user->roleDisplayName();
              $hasAll = $user->hasAllCitiesAccess();
              $allowedIds = $hasAll ? [] : ($user->allowedCityIds() ?? []);
              $allowedNames = $hasAll
                ? collect()
                : collect($allowedIds)->map(fn ($id) => $cityNamesById[$id] ?? null)->filter()->values();
              $isOverride = !$user->isSuperAdmin() && in_array($user->city_scope ?? 'inherit', ['all', 'selected'], true);
            @endphp
            <tr>
              <td>
                <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                  <strong style="color:var(--text-dark);">{{ $user->name }}</strong>
                  @if($user->id === Auth::id())
                    <span class="badge badge-info">You</span>
                  @endif
                </div>
                <div style="font-size:12px; color:var(--text-muted);">{{ $user->email }}</div>
              </td>
              <td style="white-space:nowrap;">
                @if($user->isSuperAdmin())
                  <span class="badge badge-danger">{{ $roleName }}</span>
                @elseif($user->assignedRole && !$user->assignedRole->is_system)
                  <span class="badge badge-info">{{ $roleName }}</span>
                @elseif($user->role === 'editor')
                  <span class="badge badge-dark">{{ $roleName }}</span>
                @else
                  <span class="badge badge-warning">{{ $roleName }}</span>
                @endif
              </td>
              <td>
                <div style="display:flex; align-items:center; gap:4px; flex-wrap:wrap;">
                  @if($hasAll)
                    <span class="badge badge-success" style="white-space:nowrap;">All Cities</span>
                  @elseif($allowedNames->isNotEmpty())
                    @foreach($allowedNames as $cName)
                      <span class="badge" style="background:var(--primary-light); color:var(--primary-dark); white-space:nowrap;">{{ $cName }}</span>
                    @endforeach
                  @else
                    <span class="badge badge-warning">No Cities</span>
                  @endif
                  @if(!$user->isSuperAdmin())
                    <span style="font-size:10px; color:var(--text-muted); white-space:nowrap;">
                      {{ $isOverride ? 'Override' : 'Inherited' }}
                    </span>
                  @endif
                </div>
              </td>
              <td style="white-space:nowrap;">{{ $user->created_at?->format('M d, Y') }}</td>
              <td style="text-align:right; white-space:nowrap;">
                <a href="{{ route('admin.users.edit', $user->id) }}" class="btn btn-secondary btn-sm">
                  <i class="fa-solid fa-pen-to-square"></i> Edit
                </a>
                @if($user->id !== Auth::id())
                  <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" style="display:inline;" data-confirm="Delete this user account?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm" aria-label="Delete {{ $user->name }}">
                      <i class="fa-solid fa-trash"></i>
                    </button>
                  </form>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div style="margin-top:20px;">
      {{ $users->links() }}
    </div>
  </div>

@endsection
