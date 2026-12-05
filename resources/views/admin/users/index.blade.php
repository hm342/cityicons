@extends('layouts.admin')

@section('header_title', 'Team & Role Assignments')

@section('content')

  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title"><i class="fa-solid fa-user-shield" style="color:var(--primary); margin-right:8px;"></i> Editorial &amp; Admin Team</h2>
        <div class="form-text">Assign custom roles or lock specific team members to individual cities like Mumbai, Bhavnagar, or Surat.</div>
      </div>
      <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary btn-sm">
          <i class="fa-solid fa-key"></i> Manage Roles
        </a>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm">
          <i class="fa-solid fa-user-plus"></i> Add Team Member
        </a>
      </div>
    </div>

    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Member</th>
            <th>Email</th>
            <th>Assigned Role</th>
            <th>City-Wise Control</th>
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
              $allowedNames = $hasAll ? collect() : \App\Models\City::whereIn('id', $allowedIds)->pluck('name');
            @endphp
            <tr>
              <td>
                <strong>{{ $user->name }}</strong>
                @if($user->id === Auth::id())
                  <span class="badge badge-info" style="margin-left:6px;">You</span>
                @endif
              </td>
              <td>{{ $user->email }}</td>
              <td>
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
                @if($hasAll)
                  <span class="badge badge-success">All Cities</span>
                @elseif($allowedNames->isNotEmpty())
                  @foreach($allowedNames as $cName)
                    <span class="badge" style="background:var(--primary-light); color:var(--primary-dark); margin-right:4px;">{{ $cName }}</span>
                  @endforeach
                @else
                  <span class="badge badge-warning">No Cities</span>
                @endif
              </td>
              <td>{{ $user->created_at?->format('M d, Y') }}</td>
              <td style="text-align:right; white-space:nowrap;">
                <a href="{{ route('admin.users.edit', $user->id) }}" class="btn btn-secondary btn-sm">
                  <i class="fa-solid fa-pen-to-square"></i> Edit
                </a>
                @if($user->id !== Auth::id())
                  <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Delete this user account?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">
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
