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

  $contactTopics = [
      'Editorial Pitch & Story Submission',
      'Fact Correction or Profile Update',
      'Nomination Assistance',
      'Press & Cultural Events',
      'Commercial & Brand Inquiry',
      'General Feedback',
  ];
@endphp

<x-layouts.app :title="$contactTitle . ' · CITYICONS'" active="contact" :city="$city ?? null" :darkTheme="$isCity" :transparentHeader="$isCity">

  @if($isCity)
    <x-city-header :city="$city" active="contact" />
  @endif

  <div style="padding: 40px 0 88px;">
    <div class="{{ $isCity ? 'rm-container' : 'vogue-container' }}">

      <div class="{{ $isCity ? 'rm-page-header' : 'editorial-page-header' }}">
        @if(!$isCity)
          <div class="editorial-page-header__top" style="justify-content:flex-end;">
            <a href="{{ url('/') }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:underline;">
              &larr; Back to All-India Home
            </a>
          </div>
        @endif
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

      <div class="editorial-split-2col" style="margin-top:8px;">
        <!-- Interactive Contact Form -->
        <div class="editorial-light-card">
          <h2 style="font-family:var(--font-main); font-size:1.6rem; font-weight:700; letter-spacing:-0.02em; margin:0 0 8px; color:{{ $isCity ? '#fff' : 'var(--vogue-ink)' }};">
            Send a Message
          </h2>
          <p style="font-size:0.94rem; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; line-height:1.65; margin:0 0 22px;">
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
                <input id="ct_first_name" type="text" name="first_name" value="{{ old('first_name') }}" required class="editorial-form-input" placeholder="Your first name">
              </div>
              <div>
                <label class="editorial-form-label" for="ct_last_name">Last Name</label>
                <input id="ct_last_name" type="text" name="last_name" value="{{ old('last_name') }}" class="editorial-form-input" placeholder="Your last name">
              </div>
            </div>

            <div class="editorial-form-2col">
              <div>
                <label class="editorial-form-label" for="ct_email">Email Address *</label>
                <input id="ct_email" type="email" name="email" value="{{ old('email') }}" required class="editorial-form-input" placeholder="you@example.com">
              </div>
              <div>
                <label class="editorial-form-label" for="ct_company">Organization (Optional)</label>
                <input id="ct_company" type="text" name="company" value="{{ old('company') }}" class="editorial-form-input" placeholder="Publication, brand, or studio">
              </div>
            </div>

            <div style="margin-bottom:16px;">
              <label class="editorial-form-label" for="ct_topic">Subject / Inquiry Desk *</label>
              <select id="ct_topic" name="topic" required class="editorial-form-select">
                <option value="">Select topic</option>
                @foreach($contactTopics as $t)
                  <option value="{{ $t }}" {{ old('topic') === $t ? 'selected' : '' }}>{{ $t }}</option>
                @endforeach
              </select>
            </div>

            <div style="margin-bottom:20px;">
              <label class="editorial-form-label" for="ct_message">Message *</label>
              <textarea id="ct_message" name="message" rows="5" required class="editorial-form-textarea" placeholder="Share your inquiry, story context, or correction details...">{{ old('message') }}</textarea>
            </div>

            <button type="submit" class="vogue-btn-red" style="width:100%; padding:15px; border-radius:4px;">
              Send Message
            </button>
          </form>
        </div>

        <!-- Editorial & Commercial Desks Column (Open Unboxed Hairline Hierarchy) -->
        <aside style="display:flex; flex-direction:column; gap:28px;">
          <div style="border-top:1px solid {{ $isCity ? 'var(--border-dark)' : 'var(--vogue-ink)' }}; padding-top:20px;">
            <span style="display:block; font-size:0.72rem; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; color:var(--vogue-red); margin-bottom:6px;">
              Editorial Inquiries
            </span>
            <h3 style="font-family:var(--font-main); font-size:1.22rem; font-weight:700; letter-spacing:-0.015em; margin:0 0 8px; color:{{ $isCity ? '#fff' : 'var(--vogue-ink)' }};">
              General &amp; Story Desk
            </h3>
            <p style="font-size:0.94rem; line-height:1.68; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; margin:0 0 10px;">
              {{ $editorialNote }}
            </p>
            <a href="mailto:{{ $contactEmail }}" style="font-size:0.95rem; font-weight:700; text-decoration:underline;">
              {{ $contactEmail }}
            </a>
          </div>

          <div style="border-top:1px solid {{ $isCity ? 'var(--border-dark)' : 'var(--vogue-border)' }}; padding-top:20px;">
            <span style="display:block; font-size:0.72rem; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; color:{{ $isCity ? 'var(--text-dim)' : 'var(--vogue-muted)' }}; margin-bottom:6px;">
              Commercial &amp; Partnerships
            </span>
            <h3 style="font-family:var(--font-main); font-size:1.22rem; font-weight:700; letter-spacing:-0.015em; margin:0 0 8px; color:{{ $isCity ? '#fff' : 'var(--vogue-ink)' }};">
              Advertise With Us
            </h3>
            <p style="font-size:0.94rem; line-height:1.68; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; margin:0 0 12px;">
              {{ $advertiseNote }}
            </p>
            <div style="display:flex; flex-direction:column; gap:8px;">
              <a href="mailto:{{ $advertiseEmail }}" style="font-size:0.95rem; font-weight:700; text-decoration:underline;">
                {{ $advertiseEmail }}
              </a>
              <a href="{{ $advertiseUrl }}" style="font-size:0.8rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:var(--vogue-red); text-decoration:underline;">
                Open Media Kit &amp; Partnership Form &rarr;
              </a>
            </div>
          </div>

          <div style="border-top:1px solid {{ $isCity ? 'var(--border-dark)' : 'var(--vogue-border)' }}; padding-top:20px;">
            <h4 style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; margin:0 0 8px; color:{{ $isCity ? '#fff' : 'var(--vogue-ink)' }};">
              Response Window
            </h4>
            <p style="font-size:0.9rem; line-height:1.68; color:{{ $isCity ? 'var(--text-dim)' : 'var(--vogue-muted)' }}; margin:0 0 10px;">
              {{ $responseNotice }}
            </p>
            <div style="font-size:0.82rem; font-weight:600; color:{{ $isCity ? 'var(--text-dim)' : 'var(--vogue-muted)' }};">
              {{ $officeAddress }}
            </div>
          </div>
        </aside>
      </div>

    </div>
  </div>

</x-layouts.app>
