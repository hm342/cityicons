@php
  $isCity = !empty($city);
  $cName = $isCity ? (is_object($city) ? $city->name : ucfirst($city)) : 'CityIcons';
  $cSlug = $isCity ? (is_object($city) ? $city->slug : strtolower($city)) : null;
  $storiesHref = $isCity ? url('/' . $cSlug . '/stories') : url('/stories');
  $nominateHref = $isCity ? url('/' . $cSlug . '/nominate') : url('/nominate');
  $allEditions = isset($editions) ? $editions : collect([$currentIssue])->filter()->concat($pastIssues ?? collect());
  $pageTitle = $isCity
    ? "{$cName} Icons Magazine — Interactive Print & Digital Editions · CITYICONS"
    : "CityIcons Magazine — Interactive Print & Digital Editions · CITYICONS";
@endphp

<x-layouts.app :title="$pageTitle" :city="$city ?? null" :darkTheme="$isCity" :transparentHeader="$isCity">

  @if($isCity)
    <x-city-header :city="$city" active="magazine" />
  @endif

  <main style="padding: 40px 0 84px;">
    <div class="{{ $isCity ? 'rm-container-wide' : 'vogue-container' }}">

      @if($isCity)
        <div class="rm-page-header">
          <h1 class="rm-page-header-title">{{ $cName }} Icons Magazine</h1>
          <p class="rm-page-header-sub">Stories designed to last beyond the feed.</p>
          <p class="rm-page-header-desc">
            Select any volume below to open it full screen and turn through every page.
          </p>
        </div>
      @else
        <div class="editorial-page-header">
          <div class="editorial-page-header__top" style="justify-content:flex-end;">
            <a href="{{ url('/') }}" style="font-size:0.78rem; font-weight:600; text-decoration:underline;">
              &larr; Back to All-India Home
            </a>
          </div>
          <h1 class="editorial-page-header__title">CityIcons Magazine</h1>
          <p class="editorial-page-header__dek">
            Collectible print and digital volumes across India&rsquo;s cities — click any book to open and read full screen.
          </p>
        </div>
      @endif

      @if($allEditions->count() > 0)
        <section class="ci-bookshelf-showcase" aria-label="Magazine Collection Bookshelf">
          <div class="ci-bookshelf-showcase__head">
            <div>
              <h2 class="ci-bookshelf-showcase__title">Explore Our Collection</h2>
              <p class="ci-bookshelf-showcase__sub">Select any edition from the shelf to read its interactive pages or download the print PDF.</p>
            </div>
            <span class="ci-bookshelf-showcase__count">{{ $allEditions->count() }} {{ $allEditions->count() === 1 ? 'Volume' : 'Volumes' }}</span>
          </div>

          <div class="ci-bookshelf-racks">
            @foreach($allEditions->chunk(3) as $rackEditions)
              <x-magazine-shelf-rack :editions="$rackEditions" />
            @endforeach
          </div>
        </section>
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

      <div style="text-align:center; margin-top:56px;">
        <a href="{{ $nominateHref }}" class="{{ $isCity ? 'btn-pill' : 'vogue-btn-outline' }}" style="{{ $isCity ? 'background:#2f2f35; padding:12px 28px; margin-top:0;' : '' }}">
          Nominate a Story for Next Issue &rarr;
        </a>
      </div>

    </div>
  </main>

</x-layouts.app>
