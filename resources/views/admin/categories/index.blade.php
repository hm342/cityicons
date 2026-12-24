@extends('layouts.admin')

@section('header_title', 'Categories')

@section('content')
  @php
    $canManageCats = Auth::user() && Auth::user()->hasPermission('categories.manage');
    $canAllCities = $userHasAllCities ?? (Auth::user()?->hasAllCitiesAccess() ?? true);
  @endphp

  <div class="card">
    <div class="card-header" style="flex-wrap:wrap; gap:14px;">
      <div>
        <h2 class="card-title">Categories ({{ $categories->count() }})</h2>
        <div class="form-text">Add category names cleanly and check the categories you want in your Landing Main Menu.</div>
      </div>

      <form action="{{ route('admin.categories.index') }}" method="GET" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
        <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search categories..." style="width:200px;">
        <select name="type" class="form-control" style="width:140px;" onchange="this.form.submit()">
          <option value="">All Types</option>
          <option value="person" {{ request('type') === 'person' ? 'selected' : '' }}>Icon Directory</option>
          <option value="article" {{ request('type') === 'article' ? 'selected' : '' }}>Articles / Sections</option>
          <option value="both" {{ request('type') === 'both' ? 'selected' : '' }}>Both</option>
        </select>
        <button type="submit" class="btn btn-secondary btn-sm"><i class="fa-solid fa-magnifying-glass"></i></button>
        @if(request()->filled('search') || request()->filled('type'))
          <a href="{{ route('admin.categories.index') }}" class="btn btn-secondary btn-sm">Clear</a>
        @endif
      </form>

      @if($canManageCats)
        <button type="button" class="btn btn-primary btn-sm" onclick="openCategoryModal(null)">
          <i class="fa-solid fa-plus"></i> Add Category
        </button>
      @endif
    </div>

    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Category Name</th>
            <th>Main Menu</th>
            <th>Icons / Usage</th>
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
                <strong style="color:var(--text-dark); font-size:14px;">{{ $cat->name }}</strong>
                <div style="font-size:11px; color:var(--text-muted);">
                  <a href="{{ $catPublicUrl }}" target="_blank" style="color:var(--primary);">{{ parse_url($catPublicUrl, PHP_URL_PATH) }}</a>
                </div>
              </td>
              <td>
                @if($isGlobalCat && $canManageCats && $canAllCities)
                  <form action="{{ route('admin.categories.toggle-menu', $cat->id) }}" method="POST" style="display:inline;">
                    @csrf
                    <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer; font-size:12px; font-weight:700;">
                      <input
                        type="checkbox"
                        {{ $cat->show_in_menu ? 'checked' : '' }}
                        onchange="this.form.submit()"
                        style="accent-color:var(--primary); width:16px; height:16px; cursor:pointer;"
                      >
                      <span style="color:{{ $cat->show_in_menu ? 'var(--primary)' : 'var(--text-muted)' }};">
                        {{ $cat->show_in_menu ? 'In Menu' : 'Add to Menu' }}
                      </span>
                    </label>
                  </form>
                @elseif(!$isGlobalCat)
                  <span style="font-size:11px; color:var(--text-muted);">{{ $cat->city?->name }} Only</span>
                @else
                  <span class="badge">{{ $cat->show_in_menu ? 'In Menu' : 'Hidden' }}</span>
                @endif
              </td>
              <td>
                <span style="font-size:12px; color:var(--text-muted); white-space:nowrap;">
                  {{ $cat->people_count }} {{ \Illuminate\Support\Str::plural('Icon', $cat->people_count) }}@if(($cat->articles_count ?? 0) > 0) · {{ $cat->articles_count }} {{ \Illuminate\Support\Str::plural('Story', $cat->articles_count) }}@endif
                </span>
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
                      'type' => $cat->type ?? 'person',
                      'city_id' => $cat->city_id ? (string) $cat->city_id : '',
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
                  <form action="{{ route('admin.categories.destroy', $cat->id) }}" method="POST" style="display:inline;" data-confirm="Delete category {{ $cat->name }}?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm" title="Delete" aria-label="Delete {{ $cat->name }}">
                      <i class="fa-solid fa-trash"></i>
                    </button>
                  </form>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="4" style="text-align:center; padding:36px; color:var(--text-muted);">
                No categories added yet. Click <strong>Add Category</strong> to create your first one.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  @if($canManageCats)
    <!-- Simple Category Name Modal (No Clutter) -->
    <div id="category-modal" style="display:none; position:fixed; inset:0; background:rgba(17,17,22,0.58); z-index:9999; align-items:center; justify-content:center; padding:20px;">
      <div class="card" style="width:100%; max-width:440px; margin:0; position:relative;">
        <div class="card-header" style="margin-bottom:16px;">
          <h2 class="card-title" id="cat-modal-title">Add Category</h2>
          <button type="button" class="btn btn-secondary btn-sm" onclick="closeCategoryModal()" aria-label="Close">&times;</button>
        </div>

        <form id="category-modal-form" action="{{ route('admin.categories.store') }}" method="POST">
          @csrf
          <input type="hidden" name="_method" id="cat-modal-method" value="POST">
          <input type="hidden" name="type" id="cat-modal-type" value="person">
          <input type="hidden" name="is_active" value="1">
          <input type="hidden" name="city_id" id="cat-modal-city" value="{{ $activeCityId ? (string) $activeCityId : '' }}">

          <div class="form-group">
            <label class="form-label" for="cat-modal-name">Category Name *</label>
            <input type="text" id="cat-modal-name" name="name" required class="form-control" placeholder="e.g. Culture, Architecture, Heritage">
          </div>

          @if($canAllCities && !$activeCityId)
            <div class="form-group" style="margin-bottom:20px;">
              <label style="display:flex; align-items:center; gap:8px; font-size:13px; font-weight:600; cursor:pointer;">
                <input type="hidden" name="show_in_menu" value="0">
                <input type="checkbox" id="cat-modal-menu" name="show_in_menu" value="1" style="accent-color:var(--primary); width:16px; height:16px;">
                <span>Show in Landing Main Menu</span>
              </label>
            </div>
          @endif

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
      function openCategoryModal(data) {
        const modal = document.getElementById('category-modal');
        const form = document.getElementById('category-modal-form');
        const methodEl = document.getElementById('cat-modal-method');
        const titleEl = document.getElementById('cat-modal-title');
        const submitEl = document.getElementById('cat-modal-submit');
        const mChk = document.getElementById('cat-modal-menu');
        const cityEl = document.getElementById('cat-modal-city');
        const typeEl = document.getElementById('cat-modal-type');

        if (!data) {
          titleEl.textContent = 'Add Category';
          submitEl.textContent = 'Create Category';
          form.action = @json(route('admin.categories.store'));
          methodEl.value = 'POST';
          document.getElementById('cat-modal-name').value = '';
          if (typeEl) typeEl.value = 'person';
          if (cityEl) cityEl.value = @json($activeCityId ? (string) $activeCityId : '');
          if (mChk) mChk.checked = false;
        } else {
          titleEl.textContent = 'Edit Category';
          submitEl.textContent = 'Save Changes';
          form.action = data.url;
          methodEl.value = 'PUT';
          document.getElementById('cat-modal-name').value = data.name || '';
          if (typeEl) typeEl.value = data.type || 'person';
          if (cityEl) cityEl.value = data.city_id ?? '';
          if (mChk) mChk.checked = !!data.show_in_menu;
        }

        modal.style.display = 'flex';
        document.getElementById('cat-modal-name').focus();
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
