@php
  $isCity = !empty($city);
  $cName = $isCity ? (is_object($city) ? $city->name : ucfirst($city)) : 'CityIcons';
  $cSlug = $isCity ? (is_object($city) ? $city->slug : strtolower($city)) : null;
  $isFlagship = ($cSlug === 'bhavnagar');
  $baseRoute = $isCity ? url('/' . $cSlug . '/rising') : url('/rising');
  $pageTitle = $isCity
    ? "Rising — {$cName} Rising Talent: The names building what comes next."
    : "Rising Talent — All-India Emerging Voices · CITYICONS";
  $pageDesc = $isCity
    ? "Rising documents emerging changemakers, artists, creators, and entrepreneurs in {$cName} with independent editorial selection."
    : "Emerging founders, artists, researchers, and civic changemakers building what comes next across India.";
@endphp

<x-layouts.app
  :title="$pageTitle"
  :description="$pageDesc"
  :canonical="\App\Support\EditorialLinks::listingCanonical($baseRoute)"
  :robots="\App\Support\EditorialLinks::listingRobots()"
  :city="$city ?? null"
  :darkTheme="$isCity"
  :transparentHeader="$isCity"
>

  @if($isCity)
    <x-slot:header>
      <x-city-header :city="$city" active="rising" />
    </x-slot:header>
  @endif

  <div style="padding: 40px 0 80px;">
    <div class="{{ $isCity ? 'rm-container' : 'vogue-container' }}">

      @if($isCity)
        <div class="rm-page-header">
          <h1 class="rm-page-header-title">{{ $cName }} Rising</h1>
          <p class="rm-page-header-sub">The names building what comes next.</p>
          <p class="rm-page-header-desc">
            Rising documents emerging individuals with genuine achievement, credible potential and a growing body of work. Documenting the future changemakers, artists, creators, and entrepreneurs of {{ $cName }} with independent editorial selection.
          </p>
        </div>
      @else
        <div class="editorial-page-header">
          <div class="editorial-page-header__top" style="justify-content:flex-end;">
            <a href="{{ url('/') }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:underline;">
              &larr; Back to All-India Home
            </a>
          </div>
          <h1 class="editorial-page-header__title">Rising Talent</h1>
          <p class="editorial-page-header__dek">
            The names building what comes next across India&rsquo;s documented cities — emerging founders, artists, researchers, and civic changemakers.
          </p>
        </div>
      @endif

      <!-- Category Filter Bar -->
      <div class="rm-filter-bar" style="{{ $isCity ? '' : 'justify-content:flex-start;' }}">
        @php $pillClass = $isCity ? 'rm-filter-pill' : 'editorial-filter-pill'; @endphp
        <a href="{{ $baseRoute }}" class="{{ $pillClass }} {{ !request('category') ? 'is-active' : '' }}">All Rising</a>
        @foreach($categories->unique('slug')->take(10) as $cat)
          <a href="{{ $baseRoute . '?category=' . $cat->slug }}" class="{{ $pillClass }} {{ request('category') === $cat->slug ? 'is-active' : '' }}">
            {{ $cat->name }}
          </a>
        @endforeach
      </div>

      @if(isset($categoryGroups) && $categoryGroups->count() > 1 && !request('category') && request('page', 1) == 1)
        @foreach($categoryGroups as $cGroup)
          <section style="margin-bottom:52px;" aria-label="{{ $cGroup->category->name }} Rising">
            <div style="display:flex; justify-content:space-between; align-items:flex-end; gap:12px; flex-wrap:wrap; padding-bottom:12px; margin-bottom:24px; border-bottom:1px solid {{ $isCity ? 'var(--border-dark)' : 'var(--vogue-border)' }};">
              <h2 style="font-family:var(--font-didot, Georgia, serif); font-size:clamp(1.5rem, 2.6vw, 2rem); font-weight:500; letter-spacing:-0.02em; color:{{ $isCity ? '#ffffff' : 'var(--vogue-text)' }}; margin:0;">
                {{ $cGroup->category->name }}
              </h2>
              <a href="{{ $baseRoute . '?category=' . $cGroup->category->slug }}" class="{{ $isCity ? 'rm-explore-link' : 'vogue-btn-outline' }}">
                Explore {{ $cGroup->category->name }} &rarr;
              </a>
            </div>
            @if($isCity)
              <div class="rm-grid-cards">
                @foreach($cGroup->items as $person)
                  <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="rm-grid-card">
                    <img src="{{ $person->portrait_image ?: $person->cover_image }}" alt="{{ $person->name }}" class="rm-grid-card-img" loading="lazy">
                    <div class="rm-grid-card-overlay"></div>
                    <div class="rm-grid-card-body">
                      <span class="cat-italic">{{ $cGroup->category->name }}</span>
                      <h3 class="rm-grid-card-title">{{ $person->name }}</h3>
                      <p style="font-size:0.82rem; color:var(--text-muted); margin-bottom:10px;">{{ $person->profession ?? 'Emerging Contributor' }}</p>
                      <div class="post-share-inline"><span class="share-txt">View Profile &rarr;</span></div>
                    </div>
                  </a>
                @endforeach
              </div>
            @else
              <div class="vogue-4col-grid">
                @foreach($cGroup->items as $person)
                  <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="vogue-card">
                    <div class="vogue-card__img-wrap">
                      <img src="{{ $person->portrait_image ?: $person->cover_image }}" alt="{{ $person->name }}" loading="lazy">
                    </div>
                    <div class="vogue-card__body">
                      <span class="vogue-rubric vogue-rubric--red">{{ $cGroup->category->name }}{{ $person->city ? ' · ' . $person->city->name : '' }}</span>
                      <h3 class="vogue-card__title">{{ $person->name }}</h3>
                      <div style="font-size:0.78rem; color:var(--vogue-muted); margin-top:auto;">{{ $person->profession ?? 'Emerging Contributor' }}</div>
                    </div>
                  </a>
                @endforeach
              </div>
            @endif
          </section>
        @endforeach
      @elseif($people->count() > 0)
        @if($isCity)
          <div class="rm-grid-cards">
            @foreach($people as $person)
              <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="rm-grid-card">
                <img src="{{ $person->portrait_image ?: $person->cover_image }}" alt="{{ $person->name }}" class="rm-grid-card-img" loading="lazy">
                <div class="rm-grid-card-overlay"></div>
                <div class="rm-grid-card-body">
                  <span class="cat-italic">{{ $person->category ? $person->category->name : 'Rising' }}</span>
                  <h3 class="rm-grid-card-title">{{ $person->name }}</h3>
                  <p style="font-size:0.82rem; color:var(--text-muted); margin-bottom:10px;">{{ $person->profession ?? 'Emerging Contributor' }}</p>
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
                    {{ $person->category ? $person->category->name : 'Rising' }}{{ $person->city ? ' · ' . $person->city->name : '' }}
                  </span>
                  <h3 class="vogue-card__title">{{ $person->name }}</h3>
                  <div style="font-size:0.78rem; color:var(--vogue-muted); margin-top:auto;">
                    {{ $person->profession ?? 'Emerging Contributor' }}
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
            No rising talent found matching this category{{ $isCity ? ' in ' . $cName : '' }}.
          </p>
          <a href="{{ $baseRoute }}" class="{{ $isCity ? 'btn-pill' : 'vogue-btn-red' }}" style="{{ $isCity ? 'background:var(--vogue-red); margin-top:0;' : '' }}">
            View All Rising
          </a>
        </div>
      @endif

    </div>
  </div>

</x-layouts.app>
