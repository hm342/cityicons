<x-layouts.app
  title="Search CityIcons — Icons, categories, or cities"
  description="Search documented Icons, categories, and city editions across India on CityIcons."
  :canonical="url('/search')"
  robots="noindex, follow"
  activeCity="search"
>

  <section style="padding: 40px 0 80px;">
    <div class="vogue-container">

      <!-- Page Header -->
      <div class="editorial-page-header">
        <div class="editorial-page-header__top" style="justify-content:flex-end;">
          <a href="{{ url('/') }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:underline;">
            &larr; Back to All-India Home
          </a>
        </div>
        <h1 class="editorial-page-header__title">Search CityIcons</h1>
        <p class="editorial-page-header__dek">
          Search documented Icons, professions, categories, or city editions across India.
        </p>
      </div>

      <!-- Search Box -->
      <form method="GET" action="{{ url('/search') }}" style="max-width:860px; margin-bottom:44px;">
        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:12px; border-bottom:2px solid var(--vogue-black); padding-bottom:10px;">
          <label for="search-page-input" class="sr-only">Search icons, categories, or cities</label>
          <input
            id="search-page-input"
            type="text"
            name="q"
            value="{{ $term ?? '' }}"
            placeholder="Search icons, categories, or cities"
            autofocus
            style="flex:1 1 260px; border:none; border-radius:2px; font-family:var(--font-didot); font-size:clamp(1.35rem, 2.4vw, 1.85rem); background:transparent; color:var(--vogue-black);"
          >

          @if(isset($activeCities) && $activeCities->isNotEmpty())
            <label for="search-city-filter" class="sr-only">Filter by City Edition</label>
            <select
              id="search-city-filter"
              name="city"
              aria-label="Filter by City Edition"
              style="min-height:42px; padding:8px 12px; border:1px solid var(--vogue-border); border-radius:4px; background:#fff; color:var(--vogue-black); font-size:0.875rem; font-weight:600;"
            >
              <option value="">All Cities</option>
              @foreach($activeCities as $cOption)
                <option value="{{ $cOption->slug }}" {{ (isset($selectedCity) && $selectedCity?->slug === $cOption->slug) ? 'selected' : '' }}>
                  {{ $cOption->name }}
                </option>
              @endforeach
            </select>
          @endif

          <button type="submit" style="min-width:44px; min-height:44px; display:inline-flex; align-items:center; justify-content:center; font-size:1.2rem; color:var(--vogue-black); background:none; border:none; cursor:pointer;" aria-label="Search">
            <i class="fas fa-search" aria-hidden="true"></i>
          </button>
        </div>
      </form>

      @php
        $hasSearchTerm = isset($term) && $term !== '';
        $hasPeopleResults = method_exists($people, 'total') ? $people->total() > 0 : $people->count() > 0;
        $peopleTotalCount = method_exists($people, 'total') ? $people->total() : $people->count();
        $totalMatches = $peopleTotalCount + ($matchedCities?->count() ?? 0) + ($matchedCategories?->count() ?? 0);
      @endphp

      @if($hasSearchTerm)
        <div style="margin-bottom:28px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; font-size:1rem; color:var(--vogue-muted);">
          <div>
            Search results for: <strong style="color:var(--vogue-black);">"{{ $term }}"</strong>
            @if(!empty($selectedCity))
              in <strong>{{ $selectedCity->name }}</strong>
            @endif
            ({{ $totalMatches }} {{ $totalMatches === 1 ? 'match' : 'matches' }})
          </div>
          <a href="{{ url('/search') }}" style="font-size:0.82rem; font-weight:700; letter-spacing:0.06em; text-transform:uppercase; text-decoration:underline; color:var(--vogue-black);">
            Clear Search
          </a>
        </div>

        @if(($matchedCities?->count() ?? 0) > 0)
          <div style="margin-bottom:40px;">
            <h2 style="font-family:var(--font-didot); font-size:1.45rem; font-weight:500; margin-bottom:16px; border-bottom:1px solid var(--vogue-border); padding-bottom:8px;">
              City Editions ({{ $matchedCities->count() }})
            </h2>
            <div style="display:flex; flex-wrap:wrap; gap:12px;">
              @foreach($matchedCities as $mCity)
                <a href="{{ url('/' . $mCity->slug) }}" class="editorial-filter-pill" style="padding:10px 18px; display:inline-flex; align-items:center; gap:8px;">
                  <strong>{{ $mCity->name }}</strong>
                  @if($mCity->state)
                    <span style="opacity:0.7; font-size:0.8em;">&middot; {{ $mCity->state }}</span>
                  @endif
                </a>
              @endforeach
            </div>
          </div>
        @endif

        @if(($matchedCategories?->count() ?? 0) > 0)
          <div style="margin-bottom:40px;">
            <h2 style="font-family:var(--font-didot); font-size:1.45rem; font-weight:500; margin-bottom:16px; border-bottom:1px solid var(--vogue-border); padding-bottom:8px;">
              Categories ({{ $matchedCategories->count() }})
            </h2>
            <div style="display:flex; flex-wrap:wrap; gap:12px;">
              @foreach($matchedCategories as $mCat)
                <a href="{{ url(($mCat->city ? '/' . $mCat->city->slug : '') . '/category/' . $mCat->slug) }}" class="editorial-filter-pill" style="padding:10px 18px;">
                  {{ $mCat->name }}{{ $mCat->city ? ' (' . $mCat->city->name . ')' : '' }}
                </a>
              @endforeach
            </div>
          </div>
        @endif

        @if($hasPeopleResults)
          <div style="margin-bottom:48px;">
            <h2 style="font-family:var(--font-didot); font-size:1.6rem; font-weight:500; margin-bottom:20px; border-bottom:1px solid var(--vogue-border); padding-bottom:8px;">
              Documented Icons ({{ $peopleTotalCount }})
            </h2>
            <div class="vogue-4col-grid">
              @foreach($people as $p)
                @php
                  $pImg = $p->portrait_image ?: $p->cover_image;
                  $pCategories = $p->categories->isNotEmpty()
                      ? $p->categories->pluck('name')->implode(', ')
                      : $p->category?->name;
                @endphp
                <a href="{{ url('/person/' . ($p->slug ?: $p->id)) }}" class="vogue-card">
                  <div class="vogue-card__img-wrap">
                    @if($pImg)
                      <img src="{{ $pImg }}" alt="{{ $p->name }}" loading="lazy">
                    @else
                      <div class="ci-img-fallback"><span>{{ $p->name }}</span></div>
                    @endif
                  </div>
                  <div class="vogue-card__body">
                    @if($pCategories)
                      <span class="vogue-rubric vogue-rubric--red">{{ $pCategories }}</span>
                    @endif
                    <h3 class="vogue-card__title">{{ $p->name }}</h3>
                    <div style="font-size:0.8125rem; color:var(--vogue-muted);">
                      {{ $p->profession }}{{ $p->city ? ' · ' . $p->city->name : '' }}
                    </div>
                  </div>
                </a>
              @endforeach
            </div>

            @if(method_exists($people, 'hasPages') && $people->hasPages())
              <div style="margin-top:36px;">
                {{ $people->links() }}
              </div>
            @endif
          </div>
        @endif

        @if($totalMatches === 0)
          <div class="editorial-light-panel" style="padding:48px; text-align:center;">
            <p style="font-family:var(--font-garamond); font-size:1.35rem; color:var(--vogue-text); margin-bottom:8px;">
              No matching Icons, cities, or categories were found for "{{ $term }}".
            </p>
            <p style="font-size:0.875rem; color:var(--vogue-muted); margin-bottom:18px;">
              Try searching for another individual's name, profession, city edition, or category.
            </p>
            <a href="{{ url('/icons') }}" class="vogue-btn-outline">Browse All Icons &rarr;</a>
          </div>
        @endif
      @elseif($hasPeopleResults)
        <div style="margin-bottom:48px;">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px; border-bottom:1px solid var(--vogue-border); padding-bottom:8px;">
            <h2 style="font-family:var(--font-didot); font-size:1.6rem; font-weight:500; margin:0;">
              {{ $selectedCity->name }} Icons ({{ $peopleTotalCount }})
            </h2>
            <a href="{{ url('/search') }}" style="font-size:0.82rem; font-weight:700; text-transform:uppercase; text-decoration:underline;">Clear City Filter</a>
          </div>
          <div class="vogue-4col-grid">
            @foreach($people as $p)
              @php
                $pImg = $p->portrait_image ?: $p->cover_image;
                $pCategories = $p->categories->isNotEmpty()
                    ? $p->categories->pluck('name')->implode(', ')
                    : $p->category?->name;
              @endphp
              <a href="{{ url('/person/' . ($p->slug ?: $p->id)) }}" class="vogue-card">
                <div class="vogue-card__img-wrap">
                  @if($pImg)
                    <img src="{{ $pImg }}" alt="{{ $p->name }}" loading="lazy">
                  @else
                    <div class="ci-img-fallback"><span>{{ $p->name }}</span></div>
                  @endif
                </div>
                <div class="vogue-card__body">
                  @if($pCategories)
                    <span class="vogue-rubric vogue-rubric--red">{{ $pCategories }}</span>
                  @endif
                  <h3 class="vogue-card__title">{{ $p->name }}</h3>
                  <div style="font-size:0.8125rem; color:var(--vogue-muted);">
                    {{ $p->profession }}{{ $p->city ? ' · ' . $p->city->name : '' }}
                  </div>
                </div>
              </a>
            @endforeach
          </div>
          @if(method_exists($people, 'hasPages') && $people->hasPages())
            <div style="margin-top:36px;">
              {{ $people->links() }}
            </div>
          @endif
        </div>
      @else
        <div style="display:grid; gap:36px;">
          @if(isset($activeCities) && $activeCities->isNotEmpty())
            <div>
              <h2 style="font-family:var(--font-didot); font-size:1.4rem; font-weight:500; margin-bottom:14px; border-bottom:1px solid var(--vogue-border); padding-bottom:8px;">
                Explore by City Edition
              </h2>
              <div style="display:flex; flex-wrap:wrap; gap:10px;">
                @foreach($activeCities as $cOption)
                  <a href="{{ url('/' . $cOption->slug) }}" class="editorial-filter-pill">{{ $cOption->name }}</a>
                @endforeach
              </div>
            </div>
          @endif

          @if(isset($activeCategories) && $activeCategories->isNotEmpty())
            <div>
              <h2 style="font-family:var(--font-didot); font-size:1.4rem; font-weight:500; margin-bottom:14px; border-bottom:1px solid var(--vogue-border); padding-bottom:8px;">
                Explore by Category
              </h2>
              <div style="display:flex; flex-wrap:wrap; gap:10px;">
                @foreach($activeCategories as $catOption)
                  <a href="{{ url(($catOption->city ? '/' . $catOption->city->slug : '') . '/category/' . $catOption->slug) }}" class="editorial-filter-pill">
                    {{ $catOption->name }}{{ $catOption->city ? ' (' . $catOption->city->name . ')' : '' }}
                  </a>
                @endforeach
              </div>
            </div>
          @endif
        </div>
      @endif

    </div>
  </section>

</x-layouts.app>
