@extends('layouts.admin')

@section('header_title', 'Categories')

@section('content')
  @php
    $canManageCats = Auth::user() && Auth::user()->hasPermission('categories.manage');
    $canAllCities = $userHasAllCities ?? (Auth::user()?->hasAllCitiesAccess() ?? true);
    $activeType = request('type');
  @endphp

  <div class="card">
    <div class="card-header" style="flex-wrap:wrap; gap:14px;">
      <div>
        <h2 class="card-title">Categories ({{ $categories->count() }})</h2>
        <div class="form-text">Organize stories, people directories, and National Main Menu hubs.</div>
      </div>

      <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
        <div style="display:flex; gap:6px;">
          <a href="{{ route('admin.categories.index') }}" class="btn btn-sm {{ !$activeType ? 'btn-primary' : 'btn-secondary' }}">All</a>
          <a href="{{ route('admin.categories.index', ['type' => 'article']) }}" class="btn btn-sm {{ $activeType === 'article' ? 'btn-primary' : 'btn-secondary' }}">Articles &amp; Blogs</a>
          <a href="{{ route('admin.categories.index', ['type' => 'person']) }}" class="btn btn-sm {{ $activeType === 'person' ? 'btn-primary' : 'btn-secondary' }}">People Directory</a>
        </div>

        @if($canManageCats)
          <button type="button" class="btn btn-primary btn-sm" onclick="openCategoryModal(null)">
            <i class="fa-solid fa-plus"></i> Add Category
          </button>
        @endif
      </div>
    </div>

    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Category</th>
            <th>Used For</th>
            <th>City Scope</th>
            <th>Usage</th>
            <th>National Menu</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($categories as $cat)
            @php
              $catPublicUrl = $cat->city
                ? url('/' . $cat->city->slug . '/category/' . $cat->slug)
                : url('/category/' . $cat->slug);
              $isGlobalCat = $cat->city_id === null;
            @endphp
            <tr>
              <td>
                <div style="display:flex; align-items:center; gap:10px;">
                  <span style="display:inline-block; width:14px; height:14px; border-radius:50%; background:{{ $cat->color ?? '#B51622' }}; border:1px solid rgba(0,0,0,0.12); flex-shrink:0;"></span>
                  <div>
                    <strong style="color:var(--text-dark); font-size:14px;">{{ $cat->name }}</strong>
                    @if(!$cat->is_active)
                      <span class="badge badge-warning" style="margin-left:6px; font-size:10px;">Inactive</span>
                    @endif
                    <div style="font-size:11px; color:var(--text-muted);">
                      <a href="{{ $catPublicUrl }}" target="_blank" style="color:var(--primary);">{{ parse_url($catPublicUrl, PHP_URL_PATH) }}</a>
                    </div>
                  </div>
                </div>
              </td>
              <td>
                <span class="badge" style="background:#f4f4f7; color:#333;">
                  {{ $cat->type === 'person' ? 'Icons & People' : 'Articles & Blogs' }}
                </span>
              </td>
              <td>
                @if($cat->city)
                  <span class="badge" style="background:var(--primary-light); color:var(--primary-dark); font-weight:700;">
                    <i class="fas fa-city" style="font-size:9px; margin-right:3px;"></i> {{ $cat->city->name }}
                  </span>
                @else
                  <span class="badge" style="background:#e5e7eb; color:#374151; font-weight:600;">
                    All Cities (Global)
                  </span>
                @endif
              </td>
              <td>
                <span style="font-size:12px; color:var(--text-muted); white-space:nowrap;">
                  {{ $cat->articles_count }} Stories &middot; {{ $cat->people_count }} Profiles
                </span>
              </td>
              <td>
                @if($isGlobalCat && $canManageCats && $canAllCities)
                  <form action="{{ route('admin.categories.toggle-menu', $cat->id) }}" method="POST" style="display:inline;">
                    @csrf
                    <button
                      type="submit"
                      class="btn btn-sm {{ $cat->show_in_menu ? 'btn-primary' : 'btn-secondary' }}"
                      style="font-size:11px; padding:4px 10px; white-space:nowrap;"
                      title="Toggle visibility in National Main Menu"
                    >
                      <i class="fa-solid {{ $cat->show_in_menu ? 'fa-check' : 'fa-minus' }}"></i>
                      {{ $cat->show_in_menu ? 'In Menu' : 'Hidden' }}
                    </button>
                  </form>
                @elseif(!$isGlobalCat)
                  <span style="font-size:11px; color:var(--text-muted);">City Only</span>
                @else
                  <span class="badge">{{ $cat->show_in_menu ? 'In Menu' : 'Hidden' }}</span>
                @endif
              </td>
              <td style="text-align:right; white-space:nowrap;">
                <a href="{{ $catPublicUrl }}" target="_blank" class="btn btn-secondary btn-sm" title="View Public Hub">
                  <i class="fa-solid fa-arrow-up-right-from-square"></i>
                </a>
                @if($canManageCats)
                  @php
                    $catEditPayload = [
                      'url' => route('admin.categories.update', $cat->id),
                      'name' => $cat->name,
                      'type' => $cat->type,
                      'city_id' => $cat->city_id ? (string) $cat->city_id : '',
                      'color' => $cat->color ?? '#B51622',
                      'description' => $cat->description ?? '',
                      'sort_order' => (int) ($cat->sort_order ?? 0),
                      'is_active' => (bool) $cat->is_active,
                      'show_in_menu' => (bool) $cat->show_in_menu,
                    ];
                  @endphp
                  <button
                    type="button"
                    class="btn btn-secondary btn-sm"
                    title="Edit Category"
                    data-edit="{{ json_encode($catEditPayload) }}"
                    onclick="openCategoryModal(JSON.parse(this.dataset.edit))"
                  >
                    <i class="fa-solid fa-pen-to-square"></i>
                  </button>
                  <form action="{{ route('admin.categories.destroy', $cat->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Delete category {{ addslashes($cat->name) }}?');">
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
              <td colspan="6" style="text-align:center; padding:36px; color:var(--text-muted);">
                No categories found in this workspace.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  @if($canManageCats)
    <!-- Clean Shared Add / Edit Category Modal -->
    <div id="category-modal" style="display:none; position:fixed; inset:0; background:rgba(17,17,22,0.58); z-index:9999; align-items:center; justify-content:center; padding:20px;">
      <div class="card" style="width:100%; max-width:520px; margin:0; position:relative; max-height:92vh; overflow-y:auto;">
        <div class="card-header" style="margin-bottom:16px;">
          <h2 class="card-title" id="cat-modal-title">Add Category</h2>
          <button type="button" class="btn btn-secondary btn-sm" onclick="closeCategoryModal()" aria-label="Close">&times;</button>
        </div>

        <form id="category-modal-form" action="{{ route('admin.categories.store') }}" method="POST">
          @csrf
          <input type="hidden" name="_method" id="cat-modal-method" value="POST">

          <div class="form-group">
            <label class="form-label" for="cat-modal-name">Category Name *</label>
            <input type="text" id="cat-modal-name" name="name" required class="form-control" placeholder="e.g. Architecture, Beauty, Heritage">
          </div>

          <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
            <div class="form-group">
              <label class="form-label" for="cat-modal-type">Used For *</label>
              <select id="cat-modal-type" name="type" class="form-control">
                <option value="article">Articles &amp; Blogs</option>
                <option value="person">Icons &amp; People Directory</option>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label" for="cat-modal-city">City Scope</label>
              <select id="cat-modal-city" name="city_id" class="form-control" onchange="syncMenuCheckboxVisibility()">
                @if($canAllCities)
                  <option value="">All Cities (Global)</option>
                @endif
                @foreach($cities as $cOpt)
                  <option value="{{ $cOpt->id }}" {{ (!$canAllCities || $activeCityId === $cOpt->id) ? 'selected' : '' }}>
                    {{ $cOpt->name }} Only
                  </option>
                @endforeach
              </select>
            </div>
          </div>

          <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
            <div class="form-group">
              <label class="form-label" for="cat-modal-order">Menu Order</label>
              <input type="number" id="cat-modal-order" name="sort_order" value="0" class="form-control">
            </div>

            <div class="form-group">
              <label class="form-label" for="cat-modal-color">Accent Color</label>
              <input type="color" id="cat-modal-color" name="color" value="#B51622" class="form-control" style="height:42px; padding:4px;">
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="cat-modal-desc">Description</label>
            <textarea id="cat-modal-desc" name="description" rows="2" class="form-control" placeholder="Brief summary shown on the category landing page"></textarea>
          </div>

          <div style="display:flex; flex-direction:column; gap:10px; margin-bottom:20px;">
            <label style="display:flex; align-items:center; gap:8px; font-size:13px; cursor:pointer;">
              <input type="hidden" name="is_active" value="0">
              <input type="checkbox" id="cat-modal-active" name="is_active" value="1" checked style="accent-color:var(--primary);">
              <span>Visible on Public Site</span>
            </label>

            @if($canAllCities)
              <label id="cat-modal-menu-wrap" style="display:flex; align-items:center; gap:8px; font-size:13px; cursor:pointer;">
                <input type="hidden" name="show_in_menu" value="0">
                <input type="checkbox" id="cat-modal-menu" name="show_in_menu" value="1" style="accent-color:var(--primary);">
                <span>Show in National Main Menu</span>
              </label>
            @endif
          </div>

          <div style="display:flex; gap:10px;">
            <button type="submit" id="cat-modal-submit" class="btn btn-primary" style="flex:1; justify-content:center; padding:11px;">
              Create Category
            </button>
            <button type="button" class="btn btn-secondary" onclick="closeCategoryModal()">Cancel</button>
          </div>
        </form>
      </div>
    </div>

    <script>
      function syncMenuCheckboxVisibility() {
        const citySel = document.getElementById('cat-modal-city');
        const menuWrap = document.getElementById('cat-modal-menu-wrap');
        if (!citySel || !menuWrap) return;
        const isGlobal = citySel.value === '';
        menuWrap.style.display = isGlobal ? 'flex' : 'none';
        if (!isGlobal) {
          const chk = document.getElementById('cat-modal-menu');
          if (chk) chk.checked = false;
        }
      }

      function openCategoryModal(data) {
        const modal = document.getElementById('category-modal');
        const form = document.getElementById('category-modal-form');
        const methodEl = document.getElementById('cat-modal-method');
        const titleEl = document.getElementById('cat-modal-title');
        const submitEl = document.getElementById('cat-modal-submit');
        const citySel = document.getElementById('cat-modal-city');

        if (!data) {
          titleEl.textContent = 'Add Category';
          submitEl.textContent = 'Create Category';
          form.action = @json(route('admin.categories.store'));
          methodEl.value = 'POST';
          document.getElementById('cat-modal-name').value = '';
          document.getElementById('cat-modal-type').value = 'article';
          document.getElementById('cat-modal-color').value = '#B51622';
          document.getElementById('cat-modal-desc').value = '';
          document.getElementById('cat-modal-order').value = 0;
          document.getElementById('cat-modal-active').checked = true;
          const mChk = document.getElementById('cat-modal-menu');
          if (mChk) mChk.checked = false;
          if (citySel) {
            citySel.value = @json($activeCityId ? (string) $activeCityId : '');
          }
        } else {
          titleEl.textContent = 'Edit Category';
          submitEl.textContent = 'Save Changes';
          form.action = data.url;
          methodEl.value = 'PUT';
          document.getElementById('cat-modal-name').value = data.name || '';
          document.getElementById('cat-modal-type').value = data.type || 'article';
          document.getElementById('cat-modal-color').value = data.color || '#B51622';
          document.getElementById('cat-modal-desc').value = data.description || '';
          document.getElementById('cat-modal-order').value = data.sort_order ?? 0;
          document.getElementById('cat-modal-active').checked = !!data.is_active;
          const mChk = document.getElementById('cat-modal-menu');
          if (mChk) mChk.checked = !!data.show_in_menu;
          if (citySel) citySel.value = data.city_id ?? '';
        }

        syncMenuCheckboxVisibility();
        modal.style.display = 'flex';
      }

      function openCategoryEditModal(data) {
        return openCategoryModal(data);
      }

      function closeCategoryModal() {
        document.getElementById('category-modal').style.display = 'none';
      }
    </script>
  @endif
@endsection
