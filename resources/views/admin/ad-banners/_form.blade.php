@php
  $isEdit = isset($banner) && $banner->exists;
  $currentAdType = old('ad_type', $isEdit ? ($banner->ad_type ?? 'advertise') : 'advertise');
  $selectedArticleId = old('article_id', $isEdit ? $banner->article_id : '');
@endphp

<div style="display:grid; grid-template-columns:1.8fr 1fr; gap:24px; align-items:start;">
  <div>
    <!-- 1. Choose One of the Two Advertisement Types -->
    <div class="card">
      <h2 class="card-title" style="margin-bottom:14px;">Advertisement Type</h2>

      <div class="admin-grid-2" style="margin-bottom:18px;">
        <label data-ad-card="article" style="display:flex; align-items:flex-start; gap:10px; padding:14px; border:2px solid {{ $currentAdType === 'article' ? 'var(--primary)' : 'var(--border-color)' }}; border-radius:8px; cursor:pointer; background:{{ $currentAdType === 'article' ? '#fff5f5' : '#ffffff' }};" onclick="switchAdType('article')">
          <input type="radio" name="ad_type" value="article" onchange="switchAdType('article')" {{ $currentAdType === 'article' ? 'checked' : '' }} style="accent-color:var(--primary); margin-top:3px;">
          <div>
            <strong style="display:block; font-size:14px; color:var(--text-dark);">Paid Article Promotion</strong>
            <span style="font-size:12px; color:var(--text-muted);">Choose a published article to promote. Clicking opens that story.</span>
          </div>
        </label>

        <label data-ad-card="advertise" style="display:flex; align-items:flex-start; gap:10px; padding:14px; border:2px solid {{ $currentAdType === 'advertise' ? 'var(--primary)' : 'var(--border-color)' }}; border-radius:8px; cursor:pointer; background:{{ $currentAdType === 'advertise' ? '#fff5f5' : '#ffffff' }};" onclick="switchAdType('advertise')">
          <input type="radio" name="ad_type" value="advertise" onchange="switchAdType('advertise')" {{ $currentAdType === 'advertise' ? 'checked' : '' }} style="accent-color:var(--primary); margin-top:3px;">
          <div>
            <strong style="display:block; font-size:14px; color:var(--text-dark);">Advertise With Us Banner</strong>
            <span style="font-size:12px; color:var(--text-muted);">Display a brand campaign banner that opens the Advertise With Us page.</span>
          </div>
        </label>
      </div>

      <!-- Paid Article Picker -->
      <div id="ad-paid-article-wrap" style="display:{{ $currentAdType === 'article' ? 'block' : 'none' }}; margin-bottom:18px; padding:16px; background:#f8fafc; border:1px solid var(--border-color); border-radius:8px;">
        <label class="form-label" for="article_id">Select Article to Run Paid *</label>
        <select id="article_id" name="article_id" class="form-control">
          <option value="">-- Choose Article --</option>
          @foreach($articles as $artOpt)
            <option value="{{ $artOpt->id }}" {{ (string) $selectedArticleId === (string) $artOpt->id ? 'selected' : '' }}>
              {{ $artOpt->title }} ({{ ucfirst($artOpt->status) }})
            </option>
          @endforeach
        </select>
        <div class="form-text" style="margin-bottom:0;">Automatically uses the article's cover image, heading, and link unless you override them below.</div>
      </div>

      <!-- Banner Title & Copy -->
      <div class="admin-grid-2">
        <div class="form-group">
          <label class="form-label" for="brand_name">Banner Heading <span id="brand-req-star" style="display:{{ $currentAdType === 'advertise' ? 'inline' : 'none' }};">*</span></label>
          <input type="text" id="brand_name" name="brand_name" value="{{ old('brand_name', $isEdit ? $banner->brand_name : '') }}" class="form-control" style="font-weight:700;" placeholder="e.g. Nilambagh Palace or Story Title">
        </div>

        <div class="form-group">
          <label class="form-label" for="caption">Short Sub-Caption</label>
          <input type="text" id="caption" name="caption" value="{{ old('caption', $isEdit ? $banner->caption : '') }}" class="form-control" placeholder="Short line shown beneath the heading">
        </div>
      </div>

      <div class="admin-grid-2">
        <div class="form-group">
          <label class="form-label" for="cta_label">Button Label (Optional)</label>
          <input type="text" id="cta_label" name="cta_label" value="{{ old('cta_label', $isEdit ? $banner->cta_label : 'Explore') }}" class="form-control" placeholder="Explore or Read Story">
        </div>
        <div class="form-group" id="ad-target-url-wrap" style="display:{{ $currentAdType === 'article' ? 'none' : 'block' }};">
          <label class="form-label" for="target_url">Destination URL (Optional)</label>
          <input type="text" id="target_url" name="target_url" value="{{ old('target_url', $isEdit ? $banner->target_url : '') }}" class="form-control" placeholder="/advertise or https://example.com">
          <div class="form-text" style="margin-bottom:0;">Defaults to /advertise when blank.</div>
        </div>
      </div>
    </div>

    <!-- 2. Local Campaign Images -->
    <div class="card">
      <h2 class="card-title" style="margin-bottom:6px;">Campaign Images</h2>
      <div class="form-text" style="margin-bottom:18px;">Upload 1 or 2 photos from your computer for this banner.</div>

      <div class="admin-grid-2">
        <div>
          <x-admin.image-upload
            name="image_one_file"
            label="Photo 1"
            :currentImage="$isEdit ? $banner->image_one : null"
            helper="Landscape or 4:3 visual (max 4 MB)."
          />
        </div>
        <div>
          <x-admin.image-upload
            name="image_two_file"
            label="Photo 2 (Optional)"
            :currentImage="$isEdit ? $banner->image_two : null"
            helper="Optional second showcase visual (max 4 MB)."
          />
        </div>
      </div>
    </div>
  </div>

  <!-- Right Column: Active Status & Save -->
  <div>
    <div class="card">
      <h2 class="card-title" style="margin-bottom:16px;">Visibility</h2>

      @php $currentPlacement = old('placement', $isEdit ? ($banner->placement ?? 'all') : 'all'); @endphp
      <div class="form-group">
        <label class="form-label" for="placement">Placement Scope *</label>
        <select id="placement" name="placement" class="form-control">
          @foreach(\App\Models\AdBanner::PLACEMENTS as $pKey => $pLabel)
            <option value="{{ $pKey }}" {{ $currentPlacement === $pKey ? 'selected' : '' }}>{{ $pLabel }}</option>
          @endforeach
        </select>
      </div>

      <x-admin.city-field
        :cities="$cities"
        :selectedCityId="$isEdit ? $banner->city_id : null"
        nationalLabel="All Cities (Landing Page)"
      />

      <div class="form-group" style="border-top:1px solid var(--border-color); padding-top:14px; display:flex; flex-direction:column; gap:10px;">
        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600;">
          <input type="checkbox" name="is_active" value="1" {{ old('is_active', $isEdit ? $banner->is_active : true) ? 'checked' : '' }} style="accent-color:var(--primary);">
          <span>Active in Rotation</span>
        </label>
        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600;">
          <input type="hidden" name="open_in_new_tab" value="0">
          <input type="checkbox" name="open_in_new_tab" value="1" {{ old('open_in_new_tab', $isEdit ? $banner->open_in_new_tab : false) ? 'checked' : '' }} style="accent-color:var(--primary);">
          <span>Open link in new tab</span>
        </label>
      </div>

      <div style="display:flex; gap:10px;">
        <button type="submit" class="btn btn-primary" style="flex:1; justify-content:center; white-space:nowrap;">
          <i class="fa-solid fa-check"></i> {{ $isEdit ? 'Save Ad' : 'Save Ad' }}
        </button>
        <a href="{{ route('admin.ad-banners.index') }}" class="btn btn-secondary">Cancel</a>
      </div>
    </div>
  </div>
</div>

<script>
  function switchAdType(type) {
    const articleWrap = document.getElementById('ad-paid-article-wrap');
    const urlWrap = document.getElementById('ad-target-url-wrap');
    const reqStar = document.getElementById('brand-req-star');
    const ctaInput = document.getElementById('cta_label');

    document.querySelectorAll('[data-ad-card]').forEach((card) => {
      const isSelected = card.getAttribute('data-ad-card') === type;
      card.style.borderColor = isSelected ? 'var(--primary)' : 'var(--border-color)';
      card.style.background = isSelected ? '#fff5f5' : '#ffffff';
    });

    if (articleWrap) articleWrap.style.display = type === 'article' ? 'block' : 'none';
    if (urlWrap) urlWrap.style.display = type === 'article' ? 'none' : 'block';
    if (reqStar) reqStar.style.display = type === 'advertise' ? 'inline' : 'none';
    if (ctaInput && (!ctaInput.value || ctaInput.value === 'Explore' || ctaInput.value === 'Read Story')) {
      ctaInput.value = type === 'article' ? 'Read Story' : 'Explore';
    }
  }
</script>
