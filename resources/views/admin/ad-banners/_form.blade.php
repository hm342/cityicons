@php
  $isEdit = isset($banner) && $banner->exists;
@endphp

<div style="display:grid; grid-template-columns:1.8fr 1fr; gap:24px; align-items:start;">
  <div>
    <div class="card">
      <h2 class="card-title" style="margin-bottom:18px;">Campaign Identity &amp; Copy</h2>

      <div class="admin-grid-2">
        <div class="form-group">
          <label class="form-label" for="brand_name">Brand / Wordmark Title *</label>
          <input type="text" id="brand_name" name="brand_name" value="{{ old('brand_name', $isEdit ? $banner->brand_name : '') }}" required class="form-control" style="font-weight:700;" placeholder="e.g. COACH or Saurashtra Craft Studio">
        </div>

        <div class="form-group">
          <label class="form-label" for="caption">Sub-Caption / Featured Line</label>
          <input type="text" id="caption" name="caption" value="{{ old('caption', $isEdit ? $banner->caption : '') }}" class="form-control" placeholder="e.g. Autumn Heritage Collection">
        </div>
      </div>

      <div class="admin-grid-2">
        <div class="form-group">
          <label class="form-label" for="target_url">Destination URL (Opens on Click)</label>
          <input type="text" id="target_url" name="target_url" value="{{ old('target_url', $isEdit ? $banner->target_url : '/advertise') }}" class="form-control" placeholder="/advertise or https://sponsor-site.com">
          <div class="form-text">Leave as <code>/advertise</code> to open your Media Kit / Advertise With Us page, or enter any campaign URL.</div>
        </div>

        <div class="form-group">
          <label class="form-label" for="cta_label">Action Prompt Label</label>
          <input type="text" id="cta_label" name="cta_label" value="{{ old('cta_label', $isEdit ? $banner->cta_label : 'Explore') }}" class="form-control" placeholder="Explore">
        </div>
      </div>
    </div>

    <div class="card">
      <h2 class="card-title" style="margin-bottom:6px;">Visual Panels (Vogue-Style Editorial Strip)</h2>
      <div class="form-text" style="margin-bottom:18px;">Upload 1 or 2 campaign photographs side-by-side plus an optional brand logo mark.</div>

      <div class="admin-grid-2">
        <div>
          <x-admin.image-upload
            name="image_one_file"
            label="Left Campaign Image (Photo 1)"
            :currentImage="$isEdit ? $banner->image_one : null"
            helper="Landscape or 4:3 campaign visual (max 4 MB)."
          />
        </div>
        <div>
          <x-admin.image-upload
            name="image_two_file"
            label="Center Detail Image (Photo 2)"
            :currentImage="$isEdit ? $banner->image_two : null"
            helper="Optional close-up product or craft shot (max 4 MB)."
          />
        </div>
      </div>

      <div style="border-top:1px solid var(--border-color); padding-top:16px; margin-top:8px;">
        <x-admin.image-upload
          name="logo_image_file"
          label="Brand Wordmark / Logo Image (Optional)"
          :currentImage="$isEdit ? $banner->logo_image : null"
          helper="If omitted, the Brand Title renders in bold crisp typographic wordmark style."
        />
      </div>
    </div>
  </div>

  <div>
    <div class="card">
      <h2 class="card-title" style="margin-bottom:16px;">Rotation &amp; Placement</h2>

      <x-admin.city-field
        :cities="$cities"
        :selectedCityId="$isEdit ? $banner->city_id : null"
        nationalLabel="All Cities · National Portal"
      />

      <div class="form-group">
        <label class="form-label" for="placement">Placement Scope *</label>
        <select id="placement" name="placement" class="form-control">
          @foreach(\App\Models\AdBanner::PLACEMENTS as $pKey => $pLabel)
            <option value="{{ $pKey }}" {{ old('placement', $isEdit ? $banner->placement : 'all') === $pKey ? 'selected' : '' }}>{{ $pLabel }}</option>
          @endforeach
        </select>
      </div>

      <div class="form-group">
        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600;">
          <input type="checkbox" name="open_in_new_tab" value="1" {{ old('open_in_new_tab', $isEdit ? $banner->open_in_new_tab : false) ? 'checked' : '' }} style="accent-color:var(--primary);">
          <span>Open destination in a new tab</span>
        </label>
      </div>

      <div class="form-group" style="border-top:1px solid var(--border-color); padding-top:14px;">
        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600;">
          <input type="checkbox" name="is_active" value="1" {{ old('is_active', $isEdit ? $banner->is_active : true) ? 'checked' : '' }} style="accent-color:var(--primary);">
          <span>Active in Random Rotation</span>
        </label>
      </div>

      <div style="display:flex; gap:10px;">
        <button type="submit" class="btn btn-primary" style="flex:1; justify-content:center;">
          <i class="fa-solid fa-check"></i> {{ $isEdit ? 'Save Banner' : 'Create Banner' }}
        </button>
        <a href="{{ route('admin.ad-banners.index') }}" class="btn btn-secondary">Cancel</a>
      </div>
    </div>
  </div>
</div>
