@php
  $isEdit = isset($article) && $article->exists;
  $canPublish = Auth::user() && Auth::user()->hasPermission('articles.publish');
  $selectedCategoryIds = collect(old('category_ids', $isEdit ? $article->categories->pluck('id')->all() : []))
      ->when($isEdit && $article->category_id, fn ($c) => $c->push((int) $article->category_id))
      ->map(fn ($id) => (int) $id)
      ->unique()
      ->values()
      ->all();
  $allCategories = $categories->unique('slug')->values();
  $currentStatus = old('status', $isEdit ? $article->status : 'draft');
  $currentType = old('type', $isEdit ? $article->type : 'article');
  if ($currentType === 'in-bhavnagar') {
      $currentType = 'in-city';
  }
@endphp

<div style="display:grid; grid-template-columns:2fr 1fr; gap:24px; align-items:start;">

  <!-- Left: Clean Writing Canvas (Heading, Subheading, Description) -->
  <div>
    <div class="card">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px;">
        <h2 class="card-title">Article Content</h2>
        @if($isEdit)
          <a href="{{ url('/article/' . $article->id) }}" target="_blank" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-arrow-up-right-from-square"></i> Preview Live
          </a>
        @endif
      </div>

      <div class="form-group">
        <label class="form-label" for="title">Heading *</label>
        <input type="text" id="title" name="title" value="{{ old('title', $isEdit ? $article->title : '') }}" required class="form-control" style="font-size:16px; font-weight:700;" placeholder="Enter article heading">
      </div>

      <div class="form-group">
        <label class="form-label" for="excerpt">Subheading</label>
        <textarea id="excerpt" name="excerpt" rows="2" class="form-control" placeholder="Short subheading shown below the title...">{{ old('excerpt', $isEdit ? $article->excerpt : '') }}</textarea>
      </div>

      <div class="form-group" style="margin-bottom:0;">
        <label class="form-label">Description</label>
        <div id="quill-editor" data-placeholder="Write the full article or blog description..." style="height:360px; background:#fff; font-size:15px;">{!! \App\Support\HtmlSanitizer::clean(old('body', $isEdit ? $article->body : '')) !!}</div>
        <input type="hidden" name="body" id="body-input">
      </div>
    </div>
  </div>

  <!-- Right: Cover Image, Multi-Categories, City & Publish -->
  <div>
    <!-- 1. Cover Image -->
    <div class="card">
      <h2 class="card-title" style="margin-bottom:14px;">Cover Image</h2>
      <x-admin.image-upload
        name="cover_image_file"
        :label="$isEdit ? 'Replace Cover Image' : 'Upload Cover Image'"
        :currentImage="$isEdit ? $article->cover_image : null"
        helper="Choose a local PNG, JPG, or WebP cover image (max 5 MB)."
      />
    </div>

    <!-- 2. Multi-Category Selection + City + Format -->
    <div class="card">
      <h2 class="card-title" style="margin-bottom:14px;">Categories &amp; Placement</h2>

      <input type="hidden" name="category_ids_present" value="1">
      <input type="hidden" name="tags_present" value="1">

      <div class="form-group">
        <label class="form-label">Categories (Select one or more)</label>
        @if($allCategories->isEmpty())
          <div style="font-size:12px; color:var(--text-muted); padding:10px; border:1px dashed var(--border-color); border-radius:6px;">
            No categories yet. <a href="{{ route('admin.categories.index') }}" style="color:var(--primary); font-weight:700;">Add Category &rarr;</a>
          </div>
        @else
          <div id="article-categories-grid" style="display:flex; flex-wrap:wrap; gap:8px;">
            @foreach($allCategories as $cat)
              @php $isChecked = in_array((int) $cat->id, $selectedCategoryIds, true); @endphp
              <label
                data-cat-item
                data-city-id="{{ $cat->city_id ?? '' }}"
                style="display:inline-flex; align-items:center; gap:6px; padding:6px 11px; border:1px solid {{ $isChecked ? 'var(--primary)' : 'var(--border-color)' }}; background:{{ $isChecked ? '#fff5f5' : '#ffffff' }}; border-radius:999px; cursor:pointer; font-size:12px; font-weight:600;"
              >
                <input
                  type="checkbox"
                  name="category_ids[]"
                  value="{{ $cat->id }}"
                  {{ $isChecked ? 'checked' : '' }}
                  style="accent-color:var(--primary);"
                >
                <span>{{ $cat->name }}</span>
              </label>
            @endforeach
          </div>
        @endif
      </div>

      <x-admin.city-field
        :cities="$cities"
        :selectedCityId="$isEdit ? $article->city_id : ($selectedCityId ?? null)"
        nationalLabel="All Cities (National)"
      />

      <div class="form-group" style="{{ (isset($tags) && $tags->isNotEmpty()) ? '' : 'margin-bottom:0;' }}">
        <label class="form-label" for="type">Section Format</label>
        <select id="type" name="type" class="form-control">
          <option value="article" {{ $currentType === 'article' ? 'selected' : '' }}>Article</option>
          <option value="story" {{ $currentType === 'story' ? 'selected' : '' }}>Blog Story</option>
          <option value="in-city" {{ $currentType === 'in-city' ? 'selected' : '' }}>In City</option>
          <option value="the-list" {{ $currentType === 'the-list' ? 'selected' : '' }}>The List</option>
        </select>
      </div>

      @if(isset($tags) && $tags->isNotEmpty())
        @php
          $selectedArticleTagIds = array_map('intval', old('tags', $isEdit ? $article->tags->pluck('id')->all() : []));
        @endphp
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label">Tags</label>
          <div style="display:flex; flex-wrap:wrap; gap:6px;">
            @foreach($tags as $tag)
              @php $atChecked = in_array((int) $tag->id, $selectedArticleTagIds, true); @endphp
              <label style="display:inline-flex; align-items:center; gap:5px; padding:4px 10px; border:1px solid {{ $atChecked ? 'var(--primary)' : 'var(--border-color)' }}; background:{{ $atChecked ? '#fff5f5' : '#ffffff' }}; border-radius:999px; cursor:pointer; font-size:11px; font-weight:600;">
                <input type="checkbox" name="tags[]" value="{{ $tag->id }}" {{ $atChecked ? 'checked' : '' }} style="accent-color:var(--primary);">
                <span>{{ $tag->name }}</span>
              </label>
            @endforeach
          </div>
        </div>
      @endif
    </div>

    <!-- 3. Publish -->
    <div class="card">
      <h2 class="card-title" style="margin-bottom:14px;">Publish</h2>

      @if($canPublish)
        <div class="form-group">
          <label class="form-label" for="status">Status *</label>
          <select id="status" name="status" class="form-control" onchange="syncArticleSubmitLabel(this.value)">
            <option value="draft" {{ $currentStatus === 'draft' ? 'selected' : '' }}>Draft</option>
            <option value="published" {{ $currentStatus === 'published' ? 'selected' : '' }}>Published</option>
            <option value="archived" {{ $currentStatus === 'archived' ? 'selected' : '' }}>Archived</option>
          </select>
        </div>

        <div style="display:flex; flex-direction:column; gap:8px;">
          <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px;">
            <input type="checkbox" name="is_cover" value="1" {{ old('is_cover', $isEdit ? $article->is_cover : false) ? 'checked' : '' }} style="accent-color:var(--primary); width:16px; height:16px;">
            <span>Pin to Hero Banner</span>
          </label>
          <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px;">
            <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $isEdit ? $article->is_featured : false) ? 'checked' : '' }} style="accent-color:var(--primary); width:16px; height:16px;">
            <span>Feature on Homepage</span>
          </label>
        </div>
      @else
        <input type="hidden" name="status" value="{{ ($isEdit && $article->status === 'published') ? 'published' : 'draft' }}">
        <div style="background:#f8fafc; border:1px solid var(--border-color); border-radius:8px; padding:12px; font-size:12px; color:var(--text-muted);">
          Entries saved by your role go to Editorial review before publishing.
        </div>
      @endif

      <div style="margin-top:18px; display:flex; gap:10px;">
        <button type="submit" id="article-submit-btn" class="btn btn-primary" style="flex:1; justify-content:center; padding:12px;">
          @if(!$canPublish)
            <i class="fa-solid fa-floppy-disk"></i> Save Draft
          @elseif($currentStatus === 'published')
            <i class="fa-solid fa-cloud-arrow-up"></i> {{ $isEdit ? 'Update Published' : 'Publish Article' }}
          @else
            <i class="fa-solid fa-floppy-disk"></i> {{ $isEdit ? 'Update Draft' : 'Save Draft' }}
          @endif
        </button>
        <a href="{{ route('admin.articles.index') }}" class="btn btn-secondary">Cancel</a>
      </div>
    </div>
  </div>

</div>

<script>
  function syncArticleSubmitLabel(statusVal) {
    const btn = document.getElementById('article-submit-btn');
    if (!btn) return;
    const isEdit = {{ $isEdit ? 'true' : 'false' }};
    if (statusVal === 'published') {
      btn.innerHTML = '<i class="fa-solid fa-cloud-arrow-up"></i> ' + (isEdit ? 'Update Published' : 'Publish Article');
    } else if (statusVal === 'archived') {
      btn.innerHTML = '<i class="fa-solid fa-box-archive"></i> Save Archived';
    } else {
      btn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> ' + (isEdit ? 'Update Draft' : 'Save Draft');
    }
  }
</script>
