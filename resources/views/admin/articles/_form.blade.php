@php
  $isEdit = isset($article) && $article->exists;
  $canPublish = Auth::user() && Auth::user()->hasPermission('articles.publish');
  $articleCategories = $categories->where('type', 'article');
  $personCategories = $categories->where('type', 'person');
  $attachedTagIds = $isEdit ? $article->tags->pluck('id')->toArray() : [];
  $currentStatus = old('status', $isEdit ? $article->status : 'draft');
  $currentType = old('type', $isEdit ? $article->type : 'article');
  if ($currentType === 'in-bhavnagar') {
      $currentType = 'in-city';
  }
@endphp

<div style="display:grid; grid-template-columns:2fr 1fr; gap:24px; align-items:start;">

  <!-- Left: Primary Writing Canvas -->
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
        <label class="form-label" for="title">Headline *</label>
        <input type="text" id="title" name="title" value="{{ old('title', $isEdit ? $article->title : '') }}" required class="form-control" style="font-size:16px; font-weight:700;" placeholder="Enter headline">
      </div>

      <div class="form-group">
        <label class="form-label" for="excerpt">Short Summary (Optional)</label>
        <textarea id="excerpt" name="excerpt" rows="2" class="form-control" placeholder="1-2 sentence standfirst shown on article cards...">{{ old('excerpt', $isEdit ? $article->excerpt : '') }}</textarea>
      </div>

      <div class="form-group" style="margin-bottom:0;">
        <label class="form-label">Full Article Body</label>
        <div id="quill-editor" data-placeholder="Write your article or editorial story..." style="height:340px; background:#fff; font-size:15px;">{!! \App\Support\HtmlSanitizer::clean(old('body', $isEdit ? $article->body : '')) !!}</div>
        <input type="hidden" name="body" id="body-input">
      </div>
    </div>

    <!-- Collapsible: Optional PDF & Gallery Photos -->
    <div class="card">
      <details {{ ($isEdit && ($article->pdf_path || !empty($article->gallery_images))) ? 'open' : '' }}>
        <summary style="cursor:pointer; font-weight:700; font-size:14px; color:var(--text-dark); list-style:none; display:flex; justify-content:space-between; align-items:center;">
          <span><i class="fa-solid fa-paperclip" style="color:var(--primary); margin-right:8px;"></i> Optional PDF Document &amp; Gallery</span>
          <span style="font-size:11px; color:var(--text-muted); font-weight:600;">Click to expand</span>
        </summary>

        <div style="margin-top:18px; display:flex; flex-direction:column; gap:18px;">
          <div>
            @if($isEdit && $article->pdf_path)
              <div style="background:#f8fafc; border:1px solid var(--border-color); border-radius:6px; padding:10px 12px; margin-bottom:10px; display:flex; align-items:center; justify-content:space-between; gap:8px;">
                <a href="{{ asset(ltrim($article->pdf_path, '/')) }}" target="_blank" style="font-size:12px; font-weight:600; color:var(--primary); text-decoration:underline;">
                  <i class="fa-solid fa-file-pdf"></i> Current PDF Attached
                </a>
                <label style="display:flex; align-items:center; gap:6px; font-size:11px; cursor:pointer; color:#b91c1c;">
                  <input type="checkbox" name="remove_pdf_file" value="1">
                  <span>Remove PDF</span>
                </label>
              </div>
            @endif
            <label class="form-label" for="pdf_file">{{ ($isEdit && $article->pdf_path) ? 'Replace PDF' : 'Attach PDF (Optional)' }}</label>
            <input type="file" id="pdf_file" name="pdf_file" accept="application/pdf" class="form-control">
            <div class="form-text">Downloadable/readable PDF attached to this story and its selected category (max 50 MB).</div>
          </div>

          <div style="border-top:1px solid var(--border-color); padding-top:16px;">
            <label class="form-label" for="gallery_images_files">Story Gallery Photos (Optional)</label>
            @if($isEdit && is_array($article->gallery_images) && count($article->gallery_images) > 0)
              <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(90px, 1fr)); gap:10px; margin-bottom:12px;">
                @foreach($article->gallery_images as $gImg)
                  <label style="display:flex; flex-direction:column; gap:4px; border:1px solid var(--border-color); border-radius:6px; padding:4px; background:#fafbfd; cursor:pointer;">
                    <img src="{{ $gImg }}" alt="" style="width:100%; height:64px; object-fit:cover; border-radius:4px;">
                    <span style="display:flex; align-items:center; gap:4px; font-size:10px; color:#b91c1c; font-weight:600;">
                      <input type="checkbox" name="remove_gallery_images[]" value="{{ $gImg }}"> Remove
                    </span>
                  </label>
                @endforeach
              </div>
            @endif
            <input type="file" id="gallery_images_files" name="gallery_images_files[]" accept="image/*" multiple class="form-control">
          </div>
        </div>
      </details>
    </div>

    <!-- Collapsible: Author Byline, Slug & SEO -->
    <div class="card">
      <details>
        <summary style="cursor:pointer; font-weight:700; font-size:14px; color:var(--text-dark); list-style:none; display:flex; justify-content:space-between; align-items:center;">
          <span><i class="fa-solid fa-pen-nib" style="color:var(--primary); margin-right:8px;"></i> Author, URL Slug &amp; SEO Options</span>
          <span style="font-size:11px; color:var(--text-muted); font-weight:600;">Optional &middot; Click to expand</span>
        </summary>
        <div style="margin-top:18px;">
          <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <div class="form-group">
              <label class="form-label" for="author_name">Author Name</label>
              <input type="text" id="author_name" name="author_name" value="{{ old('author_name', $isEdit ? $article->author_name : (Auth::user()->name ?? 'CityIcons Staff')) }}" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="read_time">Read Time</label>
              <input type="text" id="read_time" name="read_time" value="{{ old('read_time', $isEdit ? $article->read_time : '5 min read') }}" class="form-control" placeholder="e.g. 6 min read">
            </div>
          </div>

          <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <div class="form-group">
              <label class="form-label" for="slug">URL Slug</label>
              <input type="text" id="slug" name="slug" value="{{ old('slug', $isEdit ? $article->slug : '') }}" class="form-control" placeholder="auto-generated-from-headline">
            </div>
            <div class="form-group">
              <label class="form-label" for="section">Spotlight Slot</label>
              <select id="section" name="section" class="form-control">
                <option value="general" {{ old('section', $isEdit ? $article->section : 'general') === 'general' ? 'selected' : '' }}>Standard Feed</option>
                <option value="icons" {{ old('section', $isEdit ? $article->section : '') === 'icons' ? 'selected' : '' }}>Icons Spotlight</option>
                <option value="rising" {{ old('section', $isEdit ? $article->section : '') === 'rising' ? 'selected' : '' }}>Rising Spotlight</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="author_bio">Author Bio</label>
            <input type="text" id="author_bio" name="author_bio" value="{{ old('author_bio', $isEdit ? $article->author_bio : '') }}" class="form-control" placeholder="e.g. Contributing Cultural Editor">
          </div>

          <x-admin.image-upload
            name="author_avatar_file"
            label="Author Photo"
            :currentImage="$isEdit ? $article->author_avatar : null"
            previewShape="circle"
            helper="Optional author headshot"
          />

          <div class="form-group" style="margin-top:16px;">
            <label class="form-label" for="meta_title">SEO Title</label>
            <input type="text" id="meta_title" name="meta_title" value="{{ old('meta_title', $isEdit ? $article->meta_title : '') }}" class="form-control" placeholder="Optional SEO title">
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="meta_description">SEO Description</label>
            <textarea id="meta_description" name="meta_description" rows="2" class="form-control" placeholder="Summary for search engines...">{{ old('meta_description', $isEdit ? $article->meta_description : '') }}</textarea>
          </div>
        </div>
      </details>
    </div>
  </div>

  <!-- Right: Focused Document Settings -->
  <div>
    <!-- 1. Category, City & Format (Most Important) -->
    <div class="card">
      <h2 class="card-title" style="margin-bottom:16px;">Category &amp; Placement</h2>

      <x-admin.city-field
        :cities="$cities"
        :selectedCityId="$isEdit ? $article->city_id : ($selectedCityId ?? null)"
        nationalLabel="National / All Cities"
      />

      <div class="form-group">
        <label class="form-label" for="category_id">Category</label>
        <select id="category_id" name="category_id" class="form-control">
          <option value="">Uncategorized</option>
          @if($articleCategories->isNotEmpty())
            <optgroup label="Editorial Categories">
              @foreach($articleCategories as $cat)
                <option value="{{ $cat->id }}" data-city-id="{{ $cat->city_id ?? '' }}" {{ old('category_id', $isEdit ? $article->category_id : '') == $cat->id ? 'selected' : '' }}>
                  {{ $cat->name }}{{ $cat->city ? ' (' . $cat->city->name . ')' : '' }}
                </option>
              @endforeach
            </optgroup>
          @endif
          @if($personCategories->isNotEmpty())
            <optgroup label="Other Categories">
              @foreach($personCategories as $cat)
                <option value="{{ $cat->id }}" data-city-id="{{ $cat->city_id ?? '' }}" {{ old('category_id', $isEdit ? $article->category_id : '') == $cat->id ? 'selected' : '' }}>
                  {{ $cat->name }}{{ $cat->city ? ' (' . $cat->city->name . ')' : '' }}
                </option>
              @endforeach
            </optgroup>
          @endif
        </select>
        <div class="form-text">Determines which Category page displays this article.</div>
      </div>

      <div class="form-group">
        <label class="form-label" for="type">Format *</label>
        <select id="type" name="type" class="form-control">
          <option value="article" {{ $currentType === 'article' ? 'selected' : '' }}>Article (Main News &amp; Features)</option>
          <option value="story" {{ $currentType === 'story' ? 'selected' : '' }}>Blog / Feature Story</option>
          <option value="in-city" {{ $currentType === 'in-city' ? 'selected' : '' }}>In City Dispatch (Events &amp; Places)</option>
          <option value="the-list" {{ $currentType === 'the-list' ? 'selected' : '' }}>The List Entry</option>
        </select>
      </div>

      <div class="form-group" style="margin-bottom:0;">
        <label class="form-label">Tags</label>
        <x-admin.tag-picker :tags="$tags" :selectedIds="$attachedTagIds" />
      </div>
    </div>

    <!-- 2. Cover Photo -->
    <div class="card">
      <h2 class="card-title" style="margin-bottom:16px;">Cover Photo</h2>
      <x-admin.image-upload
        name="cover_image_file"
        :label="$isEdit ? 'Replace Cover Image' : 'Upload Cover Image'"
        :currentImage="$isEdit ? $article->cover_image : null"
        helper="Recommended 1800×1200px JPG, PNG, or WebP (max 5 MB)."
      />
    </div>

    <!-- 3. Role-Scoped Publishing Controls -->
    <div class="card">
      <h2 class="card-title" style="margin-bottom:16px;">Publish</h2>

      @if($canPublish)
        <div class="form-group">
          <label class="form-label" for="status">Status *</label>
          <select id="status" name="status" class="form-control" onchange="syncArticleSubmitLabel(this.value)">
            <option value="draft" {{ $currentStatus === 'draft' ? 'selected' : '' }}>Draft (Review Only)</option>
            <option value="published" {{ $currentStatus === 'published' ? 'selected' : '' }}>Published (Live on Site)</option>
            <option value="archived" {{ $currentStatus === 'archived' ? 'selected' : '' }}>Archived</option>
          </select>
        </div>

        <div style="border-top:1px solid var(--border-color); padding-top:14px; display:flex; flex-direction:column; gap:10px;">
          <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px;">
            <input type="checkbox" name="is_cover" value="1" {{ old('is_cover', $isEdit ? $article->is_cover : false) ? 'checked' : '' }} style="accent-color:var(--primary); width:16px; height:16px;">
            <span>Pin to Hero Cover Slide</span>
          </label>

          <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px;">
            <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $isEdit ? $article->is_featured : false) ? 'checked' : '' }} style="accent-color:var(--primary); width:16px; height:16px;">
            <span>Feature on Homepage</span>
          </label>

          <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px;">
            <input type="checkbox" name="notify_subscribers" value="1" {{ ($isEdit && $article->notified_at) ? 'disabled' : (old('notify_subscribers') ? 'checked' : '') }} style="accent-color:var(--primary); width:16px; height:16px;">
            <span>
              {{ ($isEdit && $article->notified_at) ? 'Notified on ' . $article->notified_at->format('M d, Y') : 'Notify Subscribers on Publish' }}
            </span>
          </label>
        </div>
      @else
        <input type="hidden" name="status" value="{{ ($isEdit && $article->status === 'published') ? 'published' : 'draft' }}">
        <div style="background:#f8fafc; border:1px solid var(--border-color); border-radius:8px; padding:12px; font-size:12px; color:var(--text-muted); line-height:1.5;">
          <i class="fa-solid fa-info-circle" style="color:var(--primary); margin-right:4px;"></i>
          @if($isEdit && $article->status === 'published')
            Your role can update the text and media of this live article; publishing controls remain with Editors.
          @else
            Entries created by your role are saved as <strong>Drafts</strong> for Editorial review before going live.
          @endif
        </div>
      @endif

      <div style="margin-top:20px; display:flex; gap:10px;">
        <button type="submit" id="article-submit-btn" class="btn btn-primary" style="flex:1; justify-content:center; padding:12px;">
          @if(!$canPublish)
            <i class="fa-solid fa-floppy-disk"></i> {{ $isEdit ? 'Save Changes' : 'Save Draft' }}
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

  document.addEventListener('DOMContentLoaded', function () {
    const cityEl = document.getElementById('city_id');
    const catEl = document.getElementById('category_id');
    if (!cityEl || !catEl) return;

    function syncCategoriesAndTagsByCity() {
      const selectedCity = cityEl.value || '';
      catEl.querySelectorAll('option[value]').forEach((opt) => {
        if (!opt.value) return;
        const optCity = opt.dataset.cityId || '';
        const visible = !optCity || !selectedCity || optCity === selectedCity;
        opt.hidden = !visible;
        if (!visible && opt.selected) catEl.value = '';
      });
      document.querySelectorAll('[data-tag-item]').forEach((tagEl) => {
        const tCity = tagEl.dataset.cityId || '';
        const visible = !tCity || !selectedCity || tCity === selectedCity;
        tagEl.dataset.cityHidden = visible ? '0' : '1';
        tagEl.style.display = visible ? 'inline-flex' : 'none';
      });
    }

    cityEl.addEventListener('change', syncCategoriesAndTagsByCity);
    syncCategoriesAndTagsByCity();
  });
</script>
