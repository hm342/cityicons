@php
  $isEdit = isset($role);
  $selectedPermissions = old('permissions', $isEdit ? ($role->permissions ?? []) : []);
  $selectedCities = old('city_ids', $isEdit ? $role->cities->pluck('id')->all() : []);
  $allCitiesVal = (string) old('all_cities', $isEdit ? ($role->all_cities ? '1' : '0') : '1');
  $isLockedSuper = $isEdit && $role->is_super_admin;

  $matrixRows = [
      ['label' => 'Dashboard', 'icon' => 'fa-solid fa-chart-line', 'cells' => ['view' => 'dashboard.view']],
      ['label' => 'Articles & Blogs', 'icon' => 'fa-solid fa-newspaper', 'cells' => ['view' => 'articles.view', 'create' => 'articles.create', 'edit' => 'articles.edit', 'publish' => 'articles.publish', 'delete' => 'articles.delete']],
      ['label' => 'People & Icons', 'icon' => 'fa-solid fa-users', 'cells' => ['view' => 'people.view', 'create' => 'people.create', 'edit' => 'people.edit', 'publish' => 'people.publish', 'delete' => 'people.delete']],
      ['label' => 'Nominations', 'icon' => 'fa-solid fa-inbox', 'cells' => ['view' => 'nominations.view', 'manage' => 'nominations.manage']],
      ['label' => 'Categories', 'icon' => 'fa-solid fa-folder-tree', 'cells' => ['view' => 'categories.view', 'manage' => 'categories.manage']],
      ['label' => 'Tags', 'icon' => 'fa-solid fa-tags', 'cells' => ['view' => 'tags.view', 'manage' => 'tags.manage']],
      ['label' => 'Magazine Editions', 'icon' => 'fa-solid fa-book-open', 'cells' => ['view' => 'magazine.view', 'manage' => 'magazine.manage']],
      ['label' => 'Featured Partners', 'icon' => 'fa-solid fa-handshake', 'cells' => ['view' => 'brands.view', 'manage' => 'brands.manage']],
      ['label' => 'Subscribers', 'icon' => 'fa-solid fa-envelope-open-text', 'cells' => ['view' => 'subscribers.view', 'manage' => 'subscribers.manage']],
      ['label' => 'City Sections & Pages', 'icon' => 'fa-solid fa-layer-group', 'cells' => ['manage_pages' => 'pages.manage', 'manage_city' => 'city_sections.manage']],
  ];

  $nationalPerms = [
      'cities.manage' => 'Manage City Editions (Create / Edit / Delete Cities)',
      'navigation.manage' => 'Manage National Header, Menu Drawer & Footer',
      'settings.manage' => 'National Homepage Builder & Site Design',
      'roles.manage' => 'Define Team Roles & Permissions',
      'users.manage' => 'Create & Assign Team Users',
  ];
@endphp

<!-- 1. Role Identity -->
<div class="admin-grid-2" style="margin-bottom:20px;">
  <div class="form-group" style="margin-bottom:0;">
    <label class="form-label" for="role_name">Role Name *</label>
    <input type="text" id="role_name" name="name" value="{{ old('name', $role->name ?? '') }}" required class="form-control" placeholder="e.g. Mumbai Desk Editor">
  </div>

  <div class="form-group" style="margin-bottom:0;">
    <label class="form-label" for="role_description">Role Summary</label>
    <input type="text" id="role_description" name="description" value="{{ old('description', $role->description ?? '') }}" class="form-control" placeholder="Brief summary of responsibilities...">
  </div>
</div>

<!-- 2. City Scope -->
<div style="border:1px solid var(--border-color); border-radius:10px; padding:18px; background:#fafbfd; margin-bottom:24px;">
  <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
    <div>
      <h3 style="font-size:14px; font-weight:800; margin:0; color:var(--text-dark);">
        <i class="fa-solid fa-location-dot" style="color:var(--primary); margin-right:6px;"></i> City Scope
      </h3>
      <div class="form-text" style="margin-top:3px;">
        Choose whether this role manages All Cities &amp; National controls or is restricted to selected City Editions.
      </div>
    </div>

    @if(!$isLockedSuper)
      <div style="display:flex; gap:16px; flex-wrap:wrap;">
        <label style="display:flex; align-items:center; gap:7px; font-weight:700; font-size:13px; cursor:pointer;">
          <input type="radio" name="all_cities" value="1" {{ $allCitiesVal === '1' ? 'checked' : '' }} onchange="setRoleAllCities(true)" style="accent-color:var(--primary);">
          <span>All Cities &amp; National</span>
        </label>
        <label style="display:flex; align-items:center; gap:7px; font-weight:700; font-size:13px; cursor:pointer;">
          <input type="radio" name="all_cities" value="0" {{ $allCitiesVal === '0' ? 'checked' : '' }} onchange="setRoleAllCities(false)" style="accent-color:var(--primary);">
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
      <span style="font-size:11px; font-weight:700; text-transform:uppercase; color:var(--text-muted);">Assigned Cities:</span>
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

<!-- 3. Compact Editorial Permissions Matrix -->
<div style="margin-bottom:24px;">
  <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-bottom:12px;">
    <div>
      <h3 style="font-size:14px; font-weight:800; margin:0; color:var(--text-dark);">
        <i class="fa-solid fa-table-cells" style="color:var(--primary); margin-right:6px;"></i> Module Permissions Matrix
      </h3>
      <div class="form-text" style="margin-top:3px;">Check exact View, Create, Edit, Publish, and Delete actions per module.</div>
    </div>

    @if(!$isLockedSuper)
      <div style="display:flex; gap:8px;">
        <button type="button" class="btn btn-secondary btn-sm" onclick="toggleAllRolePerms(true)">
          <i class="fa-solid fa-check-double"></i> Grant All
        </button>
        <button type="button" class="btn btn-secondary btn-sm" onclick="toggleAllRolePerms(false)">
          <i class="fa-solid fa-ban"></i> Clear All
        </button>
      </div>
    @else
      <span class="badge badge-info">Super Admin includes all permissions automatically</span>
    @endif
  </div>

  <div class="table-responsive" style="border:1px solid var(--border-color); border-radius:10px; background:#fff;">
    <table class="admin-table" style="margin:0;">
      <thead>
        <tr>
          <th style="width:240px;">Module</th>
          <th style="text-align:center;">View</th>
          <th style="text-align:center;">Create / Add</th>
          <th style="text-align:center;">Edit / Manage</th>
          <th style="text-align:center;">Publish</th>
          <th style="text-align:center;">Delete / Remove</th>
          @if(!$isLockedSuper)
            <th style="text-align:right; width:90px;">Row</th>
          @endif
        </tr>
      </thead>
      <tbody>
        @foreach($matrixRows as $rIdx => $mRow)
          @php
            $cells = $mRow['cells'];
            $viewKey = $cells['view'] ?? null;
            $createKey = $cells['create'] ?? ($cells['manage_pages'] ?? null);
            $editKey = $cells['edit'] ?? ($cells['manage'] ?? ($cells['manage_city'] ?? null));
            $publishKey = $cells['publish'] ?? null;
            $deleteKey = $cells['delete'] ?? null;

            $colBoxes = [
              ['key' => $viewKey, 'label' => null],
              ['key' => $createKey, 'label' => isset($cells['manage_pages']) ? 'Custom Pages' : null],
              ['key' => $editKey, 'label' => isset($cells['manage_city']) ? 'City Sections' : null],
              ['key' => $publishKey, 'label' => null],
              ['key' => $deleteKey, 'label' => null],
            ];
          @endphp
          <tr>
            <td>
              <div style="display:flex; align-items:center; gap:8px; font-weight:700; color:var(--text-dark); font-size:13px;">
                <i class="{{ $mRow['icon'] }}" style="color:var(--primary); width:16px; text-align:center;"></i>
                <span>{{ $mRow['label'] }}</span>
              </div>
            </td>
            @foreach($colBoxes as $cb)
              <td style="text-align:center; vertical-align:middle;">
                @if($cb['key'])
                  @php $checked = $isLockedSuper || in_array($cb['key'], $selectedPermissions, true); @endphp
                  <label style="display:inline-flex; flex-direction:column; align-items:center; gap:2px; cursor:{{ $isLockedSuper ? 'default' : 'pointer' }};">
                    <input
                      type="checkbox"
                      class="role-perm-cb"
                      data-row="row-{{ $rIdx }}"
                      name="permissions[]"
                      value="{{ $cb['key'] }}"
                      {{ $checked ? 'checked' : '' }}
                      {{ $isLockedSuper ? 'disabled' : '' }}
                      style="accent-color:var(--primary); width:17px; height:17px;"
                    >
                    @if($cb['label'])
                      <span style="font-size:10px; color:var(--text-muted); font-weight:600; white-space:nowrap;">{{ $cb['label'] }}</span>
                    @endif
                  </label>
                @else
                  <span style="color:#d1d5db;">&mdash;</span>
                @endif
              </td>
            @endforeach
            @if(!$isLockedSuper)
              <td style="text-align:right;">
                <button type="button" class="btn btn-secondary btn-sm" style="font-size:11px; padding:3px 8px;" onclick="toggleMatrixRow('row-{{ $rIdx }}')">All</button>
              </td>
            @endif
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>

<!-- 4. National & System Controls (All-Cities Scope Only) -->
<div id="national-perms-box" style="border:1px solid var(--border-color); border-radius:10px; padding:18px; background:#fafbfd; transition:opacity 0.2s;">
  <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
    <div>
      <h3 style="font-size:14px; font-weight:800; margin:0; color:var(--text-dark);">
        <i class="fa-solid fa-user-shield" style="color:var(--primary); margin-right:6px;"></i> National Portal &amp; Team Administration
      </h3>
      <div class="form-text" style="margin-top:2px;">
        Platform-wide controls only available when <strong>All Cities &amp; National</strong> scope is selected.
      </div>
    </div>
    <span id="national-perms-lock-badge" class="badge badge-warning" style="{{ $allCitiesVal === '0' && !$isLockedSuper ? '' : 'display:none;' }}">
      Requires All Cities scope
    </span>
  </div>

  <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(260px, 1fr)); gap:10px;">
    @foreach($nationalPerms as $permKey => $permLabel)
      @php $isChecked = $isLockedSuper || in_array($permKey, $selectedPermissions, true); @endphp
      <label class="perm-toggle-row" style="margin:0;">
        <input
          type="checkbox"
          class="role-perm-cb role-national-perm-cb"
          name="permissions[]"
          value="{{ $permKey }}"
          {{ $isChecked ? 'checked' : '' }}
          {{ ($isLockedSuper || $allCitiesVal === '0') ? 'disabled' : '' }}
        >
        <span class="perm-toggle-row__title" style="font-size:12px;">{{ $permLabel }}</span>
      </label>
    @endforeach
  </div>
</div>

@push('scripts')
<script>
  window.setRoleAllCities = function (isAll) {
    const citiesBox = document.getElementById('role-cities-selector');
    const lockBadge = document.getElementById('national-perms-lock-badge');
    const natBox = document.getElementById('national-perms-box');
    if (citiesBox) citiesBox.style.display = isAll ? 'none' : 'block';
    if (lockBadge) lockBadge.style.display = isAll ? 'none' : 'inline-flex';
    if (natBox) natBox.style.opacity = isAll ? '1' : '0.55';
    document.querySelectorAll('.role-national-perm-cb').forEach((cb) => {
      cb.disabled = !isAll;
      if (!isAll) cb.checked = false;
    });
  };

  window.toggleMatrixRow = function (rowKey) {
    const boxes = document.querySelectorAll('.role-perm-cb[data-row="' + rowKey + '"]:not(:disabled)');
    const allChecked = Array.from(boxes).every((b) => b.checked);
    boxes.forEach((b) => { b.checked = !allChecked; });
  };

  window.toggleAllRolePerms = function (checked) {
    document.querySelectorAll('.role-perm-cb:not(:disabled)').forEach((cb) => {
      cb.checked = checked;
    });
  };
</script>
@endpush
