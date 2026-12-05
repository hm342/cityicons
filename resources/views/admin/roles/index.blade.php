@extends('layouts.admin')

@section('header_title', 'Roles & Permission Control')

@section('content')

  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title"><i class="fa-solid fa-key" style="color:var(--primary); margin-right:8px;"></i> Custom Roles &amp; City Permissions</h2>
        <div class="form-text">Define exact admin modules each role controls and lock roles to specific cities (e.g. Mumbai Only) or All Cities.</div>
      </div>
      <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary btn-sm">
          <i class="fa-solid fa-user-shield"></i> Assign Roles to Users
        </a>
        <a href="{{ route('admin.roles.create') }}" class="btn btn-primary btn-sm">
          <i class="fa-solid fa-plus"></i> Create Custom Role
        </a>
      </div>
    </div>

    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Role Name</th>
            <th>City-Wise Control</th>
            <th>Module Permissions</th>
            <th>Team Members</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @foreach($roles as $role)
            <tr>
              <td>
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                  <strong style="font-size:14px; color:var(--text-dark);">{{ $role->name }}</strong>
                  @if($role->is_super_admin)
                    <span class="badge badge-danger">Super Admin</span>
                  @elseif($role->is_system)
                    <span class="badge badge-dark">System</span>
                  @else
                    <span class="badge badge-info">Custom</span>
                  @endif
                </div>
                @if($role->description)
                  <div class="form-text" style="margin-top:4px;">{{ $role->description }}</div>
                @endif
              </td>
              <td>
                @if($role->is_super_admin || $role->all_cities)
                  <span class="badge badge-success">
                    <i class="fa-solid fa-globe" style="margin-right:3px;"></i> All Cities &amp; National
                  </span>
                @elseif($role->cities->isNotEmpty())
                  <div style="display:flex; flex-wrap:wrap; gap:4px;">
                    @foreach($role->cities as $c)
                      <span class="badge" style="background:var(--primary-light); color:var(--primary-dark);">
                        <i class="fa-solid fa-location-dot" style="font-size:9px; margin-right:3px;"></i> {{ $c->name }}
                      </span>
                    @endforeach
                  </div>
                @else
                  <span class="badge badge-warning">No Cities Assigned</span>
                @endif
              </td>
              <td>
                @if($role->is_super_admin)
                  <span style="font-size:12px; font-weight:700; color:#15803d;">Full Control (All Modules)</span>
                @else
                  <span class="badge" style="background:#f1f2f6; color:#333;">
                    {{ count($role->permissions ?? []) }} / {{ count(\App\Support\AdminPermissions::allKeys()) }} Permissions
                  </span>
                @endif
              </td>
              <td>
                <strong>{{ $role->users_count }}</strong>
                <span style="font-size:12px; color:var(--text-muted);">user(s)</span>
              </td>
              <td style="text-align:right; white-space:nowrap;">
                <a href="{{ route('admin.roles.edit', $role->id) }}" class="btn btn-secondary btn-sm">
                  <i class="fa-solid fa-sliders"></i> Configure
                </a>
                @if(!$role->is_system && !$role->is_super_admin)
                  <form action="{{ route('admin.roles.destroy', $role->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Delete custom role {{ $role->name }}?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm" title="Delete role">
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
  </div>

@endsection
