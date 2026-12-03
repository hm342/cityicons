@php
  $isCity = !empty($city);
  $cName = $isCity ? (is_object($city) ? $city->name : ucfirst($city)) : 'CityIcons';
  $cSlug = $isCity ? (is_object($city) ? $city->slug : strtolower($city)) : null;
  $storiesHref = $isCity ? url('/' . $cSlug . '/stories') : url('/stories');
  $nominateHref = $isCity ? url('/' . $cSlug . '/nominate') : url('/nominate');
  $pageTitle = $isCity
    ? "{$cName} Icons Magazine — Stories designed to outlast the feed · CITYICONS"
    : "CityIcons Magazine — Curated Print & Digital Editions · CITYICONS";
@endphp

<x-layouts.app :title="$pageTitle" :city="$city ?? null" :darkTheme="$isCity" :transparentHeader="$isCity">

  @if($isCity)
    <x-city-header :city="$city" active="magazine" />
  @endif

  <main style="padding: 40px 0 80px;">
    <div class="{{ $isCity ? 'rm-container' : 'vogue-container' }}">

      @if($isCity)
        <div class="rm-page-header">
          <span class="section-head-title">{{ strtoupper($cName) }} · CURATED PRINT &amp; DIGITAL EDITION</span>
          <h1 class="rm-page-header-title">{{ $cName }} Icons Magazine</h1>
          <p class="rm-page-header-sub">Stories designed to last beyond the feed.</p>
          <p class="rm-page-header-desc">
            {{ $cName }} Icons Magazine presents selected profiles, verified journeys and defining stories from the city in a curated editorial format. Each edition contributes to a permanent archive of {{ $cName }} and its people.
          </p>
        </div>
      @else
        <div class="editorial-page-header">
          <div class="editorial-page-header__top">
            <span class="vogue-rubric vogue-rubric--red">CITYICONS · CURATED PRINT &amp; DIGITAL EDITIONS</span>
            <a href="{{ url('/') }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:underline;">
              &larr; Back to All-India Home
            </a>
          </div>
          <h1 class="editorial-page-header__title">CityIcons Magazine</h1>
          <p class="editorial-page-header__dek">
            Stories designed to outlast the feed — archival print and digital volumes documenting people, enterprise, and culture across India&rsquo;s cities.
          </p>
        </div>
      @endif

      <!-- Current Magazine Showcase Banner -->
      @if($currentIssue)
        <div class="editorial-light-card editorial-split-2col" style="padding:clamp(28px, 5vw, 56px); margin-bottom:56px; align-items:center;">
          <div>
            <span class="vogue-rubric vogue-rubric--red" style="display:inline-block; margin-bottom:10px;">
              Current Edition · Issue #{{ str_pad($currentIssue->issue_number, 2, '0', STR_PAD_LEFT) }}{{ !$isCity && $currentIssue->city ? ' · ' . $currentIssue->city->name : '' }}
            </span>
            <h2 style="font-family:{{ $isCity ? 'var(--font-sans)' : 'var(--font-didot)' }}; font-size:clamp(1.9rem, 3.2vw, 2.75rem); font-weight:{{ $isCity ? '700' : '500' }}; line-height:1.18; margin:8px 0 16px; color:{{ $isCity ? '#ffffff' : 'var(--vogue-black)' }};">
              {{ $currentIssue->title }}
            </h2>
            <p style="font-size:1.05rem; line-height:1.65; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; margin-bottom:24px;">
              {{ $currentIssue->description }}
            </p>

            <div style="display:flex; gap:14px; flex-wrap:wrap;">
              <a href="{{ $storiesHref }}" class="{{ $isCity ? 'btn-pill' : 'vogue-btn-red' }}" style="{{ $isCity ? 'background:var(--vogue-red); padding:12px 28px; margin-top:0;' : '' }}">
                Explore {{ $isCity ? $cName . ' ' : '' }}Stories
              </a>
              <a href="{{ $nominateHref }}" class="{{ $isCity ? 'btn-pill' : 'vogue-btn-outline' }}" style="{{ $isCity ? 'background:#333333; padding:12px 28px; margin-top:0;' : '' }}">
                Nominate for Next Issue
              </a>
            </div>
          </div>

          <div style="text-align:center;">
            <div style="position:relative; aspect-ratio:3/4; max-width:340px; margin:0 auto; overflow:hidden; box-shadow:0 18px 40px rgba(0,0,0,0.35); background:#111; border-radius:4px;">
              <img src="{{ $currentIssue->cover_image ?: 'https://images.unsplash.com/photo-1706285654021-4b2f69f0e773?w=1000&q=85' }}" alt="{{ $currentIssue->title }}" style="width:100%; height:100%; object-fit:cover;">
              <div style="position:absolute; top:20px; right:20px; font-family:var(--font-sans); font-size:1.25rem; font-weight:800; letter-spacing:4px; color:#fff; text-shadow:0 2px 8px rgba(0,0,0,0.6);">CITYICONS</div>
            </div>
          </div>
        </div>
      @else
        <div class="editorial-light-panel" style="padding:48px; text-align:center; margin-bottom:48px;">
          <p style="font-size:1.05rem; margin-bottom:16px; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }};">
            No magazine editions published yet{{ $isCity ? ' for ' . $cName : '' }}.
          </p>
          <a href="{{ $storiesHref }}" class="{{ $isCity ? 'btn-pill' : 'vogue-btn-red' }}" style="{{ $isCity ? 'background:var(--vogue-red); margin-top:0;' : '' }}">
            Read Editorial Stories
          </a>
        </div>
      @endif

      <!-- Previous Archive Editions -->
      @if(isset($pastIssues) && $pastIssues->count() > 0)
        <div>
          <div style="padding:0 0 24px;">
            <span class="vogue-rubric vogue-rubric--red">ARCHIVE EDITIONS</span>
            <h3 style="font-family:{{ $isCity ? 'var(--font-sans)' : 'var(--font-didot)' }}; font-size:1.65rem; font-weight:{{ $isCity ? '700' : '500' }}; color:{{ $isCity ? '#ffffff' : 'var(--vogue-black)' }}; margin-top:6px;">Explore Past Issues</h3>
          </div>

          <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(220px, 1fr)); gap:24px;">
            @foreach($pastIssues as $issue)
              <div class="editorial-light-card" style="padding:0; overflow:hidden;">
                <div style="aspect-ratio:3/4; overflow:hidden; position:relative;">
                  <img src="{{ $issue->cover_image ?: 'https://images.unsplash.com/photo-1544717305-2782549b5136?w=600&q=80' }}" alt="{{ $issue->title }}" style="width:100%; height:100%; object-fit:cover;">
                </div>
                <div style="padding:16px;">
                  <span class="vogue-rubric vogue-rubric--red">Issue #{{ $issue->issue_number }}{{ !$isCity && $issue->city ? ' · ' . $issue->city->name : '' }}</span>
                  <h4 style="font-family:var(--font-sans); font-size:1.05rem; font-weight:700; margin:6px 0 6px; color:{{ $isCity ? '#ffffff' : 'var(--vogue-black)' }};">{{ $issue->title }}</h4>
                  <div style="font-size:0.75rem; color:{{ $isCity ? 'var(--text-dim)' : 'var(--vogue-muted)' }};">{{ $issue->month_name }} {{ $issue->year }}</div>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      @endif

    </div>
  </main>

</x-layouts.app>
