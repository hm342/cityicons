@php
  $isEdit = isset($role);
  $selectedPermissions = old('permissions', $isEdit ? ($role->permissions ?? []) : []);
  $selectedCities = old('city_ids', $isEdit ? $role->cities->pluck('id')->all() : []);
  $allCitiesVal = (string) old('all_cities', $isEdit ? ($role->all_cities ? '1' : '0') : '1');
  $isLockedSuper = $isEdit && $role->is_super_admin;
@endphp

<!-- Core Identity -->
<div class="admin-grid-2" style="margin-bottom:20px;">
  <div class="form-group" style="margin-bottom:0;">
    <label class="form-label" for="role_name">Role Name *</label>
    <input type="text" id="role_name" name="name" value="{{ old('name', $role->name ?? '') }}" required class="form-control" placeholder="e.g. Mumbai City Manager, Editorial Reviewer">
  </div>

  <div class="form-group" style="margin-bottom:0;">
    <label class="form-label" for="role_description">Role Summary</label>
    <input type="text" id="role_description" name="description" value="{{ old('description', $role->description ?? '') }}" class="form-control" placeholder="Describe what this role manages...">
  </div>
</div>

<!-- City-Wise Scope Control -->
<div style="border:1px solid var(--border-color); border-radius:10px; padding:18px; background:#fafbfd; margin-bottom:24px;">
  <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
    <div>
      <h3 style="font-size:14px; font-weight:800; margin:0; color:var(--text-dark);">
        <i class="fa-solid fa-location-dot" style="color:var(--primary); margin-right:6px;"></i> City-Wise Control Scope
      </h3>
      <div class="form-text" style="margin-top:3px;">
        Give this role access across all cities or restrict it exclusively to selected cities (e.g. Mumbai only).
      </div>
    </div>

    @if(!$isLockedSuper)
      <div style="display:flex; gap:16px; flex-wrap:wrap;">
        <label style="display:flex; align-items:center; gap:7px; font-weight:700; font-size:13px; cursor:pointer;">
          <input type="radio" name="all_cities" value="1" {{ $allCitiesVal === '1' ? 'checked' : '' }} onchange="toggleRoleCitiesBox(false)" style="accent-color:var(--primary);">
          <span>All Cities &amp; National</span>
        </label>
        <label style="display:flex; align-items:center; gap:7px; font-weight:700; font-size:13px; cursor:pointer;">
          <input type="radio" name="all_cities" value="0" {{ $allCitiesVal === '0' ? 'checked' : '' }} onchange="toggleRoleCitiesBox(true)" style="accent-color:var(--primary);">
          <span>Specific Cities Only</span>
        </label>
      </div>
    @else
      <input type="hidden" name="all_cities" value="1">
      <span class="badge badge-danger">Locked: Full All-Cities Access</span>
    @endif
  </div>

  <div id="role-cities-selector" style="{{ ($isLockedSuper || $allCitiesVal === '1') ? 'display:none;' : '' }}">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
      <span style="font-size:11px; font-weight:700; text-transform:uppercase; color:var(--text-muted);">Choose Allowed City Editions:</span>
      <div style="display:flex; gap:8px;">
        <button type="button" class="btn btn-secondary btn-sm" onclick="document.querySelectorAll('.role-city-cb').forEach(c => c.checked = true)">Select All</button>
        <button type="button" class="btn btn-secondary btn-sm" onclick="document.querySelectorAll('.role-city-cb').forEach(c => c.checked = false)">Clear</button>
      </div>
    </div>

    <div class="role-city-grid">
      @foreach($cities as $city)
        <label class="role-city-chip">
          <input type="checkbox" class="role-city-cb" name="city_ids[]" value="{{ $city->id }}" {{ in_array($city->id, $selectedCities) ? 'checked' : '' }}>
          <div>
            <div style="font-weight:700; font-size:13px; color:var(--text-dark);">{{ $city->name }}</div>
            <div style="font-size:11px; color:var(--text-muted);">{{ $city->state }}</div>
          </div>
        </label>
      @endforeach
    </div>
  </div>
</div>

<!-- Granular Module Permissions Matrix -->
<div>
  <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
    <div>
      <h3 style="font-size:14px; font-weight:800; margin:0; color:var(--text-dark);">
        <i class="fa-solid fa-sliders" style="color:var(--primary); margin-right:6px;"></i> Admin Module Permissions
      </h3>
      <div class="form-text" style="margin-top:3px;">Control every individual part of the admin workspace this role can view or modify.</div>
    </div>

    @if(!$isLockedSuper)
      <div style="display:flex; gap:8px;">
        <button type="button" class="btn btn-secondary btn-sm" onclick="document.querySelectorAll('.role-perm-cb').forEach(c => c.checked = true)">
          <i class="fa-solid fa-check-double"></i> Grant All
        </button>
        <button type="button" class="btn btn-secondary btn-sm" onclick="document.querySelectorAll('.role-perm-cb').forEach(c => c.checked = false)">
          <i class="fa-solid fa-ban"></i> Clear All
        </button>
      </div>
    @endif
  </div>

  <div class="role-perm-grid">
    @foreach($permissionGroups as $groupKey => $group)
      <div class="role-perm-card" data-perm-group="{{ $groupKey }}">
        <div class="role-perm-card__head">
          <div>
            <div class="role-perm-card__title">
              <i class="{{ $group['icon'] }}" style="color:var(--primary);"></i>
              <span>{{ $group['label'] }}</span>
            </div>
            <div class="role-perm-card__desc">{{ $group['description'] }}</div>
          </div>
          @if(!$isLockedSuper)
            <button type="button" class="btn btn-secondary btn-sm" onclick="togglePermGroup('{{ $groupKey }}')" style="flex-shrink:0; font-size:11px;">
              Toggle
            </button>
          @endif
        </div>

        @foreach($group['permissions'] as $permKey => $permMeta)
          @php $isChecked = $isLockedSuper || in_array($permKey, $selectedPermissions, true); @endphp
          <label class="perm-toggle-row">
            <input
              type="checkbox"
              class="role-perm-cb"
              data-group="{{ $groupKey }}"
              name="permissions[]"
              value="{{ $permKey }}"
              {{ $isChecked ? 'checked' : '' }}
              {{ $isLockedSuper ? 'disabled' : '' }}
            >
            <div>
              <span class="perm-toggle-row__title">{{ $permMeta['label'] }}</span>
              <span class="perm-toggle-row__hint">{{ $permMeta['hint'] }}</span>
            </div>
          </label>
        @endforeach
      </div>
    @endforeach
  </div>
</div>

@push('scripts')
<script>
  function toggleRoleCitiesBox(show) {
    const el = document.getElementById('role-cities-selector');
    if (el) el.style.display = show ? 'block' : 'none';
  }

  function togglePermGroup(groupKey) {
    const boxes = document.querySelectorAll('.role-perm-cb[data-group="' + groupKey + '"]');
    const allChecked = Array.from(boxes).every((b) => b.checked);
    boxes.forEach((b) => { b.checked = !allChecked; });
  }
</script>
@endpush
