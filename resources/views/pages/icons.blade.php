@php
  $isCity = !empty($city);
  $cName = $isCity ? (is_object($city) ? $city->name : ucfirst($city)) : 'CityIcons';
  $cSlug = $isCity ? (is_object($city) ? $city->slug : strtolower($city)) : null;
  $isFlagship = ($cSlug === 'bhavnagar');
  $baseRoute = $isCity ? url('/' . $cSlug . '/icons') : url('/icons');
  $pageTitle = $isCity
    ? "Icons — {$cName} Icons: Established work. Proven impact. Lasting relevance."
    : "Icons — All-India Permanent Editorial Directory · CITYICONS";
@endphp

<x-layouts.app :title="$pageTitle" :city="$city ?? null" :darkTheme="$isCity" :transparentHeader="$isCity">

  @if($isCity)
    <x-city-header :city="$city" active="icons" />
  @endif

  <main style="padding: 40px 0 80px;">
    <div class="{{ $isCity ? 'rm-container' : 'vogue-container' }}">

      @if($isCity)
        <div class="rm-page-header">
          <span class="section-head-title">{{ strtoupper($cName) }} ICONS · {{ $isFlagship ? 'FLAGSHIP ARCHIVE' : 'CITY EDITION' }}</span>
          <h1 class="rm-page-header-title">{{ $cName }} Icons</h1>
          <p class="rm-page-header-sub">Established work. Proven impact. Lasting relevance.</p>
          <p class="rm-page-header-desc">
            Icons documents individuals with a credible connection to {{ $cName }} and an established body of work in their field. Selection is based on verifiable achievement, contribution, influence and long-term editorial relevance.
          </p>
          <div style="font-size:0.75rem; font-weight:800; letter-spacing:1.5px; text-transform:uppercase; color:var(--vogue-red); margin-top:8px;">
            Recognition cannot be purchased.
          </div>
        </div>
      @else
        <div class="editorial-page-header">
          <div class="editorial-page-header__top">
            <span class="vogue-rubric vogue-rubric--red">CITYICONS · ALL-INDIA ICONS DIRECTORY</span>
            <a href="{{ url('/') }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:underline;">
              &larr; Back to All-India Home
            </a>
          </div>
          <h1 class="editorial-page-header__title">CityIcons Directory</h1>
          <p class="editorial-page-header__dek">
            Established work. Proven impact. Lasting relevance across India&rsquo;s documented city editions. Recognition cannot be purchased.
          </p>
        </div>
      @endif

      <!-- Category Filter Bar -->
      <div class="rm-filter-bar" style="{{ $isCity ? '' : 'justify-content:flex-start;' }}">
        @php $pillClass = $isCity ? 'rm-filter-pill' : 'editorial-filter-pill'; @endphp
        <a href="{{ $baseRoute }}" class="{{ $pillClass }} {{ !request('category') ? 'is-active' : '' }}">All Icons</a>
        @foreach($categories as $cat)
          <a href="{{ $baseRoute . '?category=' . $cat->slug }}" class="{{ $pillClass }} {{ request('category') === $cat->slug ? 'is-active' : '' }}">
            {{ $cat->name }}
          </a>
        @endforeach
      </div>

      @if($people->count() > 0)
        @if($isCity)
          <div class="rm-grid-cards">
            @foreach($people as $person)
              <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="rm-grid-card">
                <img src="{{ $person->portrait_image ?: $person->cover_image }}" alt="{{ $person->name }}" class="rm-grid-card-img" loading="lazy">
                <div class="rm-grid-card-overlay"></div>
                <div class="rm-grid-card-body">
                  <span class="cat-italic">{{ $person->category ? $person->category->name : 'Icon' }}</span>
                  <h3 class="rm-grid-card-title">{{ $person->name }}</h3>
                  <p style="font-size:0.82rem; color:var(--text-muted); margin-bottom:10px;">{{ $person->profession }}</p>
                  <div class="post-share-inline">
                    <span class="share-txt">View Profile &rarr;</span>
                  </div>
                </div>
              </a>
            @endforeach
          </div>
        @else
          <div class="vogue-4col-grid">
            @foreach($people as $person)
              <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="vogue-card">
                <div class="vogue-card__img-wrap">
                  <img src="{{ $person->portrait_image ?: $person->cover_image }}" alt="{{ $person->name }}" loading="lazy">
                </div>
                <div class="vogue-card__body">
                  <span class="vogue-rubric vogue-rubric--red">
                    {{ $person->category ? $person->category->name : 'Icon' }}{{ $person->city ? ' · ' . $person->city->name : '' }}
                  </span>
                  <h3 class="vogue-card__title">{{ $person->name }}</h3>
                  <div style="font-size:0.78rem; color:var(--vogue-muted); margin-top:auto;">
                    {{ $person->profession }}
                  </div>
                </div>
              </a>
            @endforeach
          </div>
        @endif

        <div class="rm-pagination">
          {{ $people->links() }}
        </div>
      @else
        <div class="editorial-light-panel" style="padding:48px; text-align:center;">
          <p style="font-size:1.05rem; margin-bottom:16px; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }};">
            No icon profiles found matching this category{{ $isCity ? ' in ' . $cName : '' }}.
          </p>
          <a href="{{ $baseRoute }}" class="{{ $isCity ? 'btn-pill' : 'vogue-btn-red' }}" style="{{ $isCity ? 'background:var(--vogue-red); margin-top:0;' : '' }}">
            View All Icons
          </a>
        </div>
      @endif

    </div>
  </main>

</x-layouts.app>
