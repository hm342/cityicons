@extends('layouts.admin')

@section('header_title', 'Edit Custom Page: ' . $page->title)

@section('content')
  @php $canAllCities = $userHasAllCities ?? true; @endphp

  <form action="{{ route('admin.pages.update', $page->id) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <div style="display:grid; grid-template-columns:1.8fr 1fr; gap:24px; align-items:start;">
      <div class="card">
        <div class="card-header">
          <h2 class="card-title">Edit Page Identity &amp; Data</h2>
          <div style="display:flex; gap:8px;">
            <a href="{{ $page->resolveUrl() }}" target="_blank" class="btn btn-secondary btn-sm">
              <i class="fa-solid fa-arrow-up-right-from-square"></i> Preview
            </a>
            <a href="{{ route('admin.pages.index') }}" class="btn btn-secondary btn-sm">
              <i class="fa-solid fa-arrow-left"></i> Back
            </a>
          </div>
        </div>

        <div class="admin-grid-2">
          <div class="form-group">
            <label class="form-label" for="title">Page Name / Title *</label>
            <input type="text" id="title" name="title" value="{{ old('title', $page->title) }}" required class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label" for="slug">Custom URL Slug</label>
            <input type="text" id="slug" name="slug" value="{{ old('slug', $page->slug) }}" class="form-control">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="subtitle">Headline / Intro Subtitle</label>
          <input type="text" id="subtitle" name="subtitle" value="{{ old('subtitle', $page->subtitle) }}" class="form-control">
        </div>

        <div class="admin-grid-3" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:12px;">
          <div class="form-group">
            <label class="form-label" for="content_type">What Data Should This Page Show? *</label>
            <select id="content_type" name="content_type" class="form-control" onchange="toggleCustomPageDataFields(this.value)">
              @foreach(\App\Models\CustomPage::CONTENT_TYPES as $ctKey => $ctLabel)
                <option value="{{ $ctKey }}" {{ old('content_type', $page->content_type) === $ctKey ? 'selected' : '' }}>{{ $ctLabel }}</option>
              @endforeach
            </select>
          </div>

          <div class="form-group" id="cp-limit-wrap">
            <label class="form-label" for="items_limit">Max Items to Display</label>
            <input type="number" id="items_limit" name="items_limit" value="{{ old('items_limit', $page->items_limit ?? 12) }}" min="1" max="48" class="form-control">
          </div>

          <div class="form-group">
            <label class="form-label" for="sort_by">Sort Order</label>
            <select id="sort_by" name="sort_by" class="form-control">
              @foreach(\App\Models\PageSection::SORT_OPTIONS as $sKey => $sLabel)
                <option value="{{ $sKey }}" {{ old('sort_by', $page->sort_by ?? 'latest') === $sKey ? 'selected' : '' }}>{{ $sLabel }}</option>
              @endforeach
            </select>
          </div>
        </div>

        <div class="admin-grid-2">
          <div class="form-group">
            <label class="form-label" for="meta_title">SEO Meta Title (Optional)</label>
            <input type="text" id="meta_title" name="meta_title" value="{{ old('meta_title', $page->meta_title) }}" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label" for="meta_description">SEO Meta Description (Optional)</label>
            <input type="text" id="meta_description" name="meta_description" value="{{ old('meta_description', $page->meta_description) }}" class="form-control">
          </div>
        </div>

        <div class="admin-grid-2" id="cp-filters-wrap">
          <div class="form-group" id="cp-cat-wrap">
            <label class="form-label" for="category_id">Filter by Category</label>
            <select id="category_id" name="category_id" class="form-control">
              <option value="">All Categories</option>
              @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ old('category_id', $page->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
              @endforeach
            </select>
          </div>

          <div class="form-group" id="cp-person-wrap" style="display:none;">
            <label class="form-label" for="person_type">People Tier Filter</label>
            <select id="person_type" name="person_type" class="form-control">
              <option value="all" {{ old('person_type', $page->person_type) === 'all' ? 'selected' : '' }}>All Documented People</option>
              <option value="icon" {{ old('person_type', $page->person_type) === 'icon' ? 'selected' : '' }}>Icons Only</option>
              <option value="rising" {{ old('person_type', $page->person_type) === 'rising' ? 'selected' : '' }}>Rising Talent Only</option>
              <option value="voice" {{ old('person_type', $page->person_type) === 'voice' ? 'selected' : '' }}>Voices Only</option>
            </select>
          </div>
        </div>

        @if($canAllCities)
          @php $selectedTargetCities = old('target_city_ids', $page->target_city_ids ?? []); @endphp
          <div class="form-group" id="cp-target-cities-wrap">
            <label class="form-label">Filter Stories / People From Specific Cities</label>
            <div class="role-city-grid">
              @foreach($cities as $c)
                <label class="role-city-chip" style="padding:8px 10px;">
                  <input type="checkbox" name="target_city_ids[]" value="{{ $c->id }}" {{ in_array($c->id, $selectedTargetCities) ? 'checked' : '' }}>
                  <span style="font-weight:700; font-size:12px;">{{ $c->name }}</span>
                </label>
              @endforeach
            </div>
          </div>
        @endif

        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label">Editorial Page Body / Intro Content</label>
          <div id="quill-editor" data-placeholder="Write optional rich intro or full editorial content..." style="height:260px; background:#fff; font-size:14px;">{!! \App\Support\HtmlSanitizer::clean(old('body', $page->body)) !!}</div>
          <input type="hidden" name="body" id="body-input">
        </div>
      </div>

      <div>
        <div class="card">
          <h2 class="card-title" style="margin-bottom:16px;">Publishing Scope</h2>

          @if($canAllCities)
            <div class="form-group">
              <label class="form-label" for="scope">Page Availability *</label>
              <select id="scope" name="scope" class="form-control">
                @foreach(\App\Models\CustomPage::SCOPES as $sKey => $sLabel)
                  <option value="{{ $sKey }}" {{ old('scope', $page->scope) === $sKey ? 'selected' : '' }}>{{ $sLabel }}</option>
                @endforeach
              </select>
            </div>

            <div class="form-group">
              <label class="form-label" for="city_id">Dedicated City (Optional)</label>
              <select id="city_id" name="city_id" class="form-control">
                <option value="">National / Multi-City</option>
                @foreach($cities as $c)
                  <option value="{{ $c->id }}" {{ old('city_id', $page->city_id) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
              </select>
            </div>
          @else
            <input type="hidden" name="scope" value="city">
            <input type="hidden" name="city_id" value="{{ $page->city_id }}">
          @endif

          <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:700; margin-bottom:20px;">
            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $page->is_active) ? 'checked' : '' }} style="accent-color:var(--primary);">
            <span>Active / Live Page</span>
          </label>

          <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center; padding:12px;">
            <i class="fa-solid fa-check"></i> Update Custom Page
          </button>
        </div>

        <div class="card">
          <h2 class="card-title" style="margin-bottom:16px;">Banner Image</h2>
          <x-admin.image-upload
            name="hero_image_file"
            label="Replace Page Banner"
            :currentImage="$page->hero_image"
            helper="Choose a local PNG, JPG, or WebP banner image."
          />
        </div>
      </div>
    </div>
  </form>

  <div style="margin-top:28px;">
    <x-admin.sections-manager
      :sections="$sections ?? collect()"
      :storeRoute="route('admin.pages.sections.store', $page->id)"
      :updateRoutePattern="route('admin.pages.sections.update', ['id' => $page->id, 'sectionId' => '__ID__'])"
      :toggleRoutePattern="route('admin.pages.sections.toggle', ['id' => $page->id, 'sectionId' => '__ID__'])"
      :moveRoutePattern="route('admin.pages.sections.move', ['id' => $page->id, 'sectionId' => '__ID__'])"
      :destroyRoutePattern="route('admin.pages.sections.destroy', ['id' => $page->id, 'sectionId' => '__ID__'])"
      :categories="$categories"
      :cities="$cities"
      :articles="$articles ?? collect()"
      heading="Multi-Section Page Builder (Stack Independent Sections Below Header)"
    />
  </div>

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
