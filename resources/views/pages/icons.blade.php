@php
  $isCity = !empty($city);
  $cName = $isCity ? (is_object($city) ? $city->name : ucfirst($city)) : 'CityIcons';
  $cSlug = $isCity ? (is_object($city) ? $city->slug : strtolower($city)) : null;
  $baseRoute = $isCity ? url('/' . $cSlug . '/icons') : url('/icons');
  $pageTitle = $isCity
    ? "Icons — {$cName} Icons: Established work. Proven impact. Lasting relevance."
    : "Icons — All-India Permanent Editorial Directory · CITYICONS";
  $pageDesc = $isCity
    ? "Icons documents individuals with a credible connection to {$cName} and an established body of work in their field."
    : "Established work, proven impact, and lasting relevance across India's documented CityIcons editions.";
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
      <x-city-header :city="$city" active="icons" />
    </x-slot:header>
  @endif

  <div style="padding: 24px 0 64px;">
    <div class="{{ $isCity ? 'rm-container' : 'vogue-container' }}">

      @if($isCity)
        <div class="rm-page-header">
          <div style="margin-bottom:10px;">
            <a href="{{ url('/' . $cSlug) }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:var(--text-dim); text-decoration:underline;">
              &larr; Back to {{ $cName }} Edition
            </a>
          </div>
          <h1 class="rm-page-header-title">{{ $cName }} Icons</h1>
          <p class="rm-page-header-sub">Established work. Proven impact. Lasting relevance.</p>
          <p class="rm-page-header-desc">
            Icons documents individuals with a credible connection to {{ $cName }} and an established body of work in their field. Selection is based on verifiable achievement, contribution, influence and long-term editorial relevance. Recognition cannot be purchased.
          </p>
        </div>
      @else
        <div class="editorial-page-header">
          <div class="editorial-page-header__top" style="justify-content:flex-end;">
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
        @foreach($categories->unique('slug') as $cat)
          <a href="{{ $baseRoute . '?category=' . $cat->slug }}" class="{{ $pillClass }} {{ request('category') === $cat->slug ? 'is-active' : '' }}">
            {{ $cat->name }}
          </a>
        @endforeach
      </div>

      @if(isset($categoryGroups) && $categoryGroups->count() > 1 && !request('category') && request('page', 1) == 1)
        @foreach($categoryGroups as $cGroup)
          <section style="margin-bottom:52px;" aria-label="{{ $cGroup->category->name }} Icons">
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
                  @php $pImg = $person->portrait_image ?: $person->cover_image; @endphp
                  <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="rm-grid-card">
                    @if($pImg)
                      <img src="{{ $pImg }}" alt="{{ $person->name }}" class="rm-grid-card-img" loading="lazy">
                    @else
                      <div class="rm-grid-card-img ci-img-fallback"></div>
                    @endif
                    <div class="rm-grid-card-overlay"></div>
                    <div class="rm-grid-card-body">
                      <span class="cat-italic">{{ $cGroup->category->name }}</span>
                      <h3 class="rm-grid-card-title">{{ $person->name }}</h3>
                      <p style="font-size:0.82rem; color:var(--text-muted); margin-bottom:10px;">{{ $person->profession }}</p>
                      <div class="post-share-inline"><span class="share-txt">View Profile &rarr;</span></div>
                    </div>
                  </a>
                @endforeach
              </div>
            @else
              <div class="vogue-4col-grid">
                @foreach($cGroup->items as $person)
                  @php $pImg = $person->portrait_image ?: $person->cover_image; @endphp
                  <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="vogue-card">
                    <div class="vogue-card__img-wrap">
                      @if($pImg)
                        <img src="{{ $pImg }}" alt="{{ $person->name }}" loading="lazy">
                      @else
                        <div class="ci-img-fallback"><span>{{ $person->name }}</span></div>
                      @endif
                    </div>
                    <div class="vogue-card__body">
                      <span class="vogue-rubric vogue-rubric--red">{{ $cGroup->category->name }}{{ $person->city ? ' · ' . $person->city->name : '' }}</span>
                      <h3 class="vogue-card__title">{{ $person->name }}</h3>
                      <div style="font-size:0.78rem; color:var(--vogue-muted); margin-top:auto;">{{ $person->profession }}</div>
                    </div>
                  </a>
                @endforeach
              </div>
            @endif
          </section>
        @endforeach

        @if(isset($uncategorizedPeople) && $uncategorizedPeople->isNotEmpty())
          <section style="margin-bottom:52px;" aria-label="More Documented Icons">
            <div style="display:flex; justify-content:space-between; align-items:flex-end; gap:12px; flex-wrap:wrap; padding-bottom:12px; margin-bottom:24px; border-bottom:1px solid {{ $isCity ? 'var(--border-dark)' : 'var(--vogue-border)' }};">
              <h2 style="font-family:var(--font-didot, Georgia, serif); font-size:clamp(1.5rem, 2.6vw, 2rem); font-weight:500; letter-spacing:-0.02em; color:{{ $isCity ? '#ffffff' : 'var(--vogue-text)' }}; margin:0;">
                More Documented Icons
              </h2>
            </div>
            @if($isCity)
              <div class="rm-grid-cards">
                @foreach($uncategorizedPeople as $person)
                  @php $pImg = $person->portrait_image ?: $person->cover_image; @endphp
                  <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="rm-grid-card">
                    @if($pImg)
                      <img src="{{ $pImg }}" alt="{{ $person->name }}" class="rm-grid-card-img" loading="lazy">
                    @else
                      <div class="rm-grid-card-img ci-img-fallback"></div>
                    @endif
                    <div class="rm-grid-card-overlay"></div>
                    <div class="rm-grid-card-body">
                      @if($person->category)
                        <span class="cat-italic">{{ $person->category->name }}</span>
                      @endif
                      <h3 class="rm-grid-card-title">{{ $person->name }}</h3>
                      <p style="font-size:0.82rem; color:var(--text-muted); margin-bottom:10px;">{{ $person->profession }}</p>
                      <div class="post-share-inline"><span class="share-txt">View Profile &rarr;</span></div>
                    </div>
                  </a>
                @endforeach
              </div>
            @else
              <div class="vogue-4col-grid">
                @foreach($uncategorizedPeople as $person)
                  @php $pImg = $person->portrait_image ?: $person->cover_image; @endphp
                  <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="vogue-card">
                    <div class="vogue-card__img-wrap">
                      @if($pImg)
                        <img src="{{ $pImg }}" alt="{{ $person->name }}" loading="lazy">
                      @else
                        <div class="ci-img-fallback"><span>{{ $person->name }}</span></div>
                      @endif
                    </div>
                    <div class="vogue-card__body">
                      @if($person->category || $person->city)
                        <span class="vogue-rubric vogue-rubric--red">{{ collect([$person->category?->name, $person->city?->name])->filter()->implode(' · ') }}</span>
                      @endif
                      <h3 class="vogue-card__title">{{ $person->name }}</h3>
                      <div style="font-size:0.78rem; color:var(--vogue-muted); margin-top:auto;">{{ $person->profession }}</div>
                    </div>
                  </a>
                @endforeach
              </div>
            @endif
          </section>
        @endif
      @elseif($people->count() > 0)
        @if($isCity)
          <div class="rm-grid-cards">
            @foreach($people as $person)
              @php $pImg = $person->portrait_image ?: $person->cover_image; @endphp
              <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="rm-grid-card">
                @if($pImg)
                  <img src="{{ $pImg }}" alt="{{ $person->name }}" class="rm-grid-card-img" loading="lazy">
                @else
                  <div class="rm-grid-card-img ci-img-fallback"></div>
                @endif
                <div class="rm-grid-card-overlay"></div>
                <div class="rm-grid-card-body">
                  @if($person->category)
                    <span class="cat-italic">{{ $person->category->name }}</span>
                  @endif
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
              @php $pImg = $person->portrait_image ?: $person->cover_image; @endphp
              <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="vogue-card">
                <div class="vogue-card__img-wrap">
                  @if($pImg)
                    <img src="{{ $pImg }}" alt="{{ $person->name }}" loading="lazy">
                  @else
                    <div class="ci-img-fallback"><span>{{ $person->name }}</span></div>
                  @endif
                </div>
                <div class="vogue-card__body">
                  @if($person->category || $person->city)
                    <span class="vogue-rubric vogue-rubric--red">
                      {{ collect([$person->category?->name, $person->city?->name])->filter()->implode(' · ') }}
                    </span>
                  @endif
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
  </div>

</x-layouts.app>
