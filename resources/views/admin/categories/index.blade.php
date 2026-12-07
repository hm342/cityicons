@extends('layouts.admin')

@section('header_title', 'Category Taxonomy')

@section('content')
  @php $canManageCats = Auth::user() && Auth::user()->hasPermission('categories.manage'); @endphp

  <div style="display:grid; grid-template-columns:{{ $canManageCats ? '1.8fr 1fr' : '1fr' }}; gap:24px; align-items:start;">
    
    <!-- Left: Categories List -->
    <div class="card" style="min-width:0;">
      <div class="card-header">
        <h2 class="card-title">Existing Categories</h2>
        <span style="font-size:12px; color:var(--text-muted);">{{ $categories->count() }} Categories</span>
      </div>

      <div class="table-responsive">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Color</th>
              <th>Category Name</th>
              <th>City Scope</th>
              <th>Type</th>
              <th>Usage</th>
              <th>National Menu</th>
              <th style="text-align:right;">Actions</th>
            </tr>
          </thead>
          <tbody>
            @forelse($categories as $cat)
              <tr>
                <td>
                  <span style="display:inline-block; width:18px; height:18px; border-radius:50%; background:{{ $cat->color ?? '#999' }}; border:1px solid rgba(0,0,0,0.1);"></span>
                </td>
                <td>
                  <strong style="color:var(--text-dark); font-size:14px;">{{ $cat->name }}</strong>
                  <div style="font-size:11px; color:var(--text-muted);">
                    <a href="{{ url('/category/' . $cat->slug) }}" target="_blank" style="color:var(--primary);">/category/{{ $cat->slug }}</a>
                  </div>
                </td>
                <td>
                  @if($cat->city)
                    <span class="badge" style="background:var(--primary-light); color:var(--primary-dark); font-weight:700;">
                      <i class="fas fa-city" style="font-size:9px;"></i> {{ $cat->city->name }}
                    </span>
                  @else
                    <span class="badge" style="background:#e5e7eb; color:#374151; font-weight:600;">
                      Global (All Cities)
                    </span>
                  @endif
                </td>
                <td>
                  <span class="badge" style="background:#f4f4f7; color:#333;">
                    {{ ucfirst($cat->type) }}
                  </span>
                </td>
                <td>
                  <span style="font-size:12px; color:var(--text-muted);">
                    {{ $cat->articles_count }} Articles · {{ $cat->people_count }} People
                  </span>
                </td>
                <td>
                  @if($canManageCats)
                    <form action="{{ route('admin.categories.toggle-menu', $cat->id) }}" method="POST" style="display:inline;">
                      @csrf
                      <button
                        type="submit"
                        class="btn btn-sm {{ $cat->show_in_menu ? 'btn-primary' : 'btn-secondary' }}"
                        style="font-size:11px; padding:4px 10px;"
                        title="Toggle category visibility in National Main Menu"
                      >
                        <i class="fa-solid {{ $cat->show_in_menu ? 'fa-check' : 'fa-minus' }}"></i>
                        {{ $cat->show_in_menu ? 'In Menu' : 'Hidden' }}
                      </button>
                    </form>
                  @else
                    <span class="badge">{{ $cat->show_in_menu ? 'In Menu' : 'Hidden' }}</span>
                  @endif
                </td>
                <td style="text-align:right; white-space:nowrap;">
                  @if($canManageCats)
                    @php
                      $catEditPayload = [
                        'url' => route('admin.categories.update', $cat->id),
                        'name' => $cat->name,
                        'type' => $cat->type,
                        'color' => $cat->color ?? '#B51622',
                        'description' => $cat->description ?? '',
                        'sort_order' => (int) ($cat->sort_order ?? 0),
                        'is_active' => (bool) $cat->is_active,
                        'show_in_menu' => (bool) $cat->show_in_menu,
                        'is_global' => $cat->city_id === null,
                      ];
                    @endphp
                    <button
                      type="button"
                      class="btn btn-secondary btn-sm"
                      title="Edit Category"
                      data-edit="{{ json_encode($catEditPayload) }}"
                      onclick="openCategoryEditModal(JSON.parse(this.dataset.edit))"
                    >
                      <i class="fa-solid fa-pen-to-square"></i>
                    </button>
                    <form action="{{ route('admin.categories.destroy', $cat->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Delete category?');">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-danger btn-sm" title="Delete">
                        <i class="fa-solid fa-trash"></i>
                      </button>
                    </form>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6" style="text-align:center; padding:32px; color:var(--text-muted);">
                  No categories found.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    @if($canManageCats)
    <!-- Right: Add New Category Form -->
    <div class="card">
      <h2 class="card-title" style="margin-bottom:16px;">Add New Category</h2>

      <form action="{{ route('admin.categories.store') }}" method="POST">
        @csrf

        <div class="form-group">
          <label class="form-label" for="name">Category Name *</label>
          <input type="text" id="name" name="name" required class="form-control" placeholder="e.g. Architecture">
        </div>

        @if($activeAdminCity)
          <div class="form-group">
            <label class="form-label">City Scope</label>
            <div style="background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:8px 12px; margin-bottom:8px;">
              <div style="font-size:12px; font-weight:700; color:#1a1a1e;">
                <i class="fas fa-city" style="color:var(--primary); margin-right:4px;"></i> {{ $activeAdminCity->name }} Exclusive
              </div>
            </div>
            @if($userHasAllCities ?? true)
              <label style="display:flex; align-items:center; gap:6px; font-size:12px; cursor:pointer;">
                <input type="checkbox" name="is_global" value="1" style="accent-color:var(--primary);">
                <span>Make available globally across all cities</span>
              </label>
            @endif
          </div>
        @endif

        <div class="form-group">
          <label class="form-label" for="type">Category Target *</label>
          <select id="type" name="type" class="form-control">
            <option value="article">Editorial Articles</option>
            <option value="person">People Directory</option>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="color">Accent Color (Hex)</label>
          <input type="color" id="color" name="color" value="#B51622" class="form-control" style="height:44px; padding:4px;">
        </div>

        <div class="form-group">
          <label class="form-label" for="description">Category Editorial Description</label>
          <textarea id="description" name="description" rows="2" class="form-control" placeholder="Shown on /category/{{ '{slug}' }} landing page"></textarea>
        </div>

        <div class="form-group">
          <label class="form-label" for="sort_order">Display Sort Order</label>
          <input type="number" id="sort_order" name="sort_order" value="0" class="form-control">
        </div>

        <div class="form-group" style="display:flex; flex-direction:column; gap:8px;">
          <label style="display:flex; align-items:center; gap:8px; font-size:12px; cursor:pointer;">
            <input type="checkbox" name="is_active" value="1" checked style="accent-color:var(--primary);">
            <span>Active on Public Site</span>
          </label>
          <label style="display:flex; align-items:center; gap:8px; font-size:12px; cursor:pointer;">
            <input type="checkbox" name="show_in_menu" value="1" style="accent-color:var(--primary);">
            <span>Show in National Main Menu</span>
          </label>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center; padding:12px;">
          <i class="fa-solid fa-plus"></i> Create Category
        </button>
      </form>
    </div>

    <!-- Edit Category Modal -->
    <div id="edit-category-modal" style="display:none; position:fixed; inset:0; background:rgba(17,17,22,0.55); z-index:9999; align-items:center; justify-content:center; padding:20px;">
      <div class="card" style="width:100%; max-width:480px; margin:0; position:relative;">
        <div class="card-header" style="margin-bottom:14px;">
          <h2 class="card-title">Edit Category</h2>
          <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('edit-category-modal').style.display='none';">&times;</button>
        </div>
        <form id="edit-category-form" method="POST">
          @csrf
          @method('PUT')
          <div class="form-group">
            <label class="form-label" for="edit-cat-name">Category Name *</label>
            <input type="text" id="edit-cat-name" name="name" required class="form-control">
          </div>
          <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
            <div class="form-group">
              <label class="form-label" for="edit-cat-type">Category Target *</label>
              <select id="edit-cat-type" name="type" class="form-control">
                <option value="article">Editorial Articles</option>
                <option value="person">People Directory</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label" for="edit-cat-color">Accent Color</label>
              <input type="color" id="edit-cat-color" name="color" class="form-control" style="height:44px; padding:4px;">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label" for="edit-cat-desc">Description</label>
            <textarea id="edit-cat-desc" name="description" rows="2" class="form-control"></textarea>
          </div>
          <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; align-items:center;">
            <div class="form-group">
              <label class="form-label" for="edit-cat-order">Sort Order</label>
              <input type="number" id="edit-cat-order" name="sort_order" class="form-control">
            </div>
            <div style="display:flex; flex-direction:column; gap:6px; padding-top:8px;">
              <label style="display:flex; align-items:center; gap:6px; font-size:12px; cursor:pointer;">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" id="edit-cat-active" name="is_active" value="1" style="accent-color:var(--primary);">
                <span>Active</span>
              </label>
              <label style="display:flex; align-items:center; gap:6px; font-size:12px; cursor:pointer;">
                <input type="hidden" name="show_in_menu" value="0">
                <input type="checkbox" id="edit-cat-menu" name="show_in_menu" value="1" style="accent-color:var(--primary);">
                <span>Show in Main Menu</span>
              </label>
              @if($userHasAllCities ?? true)
                <label style="display:flex; align-items:center; gap:6px; font-size:12px; cursor:pointer;">
                  <input type="hidden" name="is_global" value="0">
                  <input type="checkbox" id="edit-cat-global" name="is_global" value="1" style="accent-color:var(--primary);">
                  <span>Global (All Cities)</span>
                </label>
              @endif
            </div>
          </div>
          <div style="display:flex; gap:10px; margin-top:16px;">
            <button type="submit" class="btn btn-primary" style="flex:1; justify-content:center;">Save Changes</button>
            <button type="button" class="btn btn-secondary" onclick="document.getElementById('edit-category-modal').style.display='none';">Cancel</button>
          </div>
        </form>
      </div>
    </div>

    <script>
      function openCategoryEditModal(data) {
        const modal = document.getElementById('edit-category-modal');
        document.getElementById('edit-category-form').action = data.url;
        document.getElementById('edit-cat-name').value = data.name;
        document.getElementById('edit-cat-type').value = data.type;
        document.getElementById('edit-cat-color').value = data.color || '#B51622';
        document.getElementById('edit-cat-desc').value = data.description || '';
        document.getElementById('edit-cat-order').value = data.sort_order ?? 0;
        document.getElementById('edit-cat-active').checked = !!data.is_active;
        document.getElementById('edit-cat-menu').checked = !!data.show_in_menu;
        const gEl = document.getElementById('edit-cat-global');
        if (gEl) gEl.checked = !!data.is_global;
        modal.style.display = 'flex';
      }
    </script>
    @endif

  </div>

@endsection
