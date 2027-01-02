@php
  $isCity = !empty($city);
  $cName = $isCity ? (is_object($city) ? $city->name : ucfirst($city)) : 'CityIcons';
  $cSlug = $isCity ? (is_object($city) ? $city->slug : strtolower($city)) : null;
  $iconsHref = $isCity ? url('/' . $cSlug . '/icons') : url('/icons');
  $nominateHref = $isCity ? url('/' . $cSlug . '/nominate') : url('/nominate');
  $allEditions = isset($editions) ? $editions : collect([$currentIssue])->filter()->concat($pastIssues ?? collect());
  $pageTitle = $isCity
    ? "{$cName} Icons Magazine — Interactive Print & Digital Editions · CITYICONS"
    : "CityIcons Magazine — Interactive Print & Digital Editions · CITYICONS";
  $pageDesc = $isCity
    ? "Explore quarterly print and interactive digital flipbook magazine volumes curated by {$cName} Icons."
    : "Interactive print and digital magazine editions documenting defining Indian cities, culture, and people.";
@endphp

@php
  $magazineBase = $isCity ? url('/' . $cSlug . '/magazine') : url('/magazine');
@endphp

<x-layouts.app
  :title="$pageTitle"
  :description="$pageDesc"
  :canonical="\App\Support\EditorialLinks::listingCanonical($magazineBase)"
  :robots="\App\Support\EditorialLinks::listingRobots(['edition', 'page', 'category'])"
  :city="$city ?? null"
  :darkTheme="$isCity"
  :transparentHeader="$isCity"
>

  @if($isCity)
    <x-slot:header>
      <x-city-header :city="$city" active="magazine" />
    </x-slot:header>
  @endif

  <div style="padding: 24px 0 64px;">
    <div class="{{ $isCity ? 'rm-container-wide' : 'vogue-container' }}">

      @if($isCity)
        <div class="rm-page-header" style="padding-bottom:20px;">
          <div style="margin-bottom:10px;">
            <a href="{{ url('/' . $cSlug) }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:var(--text-dim); text-decoration:underline;">
              &larr; Back to {{ $cName }} Edition
            </a>
          </div>
          <h1 class="rm-page-header-title">{{ $cName }} Icons Magazine</h1>
        </div>
      @else
        <div class="editorial-page-header">
          <div class="editorial-page-header__top" style="justify-content:flex-end;">
            <a href="{{ url('/') }}" style="font-size:0.78rem; font-weight:600; text-decoration:underline;">
              &larr; Back to All-India Home
            </a>
          </div>
          <h1 class="editorial-page-header__title">CityIcons Magazine</h1>
        </div>
      @endif

      @if(isset($categories) && $categories->isNotEmpty())
        @php $magBaseUrl = $isCity ? url('/' . $cSlug . '/magazine') : url('/magazine'); @endphp
        <div class="rm-filter-bar" style="margin-bottom:28px; justify-content:flex-start;">
          <a href="{{ $magBaseUrl }}" class="{{ $isCity ? 'rm-filter-pill' : 'editorial-filter-pill' }} {{ !request('category') ? 'is-active' : '' }}">
            All Volumes
          </a>
          @foreach($categories->unique('slug') as $cat)
            <a href="{{ $magBaseUrl . '?category=' . $cat->slug }}"
               class="{{ $isCity ? 'rm-filter-pill' : 'editorial-filter-pill' }} {{ request('category') === $cat->slug ? 'is-active' : '' }}">
              {{ $cat->name }}
            </a>
          @endforeach
        </div>
      @endif

      @if($allEditions->count() > 0)
        <section class="ci-bookshelf-showcase" aria-label="Magazine Collection Bookshelf">
          <div class="ci-bookshelf-showcase__head">
            <h2 class="ci-bookshelf-showcase__title">Explore Our Collection</h2>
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
          <a href="{{ $iconsHref }}" class="{{ $isCity ? 'btn-pill' : 'vogue-btn-red' }}" style="{{ $isCity ? 'background:var(--vogue-red); margin-top:0;' : '' }}">
            Browse Icons Directory
          </a>
        </div>
      @endif

      <div style="text-align:center; margin-top:56px;">
        <a href="{{ $nominateHref }}" class="{{ $isCity ? 'btn-pill' : 'vogue-btn-outline' }}" style="{{ $isCity ? 'background:#2f2f35; padding:12px 28px; margin-top:0;' : '' }}">
          Nominate a Story for Next Issue &rarr;
        </a>
      </div>

    </div>
  </div>

</x-layouts.app>
