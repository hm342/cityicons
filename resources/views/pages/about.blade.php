@php
  $isCity = !empty($city);
  $cName = $isCity ? (is_object($city) ? $city->name : ucfirst($city)) : 'CityIcons';
  $cSlug = $isCity ? (is_object($city) ? $city->slug : strtolower($city)) : null;
  $isFlagship = ($cSlug === 'bhavnagar');
  $pageTitle = $isCity
    ? "About {$cName} Icons — Selected with purpose. Documented with responsibility · CITYICONS"
    : "About CityIcons — All-India Editorial Publishing Network · CITYICONS";
@endphp

<x-layouts.app :title="$pageTitle" :city="$city ?? null" :darkTheme="$isCity" :transparentHeader="$isCity">

  @if($isCity)
    <x-city-header :city="$city" active="about" />
  @endif

  <main style="padding: 40px 0 80px;">
    <div class="{{ $isCity ? 'rm-container' : 'vogue-container' }}">

      @if($isCity)
        <div class="rm-page-header">
          <span class="section-head-title">{{ strtoupper($cName) }} ICONS · {{ $isFlagship ? 'FLAGSHIP EDITION' : 'CITY EDITION' }}</span>
          <h1 class="rm-page-header-title">About {{ $cName }} Icons</h1>
          <p class="rm-page-header-sub">Documenting the people who shape the city.</p>
          <p class="rm-page-header-desc">
            An independent editorial platform documenting credible people, meaningful journeys and lasting contributions connected to {{ $cName }}.
          </p>
        </div>
      @else
        <div class="editorial-page-header">
          <div class="editorial-page-header__top">
            <span class="vogue-rubric vogue-rubric--red">CITYICONS · ALL-INDIA EDITORIAL NETWORK</span>
            <a href="{{ url('/') }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:underline;">
              &larr; Back to All-India Home
            </a>
          </div>
          <h1 class="editorial-page-header__title">About CityIcons</h1>
          <p class="editorial-page-header__dek">
            An independent city-focused editorial publishing network documenting credible people, meaningful journeys and cultural milestones across India.
          </p>
        </div>
      @endif

      <div class="editorial-split-2col">
        <div class="editorial-policy-prose">
          <p>
            <strong>{{ $isCity ? $cName . ' Icons' : 'CityIcons' }}</strong> is an independent editorial platform dedicated to documenting credible people, meaningful journeys and lasting contributions connected to {{ $isCity ? $cName : 'cities across India' }}.
          </p>
          <p>
            We believe recognition should be supported by work, evidence and impact. Our purpose is not to create promotional titles, but to build a responsible editorial record of the city and its people.
          </p>
          @if($isCity)
            <p>
              {{ $cName }} Icons is {{ $isFlagship ? 'the flagship city edition' : 'an official city edition' }} of <strong>CityIcons</strong>, an independent city-focused editorial publishing network.
            </p>
          @endif

          <div class="editorial-light-panel" style="margin-top:24px;">
            <span class="{{ $isCity ? 'cat-italic' : 'vogue-rubric vogue-rubric--red' }}" style="margin-bottom:8px;">Core Editorial Principles</span>
            <ul style="padding-left:20px; margin:8px 0 0;">
              <li><strong>Evidence Over Popularity:</strong> Every profile is verified against demonstrable work and credible contribution.</li>
              <li><strong>Zero Commercial Influence:</strong> Editorial selection cannot be bought. Commercial collaborations are clearly isolated and labeled.</li>
              <li><strong>Permanence:</strong> Curated to outlast transient social feeds and preserve civic cultural continuity.</li>
            </ul>
          </div>
        </div>

        <aside style="display:flex; flex-direction:column; gap:24px;">
          <div class="editorial-light-card">
            <span class="vogue-rubric vogue-rubric--red">GET IN TOUCH</span>
            <h3 style="font-family:{{ $isCity ? 'var(--font-sans)' : 'var(--font-didot)' }}; font-size:1.35rem; font-weight:{{ $isCity ? '700' : '500' }}; margin-bottom:8px;">
              Editorial Desk
            </h3>
            <p style="font-size:0.9375rem; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; line-height:1.6; margin-bottom:16px;">
              For submissions, feedback, or factual inquiries:
            </p>
            <a href="mailto:editorial@cityicons.in" style="font-weight:700; text-decoration:underline;">
              editorial@cityicons.in
            </a>
          </div>

          <div class="editorial-light-card">
            <span class="vogue-rubric vogue-rubric--red">PARTICIPATE</span>
            <h4 style="font-family:{{ $isCity ? 'var(--font-sans)' : 'var(--font-didot)' }}; font-size:1.25rem; font-weight:{{ $isCity ? '700' : '500' }}; margin-bottom:8px;">
              Nominate a Story
            </h4>
            <p style="font-size:0.9375rem; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; line-height:1.6; margin-bottom:16px;">
              Know an individual or achievement worth documenting{{ $isCity ? ' in ' . $cName : '' }}?
            </p>
            <a href="{{ $isCity ? url('/' . $cSlug . '/nominate') : url('/nominate') }}" class="{{ $isCity ? 'btn-pill' : 'vogue-btn-red' }}" style="{{ $isCity ? 'background:var(--vogue-red); margin-top:0;' : '' }}">
              Submit Nomination
            </a>
          </div>
        </aside>
      </div>

    </div>
  </main>

</x-layouts.app>
