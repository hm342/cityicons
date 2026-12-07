@extends('layouts.admin')

@section('header_title', 'Compose New Editorial Story')

@section('content')

  <form action="{{ route('admin.articles.store') }}" method="POST" enctype="multipart/form-data">
    @csrf

    <div style="display:grid; grid-template-columns:2fr 1fr; gap:24px; align-items:start;">
      
      <!-- Main Content Column -->
      <div>
        <div class="card">
          <h2 class="card-title" style="margin-bottom:20px;">Story Content</h2>

          <div class="form-group">
            <label class="form-label" for="title">Headline / Title *</label>
            <input type="text" id="title" name="title" value="{{ old('title') }}" required class="form-control" style="font-size:16px; font-weight:700;" placeholder="e.g. The Renaissance of Handloom: Bridging Tradition and Modernity">
          </div>

          <div class="form-group">
            <label class="form-label" for="excerpt">Excerpt / Standfirst *</label>
            <textarea id="excerpt" name="excerpt" rows="3" class="form-control" placeholder="A compelling 1-2 sentence introduction that appears on cards and previews...">{{ old('excerpt') }}</textarea>
          </div>

          <div class="form-group">
            <label class="form-label">Full Story Body</label>
            <div id="quill-editor" data-placeholder="Write the complete editorial article here..." style="height:320px; background:#fff; font-size:15px;">{!! \App\Support\HtmlSanitizer::clean(old('body')) !!}</div>
            <input type="hidden" name="body" id="body-input">
          </div>
        </div>

        <!-- Author & Advanced Metadata (Collapsible) -->
        <div class="card">
          <details>
            <summary style="cursor:pointer; font-weight:800; font-size:14px; color:var(--text-dark); list-style:none; display:flex; justify-content:space-between; align-items:center;">
              <span><i class="fa-solid fa-pen-nib" style="color:var(--primary); margin-right:8px;"></i> Byline, Slug &amp; Reading Metadata</span>
              <span style="font-size:11px; color:var(--text-muted); font-weight:600;">Optional &middot; Click to expand</span>
            </summary>
            <div style="margin-top:18px;">
              <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                <div class="form-group">
                  <label class="form-label" for="author_name">Author Name</label>
                  <input type="text" id="author_name" name="author_name" value="{{ old('author_name', Auth::user()->name ?? 'CityIcons Staff') }}" class="form-control">
                </div>
                <div class="form-group">
                  <label class="form-label" for="read_time">Estimated Read Time</label>
                  <input type="text" id="read_time" name="read_time" value="{{ old('read_time', '5 min read') }}" class="form-control" placeholder="e.g. 6 min read">
                </div>
              </div>
              <div class="form-group">
                <label class="form-label" for="slug">Custom URL Slug</label>
                <input type="text" id="slug" name="slug" value="{{ old('slug') }}" class="form-control" placeholder="auto-generated-from-title">
              </div>
              <div class="form-group">
                <label class="form-label" for="author_bio">Author Bio</label>
                <input type="text" id="author_bio" name="author_bio" value="{{ old('author_bio') }}" class="form-control" placeholder="e.g. Contributing Cultural Editor">
              </div>
              <div class="form-group">
                <label class="form-label" for="meta_title">SEO Meta Title</label>
                <input type="text" id="meta_title" name="meta_title" value="{{ old('meta_title') }}" class="form-control" placeholder="Optional SEO title">
              </div>
              <div class="form-group">
                <label class="form-label" for="meta_description">SEO Meta Description</label>
                <textarea id="meta_description" name="meta_description" rows="2" class="form-control" placeholder="Concise summary for search engines...">{{ old('meta_description') }}</textarea>
              </div>
              <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                <x-admin.image-upload name="author_avatar_file" label="Author Avatar" previewShape="circle" helper="Optional author headshot" />
                <div class="form-group" style="margin-bottom:0;">
                  <label class="form-label" for="gallery_images_files">Story Gallery Images</label>
                  <input type="file" id="gallery_images_files" name="gallery_images_files[]" accept="image/*" multiple class="form-control">
                  <div class="form-text">Optional multi-image gallery from your device.</div>
                </div>
              </div>
            </div>
          </details>
        </div>
      </div>

      <!-- Sidebar Options Column -->
      <div>
        <div class="card">
          <h2 class="card-title" style="margin-bottom:16px;">Publishing Options</h2>

          <div class="form-group">
            <label class="form-label" for="status">Publication Status *</label>
            <select id="status" name="status" class="form-control">
              <option value="published" {{ old('status') === 'published' ? 'selected' : '' }}>Published (Live immediately)</option>
              <option value="draft" {{ old('status', 'draft') === 'draft' ? 'selected' : '' }}>Draft (Review state)</option>
              <option value="archived" {{ old('status') === 'archived' ? 'selected' : '' }}>Archived</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="type">Story Type *</label>
            <select id="type" name="type" class="form-control">
              <option value="article" selected>Standard Article</option>
              <option value="story">Spotlight Story</option>
              <option value="in-city">In City Local Dispatch</option>
              <option value="the-list">The List Archive Entry</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="section">Section Placement *</label>
            <select id="section" name="section" class="form-control">
              <option value="general" selected>General Editorial</option>
              <option value="icons">Icons Flagship Feature</option>
              <option value="rising">Rising Stars Spotlight</option>
            </select>
          </div>

          <div style="border-top:1px solid var(--border-color); padding-top:16px; margin-top:16px;">
            <label style="display:flex; align-items:center; gap:10px; margin-bottom:12px; cursor:pointer;">
              <input type="checkbox" name="is_cover" value="1" {{ old('is_cover') ? 'checked' : '' }} style="accent-color:var(--primary); width:18px; height:18px;">
              <div>
                <strong style="font-size:13px;">Hero Cover Feature</strong>
                <div class="form-text" style="margin:0;">Make this the massive primary homepage cover story</div>
              </div>
            </label>

            <label style="display:flex; align-items:center; gap:10px; margin-bottom:12px; cursor:pointer;">
              <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', true) ? 'checked' : '' }} style="accent-color:var(--primary); width:18px; height:18px;">
              <div>
                <strong style="font-size:13px;">Featured Story</strong>
                <div class="form-text" style="margin:0;">Pin in high-visibility homepage grids</div>
              </div>
            </label>

            <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
              <input type="checkbox" name="notify_subscribers" value="1" {{ old('notify_subscribers', true) ? 'checked' : '' }} style="accent-color:var(--primary); width:18px; height:18px;">
              <div>
                <strong style="font-size:13px;">Notify Subscribers</strong>
                <div class="form-text" style="margin:0;">Email active subscribers when published</div>
              </div>
            </label>
          </div>

          <div style="margin-top:24px;">
            <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center; padding:12px;">
              <i class="fa-solid fa-cloud-arrow-up"></i> Save &amp; Publish Story
            </button>
          </div>
        </div>

        <!-- Categorization & City -->
        <div class="card">
          <h2 class="card-title" style="margin-bottom:16px;">Classification</h2>

          <div class="form-group">
            <label class="form-label" for="category_id">Category</label>
            <select id="category_id" name="category_id" class="form-control">
              <option value="">Select Category</option>
              @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                  {{ $cat->name }}
                </option>
              @endforeach
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="city_id">City Edition</label>
            @if($activeAdminCity)
              <div style="background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:10px 14px; display:flex; align-items:center; justify-content:space-between;">
                <div>
                  <div style="font-size:11px; font-weight:700; text-transform:uppercase; color:#991b1b; letter-spacing:0.5px;">Locked by City Switcher</div>
                  <div style="font-size:13px; font-weight:700; color:#1a1a1e; margin-top:2px;">
                    <i class="fas fa-city" style="color:var(--primary); margin-right:4px;"></i> {{ $activeAdminCity->name }} ({{ $activeAdminCity->state }})
                  </div>
                </div>
                <input type="hidden" name="city_id" value="{{ $activeAdminCity->id }}">
                @if($userHasAllCities ?? true)
                  <a href="{{ route('admin.switch-city', 'all') }}" style="font-size:11px; color:#2563eb; font-weight:600; text-decoration:underline;">Switch City</a>
                @endif
              </div>
            @else
              <select id="city_id" name="city_id" class="form-control">
                <option value="">National / All Cities</option>
                @foreach($cities as $c)
                  <option value="{{ $c->id }}" {{ old('city_id', $selectedCityId ?? '') == $c->id ? 'selected' : '' }}>
                    {{ $c->name }} ({{ $c->state }})
                  </option>
                @endforeach
              </select>
            @endif
          </div>

          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label">Editorial Tags</label>
            <div style="max-height:160px; overflow-y:auto; border:1px solid var(--border-color); border-radius:6px; padding:10px; display:flex; flex-direction:column; gap:6px;">
              @forelse($tags as $tag)
                <label style="display:flex; align-items:center; gap:8px; font-size:12px; cursor:pointer;">
                  <input type="checkbox" name="tags[]" value="{{ $tag->id }}" {{ is_array(old('tags')) && in_array($tag->id, old('tags')) ? 'checked' : '' }}>
                  <span>#{{ $tag->name }}</span>
                </label>
              @empty
                <span style="font-size:12px; color:var(--text-muted);">No tags created yet.</span>
              @endforelse
            </div>
          </div>
        </div>

        <!-- Cover Image (Local Upload Only) -->
        <div class="card">
          <h2 class="card-title" style="margin-bottom:16px;">Cover Photo</h2>
          <x-admin.image-upload
            name="cover_image_file"
            label="Upload Cover Image"
            helper="Recommended: 1800×1200px high-resolution photo from your computer."
          />
        </div>

        <!-- Optional PDF Attachment -->
        <div class="card">
          <h2 class="card-title" style="margin-bottom:12px;">PDF Document (Optional)</h2>
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="pdf_file">Upload PDF</label>
            <input type="file" id="pdf_file" name="pdf_file" accept="application/pdf" class="form-control">
            <div class="form-text">Attach a downloadable/readable PDF directly to this story &amp; its selected category (max 50 MB).</div>
          </div>
        </div>

      </div>

    </div>
  </form>

@endsection

@push('scripts')
<script>
  if (typeof initAdminQuill === 'function') {
    initAdminQuill();
  }
</script>
@endpush
