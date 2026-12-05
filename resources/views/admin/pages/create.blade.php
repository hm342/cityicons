@extends('layouts.admin')

@section('header_title', 'Create Custom Menu Page')

@section('content')
  @php $canAllCities = $userHasAllCities ?? true; @endphp

  <form action="{{ route('admin.pages.store') }}" method="POST" enctype="multipart/form-data">
    @csrf

    <div style="display:grid; grid-template-columns:1.8fr 1fr; gap:24px; align-items:start;">
      <div class="card">
        <div class="card-header">
          <h2 class="card-title">Page Identity &amp; Data Configuration</h2>
          <a href="{{ route('admin.pages.index') }}" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-arrow-left"></i> Back
          </a>
        </div>

        <div class="admin-grid-2">
          <div class="form-group">
            <label class="form-label" for="title">Page Name / Title *</label>
            <input type="text" id="title" name="title" value="{{ old('title') }}" required class="form-control" placeholder="e.g. Heritage Architecture, Top Creators">
          </div>
          <div class="form-group">
            <label class="form-label" for="slug">Custom URL Slug (Optional)</label>
            <input type="text" id="slug" name="slug" value="{{ old('slug') }}" class="form-control" placeholder="auto-generated-from-name">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="subtitle">Headline / Intro Subtitle</label>
          <input type="text" id="subtitle" name="subtitle" value="{{ old('subtitle') }}" class="form-control" placeholder="Short editorial summary shown under the page heading...">
        </div>

        <div class="admin-grid-3" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:12px;">
          <div class="form-group">
            <label class="form-label" for="content_type">What Data Should This Page Show? *</label>
            <select id="content_type" name="content_type" class="form-control" onchange="toggleCustomPageDataFields(this.value)">
              @foreach(\App\Models\CustomPage::CONTENT_TYPES as $ctKey => $ctLabel)
                <option value="{{ $ctKey }}" {{ old('content_type', 'articles_category') === $ctKey ? 'selected' : '' }}>{{ $ctLabel }}</option>
              @endforeach
            </select>
          </div>

          <div class="form-group" id="cp-limit-wrap">
            <label class="form-label" for="items_limit">Max Items to Display</label>
            <input type="number" id="items_limit" name="items_limit" value="{{ old('items_limit', 12) }}" min="1" max="48" class="form-control">
          </div>

          <div class="form-group">
            <label class="form-label" for="sort_by">Sort Order</label>
            <select id="sort_by" name="sort_by" class="form-control">
              @foreach(\App\Models\PageSection::SORT_OPTIONS as $sKey => $sLabel)
                <option value="{{ $sKey }}" {{ old('sort_by', 'latest') === $sKey ? 'selected' : '' }}>{{ $sLabel }}</option>
              @endforeach
            </select>
          </div>
        </div>

        <div class="admin-grid-2">
          <div class="form-group">
            <label class="form-label" for="meta_title">SEO Meta Title (Optional)</label>
            <input type="text" id="meta_title" name="meta_title" value="{{ old('meta_title') }}" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label" for="meta_description">SEO Meta Description (Optional)</label>
            <input type="text" id="meta_description" name="meta_description" value="{{ old('meta_description') }}" class="form-control">
          </div>
        </div>

        <div class="admin-grid-2" id="cp-filters-wrap">
          <div class="form-group" id="cp-cat-wrap">
            <label class="form-label" for="category_id">Filter by Category</label>
            <select id="category_id" name="category_id" class="form-control">
              <option value="">All Categories</option>
              @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
              @endforeach
            </select>
          </div>

          <div class="form-group" id="cp-person-wrap" style="display:none;">
            <label class="form-label" for="person_type">People Tier Filter</label>
            <select id="person_type" name="person_type" class="form-control">
              <option value="all">All Documented People</option>
              <option value="icon">Icons Only</option>
              <option value="rising">Rising Talent Only</option>
              <option value="voice">Voices Only</option>
            </select>
          </div>
        </div>

        @if($canAllCities)
          <div class="form-group" id="cp-target-cities-wrap">
            <label class="form-label">Filter Stories / People From Specific Cities (Leave empty for All Cities)</label>
            <div class="role-city-grid">
              @foreach($cities as $c)
                <label class="role-city-chip" style="padding:8px 10px;">
                  <input type="checkbox" name="target_city_ids[]" value="{{ $c->id }}" {{ is_array(old('target_city_ids')) && in_array($c->id, old('target_city_ids')) ? 'checked' : '' }}>
                  <span style="font-weight:700; font-size:12px;">{{ $c->name }}</span>
                </label>
              @endforeach
            </div>
          </div>
        @endif

        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label">Editorial Page Body / Intro Content (Optional)</label>
          <div id="quill-editor" data-placeholder="Write optional rich intro or full editorial content..." style="height:260px; background:#fff; font-size:14px;">{!! \App\Support\HtmlSanitizer::clean(old('body')) !!}</div>
          <input type="hidden" name="body" id="body-input">
        </div>
      </div>

      <div>
        <div class="card">
          <h2 class="card-title" style="margin-bottom:16px;">Publishing &amp; Menu Binding</h2>

          @if($canAllCities)
            <div class="form-group">
              <label class="form-label" for="scope">Page Availability *</label>
              <select id="scope" name="scope" class="form-control">
                @foreach(\App\Models\CustomPage::SCOPES as $sKey => $sLabel)
                  <option value="{{ $sKey }}" {{ old('scope', 'national') === $sKey ? 'selected' : '' }}>{{ $sLabel }}</option>
                @endforeach
              </select>
            </div>

            <div class="form-group">
              <label class="form-label" for="city_id">Dedicated City (Optional)</label>
              <select id="city_id" name="city_id" class="form-control">
                <option value="">National / Multi-City</option>
                @foreach($cities as $c)
                  <option value="{{ $c->id }}" {{ old('city_id', $selectedCityId ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
              </select>
            </div>

            <div style="border-top:1px solid var(--border-color); padding-top:12px; margin-bottom:16px; display:flex; flex-direction:column; gap:10px;">
              <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:12px; font-weight:700;">
                <input type="checkbox" name="add_to_main_nav" value="1" checked style="accent-color:var(--primary);">
                <span>Auto-add link to Fullscreen Main Nav</span>
              </label>
              <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:12px; font-weight:700;">
                <input type="checkbox" name="add_to_footer" value="1" style="accent-color:var(--primary);">
                <span>Auto-add link to Footer Explore Column</span>
              </label>
            </div>
          @else
            <input type="hidden" name="scope" value="city">
            <input type="hidden" name="city_id" value="{{ $activeAdminCity->id ?? $selectedCityId }}">
          @endif

          <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:700; margin-bottom:20px;">
            <input type="checkbox" name="is_active" value="1" checked style="accent-color:var(--primary);">
            <span>Active / Live Page</span>
          </label>

          <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center; padding:12px;">
            <i class="fa-solid fa-check"></i> Save Custom Page
          </button>
        </div>

        <div class="card">
          <h2 class="card-title" style="margin-bottom:16px;">Banner Image</h2>
          <x-admin.image-upload
            name="hero_image_file"
            label="Upload Page Banner"
            helper="Choose a local PNG, JPG, or WebP banner image (optional)."
          />
        </div>
      </div>
    </div>
  </form>

@endsection

@push('scripts')
<script>
  function toggleCustomPageDataFields(type) {
    const personWrap = document.getElementById('cp-person-wrap');
    const filtersWrap = document.getElementById('cp-filters-wrap');
    const limitWrap = document.getElementById('cp-limit-wrap');
    const citiesWrap = document.getElementById('cp-target-cities-wrap');

    const isCustomOnly = type === 'custom_html';
    if (filtersWrap) filtersWrap.style.display = isCustomOnly ? 'none' : 'grid';
    if (limitWrap) limitWrap.style.display = isCustomOnly ? 'none' : 'block';
    if (citiesWrap) citiesWrap.style.display = isCustomOnly ? 'none' : 'block';
    if (personWrap) personWrap.style.display = type === 'people_directory' ? 'block' : 'none';
  }
  toggleCustomPageDataFields(document.getElementById('content_type')?.value || 'articles_category');
  if (typeof initAdminQuill === 'function') initAdminQuill();
</script>
@endpush
