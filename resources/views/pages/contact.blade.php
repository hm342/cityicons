@php
  $isCity = !empty($city);
  $cName = $isCity ? (is_object($city) ? $city->name : ucfirst($city)) : 'CityIcons';
  $cSlug = $isCity ? (is_object($city) ? $city->slug : strtolower($city)) : null;
  $backUrl = $isCity ? url('/' . $cSlug) : url('/');
  $backLabel = $isCity ? "Back to {$cName} Subsite" : "Back to All-India Home";
  $pageTitle = $isCity
    ? "Contact — {$cName} Icons: Editorial & Advertising Offices"
    : "Contact — CityIcons Editorial & Advertising Offices";
@endphp

<x-layouts.app :title="$pageTitle" :city="$city ?? null" :darkTheme="$isCity" :transparentHeader="$isCity">

  @if($isCity)
    <x-city-header :city="$city" active="contact" />
  @endif

  <main style="padding: 40px 0 80px;">
    <div class="{{ $isCity ? 'rm-container' : 'vogue-container' }}">

      @if($isCity)
        <div class="rm-page-header">
          <span class="section-head-title">{{ strtoupper($cName) }} ICONS · COMMUNICATION &amp; ENQUIRIES</span>
          <h1 class="rm-page-header-title">Contact</h1>
          <p class="rm-page-header-sub">Editorial, corrections, and commercial inquiries for {{ $cName }}.</p>
          <p class="rm-page-header-desc">
            For editorial communication, advertising, factual corrections or general enquiries, contact the appropriate team.
          </p>
        </div>
      @else
        <div class="editorial-page-header">
          <div class="editorial-page-header__top">
            <span class="vogue-rubric vogue-rubric--red">CITYICONS · COMMUNICATION &amp; ENQUIRIES</span>
            <a href="{{ $backUrl }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:underline;">
              &larr; {{ $backLabel }}
            </a>
          </div>
          <h1 class="editorial-page-header__title">Contact</h1>
          <p class="editorial-page-header__dek">
            For editorial communication, advertising, factual corrections or general enquiries, contact the appropriate team.
          </p>
        </div>
      @endif

      <div class="editorial-equal-2col" style="margin-bottom:32px;">
        <!-- Editorial Desk -->
        <div class="editorial-light-panel" style="display:flex; flex-direction:column;">
          <span class="vogue-rubric vogue-rubric--red">EDITORIAL OFFICE</span>
          <h2 style="font-family:{{ $isCity ? 'var(--font-sans)' : 'var(--font-didot)' }}; font-size:1.5rem; font-weight:{{ $isCity ? '700' : '500' }}; margin-bottom:12px;">
            Editorial, Nominations &amp; Corrections
          </h2>
          <p style="font-size:1rem; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; line-height:1.65; margin-bottom:20px;">
            Reach our editorial research desk to submit story tips, nominate candidates, provide factual updates, or request corrections under our transparent Corrections Policy.
          </p>
          <div style="margin-top:auto;">
            <div style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:{{ $isCity ? 'var(--text-dim)' : 'var(--vogue-muted)' }}; margin-bottom:4px;">Direct Email</div>
            <a href="mailto:editorial@cityicons.in" style="font-family:{{ $isCity ? 'var(--font-sans)' : 'var(--font-didot)' }}; font-size:1.35rem; font-weight:{{ $isCity ? '700' : '500' }}; text-decoration:underline;">
              editorial@cityicons.in
            </a>
          </div>
        </div>

        <!-- Advertising Desk -->
        <div class="editorial-light-panel" style="display:flex; flex-direction:column;">
          <span class="vogue-rubric">COMMERCIAL DESK</span>
          <h2 style="font-family:{{ $isCity ? 'var(--font-sans)' : 'var(--font-didot)' }}; font-size:1.5rem; font-weight:{{ $isCity ? '700' : '500' }}; margin-bottom:12px;">
            Advertising &amp; Brand Collaborations
          </h2>
          <p style="font-size:1rem; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; line-height:1.65; margin-bottom:20px;">
            Discuss commercial partnerships, founder stories, brand features, magazine advertising, and custom storytelling for brands reaching {{ $isCity ? $cName . "'s" : "India's" }} decision-makers.
          </p>
          <div style="margin-top:auto;">
            <div style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:{{ $isCity ? 'var(--text-dim)' : 'var(--vogue-muted)' }}; margin-bottom:4px;">Direct Email</div>
            <a href="mailto:advertise@cityicons.in" style="font-family:{{ $isCity ? 'var(--font-sans)' : 'var(--font-didot)' }}; font-size:1.35rem; font-weight:{{ $isCity ? '700' : '500' }}; text-decoration:underline;">
              advertise@cityicons.in
            </a>
          </div>
        </div>
      </div>

      <!-- Response Notice -->
      <div class="editorial-light-card" style="border-left:3px solid var(--vogue-red);">
        <h3 style="font-family:{{ $isCity ? 'var(--font-sans)' : 'var(--font-didot)' }}; font-size:1.25rem; font-weight:{{ $isCity ? '700' : '500' }}; margin-bottom:8px;">Response Notice</h3>
        <p style="font-size:1.05rem; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-text)' }}; line-height:1.6; margin-bottom:8px;">
          We review all relevant communication, though response times may vary depending on editorial volume.
        </p>
        <p style="font-size:0.75rem; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:{{ $isCity ? 'var(--text-dim)' : 'var(--vogue-muted)' }}; margin:0;">
          Sending information, photographs or supporting material does not guarantee coverage or publication.
        </p>
      </div>

    </div>
  </main>

</x-layouts.app>
