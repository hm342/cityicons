@php
  $isCity = !empty($city);
  $cName = $isCity ? (is_object($city) ? $city->name : ucfirst($city)) : 'CityIcons';
  $cSlug = $isCity ? (is_object($city) ? $city->slug : strtolower($city)) : null;
  $basePrefix = $isCity ? "/{$cSlug}" : '';
  $categoryAction = url($basePrefix . '/category/' . $category->slug);
  $allIconsHref = url($basePrefix . '/icons');
  $pageTitle = $isCity
    ? "{$category->name} Icons — {$cName} Edition · CITYICONS"
    : "{$category->name} Icons & Editions · CITYICONS";
  $dividerColor = $isCity ? 'rgba(255,255,255,0.1)' : 'var(--vogue-border)';
  $headingColor = $isCity ? '#ffffff' : 'var(--vogue-text)';
  $mutedColor = $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)';
  $hasAnyContent = ($categoryPeople->count() + $categoryEditions->count()) > 0;
  $pageDesc = $category->description
    ?: ($isCity
      ? "Explore {$category->name} Icons and print editions curated for {$cName}."
      : "Explore documented Icons and print volumes in {$category->name} across India.");
@endphp

<x-layouts.app
  :title="$pageTitle"
  :description="$pageDesc"
  :canonical="\App\Support\EditorialLinks::listingCanonical($categoryAction)"
  :robots="\App\Support\EditorialLinks::listingRobots()"
  :city="$city ?? null"
  :darkTheme="$isCity"
  :transparentHeader="$isCity"
>

  @if($isCity)
    <x-slot:header>
      <x-city-header :city="$city" active="stories" />
    </x-slot:header>
  @endif

  <div style="padding: 24px 0 64px;">
    <div class="{{ $isCity ? 'rm-container' : 'vogue-container' }}">

      @if($isCity)
        <div class="rm-page-header">
          <h1 class="rm-page-header-title">{{ $category->name }} in {{ $cName }}</h1>
          @if($category->description)
            <p class="rm-page-header-desc">{{ $category->description }}</p>
          @endif
        </div>
      @else
        <div class="editorial-page-header">
          <div class="editorial-page-header__top" style="justify-content:flex-end;">
            <a href="{{ url('/') }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:underline;">
              &larr; Back to All-India Home
            </a>
          </div>
          <h1 class="editorial-page-header__title">{{ $category->name }}</h1>
          @if($category->description)
            <p class="editorial-page-header__dek">{{ $category->description }}</p>
          @endif
        </div>
      @endif

      <!-- Category Switcher & Search -->
      <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; margin-bottom:44px; padding-bottom:20px; border-bottom:1px solid {{ $dividerColor }};">
        <div class="rm-filter-bar" style="margin-bottom:0; justify-content:flex-start;">
          @foreach($categories->unique('slug')->take(10) as $catOption)
            <a href="{{ url($basePrefix . '/category/' . $catOption->slug) }}"
               class="{{ $isCity ? 'rm-filter-pill' : 'editorial-filter-pill' }} {{ $catOption->slug === $category->slug ? 'is-active' : '' }}">
              {{ $catOption->name }}
            </a>
          @endforeach
        </div>

        <form method="GET" action="{{ $categoryAction }}" style="width:100%; max-width:320px; display:flex;">
          <input type="text" name="q" value="{{ request('q') }}" placeholder="Search {{ strtolower($category->name) }}"
                 class="editorial-form-input" style="border-radius:4px 0 0 4px; padding:10px 14px;">
          <button type="submit" style="background:var(--vogue-red); color:#fff; border:none; padding:0 16px; cursor:pointer; border-radius:0 4px 4px 0;" aria-label="Search category">
            <i class="fas fa-search"></i>
          </button>
        </form>
      </div>

      @if($hasAnyContent)

        {{-- 1. DOCUMENTED ICONS SECTION --}}
        @if($categoryPeople->count() > 0)
          <section style="margin-bottom:64px;" aria-label="{{ $category->name }} Documented Icons">
            <div style="display:flex; justify-content:space-between; align-items:flex-end; gap:16px; flex-wrap:wrap; padding-bottom:14px; margin-bottom:28px; border-bottom:1px solid {{ $dividerColor }};">
              <div>
                <h2 style="font-family:var(--font-serif, Georgia, serif); font-size:clamp(1.65rem, 2.8vw, 2.35rem); font-weight:700; color:{{ $headingColor }}; margin:0;">
                  Documented Icons
                </h2>
                <p style="margin:6px 0 0; font-size:0.9rem; color:{{ $mutedColor }};">
                  Recognized personalities shaping {{ strtolower($category->name) }}{{ $isCity ? " in {$cName}" : ' across cities' }}
                </p>
              </div>
              <a href="{{ $exploreLinks['people'] }}" class="{{ $isCity ? 'btn-pill' : 'vogue-btn-outline' }}" style="{{ $isCity ? 'margin-top:0;' : '' }}">
                Explore All {{ $category->name }} Icons &rarr;
              </a>
            </div>

            @if($isCity)
              <div class="rm-grid-cards">
                @foreach($categoryPeople as $person)
                  <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="rm-grid-card">
                    @php $pImg = $person->portrait_image ?: $person->cover_image; @endphp
                    @if($pImg)
                      <img src="{{ $pImg }}" alt="{{ $person->name }}" class="rm-grid-card-img" loading="lazy">
                    @else
                      <div class="rm-grid-card-img ci-img-fallback"></div>
                    @endif
                    <div class="rm-grid-card-overlay"></div>
                    <div class="rm-grid-card-body">
                      <span class="cat-italic">{{ $category->name }}</span>
                      <h3 class="rm-grid-card-title">{{ $person->name }}</h3>
                      @if($person->profession)
                        <p style="font-size:0.82rem; color:var(--text-muted); margin-bottom:8px;">{{ $person->profession }}</p>
                      @endif
                    </div>
                  </a>
                @endforeach
              </div>
            @else
              <div class="vogue-4col-grid">
                @foreach($categoryPeople as $person)
                  <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="vogue-card">
                    <div class="vogue-card__img-wrap">
                      @php $pImg = $person->portrait_image ?: $person->cover_image; @endphp
                      @if($pImg)
                        <img src="{{ $pImg }}" alt="{{ $person->name }}" loading="lazy">
                      @else
                        <div class="ci-img-fallback"><span>{{ $person->name }}</span></div>
                      @endif
                    </div>
                    <div class="vogue-card__body">
                      <span class="vogue-rubric vogue-rubric--red">
                        {{ $person->city ? $person->city->name . ' · ' : '' }}{{ $category->name }}
                      </span>
                      <h3 class="vogue-card__title">{{ $person->name }}</h3>
                      @if($person->profession || $person->tagline)
                        <div style="font-size:0.8rem; color:var(--vogue-muted); margin-top:6px;">
                          {{ $person->profession ?: Str::limit($person->tagline, 80) }}
                        </div>
                      @endif
                    </div>
                  </a>
                @endforeach
              </div>
            @endif
          </section>
        @endif

        {{-- 2. MAGAZINE EDITIONS BOOKSHELF SECTION --}}
        @if($categoryEditions->count() > 0)
          <section aria-label="{{ $category->name }} Magazine Editions">
            <div style="display:flex; justify-content:space-between; align-items:flex-end; gap:16px; flex-wrap:wrap; padding-bottom:14px; margin-bottom:24px; border-bottom:1px solid {{ $dividerColor }};">
              <div>
                <h2 style="font-family:var(--font-serif, Georgia, serif); font-size:clamp(1.65rem, 2.8vw, 2.35rem); font-weight:700; color:{{ $headingColor }}; margin:0;">
                  Magazine Editions
                </h2>
                <p style="margin:6px 0 0; font-size:0.9rem; color:{{ $mutedColor }};">
                  Curated print &amp; flipbook editions in {{ $category->name }}
                </p>
              </div>
              <a href="{{ $exploreLinks['magazine'] }}" class="{{ $isCity ? 'btn-pill' : 'vogue-btn-outline' }}" style="{{ $isCity ? 'margin-top:0;' : '' }}">
                Explore More &rarr;
              </a>
            </div>

            <div class="ci-bookshelf-showcase">
              <div class="ci-bookshelf-showcase__head">
                <h3 class="ci-bookshelf-showcase__title">Explore Our Collection</h3>
                <span class="ci-bookshelf-showcase__count">{{ $categoryEditions->count() }} {{ $categoryEditions->count() === 1 ? 'Volume' : 'Volumes' }}</span>
              </div>
              <div class="ci-bookshelf-racks">
                <x-magazine-shelf-rack :editions="$categoryEditions" />
              </div>
            </div>
          </section>
        @endif

      @else
        <div class="editorial-light-panel" style="text-align:center; padding:56px 24px;">
          <p style="font-size:1.05rem; margin-bottom:16px; color:{{ $mutedColor }};">
            No Icons published in {{ $category->name }}{{ $isCity ? ' for ' . $cName : '' }} yet.
          </p>
          <a href="{{ $allIconsHref }}" class="{{ $isCity ? 'btn-pill' : 'vogue-btn-red' }}" style="{{ $isCity ? 'background:var(--vogue-red); margin-top:0;' : '' }}">
            Explore All Icons &rarr;
          </a>
        </div>
      @endif

    </div>
  </div>

</x-layouts.app>
