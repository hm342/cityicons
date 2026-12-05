@extends('layouts.admin')

@section('header_title', 'Navigation, Menus & Cities Box')

@section('content')

  <div class="card" data-admin-tabs>
    <div class="card-header">
      <div>
        <h2 class="card-title"><i class="fa-solid fa-bars-staggered" style="color:var(--primary); margin-right:8px;"></i> Admin Navigation &amp; Footer Controls</h2>
        <div class="form-text">Add, rename, reorder, or remove links in the full-screen navigation slidebar, category pages, bottom Cities Box, and single-part footer.</div>
      </div>
      <a href="{{ url('/') }}" target="_blank" class="btn btn-secondary btn-sm">
        <i class="fa-solid fa-arrow-up-right-from-square"></i> Preview Live Site
      </a>
    </div>

    <!-- Navigation Section Tabs -->
    <div class="admin-tabs">
      <button type="button" class="admin-tab-btn is-active" data-tab-target="add-link">Add Link / Category</button>
      <button type="button" class="admin-tab-btn" data-tab-target="group-header">Top Header Bar ({{ $itemsByGroup->get('header', collect())->count() }})</button>
      <button type="button" class="admin-tab-btn" data-tab-target="group-main">Fullscreen Main Nav ({{ $itemsByGroup->get('main', collect())->count() }})</button>
      <button type="button" class="admin-tab-btn" data-tab-target="group-city-sections">City Section Nav ({{ $itemsByGroup->get('city_sections', collect())->count() }})</button>
      <button type="button" class="admin-tab-btn" data-tab-target="group-left">Left Publication &amp; Policies</button>
      <button type="button" class="admin-tab-btn" data-tab-target="group-footer">Footer Columns (Explore &amp; Policies)</button>
      <button type="button" class="admin-tab-btn" data-tab-target="cities-box">Bottom Cities Box ({{ $cities->where('show_in_nav', true)->count() }})</button>
    </div>

    <!-- Tab 1: Add Link & Quick Category Sync -->
    <div class="admin-tab-panel is-active" data-tab-panel="add-link">
      <div class="admin-grid-2">
        <div style="border:1px solid var(--border-color); border-radius:8px; padding:18px;">
          <h3 style="font-size:14px; font-weight:700; margin-bottom:14px;">Add Navigation Item</h3>
          <form action="{{ route('admin.navigation.store') }}" method="POST">
            @csrf

            <div class="admin-grid-2">
              <div class="form-group">
                <label class="form-label" for="nav-label">Link Label *</label>
                <input type="text" id="nav-label" name="label" required class="form-control" placeholder="e.g. Fashion, Beauty, Stories">
              </div>

              <div class="form-group">
                <label class="form-label" for="nav-group">Placement Group *</label>
                <select id="nav-group" name="group" class="form-control">
                  @foreach(\App\Models\NavigationItem::GROUPS as $gKey => $gLabel)
                    <option value="{{ $gKey }}">{{ $gLabel }}</option>
                  @endforeach
                </select>
              </div>
            </div>

            <div class="admin-grid-2">
              <div class="form-group">
                <label class="form-label" for="nav-type">Link Type *</label>
                <select id="nav-type" name="type" class="form-control" onchange="toggleNavTypeFields(this.value)">
                  <option value="category">Category Page (e.g. Fashion / Beauty)</option>
                  <option value="custom_page">Custom Page (Admin Page Builder)</option>
                  <option value="route">Internal Page / Route</option>
                  <option value="url">Custom URL</option>
                </select>
              </div>

              <div class="form-group">
                <label class="form-label" for="nav-scope">Visibility Scope *</label>
                <select id="nav-scope" name="scope" class="form-control">
                  @foreach(\App\Models\NavigationItem::SCOPES as $sKey => $sLabel)
                    <option value="{{ $sKey }}">{{ $sLabel }}</option>
                  @endforeach
                </select>
              </div>
            </div>

            <div class="form-group" id="nav-category-wrap">
              <label class="form-label" for="nav-category-id">Select Category</label>
              <select id="nav-category-id" name="category_id" class="form-control" onchange="const opt = this.options[this.selectedIndex]; if (opt.dataset.name && !document.getElementById('nav-label').value) { document.getElementById('nav-label').value = opt.dataset.name; }">
                <option value="">-- Choose Category --</option>
                @foreach($categories as $cat)
                  <option value="{{ $cat->id }}" data-name="{{ $cat->name }}">{{ $cat->name }} (/category/{{ $cat->slug }})</option>
                @endforeach
              </select>
            </div>

            <div class="form-group" id="nav-page-wrap" style="display:none;">
              <label class="form-label" for="nav-page-id">Select Custom Page</label>
              <select id="nav-page-id" name="page_id" class="form-control" onchange="const opt = this.options[this.selectedIndex]; if (opt.dataset.title && !document.getElementById('nav-label').value) { document.getElementById('nav-label').value = opt.dataset.title; }">
                <option value="">-- Choose Custom Page --</option>
                @foreach($customPages ?? [] as $cp)
                  <option value="{{ $cp->id }}" data-title="{{ $cp->title }}">{{ $cp->title }} (/p/{{ $cp->slug }})</option>
                @endforeach
              </select>
              <div class="form-text"><a href="{{ route('admin.pages.create') }}" style="color:var(--primary); font-weight:700;">+ Create a new Custom Page</a></div>
            </div>

            <div class="form-group" id="nav-target-wrap" style="display:none;">
              <label class="form-label" for="nav-target">Page Route / Target URL</label>
              <input type="text" id="nav-target" name="target" list="route-presets-list" class="form-control" placeholder="e.g. stories, about, policies/editorial, https://...">
              <datalist id="route-presets-list">
                @foreach($routePresets as $presetVal => $presetDesc)
                  <option value="{{ $presetVal }}">{{ $presetDesc }}</option>
                @endforeach
              </datalist>
              <div class="form-text">Choose a preset page or type any relative path / external URL.</div>
            </div>

            <div class="admin-grid-2">
              <div class="form-group">
                <label class="form-label" for="nav-order">Sort Order</label>
                <input type="number" id="nav-order" name="sort_order" min="0" class="form-control" placeholder="Auto">
              </div>

              <div class="form-group" style="display:flex; flex-direction:column; justify-content:center; gap:8px; padding-top:16px;">
                <label style="display:flex; align-items:center; gap:8px; font-size:12px; cursor:pointer;">
                  <input type="checkbox" name="is_active" value="1" checked style="accent-color:var(--primary);">
                  <span>Visible / Active</span>
                </label>
                <label style="display:flex; align-items:center; gap:8px; font-size:12px; cursor:pointer;">
                  <input type="checkbox" name="open_in_new_tab" value="1" style="accent-color:var(--primary);">
                  <span>Open in New Tab</span>
                </label>
              </div>
            </div>

            <button type="submit" class="btn btn-primary">
              <i class="fa-solid fa-plus"></i> Add Navigation Item
            </button>
          </form>
        </div>

        <!-- Quick Category Buttons -->
        <div style="border:1px solid var(--border-color); border-radius:8px; padding:18px; background:#fafafa;">
          <h3 style="font-size:14px; font-weight:700; margin-bottom:8px;">One-Click Add Category to Main Nav</h3>
          <p class="form-text" style="margin-bottom:14px;">Quickly add any category-wise page (e.g. Fashion, Beauty, Food) into the full-screen navigation slider.</p>
          <div style="display:flex; flex-wrap:wrap; gap:8px;">
            @foreach($categories as $cat)
              <form action="{{ route('admin.navigation.store') }}" method="POST" style="display:inline;">
                @csrf
                <input type="hidden" name="label" value="{{ $cat->name }}">
                <input type="hidden" name="group" value="main">
                <input type="hidden" name="type" value="category">
                <input type="hidden" name="category_id" value="{{ $cat->id }}">
                <input type="hidden" name="scope" value="all">
                <input type="hidden" name="is_active" value="1">
                <button type="submit" class="btn btn-secondary btn-sm">
                  <i class="fa-solid fa-plus"></i> {{ $cat->name }}
                </button>
              </form>
            @endforeach
          </div>
        </div>
      </div>
    </div>

    <!-- Tab 2A: Top Header Bar Navigation (National) -->
    <div class="admin-tab-panel" data-tab-panel="group-header">
      <div class="alert alert-info" style="margin-bottom:16px;">
        <i class="fa-solid fa-window-maximize"></i>
        <span>Links placed in <strong>Top Header Bar</strong> render horizontally in the All-India National header bar alongside the logo and Subscribe action.</span>
      </div>
      @include('admin.navigation.partials.table', ['items' => $itemsByGroup->get('header', collect()), 'groupTitle' => 'Top National Header Bar Links'])
    </div>

    <!-- Tab 2: Fullscreen Main Nav -->
    <div class="admin-tab-panel" data-tab-panel="group-main">
      @include('admin.navigation.partials.table', ['items' => $itemsByGroup->get('main', collect()), 'groupTitle' => 'Fullscreen Right Column (Main Display Links)'])
    </div>

    <!-- Tab 2B: City Page Section Navigation -->
    <div class="admin-tab-panel" data-tab-panel="group-city-sections">
      <div class="alert alert-info" style="margin-bottom:16px;">
        <i class="fa-solid fa-compass"></i>
        <span>City editions use single-page <strong>Section Navigation</strong> (anchor targets like <code>#sec-featured-icons</code>). You can rename, reorder, or toggle sections below; placeholders like <code>{City}</code> automatically render each city's name.</span>
      </div>
      @include('admin.navigation.partials.table', ['items' => $itemsByGroup->get('city_sections', collect()), 'groupTitle' => 'City Page — Single-Page Section Nav'])
    </div>

    <!-- Tab 3: Left Publication & Policies -->
    <div class="admin-tab-panel" data-tab-panel="group-left">
      <div style="margin-bottom:24px;">
        @include('admin.navigation.partials.table', ['items' => $itemsByGroup->get('publication', collect()), 'groupTitle' => 'Left Column — PUBLICATION'])
      </div>
      @include('admin.navigation.partials.table', ['items' => $itemsByGroup->get('policies', collect()), 'groupTitle' => 'Left Column — POLICIES'])
    </div>

    <!-- Tab 4: Footer Columns -->
    <div class="admin-tab-panel" data-tab-panel="group-footer">
      <div style="margin-bottom:24px;">
        @include('admin.navigation.partials.table', ['items' => $itemsByGroup->get('footer_explore', collect()), 'groupTitle' => 'Footer — Explore Column'])
      </div>
      @include('admin.navigation.partials.table', ['items' => $itemsByGroup->get('footer_policies', collect()), 'groupTitle' => 'Footer — Policies Column'])
    </div>

    <!-- Tab 5: Bottom Cities Box Controls -->
    <div class="admin-tab-panel" data-tab-panel="cities-box">
      <form action="{{ route('admin.navigation.cities-box') }}" method="POST">
        @csrf
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:20px;">
          <div class="form-group">
            <label class="form-label" for="nav_cities_box_title">Bottom Cities Button / Box Label *</label>
            <input type="text" id="nav_cities_box_title" name="nav_cities_box_title" value="{{ $settings['nav_cities_box_title'] ?? 'Explore Cities' }}" required class="form-control">
          </div>

          <div class="form-group" style="display:flex; align-items:center; padding-top:20px;">
            <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
              <input type="checkbox" name="nav_show_cities_box" value="1" {{ ($settings['nav_show_cities_box'] ?? '1') === '1' ? 'checked' : '' }} style="accent-color:var(--primary); width:18px; height:18px;">
              <div>
                <strong style="font-size:13px;">Show Cities Button &amp; Box in Nav Slider</strong>
                <div class="form-text" style="margin:0;">Toggle the bottom city selector box inside the full-screen navigation.</div>
              </div>
            </label>
          </div>
        </div>

        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th style="width:70px;">Show</th>
                <th>City Edition</th>
                <th>State</th>
                <th style="width:120px;">Order</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @foreach($cities as $city)
                <tr>
                  <td>
                    <input type="checkbox" name="city_nav_ids[]" value="{{ $city->id }}" {{ $city->show_in_nav ? 'checked' : '' }} style="accent-color:var(--primary); width:17px; height:17px;">
                  </td>
                  <td>
                    <strong>{{ $city->name }}</strong>
                    <div class="form-text" style="margin:0;">/{{ $city->slug }}</div>
                  </td>
                  <td>{{ $city->state }}</td>
                  <td>
                    <input type="number" name="city_orders[{{ $city->id }}]" value="{{ $city->sort_order }}" class="form-control" style="padding:6px 10px;">
                  </td>
                  <td>
                    @if($city->is_active)
                      <span class="badge badge-success">Active</span>
                    @else
                      <span class="badge badge-danger">Hidden</span>
                    @endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <div style="margin-top:20px;">
          <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-check"></i> Save Cities Box Controls
          </button>
        </div>
      </form>
    </div>

  </div>

  <!-- Full Edit Navigation Item Modal -->
  <div id="ciNavEditModal" style="display:none; position:fixed; inset:0; z-index:9999; background:rgba(15,15,20,0.65); overflow-y:auto; padding:32px 16px;">
    <div class="card" style="max-width:620px; margin:0 auto;">
      <div class="card-header">
        <h3 class="card-title">Edit Navigation Link</h3>
        <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('ciNavEditModal').style.display='none'">&times; Close</button>
      </div>
      <form id="ciNavEditForm" action="#" method="POST">
        @csrf
        @method('PUT')
        <div class="admin-grid-2">
          <div class="form-group">
            <label class="form-label" for="edit-nav-label">Link Label *</label>
            <input type="text" id="edit-nav-label" name="label" required class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label" for="edit-nav-group">Placement Group *</label>
            <select id="edit-nav-group" name="group" class="form-control">
              @foreach(\App\Models\NavigationItem::GROUPS as $gKey => $gLabel)
                <option value="{{ $gKey }}">{{ $gLabel }}</option>
              @endforeach
            </select>
          </div>
        </div>

        <div class="admin-grid-2">
          <div class="form-group">
            <label class="form-label" for="edit-nav-type">Link Type *</label>
            <select id="edit-nav-type" name="type" class="form-control" onchange="toggleEditNavTypeFields(this.value)">
              <option value="category">Category Page</option>
              <option value="custom_page">Custom Page</option>
              <option value="route">Internal Route</option>
              <option value="url">Custom URL</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="edit-nav-scope">Visibility Scope *</label>
            <select id="edit-nav-scope" name="scope" class="form-control">
              @foreach(\App\Models\NavigationItem::SCOPES as $sKey => $sLabel)
                <option value="{{ $sKey }}">{{ $sLabel }}</option>
              @endforeach
            </select>
          </div>
        </div>

        <div class="form-group" id="edit-nav-cat-wrap">
          <label class="form-label" for="edit-nav-category-id">Category</label>
          <select id="edit-nav-category-id" name="category_id" class="form-control">
            <option value="">-- Choose Category --</option>
            @foreach($categories as $cat)
              <option value="{{ $cat->id }}">{{ $cat->name }} (/category/{{ $cat->slug }})</option>
            @endforeach
          </select>
        </div>

        <div class="form-group" id="edit-nav-page-wrap" style="display:none;">
          <label class="form-label" for="edit-nav-page-id">Custom Page</label>
          <select id="edit-nav-page-id" name="page_id" class="form-control">
            <option value="">-- Choose Custom Page --</option>
            @foreach($customPages ?? [] as $cp)
              <option value="{{ $cp->id }}">{{ $cp->title }} (/p/{{ $cp->slug }})</option>
            @endforeach
          </select>
        </div>

        <div class="form-group" id="edit-nav-target-wrap">
          <label class="form-label" for="edit-nav-target">Route / URL Target</label>
          <input type="text" id="edit-nav-target" name="target" list="route-presets-list" class="form-control">
        </div>

        <div class="admin-grid-3" style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px; align-items:center;">
          <div class="form-group" style="margin:0;">
            <label class="form-label" for="edit-nav-order">Sort Order</label>
            <input type="number" id="edit-nav-order" name="sort_order" min="0" class="form-control">
          </div>
          <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:12px; font-weight:700; padding-top:16px;">
            <input type="checkbox" id="edit-nav-active" name="is_active" value="1" style="accent-color:var(--primary);">
            <span>Active / Visible</span>
          </label>
          <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:12px; font-weight:700; padding-top:16px;">
            <input type="checkbox" id="edit-nav-newtab" name="open_in_new_tab" value="1" style="accent-color:var(--primary);">
            <span>New Tab</span>
          </label>
        </div>

        <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
          <button type="button" class="btn btn-secondary" onclick="document.getElementById('ciNavEditModal').style.display='none'">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Save Link</button>
        </div>
      </form>
    </div>
  </div>

@endsection

@push('scripts')
<script>
  function toggleNavTypeFields(type) {
    const catWrap = document.getElementById('nav-category-wrap');
    const pageWrap = document.getElementById('nav-page-wrap');
    const targetWrap = document.getElementById('nav-target-wrap');
    if (!catWrap || !targetWrap) return;
    catWrap.style.display = type === 'category' ? 'block' : 'none';
    if (pageWrap) pageWrap.style.display = type === 'custom_page' ? 'block' : 'none';
    targetWrap.style.display = (type === 'route' || type === 'url') ? 'block' : 'none';
  }

  function toggleEditNavTypeFields(type) {
    const catWrap = document.getElementById('edit-nav-cat-wrap');
    const pageWrap = document.getElementById('edit-nav-page-wrap');
    const targetWrap = document.getElementById('edit-nav-target-wrap');
    if (catWrap) catWrap.style.display = type === 'category' ? 'block' : 'none';
    if (pageWrap) pageWrap.style.display = type === 'custom_page' ? 'block' : 'none';
    if (targetWrap) targetWrap.style.display = (type === 'route' || type === 'url') ? 'block' : 'none';
  }

  function openNavEditModal(btn) {
    const item = JSON.parse(btn.getAttribute('data-edit-nav') || '{}');
    const form = document.getElementById('ciNavEditForm');
    form.action = btn.getAttribute('data-update-url');

    document.getElementById('edit-nav-label').value = item.label || '';
    document.getElementById('edit-nav-group').value = item.group || 'main';
    document.getElementById('edit-nav-type').value = item.type || 'route';
    document.getElementById('edit-nav-scope').value = item.scope || 'all';
    document.getElementById('edit-nav-category-id').value = item.category_id || '';
    document.getElementById('edit-nav-page-id').value = item.page_id || '';
    document.getElementById('edit-nav-target').value = item.target || '';
    document.getElementById('edit-nav-order').value = item.sort_order ?? 0;
    document.getElementById('edit-nav-active').checked = Boolean(item.is_active);
    document.getElementById('edit-nav-newtab').checked = Boolean(item.open_in_new_tab);

    toggleEditNavTypeFields(item.type || 'route');
    document.getElementById('ciNavEditModal').style.display = 'block';
  }
</script>
@endpush
