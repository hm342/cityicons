@php
  $isEdit = isset($kit) && $kit->exists;
@endphp

<div style="display:grid; grid-template-columns:1.7fr 1fr; gap:24px; align-items:start;">
  <div>
    <div class="card">
      <h2 class="card-title" style="margin-bottom:18px;">Media Kit Details</h2>

      <div class="admin-grid-2">
        <div class="form-group">
          <label class="form-label" for="title">Media Kit Title *</label>
          <input type="text" id="title" name="title" value="{{ old('title', $isEdit ? $kit->title : '') }}" required class="form-control" style="font-weight:700;" placeholder="e.g. 2026 Media Kit">
        </div>

        <div class="form-group">
          <label class="form-label" for="button_label">Button Label</label>
          <input type="text" id="button_label" name="button_label" value="{{ old('button_label', $isEdit ? $kit->button_label : 'Download Now') }}" class="form-control" placeholder="Download Now">
        </div>
      </div>

      <div class="form-group" style="margin-bottom:0;">
        <label class="form-label" for="description">Description Copy</label>
        <textarea id="description" name="description" rows="3" class="form-control" placeholder="e.g. Explore CityIcons' flagship city portfolios, editorial franchises, print &amp; digital launches, and key media opportunities—all in one place.">{{ old('description', $isEdit ? $kit->description : '') }}</textarea>
      </div>
    </div>

    <div class="card">
      <h2 class="card-title" style="margin-bottom:6px;">PDF Document &amp; Cover Preview Artwork</h2>
      <div class="form-text" style="margin-bottom:18px;">Upload the downloadable PDF deck and the cover/spread showcase image displayed on the right side.</div>

      <div class="admin-grid-2">
        <div class="form-group admin-upload-box" style="margin-bottom:0;" data-upload-wrapper>
          <label class="form-label" for="pdf_file">Media Kit PDF File (max 50 MB)</label>
          @if($isEdit && $kit->hasDownloadFile())
            <div style="margin-bottom:10px; padding:10px 12px; background:#f8fafc; border:1px solid var(--border-color); border-radius:6px; font-size:12px;">
              <div style="margin-bottom:6px;">
                <a href="{{ $kit->resolvedDownloadUrl() }}" target="_blank" rel="noopener noreferrer" style="color:var(--primary); font-weight:700; text-decoration:underline;">
                  <i class="fa-solid fa-file-pdf"></i> Open Current PDF
                </a>
              </div>
              <label style="display:flex; align-items:center; gap:6px; cursor:pointer; color:#991b1b;">
                <input type="checkbox" name="remove_pdf_file" value="1" style="accent-color:#dc2626;">
                <span>Remove existing PDF</span>
              </label>
            </div>
          @endif

          <label
            for="pdf_file"
            style="display:flex; align-items:center; justify-content:center; gap:10px; padding:14px 16px; border:2px dashed #cfd4e2; border-radius:10px; background:#fafbfd; cursor:pointer; font-size:13px; font-weight:600; color:var(--text-dark); transition:all 0.15s;"
          >
            <i class="fa-solid fa-file-pdf" style="color:var(--primary); font-size:16px;"></i>
            <span data-upload-filename>{{ ($isEdit && $kit->hasDownloadFile()) ? 'Choose New Local PDF File' : 'Choose PDF File from Device' }}</span>
          </label>
          <input
            type="file"
            id="pdf_file"
            name="pdf_file"
            accept="application/pdf,.pdf"
            data-local-upload
            style="display:none;"
          >
          <div class="form-text" style="margin-top:6px;">Upload a PDF file directly from your computer (max 50 MB).</div>
        </div>

        <div>
          <x-admin.image-upload
            name="cover_image_file"
            label="Cover / Spread Preview Image"
            :currentImage="$isEdit ? $kit->cover_image : null"
            helper="Wide magazine/spread cover preview shown on the right (16:10 recommended, max 5 MB)."
          />
        </div>
      </div>
    </div>
  </div>

  <div>
    <div class="card">
      <h2 class="card-title" style="margin-bottom:16px;">Visibility &amp; Ordering</h2>

      <x-admin.city-field
        :cities="$cities"
        :selectedCityId="$isEdit ? $kit->city_id : null"
        nationalLabel="All Cities · National Portal"
      />

      <div class="form-group">
        <label class="form-label" for="sort_order">Display Order</label>
        <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $isEdit ? $kit->sort_order : 1) }}" min="0" max="999" class="form-control">
      </div>

      <div class="form-group" style="border-top:1px solid var(--border-color); padding-top:14px;">
        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600;">
          <input type="checkbox" name="is_active" value="1" {{ old('is_active', $isEdit ? $kit->is_active : true) ? 'checked' : '' }} style="accent-color:var(--primary);">
          <span>Active on /advertise</span>
        </label>
      </div>

      <div style="display:flex; gap:10px;">
        <button type="submit" class="btn btn-primary" style="flex:1; justify-content:center; white-space:nowrap;">
          <i class="fa-solid fa-check"></i> {{ $isEdit ? 'Save Media Kit' : 'Create Media Kit' }}
        </button>
        <a href="{{ route('admin.media-kits.index') }}" class="btn btn-secondary" style="white-space:nowrap;">Cancel</a>
      </div>
    </div>
  </div>
</div>
