@extends('layouts.admin')

@section('header_title', 'Edit Team Member: ' . $user->name)

@section('content')

  <div style="max-width:860px;">
    <div class="card">
      <div class="card-header">
        <div>
          <h2 class="card-title">Update User, Role &amp; City Scope</h2>
          <div class="form-text">Reassign custom role or lock user access to dedicated city editions.</div>
        </div>
        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary btn-sm">
          <i class="fa-solid fa-arrow-left"></i> Back to Team
        </a>
      </div>

      <form action="{{ route('admin.users.update', $user->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="admin-grid-2">
          <div class="form-group">
            <label class="form-label" for="name">Full Name *</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required class="form-control">
          </div>

          <div class="form-group">
            <label class="form-label" for="email">Email Address *</label>
            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required class="form-control">
          </div>
        </div>

        @php $currentRoleId = old('role_id', $user->role_id ?: ($rolesList->firstWhere('slug', $user->role)?->id)); @endphp
        <div class="form-group">
          <label class="form-label" for="role_id">Assigned Role &amp; Permissions *</label>
          <select id="role_id" name="role_id" class="form-control" required onchange="syncUserCityAccessBox()">
            @foreach($rolesList as $r)
              @php
                $cityHint = $r->is_super_admin || $r->all_cities
                  ? 'All Cities'
                  : ($r->cities->pluck('name')->join(', ') ?: 'No cities');
              @endphp
              <option value="{{ $r->id }}" data-super="{{ $r->is_super_admin ? '1' : '0' }}" {{ $currentRoleId == $r->id ? 'selected' : '' }}>
                {{ $r->name }} ({{ $r->is_super_admin ? 'Full Control' : count($r->permissions ?? []) . ' perms · ' . $cityHint }})
              </option>
            @endforeach
          </select>
        </div>

        @php
          $oldScope = old('city_scope', $user->city_scope ?? 'inherit');
          $selectedUserCities = old('city_ids', $user->cities->pluck('id')->all());
        @endphp
        <div id="user-super-city-note" style="display:none; border:1px solid #fecaca; border-radius:10px; padding:14px 16px; background:#fef2f2; margin-bottom:20px; font-size:13px; color:#991b1b;">
          <i class="fa-solid fa-crown" style="margin-right:6px;"></i>
          <strong>Super Admin</strong> automatically manages All Cities and National controls (city override disabled).
        </div>

        <div id="user-city-access-card" style="border:1px solid var(--border-color); border-radius:10px; padding:16px; background:#fafbfd; margin-bottom:20px;">
          <label class="form-label" for="city_scope" style="margin-bottom:8px;">User City Scope</label>
          <select id="city_scope" name="city_scope" class="form-control" onchange="document.getElementById('user-cities-wrap').style.display = this.value === 'selected' ? 'block' : 'none';">
            <option value="inherit" {{ $oldScope === 'inherit' ? 'selected' : '' }}>Inherit from Assigned Role (Recommended)</option>
            <option value="all" {{ $oldScope === 'all' ? 'selected' : '' }}>Override: All Cities &amp; National</option>
            <option value="selected" {{ $oldScope === 'selected' ? 'selected' : '' }}>Override: Lock User to Specific Cities</option>
          </select>

          <div id="user-cities-wrap" style="margin-top:14px; {{ $oldScope === 'selected' ? '' : 'display:none;' }}">
            <div class="role-city-grid">
              @foreach($cities as $city)
                <label class="role-city-chip">
                  <input type="checkbox" name="city_ids[]" value="{{ $city->id }}" {{ in_array($city->id, $selectedUserCities) ? 'checked' : '' }}>
                  <div>
                    <div style="font-weight:700; font-size:13px;">{{ $city->name }}</div>
                    <div style="font-size:11px; color:var(--text-muted);">{{ $city->state }}</div>
                  </div>
                </label>
              @endforeach
            </div>
          </div>
        </div>

        <div class="admin-grid-2">
          <div class="form-group">
            <label class="form-label" for="password">New Password (Optional)</label>
            <input type="password" id="password" name="password" class="form-control" placeholder="Leave blank to keep current password">
          </div>

          <div class="form-group">
            <label class="form-label" for="password_confirmation">Confirm New Password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control">
          </div>
        </div>

        <button type="submit" class="btn btn-primary">
          <i class="fa-solid fa-check"></i> Save Changes
        </button>
      </form>
    </div>
  </div>

  <script>
    window.syncUserCityAccessBox = function () {
      const roleSel = document.getElementById('role_id');
      const opt = roleSel ? roleSel.options[roleSel.selectedIndex] : null;
      const isSuper = opt && opt.dataset.super === '1';
      const card = document.getElementById('user-city-access-card');
      const note = document.getElementById('user-super-city-note');
      if (card) card.style.display = isSuper ? 'none' : 'block';
      if (note) note.style.display = isSuper ? 'block' : 'none';
    };
    window.syncUserCityAccessBox();
    if (!window.__ciUserCityAccessBound) {
      window.__ciUserCityAccessBound = true;
      document.addEventListener('DOMContentLoaded', window.syncUserCityAccessBox);
      document.addEventListener('admin:page-loaded', window.syncUserCityAccessBox);
    }
  </script>
@endsection
