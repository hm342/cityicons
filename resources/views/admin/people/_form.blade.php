@php
  $isEdit = isset($person) && $person->exists;
  $canPublish = Auth::user() && Auth::user()->hasPermission('people.publish');
  $personCategories = $categories->where('type', 'person');
  $articleCategories = $categories->where('type', 'article');
  $attachedTagIds = $isEdit ? $person->tags->pluck('id')->toArray() : [];
  $currentType = old('type', $isEdit ? $person->type : 'icon');
  $currentStatus = old('status', $isEdit ? $person->status : 'draft');
@endphp

<div style="display:grid; grid-template-columns:2fr 1fr; gap:24px; align-items:start;">

  <!-- Left: Primary Profile Biography & Details -->
  <div>
    <div class="card">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px;">
        <h2 class="card-title">Profile Details</h2>
        @if($isEdit)
          <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" target="_blank" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-arrow-up-right-from-square"></i> Preview Live
          </a>
        @endif
      </div>

      <div class="form-group">
        <label class="form-label" for="name">Full Name *</label>
        <input type="text" id="name" name="name" value="{{ old('name', $isEdit ? $person->name : '') }}" required class="form-control" style="font-size:16px; font-weight:700;" placeholder="e.g. Dr. Meera Kapoor">
      </div>

      <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
        <div class="form-group">
          <label class="form-label" for="profession">Profession / Role</label>
          <input type="text" id="profession" name="profession" value="{{ old('profession', $isEdit ? $person->profession : '') }}" class="form-control" placeholder="e.g. Master Textile Designer">
        </div>
        <div class="form-group">
          <label class="form-label" for="organization">Organization / Studio</label>
          <input type="text" id="organization" name="organization" value="{{ old('organization', $isEdit ? $person->organization : '') }}" class="form-control" placeholder="e.g. Studio / Institution">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="tagline">Short One-Line Bio</label>
        <input type="text" id="tagline" name="tagline" value="{{ old('tagline', $isEdit ? $person->tagline : '') }}" class="form-control" placeholder="Brief highlight shown beneath name on directory cards">
      </div>

      <div class="form-group" style="margin-bottom:0;">
        <label class="form-label">Biography &amp; Editorial Profile</label>
        <div id="quill-editor" data-placeholder="Write biography, achievements, and heritage context..." style="height:320px; background:#fff; font-size:15px;">{!! \App\Support\HtmlSanitizer::clean(old('bio', $isEdit ? $person->bio : '')) !!}</div>
        <input type="hidden" name="bio" id="bio-input">
      </div>
    </div>

    <!-- Dynamic Wikipedia-Style Profile Factsheet Builder -->
    @php
      $existingFacts = old('factsheet_labels')
          ? collect(old('factsheet_labels'))->map(fn ($lbl, $i) => ['label' => $lbl, 'value' => old('factsheet_values.' . $i, '')])->values()->all()
          : ($isEdit && is_array($person->factsheet) ? $person->factsheet : []);
      $factPresets = ['Born', 'Education / Alma Mater', 'Known For', 'Notable Works', 'Awards & Honours', 'Years Active', 'Practice / Atelier', 'Residence'];
    @endphp
    <div class="card">
      <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
        <div>
          <h2 class="card-title" style="margin-bottom:4px;">
            <i class="fa-solid fa-table-list" style="color:var(--primary); margin-right:8px;"></i> Profile Factsheet (Infobox Card)
          </h2>
          <div class="form-text" style="margin:0;">
            Add custom sidebar facts tailored to this person (just like a Wikipedia infobox). Leave empty to use default profile summary rows.
          </div>
        </div>
        <button type="button" class="btn btn-primary btn-sm" onclick="addPersonFactRow('', '')">
          <i class="fa-solid fa-plus"></i> Add Row
        </button>
      </div>

      <input type="hidden" name="factsheet_submitted" value="1">

      <div style="display:flex; flex-wrap:wrap; gap:6px; margin-bottom:16px;">
        <span style="font-size:11px; font-weight:700; color:var(--text-muted); align-self:center; margin-right:4px;">Quick Add:</span>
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
            <input type="text" name="factsheet_labels[]" value="{{ $fRow['label'] ?? '' }}" placeholder="Field Label (e.g. Known For)" class="form-control">
            <input type="text" name="factsheet_values[]" value="{{ $fRow['value'] ?? '' }}" placeholder="Field Value (text or https://...)" class="form-control">
            <div style="display:flex; gap:4px;">
              <button type="button" class="btn btn-secondary btn-sm" onclick="movePersonFactRow(this, -1)" title="Move Up" style="padding:6px 8px;"><i class="fa-solid fa-arrow-up"></i></button>
              <button type="button" class="btn btn-secondary btn-sm" onclick="movePersonFactRow(this, 1)" title="Move Down" style="padding:6px 8px;"><i class="fa-solid fa-arrow-down"></i></button>
              <button type="button" class="btn btn-danger btn-sm" onclick="removePersonFactRow(this)" title="Remove Row" style="padding:6px 9px;"><i class="fa-solid fa-xmark"></i></button>
            </div>
          </div>
        @empty
          <div id="person-factsheet-empty" style="padding:14px; border:1px dashed var(--border-color); border-radius:6px; font-size:12px; color:var(--text-muted); text-align:center;">
            No custom factsheet rows yet — click a Quick Add chip or <strong>Add Row</strong> to customize this person's sidebar card.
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
        lInput.placeholder = 'Field Label (e.g. Known For)';
        lInput.className = 'form-control';

        var vInput = document.createElement('input');
        vInput.type = 'text';
        vInput.name = 'factsheet_values[]';
        vInput.value = value || '';
        vInput.placeholder = 'Field Value (text or https://...)';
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

    <!-- Collapsible: Monthly Archive (The List) & Social Links -->
    <div class="card">
      <details {{ ($isEdit && ($person->year || $person->month || $person->website || $person->social_instagram)) ? 'open' : '' }}>
        <summary style="cursor:pointer; font-weight:700; font-size:14px; color:var(--text-dark); list-style:none; display:flex; justify-content:space-between; align-items:center;">
          <span><i class="fa-solid fa-link" style="color:var(--primary); margin-right:8px;"></i> Monthly &ldquo;The List&rdquo; Archive, Slug &amp; Links</span>
          <span style="font-size:11px; color:var(--text-muted); font-weight:600;">Optional &middot; Click to expand</span>
        </summary>
        <div style="margin-top:18px;">
          <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:14px;">
            <div class="form-group">
              <label class="form-label" for="year">List Year</label>
              <input type="number" id="year" name="year" value="{{ old('year', $isEdit ? $person->year : '') }}" class="form-control" placeholder="e.g. {{ date('Y') }}">
            </div>
            <div class="form-group">
              <label class="form-label" for="month">List Month</label>
              <select id="month" name="month" class="form-control">
                <option value="">Not assigned</option>
                @for($m = 1; $m <= 12; $m++)
                  <option value="{{ $m }}" {{ old('month', $isEdit ? $person->month : '') == $m ? 'selected' : '' }}>
                    {{ date('F', mktime(0, 0, 0, $m, 1)) }}
                  </option>
                @endfor
              </select>
            </div>
            <div class="form-group">
              <label class="form-label" for="edition_number">Edition #</label>
              <input type="number" id="edition_number" name="edition_number" value="{{ old('edition_number', $isEdit ? $person->edition_number : '') }}" class="form-control" placeholder="Optional">
            </div>
          </div>

          <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
            <div class="form-group">
              <label class="form-label" for="slug">Custom URL Slug</label>
              <input type="text" id="slug" name="slug" value="{{ old('slug', $isEdit ? $person->slug : '') }}" class="form-control" placeholder="auto-generated-from-name">
            </div>
            <div class="form-group">
              <label class="form-label" for="sort_order">Display Order</label>
              <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $isEdit ? ($person->sort_order ?? 0) : 0) }}" class="form-control">
            </div>
          </div>

          <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:14px;">
            <div class="form-group" style="margin-bottom:0;">
              <label class="form-label" for="social_instagram">Instagram</label>
              <input type="text" id="social_instagram" name="social_instagram" value="{{ old('social_instagram', $isEdit ? $person->social_instagram : '') }}" class="form-control" placeholder="@username">
            </div>
            <div class="form-group" style="margin-bottom:0;">
              <label class="form-label" for="social_linkedin">LinkedIn</label>
              <input type="text" id="social_linkedin" name="social_linkedin" value="{{ old('social_linkedin', $isEdit ? $person->social_linkedin : '') }}" class="form-control" placeholder="https://linkedin.com/in/...">
            </div>
            <div class="form-group" style="margin-bottom:0;">
              <label class="form-label" for="website">Website</label>
              <input type="url" id="website" name="website" value="{{ old('website', $isEdit ? $person->website : '') }}" class="form-control" placeholder="https://...">
            </div>
          </div>
        </div>
      </details>
    </div>
  </div>

  <!-- Right: Directory Tier, Classification & Publishing -->
  <div>
    <!-- 1. Tier, City & Category -->
    <div class="card">
      <h2 class="card-title" style="margin-bottom:16px;">Directory Placement</h2>

      <div class="form-group">
        <label class="form-label" for="type">Directory Tier *</label>
        <select id="type" name="type" class="form-control" style="font-weight:700;">
          <option value="icon" {{ $currentType === 'icon' ? 'selected' : '' }}>Icon (Established Legend)</option>
          <option value="rising" {{ $currentType === 'rising' ? 'selected' : '' }}>Rising Star (Emerging)</option>
          <option value="voice" {{ $currentType === 'voice' ? 'selected' : '' }}>Voice (Cultural Custodian)</option>
        </select>
        <div class="form-text">Controls whether this profile appears in Icons, Rising, or Voices.</div>
      </div>

      <x-admin.city-field
        :cities="$cities"
        :selectedCityId="$isEdit ? $person->city_id : ($selectedCityId ?? null)"
        nationalLabel="National / All Cities"
      />

      <div class="form-group">
        <label class="form-label" for="category_id">Category</label>
        <select id="category_id" name="category_id" class="form-control">
          <option value="">Uncategorized</option>
          @if($personCategories->isNotEmpty())
            <optgroup label="People Directory Categories">
              @foreach($personCategories as $cat)
                <option value="{{ $cat->id }}" data-city-id="{{ $cat->city_id ?? '' }}" {{ old('category_id', $isEdit ? $person->category_id : '') == $cat->id ? 'selected' : '' }}>
                  {{ $cat->name }}{{ $cat->city ? ' (' . $cat->city->name . ')' : '' }}
                </option>
              @endforeach
            </optgroup>
          @endif
          @if($articleCategories->isNotEmpty())
            <optgroup label="Editorial Categories">
              @foreach($articleCategories as $cat)
                <option value="{{ $cat->id }}" data-city-id="{{ $cat->city_id ?? '' }}" {{ old('category_id', $isEdit ? $person->category_id : '') == $cat->id ? 'selected' : '' }}>
                  {{ $cat->name }}{{ $cat->city ? ' (' . $cat->city->name . ')' : '' }}
                </option>
              @endforeach
            </optgroup>
          @endif
        </select>
      </div>

      <div class="form-group" style="margin-bottom:0;">
        <label class="form-label">Tags</label>
        <x-admin.tag-picker :tags="$tags" :selectedIds="$attachedTagIds" />
      </div>
    </div>

    <!-- 2. Portrait -->
    <div class="card">
      <h2 class="card-title" style="margin-bottom:16px;">Portrait Photo</h2>
      <x-admin.image-upload
        name="portrait_image_file"
        :label="$isEdit ? 'Replace Portrait' : 'Upload Portrait'"
        :currentImage="$isEdit ? ($person->portrait_image ?: $person->cover_image) : null"
        helper="Recommended high-res portrait JPG, PNG, or WebP (max 5 MB)."
      />
    </div>

    <!-- 3. Role-Scoped Publish Box -->
    <div class="card">
      <h2 class="card-title" style="margin-bottom:16px;">Publish</h2>

      @if($canPublish)
        <div class="form-group">
          <label class="form-label" for="status">Status *</label>
          <select id="status" name="status" class="form-control" onchange="syncPersonSubmitLabel(this.value)">
            <option value="draft" {{ $currentStatus === 'draft' ? 'selected' : '' }}>Draft (In Review)</option>
            <option value="published" {{ $currentStatus === 'published' ? 'selected' : '' }}>Published (Live)</option>
          </select>
        </div>

        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; border-top:1px solid var(--border-color); padding-top:14px;">
          <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $isEdit ? $person->is_featured : false) ? 'checked' : '' }} style="accent-color:var(--primary); width:16px; height:16px;">
          <span>Feature in City Showcase Grid</span>
        </label>
      @else
        <input type="hidden" name="status" value="{{ ($isEdit && $person->status === 'published') ? 'published' : 'draft' }}">
        <div style="background:#f8fafc; border:1px solid var(--border-color); border-radius:8px; padding:12px; font-size:12px; color:var(--text-muted); line-height:1.5;">
          <i class="fa-solid fa-info-circle" style="color:var(--primary); margin-right:4px;"></i>
          @if($isEdit && $person->status === 'published')
            Your role can edit profile details; publishing status stays with Editors.
          @else
            Profiles added by your role are saved as <strong>Drafts</strong> for Editorial review.
          @endif
        </div>
      @endif

      <div style="margin-top:20px; display:flex; gap:10px;">
        <button type="submit" id="person-submit-btn" class="btn btn-primary" style="flex:1; justify-content:center; padding:12px;">
          @if(!$canPublish)
            <i class="fa-solid fa-floppy-disk"></i> {{ $isEdit ? 'Save Changes' : 'Save Draft' }}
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

  document.addEventListener('DOMContentLoaded', function () {
    const cityEl = document.getElementById('city_id');
    const catEl = document.getElementById('category_id');
    if (!cityEl || !catEl) return;

    function syncPersonCategoriesAndTags() {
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

    cityEl.addEventListener('change', syncPersonCategoriesAndTags);
    syncPersonCategoriesAndTags();
  });
</script>
