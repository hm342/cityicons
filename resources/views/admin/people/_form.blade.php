@php
  $isEdit = isset($person) && $person->exists;
  $canPublish = Auth::user() && Auth::user()->hasPermission('people.publish');
  $selectedCategoryIds = collect(old('category_ids', $isEdit ? $person->categories->pluck('id')->all() : []))
      ->when($isEdit && $person->category_id, fn ($c) => $c->push((int) $person->category_id))
      ->map(fn ($id) => (int) $id)
      ->unique()
      ->values()
      ->all();
  $allCategories = $categories->unique('slug')->values();
  $currentStatus = old('status', $isEdit ? $person->status : ($canPublish ? 'published' : 'draft'));
@endphp

<div style="display:grid; grid-template-columns:2fr 1fr; gap:24px; align-items:start;">

  <!-- Left: Icon Details & Key-Value Infobox Factsheet -->
  <div>
    <div class="card">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px;">
        <h2 class="card-title">Icon Details</h2>
        @if($isEdit)
          <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" target="_blank" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-arrow-up-right-from-square"></i> Preview Live
          </a>
        @endif
      </div>

      <div class="admin-grid-2">
        <div class="form-group">
          <label class="form-label" for="name">Name *</label>
          <input type="text" id="name" name="name" value="{{ old('name', $isEdit ? $person->name : '') }}" required class="form-control" style="font-size:16px; font-weight:700;" placeholder="e.g. Dr. Meera Kapoor">
        </div>
        <div class="form-group">
          <label class="form-label" for="profession">Role / Profession</label>
          <input type="text" id="profession" name="profession" value="{{ old('profession', $isEdit ? $person->profession : '') }}" class="form-control" placeholder="e.g. Master Textile Designer">
        </div>
      </div>

      <div class="admin-grid-2">
        <div class="form-group">
          <label class="form-label" for="organization">Organization / Studio</label>
          <input type="text" id="organization" name="organization" value="{{ old('organization', $isEdit ? $person->organization : '') }}" class="form-control" placeholder="e.g. Nilambagh Studio">
        </div>
        <div class="form-group">
          <label class="form-label" for="website">Official Website URL</label>
          <input type="text" id="website" name="website" value="{{ old('website', $isEdit ? $person->website : '') }}" class="form-control" placeholder="https://example.com">
        </div>
      </div>

      <div class="admin-grid-2">
        <div class="form-group">
          <label class="form-label" for="social_instagram">Instagram Profile or Handle</label>
          <input type="text" id="social_instagram" name="social_instagram" value="{{ old('social_instagram', $isEdit ? $person->social_instagram : '') }}" class="form-control" placeholder="@username or https://instagram.com/...">
        </div>
        <div class="form-group">
          <label class="form-label" for="social_linkedin">LinkedIn URL</label>
          <input type="text" id="social_linkedin" name="social_linkedin" value="{{ old('social_linkedin', $isEdit ? $person->social_linkedin : '') }}" class="form-control" placeholder="https://linkedin.com/in/...">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="tagline">Short Intro</label>
        <input type="text" id="tagline" name="tagline" value="{{ old('tagline', $isEdit ? $person->tagline : '') }}" class="form-control" placeholder="One-line highlight shown on directory cards">
      </div>

      <div class="form-group" style="margin-bottom:0;">
        <label class="form-label">Profile Description / Biography</label>
        <div id="quill-editor" data-placeholder="Write biography, achievements, and heritage context..." style="height:280px; background:#fff; font-size:15px;">{!! \App\Support\HtmlSanitizer::clean(old('bio', $isEdit ? $person->bio : '')) !!}</div>
        <input type="hidden" name="bio" id="bio-input">
      </div>
    </div>

    <!-- Key-Value Factsheet Details Builder -->
    @php
      $existingFacts = old('factsheet_labels')
          ? collect(old('factsheet_labels'))->map(fn ($lbl, $i) => ['label' => $lbl, 'value' => old('factsheet_values.' . $i, '')])->values()->all()
          : ($isEdit && is_array($person->factsheet) ? $person->factsheet : []);
      $factPresets = ['Born', 'Known For', 'Profession', 'City', 'Awards', 'Website'];
    @endphp
    <div class="card">
      <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
        <div>
          <h2 class="card-title" style="margin-bottom:4px;">
            <i class="fa-solid fa-table-list" style="color:var(--primary); margin-right:8px;"></i> Key-Value Details (Factsheet)
          </h2>
          <div class="form-text" style="margin:0;">Add custom Key &rarr; Value details shown in the Icon's sidebar profile box.</div>
        </div>
        <button type="button" class="btn btn-primary btn-sm" onclick="addPersonFactRow('', '')">
          <i class="fa-solid fa-plus"></i> Add Detail
        </button>
      </div>

      <input type="hidden" name="factsheet_submitted" value="1">

      <div style="display:flex; flex-wrap:wrap; gap:6px; margin-bottom:14px;">
        @foreach($factPresets as $preset)
          <button
            type="button"
            class="btn btn-secondary btn-sm"
            style="font-size:11px; padding:4px 9px;"
            onclick="addPersonFactRow('{{ $preset }}', '')"
          >
            + {{ $preset }}
          </button>
        @endforeach
      </div>

      <div id="person-factsheet-rows" style="display:flex; flex-direction:column; gap:10px;">
        @forelse($existingFacts as $fRow)
          <div class="person-fact-row" style="display:grid; grid-template-columns:1fr 1.6fr auto; gap:10px; align-items:center;">
            <input type="text" name="factsheet_labels[]" value="{{ $fRow['label'] ?? '' }}" placeholder="Key (e.g. Known For)" class="form-control">
            <input type="text" name="factsheet_values[]" value="{{ $fRow['value'] ?? '' }}" placeholder="Value" class="form-control">
            <div style="display:flex; gap:4px;">
              <button type="button" class="btn btn-secondary btn-sm" onclick="movePersonFactRow(this, -1)" title="Move Up" style="padding:6px 8px;"><i class="fa-solid fa-arrow-up"></i></button>
              <button type="button" class="btn btn-secondary btn-sm" onclick="movePersonFactRow(this, 1)" title="Move Down" style="padding:6px 8px;"><i class="fa-solid fa-arrow-down"></i></button>
              <button type="button" class="btn btn-danger btn-sm" onclick="removePersonFactRow(this)" title="Remove Row" style="padding:6px 9px;"><i class="fa-solid fa-xmark"></i></button>
            </div>
          </div>
        @empty
          <div id="person-factsheet-empty" style="padding:14px; border:1px dashed var(--border-color); border-radius:6px; font-size:12px; color:var(--text-muted); text-align:center;">
            No details added yet — click <strong>Add Detail</strong> or any preset above.
          </div>
        @endforelse
      </div>
    </div>

    <script>
      function addPersonFactRow(label, value) {
        var container = document.getElementById('person-factsheet-rows');
        var emptyHint = document.getElementById('person-factsheet-empty');
        if (emptyHint) emptyHint.remove();

        var row = document.createElement('div');
        row.className = 'person-fact-row';
        row.style.cssText = 'display:grid; grid-template-columns:1fr 1.6fr auto; gap:10px; align-items:center;';

        var lInput = document.createElement('input');
        lInput.type = 'text';
        lInput.name = 'factsheet_labels[]';
        lInput.value = label || '';
        lInput.placeholder = 'Key (e.g. Known For)';
        lInput.className = 'form-control';

        var vInput = document.createElement('input');
        vInput.type = 'text';
        vInput.name = 'factsheet_values[]';
        vInput.value = value || '';
        vInput.placeholder = 'Value';
        vInput.className = 'form-control';

        var actions = document.createElement('div');
        actions.style.display = 'flex';
        actions.style.gap = '4px';
        actions.innerHTML =
          '<button type="button" class="btn btn-secondary btn-sm" onclick="movePersonFactRow(this, -1)" title="Move Up" style="padding:6px 8px;"><i class="fa-solid fa-arrow-up"></i></button>' +
          '<button type="button" class="btn btn-secondary btn-sm" onclick="movePersonFactRow(this, 1)" title="Move Down" style="padding:6px 8px;"><i class="fa-solid fa-arrow-down"></i></button>' +
          '<button type="button" class="btn btn-danger btn-sm" onclick="removePersonFactRow(this)" title="Remove Row" style="padding:6px 9px;"><i class="fa-solid fa-xmark"></i></button>';

        row.appendChild(lInput);
        row.appendChild(vInput);
        row.appendChild(actions);
        container.appendChild(row);
        if (!label) { lInput.focus(); } else { vInput.focus(); }
      }

      function removePersonFactRow(btn) {
        var row = btn.closest('.person-fact-row');
        if (row) row.remove();
      }

      function movePersonFactRow(btn, dir) {
        var row = btn.closest('.person-fact-row');
        if (!row) return;
        var parent = row.parentNode;
        if (dir < 0 && row.previousElementSibling && row.previousElementSibling.classList.contains('person-fact-row')) {
          parent.insertBefore(row, row.previousElementSibling);
        } else if (dir > 0 && row.nextElementSibling && row.nextElementSibling.classList.contains('person-fact-row')) {
          parent.insertBefore(row.nextElementSibling, row);
        }
      }
    </script>
  </div>

  <!-- Right: Icon Image, Categories, City & Publish -->
  <div>
    <!-- 1. Icon Image -->
    <div class="card">
      <h2 class="card-title" style="margin-bottom:14px;">Icon Image</h2>
      <x-admin.image-upload
        name="portrait_image_file"
        :label="$isEdit ? 'Replace Icon Image' : 'Upload Icon Image'"
        :currentImage="$isEdit ? ($person->portrait_image ?: $person->cover_image) : null"
        helper="Choose a local portrait image for cards & directory (max 5 MB)."
      />
    </div>

    <!-- 2. Hero Showcase Section (Opt-in 16:9 Widescreen Cover) -->
    @php
      $showInHeroChecked = (bool) old('show_in_hero', $isEdit ? $person->show_in_hero : false);
    @endphp
    <div class="card" data-hero-card id="hero-showcase-card" style="{{ $errors->has('hero_image_file') ? 'border-color:#dc2626;' : '' }}">
      <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; margin-bottom:10px;">
        <h2 class="card-title" style="margin-bottom:0;">Feature Icon in Hero Section</h2>
        <span class="badge badge-info" style="font-size:10px;">Hero Banner</span>
      </div>

      <label style="display:flex; align-items:flex-start; gap:10px; padding:10px 12px; border:1px solid var(--border-color); border-radius:8px; background:#fafbfd; cursor:pointer; margin-bottom:12px;">
        <input
          type="checkbox"
          id="show_in_hero"
          name="show_in_hero"
          value="1"
          {{ $showInHeroChecked ? 'checked' : '' }}
          onchange="toggleHeroImageUpload(this.checked)"
          style="accent-color:var(--primary); width:16px; height:16px; margin-top:2px; flex-shrink:0;"
        >
        <span>
          <strong style="display:block; font-size:13px; color:var(--text-dark);">Feature this Icon in Hero Section</strong>
          <span style="display:block; font-size:11.5px; color:var(--text-muted); margin-top:2px;">Check this and upload a 16:9 Hero Image below to show this Icon in the Hero banner on the city page &amp; homepage.</span>
        </span>
      </label>

      <div id="hero-image-upload-wrap" data-hero-upload-panel style="{{ $showInHeroChecked ? '' : 'display:none;' }}">
        <x-admin.image-upload
          name="hero_image_file"
          :label="($isEdit && $person->hero_image) ? 'Replace Hero Image (16:9 Cover)' : 'Upload Hero Image (16:9 Cover) *'"
          :currentImage="$isEdit ? $person->hero_image : null"
          helper="Required when Feature this Icon in Hero Section is checked. Use a 16:9 landscape photo (e.g. 1920×1080)."
        />
      </div>

      <div id="hero-client-warning" style="display:none; margin-top:8px; font-size:12px; color:#b91c1c; font-weight:600;">
        Please upload a 16:9 Hero Image above before saving with &ldquo;Feature this Icon in Hero Section&rdquo; checked.
      </div>

      @error('hero_image_file')
        <div style="margin-top:8px; font-size:12px; color:#b91c1c; font-weight:600;">{{ $message }}</div>
      @enderror
    </div>

    <!-- 2. Multi-Category Selection + City + Tier -->
    <div class="card">
      <h2 class="card-title" style="margin-bottom:14px;">Categories &amp; Directory</h2>

      <input type="hidden" name="category_ids_present" value="1">

      <div class="form-group">
        <label class="form-label">Icon Categories (Select one or more)</label>
        @if($allCategories->isEmpty())
          <div style="font-size:12px; color:var(--text-muted); padding:10px; border:1px dashed var(--border-color); border-radius:6px;">
            No categories yet. <a href="{{ route('admin.categories.index') }}" style="color:var(--primary); font-weight:700;">Add Category &rarr;</a>
          </div>
        @else
          <div style="display:flex; flex-wrap:wrap; gap:8px;">
            @foreach($allCategories as $cat)
              @php $isChecked = in_array((int) $cat->id, $selectedCategoryIds, true); @endphp
              <label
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
        :selectedCityId="$isEdit ? $person->city_id : ($selectedCityId ?? null)"
        nationalLabel="All Cities (National)"
      />

      <div class="admin-grid-3" style="display:grid; grid-template-columns:repeat(3, 1fr); gap:10px; margin-bottom:14px;">
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label" for="year">List Year</label>
          <input type="number" id="year" name="year" min="2020" max="2050" value="{{ old('year', $isEdit ? $person->year : '') }}" class="form-control" placeholder="{{ date('Y') }}">
        </div>
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label" for="month">List Month</label>
          <input type="number" id="month" name="month" min="1" max="12" value="{{ old('month', $isEdit ? $person->month : '') }}" class="form-control" placeholder="1-12">
        </div>
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label" for="edition_number">Edition #</label>
          <input type="number" id="edition_number" name="edition_number" min="1" value="{{ old('edition_number', $isEdit ? $person->edition_number : '') }}" class="form-control" placeholder="1">
        </div>
      </div>

      <input type="hidden" name="type" value="{{ old('type', $isEdit ? ($person->type ?: 'icon') : 'icon') }}">
    </div>

    <!-- Gallery Images -->
    <div class="card">
      <h2 class="card-title" style="margin-bottom:8px;">Gallery Images (Optional)</h2>
      <div class="form-text" style="margin-bottom:12px;">Additional showcase portraits or studio frames on the Icon's profile page.</div>
      @if($isEdit && !empty($person->gallery_images) && is_array($person->gallery_images))
        <div style="display:grid; grid-template-columns:repeat(2, 1fr); gap:8px; margin-bottom:12px;">
          @foreach($person->gallery_images as $gImg)
            <label style="display:flex; flex-direction:column; gap:6px; border:1px solid var(--border-color); border-radius:6px; padding:6px; background:#fafbfd; cursor:pointer;">
              <img src="{{ $gImg }}" alt="Gallery frame" style="width:100%; height:64px; object-fit:cover; border-radius:4px;">
              <span style="display:flex; align-items:center; gap:5px; font-size:11px; color:#b91c1c; font-weight:600;">
                <input type="checkbox" name="remove_gallery_images[]" value="{{ $gImg }}" style="accent-color:#b91c1c;"> Remove
              </span>
            </label>
          @endforeach
        </div>
      @endif
      <input type="file" name="gallery_images_files[]" accept="image/png,image/jpeg,image/webp" multiple class="form-control" style="padding:8px;">
    </div>

    <!-- 3. Publish -->
    <div class="card">
      <h2 class="card-title" style="margin-bottom:14px;">Publish</h2>

      @if($canPublish)
        <div class="form-group">
          <label class="form-label" for="status">Status *</label>
          <select id="status" name="status" class="form-control" onchange="syncPersonSubmitLabel(this.value)">
            <option value="draft" {{ $currentStatus === 'draft' ? 'selected' : '' }}>Draft</option>
            <option value="published" {{ $currentStatus === 'published' ? 'selected' : '' }}>Published</option>
          </select>
        </div>

        <label style="display:flex; align-items:flex-start; gap:8px; cursor:pointer; font-size:13px;">
          <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $isEdit ? $person->is_featured : false) ? 'checked' : '' }} style="accent-color:var(--primary); width:16px; height:16px; margin-top:2px; flex-shrink:0;">
          <span>
            <strong style="display:block;">Highlight in Icons Directory</strong>
            <span style="display:block; font-size:11px; color:var(--text-muted); font-weight:400; margin-top:2px;">Directory priority &amp; Featured label only. To show in the Hero banner, check <em>Feature this Icon in Hero Section</em> and upload a 16:9 Hero Image above.</span>
          </span>
        </label>
      @else
        <input type="hidden" name="status" value="{{ ($isEdit && $person->status === 'published') ? 'published' : 'draft' }}">
        <div style="background:#f8fafc; border:1px solid var(--border-color); border-radius:8px; padding:12px; font-size:12px; color:var(--text-muted);">
          Profiles created by your role go to Editorial review before publishing.
        </div>
      @endif

      @php $isSponsoredChecked = (bool) old('is_sponsored', $isEdit ? ($person->is_sponsored ?? false) : false); @endphp
      <label style="display:flex; align-items:center; justify-content:space-between; gap:12px; cursor:pointer; font-size:13px; margin-top:14px; padding:10px 12px; border:1px solid var(--border-color); border-radius:8px; background:#fafbfd;">
        <span>
          <strong style="display:block;">Sponsored Tag</strong>
          <span style="display:block; font-size:11px; color:var(--text-muted); font-weight:400; margin-top:2px;">Add a Sponsored tag at the bottom of the Icon details page.</span>
        </span>
        <span style="position:relative; display:inline-flex; align-items:center; flex-shrink:0;">
          <input type="hidden" name="is_sponsored" value="0">
          <input type="checkbox" name="is_sponsored" value="1" role="switch" aria-checked="{{ $isSponsoredChecked ? 'true' : 'false' }}" {{ $isSponsoredChecked ? 'checked' : '' }} onchange="this.setAttribute('aria-checked', this.checked ? 'true' : 'false'); this.nextElementSibling.style.background = this.checked ? 'var(--primary)' : '#cbd5e1'; this.nextElementSibling.firstElementChild.style.transform = this.checked ? 'translateX(18px)' : 'translateX(0)';" style="position:absolute; opacity:0; width:42px; height:24px; margin:0; cursor:pointer; z-index:2;">
          <span aria-hidden="true" style="width:42px; height:24px; border-radius:999px; background:{{ $isSponsoredChecked ? 'var(--primary)' : '#cbd5e1' }}; transition:background 0.18s ease; padding:3px; display:inline-flex; align-items:center;">
            <span style="width:18px; height:18px; border-radius:50%; background:#ffffff; box-shadow:0 1px 3px rgba(0,0,0,0.25); transition:transform 0.18s ease; transform:{{ $isSponsoredChecked ? 'translateX(18px)' : 'translateX(0)' }};"></span>
          </span>
        </span>
      </label>

      <div style="margin-top:18px; display:flex; gap:10px;">
        <button type="submit" id="person-submit-btn" class="btn btn-primary" style="flex:1; justify-content:center; padding:12px;">
          @if(!$canPublish)
            <i class="fa-solid fa-floppy-disk"></i> Save Draft
          @elseif($currentStatus === 'published')
            <i class="fa-solid fa-cloud-arrow-up"></i> {{ $isEdit ? 'Update Published' : 'Publish Profile' }}
          @else
            <i class="fa-solid fa-floppy-disk"></i> {{ $isEdit ? 'Update Draft' : 'Save Draft' }}
          @endif
        </button>
        <a href="{{ route('admin.people.index') }}" class="btn btn-secondary">Cancel</a>
      </div>
    </div>
  </div>

</div>

<script>
  function toggleHeroImageUpload(checked) {
    const panel = document.getElementById('hero-image-upload-wrap');
    const warn = document.getElementById('hero-client-warning');
    if (panel) {
      panel.style.display = checked ? '' : 'none';
    }
    if (!checked && warn) {
      warn.style.display = 'none';
    }
  }

  (function () {
    const chk = document.getElementById('show_in_hero');
    const form = chk ? chk.closest('form') : null;
    if (!form) return;

    form.addEventListener('submit', function (e) {
      if (!chk.checked) return;
      const panel = document.getElementById('hero-image-upload-wrap');
      const warn = document.getElementById('hero-client-warning');
      const card = document.getElementById('hero-showcase-card');
      const fileInput = panel ? panel.querySelector('input[name="hero_image_file"]') : null;
      const removeChk = panel ? panel.querySelector('input[name="remove_hero_image_file"]') : null;
      const hasExisting = {{ ($isEdit && !empty($person->hero_image)) ? 'true' : 'false' }} && !(removeChk && removeChk.checked);
      const hasNewFile = fileInput && fileInput.files && fileInput.files.length > 0;

      if (!hasExisting && !hasNewFile) {
        e.preventDefault();
        toggleHeroImageUpload(true);
        if (warn) warn.style.display = 'block';
        if (card) {
          card.style.borderColor = '#dc2626';
          card.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
      }
    });
  })();

  function syncPersonSubmitLabel(statusVal) {
    const btn = document.getElementById('person-submit-btn');
    if (!btn) return;
    const isEdit = {{ $isEdit ? 'true' : 'false' }};
    if (statusVal === 'published') {
      btn.innerHTML = '<i class="fa-solid fa-cloud-arrow-up"></i> ' + (isEdit ? 'Update Published' : 'Publish Profile');
    } else {
      btn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> ' + (isEdit ? 'Update Draft' : 'Save Draft');
    }
  }
</script>
