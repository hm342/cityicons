@php
  $isCity = !empty($city);
  $cName = $isCity ? (is_object($city) ? $city->name : ucfirst($city)) : 'CityIcons';
  $cSlug = $isCity ? (is_object($city) ? $city->slug : strtolower($city)) : null;
  $cityId = $isCity && is_object($city) ? $city->id : null;

  $advertiseEmail = !empty($siteSettings['advertise_email']) ? $siteSettings['advertise_email'] : 'advertise@cityicons.in';
  $privacyUrl = $isCity ? url('/' . $cSlug . '/policies/privacy') : url('/policies/privacy');
  $brandsUrl = $isCity ? url('/' . $cSlug . '/featured-brands') : url('/featured-brands');

  $advHeadline = !empty($siteSettings['advertise_hero_title'])
      ? $siteSettings['advertise_hero_title']
      : ($isCity ? "Partner With {$cName} Icons" : 'Partner With CityIcons India');
  $advDek = !empty($siteSettings['advertise_hero_dek'])
      ? $siteSettings['advertise_hero_dek']
      : 'Connect your brand with discerning readers, civic patrons, design studios, and cultural leaders across India’s flagship and regional editions.';
  $advIntro = !empty($siteSettings['advertise_kit_intro'])
      ? $siteSettings['advertise_kit_intro']
      : 'Discover how bespoke storytelling, quarterly print & digital magazine placements, and curated city gatherings can elevate your brand with editorial integrity.';
  $kitUrl = !empty($siteSettings['advertise_media_kit_url']) ? \App\Support\HtmlSanitizer::safeUrl($siteSettings['advertise_media_kit_url']) : null;
  $disclosureText = !empty($siteSettings['disclosure_text'])
      ? $siteSettings['disclosure_text']
      : 'Commercial partnerships are clearly distinguished from independent editorial journalism. Partnership sponsorship never influences CityIcons Icon or Rising selection.';

  $topics = [
      'Advertising',
      'Brand Storytelling & Studio',
      'Magazine Print & Digital Placements',
      'City Salons & Live Events',
      'Insights & Custom Research',
      'Licensing & Reprints',
      'Media Kit Request',
      'Other Commercial Partnership',
  ];

  $inkColor = $isCity ? '#ffffff' : 'var(--vogue-ink)';
  $mutedColor = $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)';
  $borderColor = $isCity ? 'var(--border-dark)' : 'var(--vogue-border)';
  $kitSurface = $isCity ? '#1c1c20' : '#f7f6f3';
  $cardSurface = $isCity ? '#18181c' : '#ffffff';
@endphp

<x-layouts.app :title="'Advertise With Us — ' . ($isCity ? $cName . ' Icons' : 'CityIcons') . ' · CITYICONS'" :city="$city ?? null" :darkTheme="$isCity" :transparentHeader="$isCity">

  @if($isCity)
    <x-city-header :city="$city" active="advertise" />
  @endif

  <div style="padding: 40px 0 88px;">
    <div class="{{ $isCity ? 'rm-container' : 'vogue-container' }}">

      <!-- Editorial Hero (Zero Eyebrows) -->
      <section style="padding: 16px 0 40px; border-bottom: 1px solid {{ $borderColor }}; margin-bottom: 48px;">
        <div style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:24px;">
          <div style="max-width:740px;">
            <h1 style="font-family:var(--font-main); font-size:clamp(2.1rem, 4vw, 3.15rem); font-weight:700; letter-spacing:-0.028em; line-height:1.14; color:{{ $inkColor }}; margin:0 0 14px;">
              {{ $advHeadline }}
            </h1>
            <p style="font-size:1.05rem; line-height:1.68; color:{{ $mutedColor }}; margin:0;">
              {{ $advDek }}
            </p>
          </div>

          <div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
            <a href="#advertise-inquiry-form" class="vogue-btn-red" style="padding:14px 28px; border-radius:3px;">
              Get In Touch
            </a>
            @if($kitUrl)
              <a href="{{ $kitUrl }}" target="_blank" rel="noopener noreferrer" class="vogue-btn-outline" style="padding:13px 24px; border-radius:3px;">
                Download Media Kit
              </a>
            @endif
          </div>
        </div>
      </section>

      @if(session('success'))
        <div style="background:{{ $isCity ? '#1b3d22' : '#eef7ef' }}; border:1px solid {{ $isCity ? '#2e7d32' : '#4caf50' }}; color:{{ $isCity ? '#a5d6a7' : '#1b5e20' }}; padding:16px 24px; border-radius:4px; margin-bottom:32px; font-size:0.95rem; font-weight:600;">
          {{ session('success') }}
        </div>
      @endif

      @if($errors->any())
        <div style="background:{{ $isCity ? '#3d1c1f' : '#fdf2f2' }}; border:1px solid var(--vogue-red); color:{{ $isCity ? '#fca5a5' : '#991b1b' }}; padding:16px 24px; border-radius:4px; margin-bottom:32px; font-size:0.9rem;">
          <strong style="display:block; margin-bottom:8px;">Please check the highlighted fields below:</strong>
          <ul style="margin:0 0 0 20px; line-height:1.6;">
            @foreach($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <!-- Structured CityIcons Media Kit Section -->
      <section style="margin-bottom:56px;">
        <div style="max-width:740px; margin-bottom:28px;">
          <h2 style="font-family:var(--font-main); font-size:clamp(1.55rem, 2.6vw, 2.05rem); font-weight:700; letter-spacing:-0.02em; color:{{ $inkColor }}; margin:0 0 10px;">
            CityIcons Media Kit
          </h2>
          <p style="font-size:0.98rem; line-height:1.68; color:{{ $mutedColor }}; margin:0;">
            {{ $advIntro }}
          </p>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(290px, 1fr)); gap:24px; align-items:stretch;">
          <div style="background:{{ $kitSurface }}; border:1px solid {{ $borderColor }}; border-radius:6px; padding:28px; display:flex; flex-direction:column;">
            <h3 style="font-family:var(--font-main); font-size:1.25rem; font-weight:700; letter-spacing:-0.015em; color:{{ $inkColor }}; margin:0 0 10px;">
              All-India Edition Media Kit
            </h3>
            <p style="font-size:0.94rem; line-height:1.65; color:{{ $mutedColor }}; margin:0 0 18px;">
              Explore CityIcons’ flagship city portfolios, seasonal category guides, print &amp; digital magazine opportunities, and bespoke brand studio formats.
            </p>
            <ul style="list-style:none; margin:0 0 24px; padding:0; display:flex; flex-direction:column; gap:8px; font-size:0.9rem; color:{{ $inkColor }};">
              <li style="display:flex; gap:8px; align-items:flex-start;">
                <span style="color:var(--vogue-red); font-weight:700;">&bull;</span>
                <span>Flagship national &amp; multi-city reader overview</span>
              </li>
              <li style="display:flex; gap:8px; align-items:flex-start;">
                <span style="color:var(--vogue-red); font-weight:700;">&bull;</span>
                <span>Quarterly magazine flipbook &amp; print inventory</span>
              </li>
              <li style="display:flex; gap:8px; align-items:flex-start;">
                <span style="color:var(--vogue-red); font-weight:700;">&bull;</span>
                <span>Display leaderboards &amp; branded storytelling specs</span>
              </li>
            </ul>
            <div style="margin-top:auto;">
              @if($kitUrl)
                <a href="{{ $kitUrl }}" target="_blank" rel="noopener noreferrer" class="vogue-btn-outline" style="display:inline-flex; padding:11px 20px; border-radius:3px;">
                  Download Media Kit &rarr;
                </a>
              @else
                <a href="#advertise-inquiry-form" class="vogue-btn-outline" style="display:inline-flex; padding:11px 20px; border-radius:3px;">
                  Request Media Kit &rarr;
                </a>
              @endif
            </div>
          </div>

          <div style="background:{{ $kitSurface }}; border:1px solid {{ $borderColor }}; border-radius:6px; padding:28px; display:flex; flex-direction:column;">
            <h3 style="font-family:var(--font-main); font-size:1.25rem; font-weight:700; letter-spacing:-0.015em; color:{{ $inkColor }}; margin:0 0 10px;">
              {{ $isCity ? "{$cName} Local Collaborations" : 'Regional City Collaborations' }}
            </h3>
            <p style="font-size:0.94rem; line-height:1.65; color:{{ $mutedColor }}; margin:0 0 18px;">
              Dedicated schedules for local heritage partners, hospitality ateliers, cultural institutions, and quarterly city magazine issues.
            </p>
            <ul style="list-style:none; margin:0 0 24px; padding:0; display:flex; flex-direction:column; gap:8px; font-size:0.9rem; color:{{ $inkColor }};">
              <li style="display:flex; gap:8px; align-items:flex-start;">
                <span style="color:var(--vogue-red); font-weight:700;">&bull;</span>
                <span>City-specific editorial calendar &amp; cultural seasons</span>
              </li>
              <li style="display:flex; gap:8px; align-items:flex-start;">
                <span style="color:var(--vogue-red); font-weight:700;">&bull;</span>
                <span>Architectural, craft &amp; hospitality patron spotlights</span>
              </li>
              <li style="display:flex; gap:8px; align-items:flex-start;">
                <span style="color:var(--vogue-red); font-weight:700;">&bull;</span>
                <span>Salon co-hosting &amp; local edition distributions</span>
              </li>
            </ul>
            <div style="margin-top:auto;">
              <a href="{{ $brandsUrl }}" class="vogue-btn-outline" style="display:inline-flex; padding:11px 20px; border-radius:3px;">
                View Featured Brands &rarr;
              </a>
            </div>
          </div>
        </div>
      </section>

      <!-- Partnership Formats -->
      <section style="margin-bottom:56px;">
        <h2 style="font-family:var(--font-main); font-size:clamp(1.55rem, 2.6vw, 2.05rem); font-weight:700; letter-spacing:-0.02em; color:{{ $inkColor }}; margin:0 0 24px;">
          Partnership Opportunities
        </h2>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:22px;">
          <div style="background:{{ $cardSurface }}; border:1px solid {{ $borderColor }}; border-radius:6px; padding:24px;">
            <h3 style="font-family:var(--font-main); font-size:1.15rem; font-weight:700; letter-spacing:-0.01em; color:{{ $inkColor }}; margin:0 0 8px;">
              Brand Storytelling Studio
            </h3>
            <p style="font-size:0.94rem; line-height:1.68; color:{{ $mutedColor }}; margin:0;">
              Long-form documented brand chronicles, founder profiles, and craft photo-essays labeled transparently as Commercial Features.
            </p>
          </div>

          <div style="background:{{ $cardSurface }}; border:1px solid {{ $borderColor }}; border-radius:6px; padding:24px;">
            <h3 style="font-family:var(--font-main); font-size:1.15rem; font-weight:700; letter-spacing:-0.01em; color:{{ $inkColor }}; margin:0 0 8px;">
              CityIcons Magazine
            </h3>
            <p style="font-size:0.94rem; line-height:1.68; color:{{ $mutedColor }}; margin:0;">
              Full-page, spread, and quarterly collector issue integrations across our interactive digital flipbooks and print runs.
            </p>
          </div>

          <div style="background:{{ $cardSurface }}; border:1px solid {{ $borderColor }}; border-radius:6px; padding:24px;">
            <h3 style="font-family:var(--font-main); font-size:1.15rem; font-weight:700; letter-spacing:-0.01em; color:{{ $inkColor }}; margin:0 0 8px;">
              City Salons &amp; Gatherings
            </h3>
            <p style="font-size:0.94rem; line-height:1.68; color:{{ $mutedColor }}; margin:0;">
              Co-hosted cultural dinners, design walkthroughs, and local patron conversations across active CityIcons chapters.
            </p>
          </div>
        </div>
      </section>

      <!-- Get In Touch Commercial Form + Desk Info -->
      <section id="advertise-inquiry-form" class="editorial-split-2col">
        <div class="editorial-light-card">
          <h2 style="font-family:var(--font-main); font-size:1.65rem; font-weight:700; letter-spacing:-0.02em; color:{{ $inkColor }}; margin:0 0 8px;">
            Get in Touch
          </h2>
          <p style="font-size:0.94rem; line-height:1.65; color:{{ $mutedColor }}; margin:0 0 24px;">
            Share your objectives and preferred format below. A member of the CityIcons Commercial Desk will reply promptly.
          </p>

          <form action="{{ url('/advertise') }}" method="POST">
            @csrf
            @if($cityId)
              <input type="hidden" name="city_id" value="{{ $cityId }}">
            @endif

            <div class="editorial-form-2col">
              <div>
                <label class="editorial-form-label" for="adv_first_name">First Name *</label>
                <input id="adv_first_name" type="text" name="first_name" value="{{ old('first_name') }}" required class="editorial-form-input" placeholder="First Name">
              </div>
              <div>
                <label class="editorial-form-label" for="adv_last_name">Last Name *</label>
                <input id="adv_last_name" type="text" name="last_name" value="{{ old('last_name') }}" required class="editorial-form-input" placeholder="Last Name">
              </div>
            </div>

            <div class="editorial-form-2col">
              <div>
                <label class="editorial-form-label" for="adv_email">Email Address *</label>
                <input id="adv_email" type="email" name="email" value="{{ old('email') }}" required class="editorial-form-input" placeholder="name@company.com">
              </div>
              <div>
                <label class="editorial-form-label" for="adv_company">Company *</label>
                <input id="adv_company" type="text" name="company" value="{{ old('company') }}" required class="editorial-form-input" placeholder="Company or Organization">
              </div>
            </div>

            <div class="editorial-form-2col">
              <div>
                <label class="editorial-form-label" for="adv_job_title">Job Title *</label>
                <input id="adv_job_title" type="text" name="job_title" value="{{ old('job_title') }}" required class="editorial-form-input" placeholder="Role / Title">
              </div>
              <div>
                <label class="editorial-form-label" for="adv_country_or_city">City or Country *</label>
                <input
                  id="adv_country_or_city"
                  type="text"
                  name="country_or_city"
                  value="{{ old('country_or_city', $isCity ? $cName . ', India' : 'India') }}"
                  required
                  class="editorial-form-input"
                  placeholder="e.g. Mumbai, India"
                >
              </div>
            </div>

            <div style="margin-bottom:16px;">
              <label class="editorial-form-label" for="adv_topic">Topic of Interest *</label>
              <select id="adv_topic" name="topic" required class="editorial-form-select">
                <option value="">Topic of interest</option>
                @foreach($topics as $t)
                  <option value="{{ $t }}" {{ old('topic') === $t ? 'selected' : '' }}>{{ $t }}</option>
                @endforeach
              </select>
            </div>

            <div style="margin-bottom:16px;">
              <label class="editorial-form-label" for="adv_message">Message *</label>
              <textarea id="adv_message" name="message" rows="4" required class="editorial-form-textarea" placeholder="Tell us about your brand campaign, target city editions, or timeline...">{{ old('message') }}</textarea>
            </div>

            <label style="display:flex; align-items:flex-start; gap:10px; font-size:0.86rem; line-height:1.55; color:{{ $mutedColor }}; margin-bottom:22px; cursor:pointer;">
              <input type="checkbox" name="opt_in_updates" value="1" {{ old('opt_in_updates') ? 'checked' : '' }} style="margin-top:3px;">
              <span>
                I would like to receive editorial updates and partnership opportunities from CityIcons. See our <a href="{{ $privacyUrl }}" target="_blank" style="text-decoration:underline; font-weight:600;">Privacy Policy</a>.
              </span>
            </label>

            <button type="submit" class="vogue-btn-red" style="width:100%; padding:15px; border-radius:4px;">
              Submit Commercial Inquiry
            </button>
          </form>
        </div>

        <aside style="display:flex; flex-direction:column; gap:24px;">
          <div class="editorial-light-panel">
            <h3 style="font-family:var(--font-main); font-size:1.22rem; font-weight:700; letter-spacing:-0.015em; margin:0 0 12px; color:{{ $inkColor }};">
              Direct Sales &amp; Partnerships Desk
            </h3>
            <p style="font-size:0.94rem; line-height:1.68; color:{{ $mutedColor }}; margin:0 0 12px;">
              Prefer to write directly to our partnerships leadership? Reach us by email for rate cards, sponsorship calendars, or custom collaborations:
            </p>
            <a href="mailto:{{ $advertiseEmail }}" style="font-size:0.98rem; font-weight:700; text-decoration:underline; color:var(--vogue-red);">
              {{ $advertiseEmail }}
            </a>
          </div>

          <div class="editorial-light-panel">
            <h4 style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; margin:0 0 10px;">
              Editorial Independence Policy
            </h4>
            <blockquote style="font-family:var(--font-quote); font-style:italic; font-size:1.05rem; line-height:1.68; color:{{ $mutedColor }}; border-left:2px solid var(--vogue-red); padding-left:14px; margin:0;">
              “{{ $disclosureText }}”
            </blockquote>
          </div>
        </aside>
      </section>

    </div>
  </div>

</x-layouts.app>
