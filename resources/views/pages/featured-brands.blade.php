@php
  $isCity = !empty($city);
  $cName = $isCity ? (is_object($city) ? $city->name : ucfirst($city)) : 'CityIcons India';
  $cSlug = $isCity ? (is_object($city) ? $city->slug : strtolower($city)) : null;
  $contactHref = $isCity ? url('/' . $cSlug . '/contact') : url('/contact');
  $pageTitle = $isCity
    ? "Featured Brands — {$cName} Commercial Storytelling & Collaborations · CITYICONS"
    : "Featured Brands — Commercial Storytelling & Collaborations · CITYICONS";
@endphp

<x-layouts.app :title="$pageTitle" :city="$city ?? null" :darkTheme="$isCity" :transparentHeader="$isCity">

  @if($isCity)
    <x-city-header :city="$city" active="brands" />
  @endif

  <main style="padding: 40px 0 80px;">
    <div class="{{ $isCity ? 'rm-container' : 'vogue-container' }}">

      @if($isCity)
        <div class="rm-page-header">
          <span class="section-head-title">{{ strtoupper($cName) }} · COMMERCIAL CONTENT · PAID PARTNERSHIPS</span>
          <h1 class="rm-page-header-title">Featured Brands</h1>
          <p class="rm-page-header-sub">Professional storytelling for brands with something meaningful to communicate.</p>
          <p class="rm-page-header-desc">
            Featured Brands presents paid collaborations with participating businesses, founders, institutions, organisations and events. Every commercial collaboration is clearly disclosed and remains separate from independent editorial categories.
          </p>
          <div style="font-size:0.75rem; font-weight:800; letter-spacing:1px; text-transform:uppercase; color:var(--vogue-red); margin-top:8px;">
            Commercial participation does not influence selection for Icons or Rising.
          </div>
        </div>
      @else
        <div class="editorial-page-header">
          <div class="editorial-page-header__top">
            <span class="vogue-rubric vogue-rubric--red">CITYICONS · COMMERCIAL CONTENT &amp; SPONSORSHIPS</span>
            <a href="{{ url('/') }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:underline;">
              &larr; Back to All-India Home
            </a>
          </div>
          <h1 class="editorial-page-header__title">Featured Brands</h1>
          <p class="editorial-page-header__dek">
            Paid brand storytelling and institutional collaborations across CityIcons editions. All commercial partnerships remain strictly separated from independent editorial selection.
          </p>
        </div>
      @endif

      <!-- Commercial Action Header -->
      <div id="advertise" class="editorial-light-card" style="margin-bottom:48px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:24px;">
        <div style="max-width:760px;">
          <span class="vogue-rubric vogue-rubric--red" style="display:inline-block; margin-bottom:8px;">Commercial Partnership Desk</span>
          <h2 style="font-family:{{ $isCity ? 'var(--font-sans)' : 'var(--font-didot)' }}; font-size:1.65rem; font-weight:{{ $isCity ? '700' : '500' }}; color:{{ $isCity ? '#ffffff' : 'var(--vogue-black)' }}; margin:6px 0 10px;">
            Partner with {{ $isCity ? $cName . ' Icons' : 'CityIcons' }}
          </h2>
          <p style="font-size:0.95rem; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; line-height:1.6; margin:0;">
            We offer bespoke commercial profiles, corporate features, founder stories and cultural documentation. Connect directly with our business desk to request media kit and rates.
          </p>
        </div>

        <div style="display:flex; gap:12px; flex-wrap:wrap;">
          <a href="{{ $contactHref }}" class="{{ $isCity ? 'btn-pill' : 'vogue-btn-red' }}" style="{{ $isCity ? 'background:var(--vogue-red); padding:12px 28px; margin-top:0;' : '' }}">
            Advertise With Us
          </a>
        </div>
      </div>

      <!-- Active Brand Partners Showcase -->
      @if($brands && $brands->count() > 0)
        <div>
          <div style="padding:0 0 24px; text-align:left;">
            <span class="vogue-rubric vogue-rubric--red">PARTICIPATING PARTNERS</span>
            <h3 style="font-family:{{ $isCity ? 'var(--font-sans)' : 'var(--font-didot)' }}; font-size:1.65rem; font-weight:{{ $isCity ? '700' : '500' }}; color:{{ $isCity ? '#ffffff' : 'var(--vogue-black)' }}; margin-top:6px;">Credible Commercial Collaborations</h3>
          </div>

          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:24px;">
            @foreach($brands as $b)
              <div class="editorial-light-card" style="padding:28px; display:flex; flex-direction:column; justify-content:space-between;">
                <div>
                  <span style="font-size:0.65rem; font-weight:700; letter-spacing:1.5px; text-transform:uppercase; color:var(--vogue-red);">
                    {{ $b->disclosure_text ?? 'COMMERCIAL PARTNER' }}{{ !$isCity && $b->city ? ' · ' . $b->city->name : '' }}
                  </span>
                  <h4 style="font-family:var(--font-sans); font-size:1.35rem; font-weight:700; margin:8px 0 12px; color:{{ $isCity ? '#ffffff' : 'var(--vogue-black)' }};">
                    {{ $b->name }}
                  </h4>
                  <p style="font-size:0.92rem; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; line-height:1.6; margin-bottom:18px;">
                    {{ $b->description }}
                  </p>
                </div>

                @if($b->website_url)
                  <div style="border-top:1px solid {{ $isCity ? 'var(--border-dark)' : 'var(--vogue-border)' }}; padding-top:14px;">
                    <a href="{{ $b->website_url }}" target="_blank" rel="noopener noreferrer" style="font-size:0.75rem; font-weight:800; letter-spacing:1px; text-transform:uppercase; color:{{ $isCity ? '#ffffff' : 'var(--vogue-black)' }}; text-decoration:underline;">
                      Visit Official Site &rarr;
                    </a>
                  </div>
                @endif
              </div>
            @endforeach
          </div>
        </div>
      @else
        <div class="editorial-light-panel" style="padding:48px; text-align:center;">
          <p style="font-size:1.05rem; margin-bottom:16px; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }};">
            No commercial partners are currently listed{{ $isCity ? ' for ' . $cName : '' }}.
          </p>
          <a href="{{ $contactHref }}" class="{{ $isCity ? 'btn-pill' : 'vogue-btn-red' }}" style="{{ $isCity ? 'background:var(--vogue-red); margin-top:0;' : '' }}">
            Inquire With Commercial Desk
          </a>
        </div>
      @endif

    </div>
  </main>

</x-layouts.app>
