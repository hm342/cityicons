@php
  $isCity = !empty($city);
  $cName = $isCity ? (is_object($city) ? $city->name : ucfirst($city)) : 'CityIcons';
  $cSlug = $isCity ? (is_object($city) ? $city->slug : strtolower($city)) : null;
  $cityId = $isCity && is_object($city) ? $city->id : null;

  $contactTitle = !empty($siteSettings['contact_page_title']) ? $siteSettings['contact_page_title'] : 'Contact ' . ($isCity ? $cName . ' Icons' : 'CityIcons');
  $contactDek = !empty($siteSettings['contact_page_dek'])
      ? $siteSettings['contact_page_dek']
      : 'Reach out to the CityIcons editorial team for story submissions, corrections, collaborations, and inquiries.';
  $editorialNote = !empty($siteSettings['contact_editorial_note'])
      ? $siteSettings['contact_editorial_note']
      : 'For story inquiries, corrections, editorial questions and nomination assistance.';
  $advertiseNote = !empty($siteSettings['contact_advertise_note'])
      ? $siteSettings['contact_advertise_note']
      : 'For brand partnerships, sponsored storytelling and featured collaborations.';
  $responseNotice = !empty($siteSettings['contact_response_notice'])
      ? $siteSettings['contact_response_notice']
      : 'Editorial communications and nominations are reviewed systematically. Due to submission volume, we may not be able to respond individually to every pitch.';
  $officeAddress = !empty($siteSettings['contact_office_address'])
      ? $siteSettings['contact_office_address']
      : 'India · Independent Editorial Network';

  $contactEmail = !empty($siteSettings['contact_email']) ? $siteSettings['contact_email'] : 'editorial@cityicons.in';
  $advertiseEmail = !empty($siteSettings['advertise_email']) ? $siteSettings['advertise_email'] : 'advertise@cityicons.in';
  $advertiseUrl = $isCity ? url('/' . $cSlug . '/advertise') : url('/advertise');
  $nominateUrl = $isCity ? url('/' . $cSlug . '/nominate') : url('/nominate');
  $correctionsUrl = $isCity ? url('/' . $cSlug . '/policies/corrections') : url('/policies/corrections');

  $contactTopics = [
      'Editorial Pitch & Story Submission',
      'Fact Correction or Profile Update',
      'Nomination Assistance',
      'Press & Cultural Events',
      'Commercial & Brand Inquiry',
      'General Feedback',
  ];

  $inkColor = $isCity ? '#ffffff' : 'var(--vogue-ink)';
  $mutedColor = $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)';
  $borderColor = $isCity ? 'var(--border-dark)' : 'var(--vogue-border)';
@endphp

<x-layouts.app
  :title="$contactTitle . ' · CITYICONS'"
  :description="$contactDek"
  :canonical="$isCity ? url('/' . $cSlug . '/contact') : url('/contact')"
  active="contact"
  :city="$city ?? null"
  :darkTheme="$isCity"
  :transparentHeader="$isCity"
>
  @push('schema')
    <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'ContactPage', 'name' => $contactTitle, 'description' => $contactDek, 'url' => $isCity ? url('/' . $cSlug . '/contact') : url('/contact')], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
  @endpush

  @if($isCity)
    <x-slot:header>
      <x-city-header :city="$city" active="contact" />
    </x-slot:header>
  @endif

  <div style="padding: 24px 0 64px;">
    <div class="{{ $isCity ? 'rm-container' : 'vogue-container' }}">

      <div class="{{ $isCity ? 'rm-page-header' : 'editorial-page-header' }}">
        <div class="editorial-page-header__top" style="justify-content:flex-end;">
          @if($isCity)
            <a href="{{ url('/' . $cSlug) }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:underline; color:var(--text-muted);">
              &larr; Back to {{ $cName }} Edition
            </a>
          @else
            <a href="{{ url('/') }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:underline;">
              &larr; Back to All-India Home
            </a>
          @endif
        </div>
        <h1 class="{{ $isCity ? 'rm-page-header-title' : 'editorial-page-header__title' }}">{{ $contactTitle }}</h1>
        <p class="{{ $isCity ? 'rm-page-header-desc' : 'editorial-page-header__dek' }}">{{ $contactDek }}</p>
      </div>

      @if(session('success'))
        <div style="background:{{ $isCity ? '#1b3d22' : '#eef7ef' }}; border:1px solid {{ $isCity ? '#2e7d32' : '#4caf50' }}; color:{{ $isCity ? '#a5d6a7' : '#1b5e20' }}; padding:16px 24px; border-radius:4px; margin-bottom:28px; font-size:0.95rem; font-weight:600;">
          {{ session('success') }}
        </div>
      @endif

      @if($errors->any())
        <div style="background:{{ $isCity ? '#3d1c1f' : '#fdf2f2' }}; border:1px solid var(--vogue-red); color:{{ $isCity ? '#fca5a5' : '#991b1b' }}; padding:16px 24px; border-radius:4px; margin-bottom:28px; font-size:0.9rem;">
          <strong style="display:block; margin-bottom:8px;">Please check the highlighted fields below:</strong>
          <ul style="margin:0 0 0 20px; line-height:1.6;">
            @foreach($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <!-- Unified Unboxed Architectural Split Layout (Zero Mismatched Card Box) -->
      <div class="editorial-split-2col" style="margin-top:8px;">
        <!-- Left Column: Open Architectural Contact Form -->
        <section style="border-top:2px solid {{ $inkColor }}; padding-top:24px;">
          <h2 style="font-family:var(--font-main); font-size:1.65rem; font-weight:700; letter-spacing:-0.02em; margin:0 0 8px; color:{{ $inkColor }};">
            Direct Correspondence
          </h2>
          <p style="font-size:0.95rem; color:{{ $mutedColor }}; line-height:1.65; margin:0 0 28px;">
            Write directly to our editorial desk. Inquiries are logged and reviewed cleanly by our city editors.
          </p>

          <form action="{{ url('/contact') }}" method="POST">
            @csrf
            @if($cityId)
              <input type="hidden" name="city_id" value="{{ $cityId }}">
            @endif

            <div class="editorial-form-2col">
              <div>
                <label class="editorial-form-label" for="ct_first_name">First Name *</label>
                <input id="ct_first_name" type="text" name="first_name" autocomplete="given-name" value="{{ old('first_name') }}" required class="editorial-form-input" placeholder="Your first name">
                @error('first_name') <div style="color:var(--vogue-red); font-size:0.78rem; margin-top:4px;">{{ $message }}</div> @enderror
              </div>
              <div>
                <label class="editorial-form-label" for="ct_last_name">Last Name</label>
                <input id="ct_last_name" type="text" name="last_name" autocomplete="family-name" value="{{ old('last_name') }}" class="editorial-form-input" placeholder="Your last name">
              </div>
            </div>

            <div class="editorial-form-2col">
              <div>
                <label class="editorial-form-label" for="ct_email">Email Address *</label>
                <input id="ct_email" type="email" name="email" autocomplete="email" value="{{ old('email') }}" required class="editorial-form-input" placeholder="you@example.com">
                @error('email') <div style="color:var(--vogue-red); font-size:0.78rem; margin-top:4px;">{{ $message }}</div> @enderror
              </div>
              <div>
                <label class="editorial-form-label" for="ct_company">Organization (Optional)</label>
                <input id="ct_company" type="text" name="company" autocomplete="organization" value="{{ old('company') }}" class="editorial-form-input" placeholder="Publication, brand, or studio">
              </div>
            </div>

            <div style="margin-bottom:18px;">
              <label class="editorial-form-label" for="ct_topic">Subject / Inquiry Desk *</label>
              <select id="ct_topic" name="topic" required class="editorial-form-select">
                <option value="">Select topic</option>
                @foreach($contactTopics as $t)
                  <option value="{{ $t }}" {{ old('topic') === $t ? 'selected' : '' }}>{{ $t }}</option>
                @endforeach
              </select>
              @error('topic') <div style="color:var(--vogue-red); font-size:0.78rem; margin-top:4px;">{{ $message }}</div> @enderror
            </div>

            <div style="margin-bottom:24px;">
              <label class="editorial-form-label" for="ct_message">Message *</label>
              <textarea id="ct_message" name="message" rows="5" required class="editorial-form-textarea" placeholder="Share your inquiry, story context, or correction details...">{{ old('message') }}</textarea>
              @error('message') <div style="color:var(--vogue-red); font-size:0.78rem; margin-top:4px;">{{ $message }}</div> @enderror
            </div>

            @php $privacyUrl = $isCity ? url('/' . $cSlug . '/policies/privacy') : url('/policies/privacy'); @endphp
            <label style="display:flex; align-items:flex-start; gap:10px; font-size:0.86rem; line-height:1.55; color:{{ $mutedColor }}; margin-bottom:20px; cursor:pointer;">
              <input type="checkbox" name="privacy_consent" value="1" required {{ old('privacy_consent') ? 'checked' : '' }} style="margin-top:3px;">
              <span>
                I consent to CityIcons processing my contact details solely to review and reply to this message in accordance with our <a href="{{ $privacyUrl }}" target="_blank" rel="noopener" style="text-decoration:underline; font-weight:600;">Privacy Policy</a>. *
              </span>
            </label>
            @error('privacy_consent') <div style="color:var(--vogue-red); font-size:0.78rem; margin-top:-12px; margin-bottom:16px;">{{ $message }}</div> @enderror

            <button type="submit" class="vogue-btn-red" style="padding:15px 36px; border-radius:4px;">
              Send Message
            </button>
          </form>
        </section>

        <!-- Right Column: Matching Open Hairline Editorial & Commercial Desks -->
        <aside style="display:flex; flex-direction:column; gap:28px;">
          <div style="border-top:2px solid {{ $inkColor }}; padding-top:24px;">
            <h2 style="font-family:var(--font-main); font-size:1.25rem; font-weight:700; letter-spacing:-0.015em; margin:0 0 8px; color:{{ $inkColor }};">
              General &amp; Story Desk
            </h2>
            <p style="font-size:0.94rem; line-height:1.68; color:{{ $mutedColor }}; margin:0 0 12px;">
              {{ $editorialNote }}
            </p>
            <div style="display:flex; flex-direction:column; gap:8px;">
              <a href="mailto:{{ $contactEmail }}" style="font-size:0.96rem; font-weight:700; text-decoration:underline; color:{{ $inkColor }};">
                {{ $contactEmail }}
              </a>
              <div style="display:flex; gap:18px; flex-wrap:wrap; font-size:0.76rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase;">
                <a href="{{ $nominateUrl }}" style="text-decoration:underline; color:{{ $inkColor }};">Submit a Nomination &rarr;</a>
                <a href="{{ $correctionsUrl }}" style="text-decoration:underline; color:{{ $mutedColor }};">Corrections Policy &rarr;</a>
              </div>
            </div>
          </div>

          <div style="border-top:1px solid {{ $borderColor }}; padding-top:22px;">
            <h2 style="font-family:var(--font-main); font-size:1.25rem; font-weight:700; letter-spacing:-0.015em; margin:0 0 8px; color:{{ $inkColor }};">
              Advertise With Us
            </h2>
            <p style="font-size:0.94rem; line-height:1.68; color:{{ $mutedColor }}; margin:0 0 12px;">
              {{ $advertiseNote }}
            </p>
            <div style="display:flex; flex-direction:column; gap:8px;">
              <a href="mailto:{{ $advertiseEmail }}" style="font-size:0.96rem; font-weight:700; text-decoration:underline; color:{{ $inkColor }};">
                {{ $advertiseEmail }}
              </a>
              <a href="{{ $advertiseUrl }}" style="font-size:0.78rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:var(--vogue-red); text-decoration:underline;">
                Open Media Kit &amp; Partnership Form &rarr;
              </a>
            </div>
          </div>

          <div style="border-top:1px solid {{ $borderColor }}; padding-top:22px;">
            <h3 style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; margin:0 0 8px; color:{{ $inkColor }};">
              Response Window
            </h3>
            <p style="font-size:0.9rem; line-height:1.68; color:{{ $mutedColor }}; margin:0 0 10px;">
              {{ $responseNotice }}
            </p>
            <div style="font-size:0.82rem; font-weight:600; color:{{ $mutedColor }};">
              {{ $officeAddress }}
            </div>
          </div>
        </aside>
      </div>

    </div>
  </div>

</x-layouts.app>
