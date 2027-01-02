@php
  $isCity = !empty($city);
  $cName = $isCity ? (is_object($city) ? $city->name : ucfirst($city)) : 'CityIcons';
  $cSlug = $isCity ? (is_object($city) ? $city->slug : strtolower($city)) : null;
  $advertiseUrl = $isCity ? url('/' . $cSlug . '/advertise') : url('/advertise');
  $privacyUrl = $isCity ? url('/' . $cSlug . '/policies/privacy') : url('/policies/privacy');
  $contactEmail = !empty($siteSettings['contact_email']) ? $siteSettings['contact_email'] : 'editorial@cityicons.in';

  if (!isset($fieldGroups)) {
      \App\Models\NominationFormField::ensureDefaults();
      $fallbackFields = \App\Models\NominationFormField::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
      $fieldGroups = $fallbackFields->groupBy(fn ($f): string => $f->section_title ?: 'Nomination Details');
  }
@endphp

<x-layouts.app
  :title="'Nominate a Story — ' . ($isCity ? $cName . ' Icons' : 'CityIcons Network') . ' · CITYICONS'"
  :description="$isCity ? 'Nominate yourself or another individual for editorial consideration by ' . $cName . ' Icons.' : 'Nominate yourself or another inspiring individual across any CityIcons India edition.'"
  :canonical="$isCity ? url('/' . $cSlug . '/nominate') : url('/nominate')"
  :city="$city ?? null"
  :darkTheme="$isCity"
  :transparentHeader="$isCity"
>

  @if($isCity)
    <x-slot:header>
      <x-city-header :city="$city" active="nominate" />
    </x-slot:header>
  @endif

  <div style="padding: 24px 0 64px;">
    <div class="{{ $isCity ? 'rm-container' : 'vogue-container' }}">

      @if($isCity)
        <div class="rm-page-header">
          <div style="margin-bottom:10px;">
            <a href="{{ url('/' . $cSlug) }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:var(--text-dim); text-decoration:underline;">
              &larr; Back to {{ $cName }} Edition
            </a>
          </div>
          <h1 class="rm-page-header-title">Nominate a Story for {{ $cName }}</h1>
          <p class="rm-page-header-sub">Help us discover people worth documenting.</p>
          <p class="rm-page-header-desc">
            You may nominate yourself or another individual for editorial consideration by {{ $cName }} Icons. Nominations are reviewed based on city connection, body of work, verifiable achievement, contribution and lasting relevance.
          </p>
        </div>
      @else
        <div class="editorial-page-header">
          <div class="editorial-page-header__top" style="justify-content:flex-end;">
            <a href="{{ url('/') }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:underline;">
              &larr; Back to All-India Home
            </a>
          </div>
          <h1 class="editorial-page-header__title">Nominate a Story</h1>
          <p class="editorial-page-header__dek">
            Nominate yourself or another individual across any CityIcons edition. Every nomination is reviewed independently based on verifiable achievement and civic relevance.
          </p>
        </div>
      @endif

      @if(session('success'))
        <div style="background:{{ $isCity ? '#1b3d22' : '#eef7ef' }}; border:1px solid {{ $isCity ? '#2e7d32' : '#4caf50' }}; color:{{ $isCity ? '#a5d6a7' : '#1b5e20' }}; padding:16px 24px; border-radius:4px; margin-bottom:24px; font-size:0.95rem; font-weight:600;">
          {{ session('success') }}
        </div>
      @endif

      @if($errors->any())
        <div style="background:{{ $isCity ? '#3d1c1f' : '#fdf2f2' }}; border:1px solid var(--vogue-red); color:{{ $isCity ? '#fca5a5' : '#991b1b' }}; padding:16px 24px; border-radius:4px; margin-bottom:24px; font-size:0.9rem;">
          <strong style="display:block; margin-bottom:8px;">Please review the required fields below:</strong>
          <ul style="margin:0 0 0 20px; line-height:1.6;">
            @foreach($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <div class="editorial-split-2col">

        <!-- Dynamic Nomination Form -->
        <div class="editorial-light-card">
          <form action="{{ url('/nominate') }}" method="POST" enctype="multipart/form-data">
            @csrf

            @foreach($fieldGroups as $sectionTitle => $sectionFields)
              <h2 style="font-size:0.75rem; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; margin:{{ $loop->first ? '0' : '24px' }} 0 16px; border-bottom:1px solid {{ $isCity ? 'var(--border-dark)' : 'var(--vogue-border)' }}; padding-bottom:8px;">
                {{ $sectionTitle }}
              </h2>

              @php
                $nonCheckboxes = $sectionFields->where('type', '!=', 'checkbox')->values();
                $checkboxes = $sectionFields->where('type', '===', 'checkbox')->values();

                // Group sequential 'half' fields into 2-col rows
                $rows = [];
                $halfBuffer = [];
                foreach ($nonCheckboxes as $nf) {
                    if ($nf->width === 'half') {
                        $halfBuffer[] = $nf;
                        if (count($halfBuffer) === 2) {
                            $rows[] = ['mode' => 'two', 'items' => $halfBuffer];
                            $halfBuffer = [];
                        }
                    } else {
                        if (!empty($halfBuffer)) {
                            $rows[] = ['mode' => 'two', 'items' => $halfBuffer];
                            $halfBuffer = [];
                        }
                        $rows[] = ['mode' => 'single', 'items' => [$nf]];
                    }
                }
                if (!empty($halfBuffer)) {
                    $rows[] = ['mode' => 'two', 'items' => $halfBuffer];
                }
              @endphp

              @foreach($rows as $row)
                <div class="{{ $row['mode'] === 'two' ? 'editorial-form-2col' : '' }}" style="{{ $row['mode'] === 'single' ? 'margin-bottom:16px;' : '' }}">
                  @foreach($row['items'] as $field)
                    @php
                      $k = $field->field_key;
                      $reqMark = $field->is_required ? ' *' : '';
                      $defaultVal = ($k === 'city_connection' && $isCity) ? $cName : '';
                      $val = old($k, $defaultVal);
                    @endphp
                    <div>
                      <label class="editorial-form-label" for="nom_{{ $k }}">{{ $field->label }}{{ $reqMark }}</label>

                      @if($field->type === 'textarea')
                        <textarea
                          id="nom_{{ $k }}"
                          name="{{ $k }}"
                          rows="4"
                          placeholder="{{ $field->placeholder }}"
                          @if($field->is_required) required @endif
                          class="editorial-form-textarea"
                        >{{ $val }}</textarea>
                      @elseif($field->type === 'select')
                        @php
                          $opts = is_array($field->options) && count($field->options) > 0
                            ? $field->options
                            : [];
                          if (empty($opts) && $k === 'category') {
                              $catScopeCityId = $isCity && is_object($city) ? $city->id : null;
                              $opts = \App\Models\Category::forCity($catScopeCityId)
                                  ->where('is_active', true)
                                  ->orderBy('sort_order')
                                  ->orderBy('name')
                                  ->pluck('name')
                                  ->unique()
                                  ->values()
                                  ->all();
                              if (empty($opts)) {
                                  $opts = \App\Models\Category::where('is_active', true)
                                      ->orderBy('name')
                                      ->pluck('name')
                                      ->unique()
                                      ->values()
                                      ->all();
                              }
                          }
                        @endphp
                        <select
                          id="nom_{{ $k }}"
                          name="{{ $k }}"
                          @if($field->is_required) required @endif
                          class="editorial-form-select"
                        >
                          <option value="">Select {{ $field->label }}</option>
                          @foreach($opts as $opt)
                            <option value="{{ $opt }}" {{ $val === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                          @endforeach
                        </select>
                      @elseif($field->type === 'file')
                        <input
                          id="nom_{{ $k }}"
                          type="file"
                          name="{{ $k }}"
                          accept=".pdf,.jpg,.jpeg,.png,.webp"
                          @if($field->is_required) required @endif
                          class="editorial-form-input"
                        >
                      @else
                        <input
                          id="nom_{{ $k }}"
                          type="{{ in_array($field->type, ['email', 'tel', 'url'], true) ? $field->type : 'text' }}"
                          name="{{ $k }}"
                          value="{{ $val }}"
                          @if($k === 'city_connection' && !$isCity) list="nom_city_list" @endif
                          placeholder="{{ $field->placeholder }}"
                          @if($field->is_required) required @endif
                          class="editorial-form-input"
                        >
                        @if($k === 'city_connection' && !$isCity)
                          <datalist id="nom_city_list">
                            @foreach(\App\Models\City::where('is_active', true)->orderBy('name')->pluck('name') as $activeCityName)
                              <option value="{{ $activeCityName }}">
                            @endforeach
                          </datalist>
                        @endif
                      @endif

                      @if(!empty($field->helper_text))
                        <p style="font-size:0.78rem; color:{{ $isCity ? 'var(--text-dim)' : 'var(--vogue-muted)' }}; margin:5px 0 0;">
                          {{ $field->helper_text }}
                        </p>
                      @endif
                    </div>
                  @endforeach
                </div>
              @endforeach

              @if($checkboxes->isNotEmpty())
                <div class="editorial-light-panel" style="padding:20px; margin-bottom:24px; font-size:0.875rem; line-height:1.65;">
                  @foreach($checkboxes as $cb)
                    <label style="display:flex; align-items:flex-start; gap:12px; margin-bottom:{{ $loop->last ? '0' : '12px' }}; cursor:pointer;">
                      <input
                        type="checkbox"
                        name="{{ $cb->field_key }}"
                        value="1"
                        {{ old($cb->field_key) ? 'checked' : '' }}
                        @if($cb->is_required) required @endif
                        style="margin-top:4px;"
                      >
                      <span>
                        @if($cb->field_key === 'confirm_privacy')
                          I agree to the <a href="{{ $privacyUrl }}" target="_blank" rel="noopener noreferrer" style="text-decoration:underline; font-weight:600;">Privacy Policy</a> and editorial verification process.{{ $cb->is_required ? ' *' : '' }}
                        @else
                          {{ $cb->label }}{{ $cb->is_required ? ' *' : '' }}
                        @endif
                      </span>
                    </label>
                  @endforeach
                </div>
              @endif
            @endforeach

            <p style="font-size:0.8rem; line-height:1.55; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; margin:6px 0 12px;">
              <strong>Privacy Notice (DPDPA):</strong> Personal details and uploaded verification documents are stored in access-controlled storage strictly for editorial review. You may request access, correction, or erasure at <a href="mailto:{{ $contactEmail }}" style="text-decoration:underline;">{{ $contactEmail }}</a>.
            </p>

            <button type="submit" class="vogue-btn-red" style="width:100%; padding:16px; border-radius:4px; margin-top:8px;">
              Submit Nomination
            </button>
          </form>
        </div>

        <!-- Sidebar Notice -->
        <aside style="display:flex; flex-direction:column; gap:24px;">
          <div class="editorial-light-panel">
            <h2 style="font-family:{{ $isCity ? 'var(--font-sans)' : 'var(--font-didot)' }}; font-size:1.35rem; font-weight:{{ $isCity ? '700' : '500' }}; margin-bottom:12px;">
              Important Notice
            </h2>
            <p style="font-size:0.9rem; line-height:1.65; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; margin-bottom:12px;">
              CityIcons retains complete editorial independence over selection, category, framing, presentation and publication timing.
            </p>
            <p style="font-size:0.9rem; line-height:1.65; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; margin-bottom:12px;">
              A nomination is a starting point, not a guarantee of publication.
            </p>
            <p style="font-size:0.9rem; line-height:1.65; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; margin-bottom:0;">
              Commercial partnerships are handled separately through our <a href="{{ $advertiseUrl }}" style="text-decoration:underline; font-weight:700;">Advertise with Us</a> desk.
            </p>
          </div>

          <div class="editorial-light-panel">
            <h3 style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; margin-bottom:8px;">
              Need Assistance?
            </h3>
            <p style="font-size:0.875rem; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; line-height:1.6; margin:0;">
              For inquiries regarding the nomination process or editorial criteria, write to:<br>
              <a href="mailto:{{ $contactEmail }}" style="font-weight:700; text-decoration:underline;">{{ $contactEmail }}</a>
            </p>
          </div>
        </aside>

      </div>

    </div>
  </div>

</x-layouts.app>
