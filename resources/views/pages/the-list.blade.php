@php
  $isCity = !empty($city);
  $cName = $isCity ? (is_object($city) ? $city->name : ucfirst($city)) : 'All-India';
  $cSlug = $isCity ? (is_object($city) ? $city->slug : strtolower($city)) : null;
  $baseRoute = $isCity ? url('/' . $cSlug . '/the-list') : url('/the-list');
  $pageTitle = $isCity
    ? "The List — {$cName} Monthly Editorial Archive · CITYICONS"
    : "The List — All-India Monthly Editorial Archive · CITYICONS";
  $pageDesc = $isCity
    ? "The List presents monthly editorial profiles published by {$cName} Icons in alphabetical order."
    : "A monthly editorial record in people and stories across India's CityIcons editions.";
@endphp

<x-layouts.app
  :title="$pageTitle"
  :description="$pageDesc"
  :canonical="\App\Support\EditorialLinks::listingCanonical($baseRoute)"
  :robots="\App\Support\EditorialLinks::listingRobots(['year', 'month', 'letter', 'q', 'category', 'page'])"
  :city="$city ?? null"
  :darkTheme="$isCity"
  :transparentHeader="$isCity"
>

  @if($isCity)
    <x-slot:header>
      <x-city-header :city="$city" active="the-list" />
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
          <h1 class="rm-page-header-title">The List · {{ $cName }}</h1>
          <p class="rm-page-header-sub">A month in people and stories.</p>
          <p class="rm-page-header-desc">
            The List brings together profiles published by {{ $cName }} Icons during each month. Names are presented alphabetically. Inclusion is based on editorial selection and does not represent a ranking, competition, award or comparative judgment.
          </p>
        </div>
      @else
        <div class="editorial-page-header">
          <div class="editorial-page-header__top" style="justify-content:flex-end;">
            <a href="{{ url('/') }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:underline;">
              &larr; Back to All-India Home
            </a>
          </div>
          <h1 class="editorial-page-header__title">The List</h1>
          <p class="editorial-page-header__dek">
            A monthly record in people and stories across all CityIcons editions. Presented alphabetically by editorial selection.
          </p>
        </div>
      @endif

      <!-- Available Archives Quick Links -->
      @if(isset($availableArchives) && $availableArchives->count() > 1)
        @php $pillClass = $isCity ? 'rm-filter-pill' : 'editorial-filter-pill'; @endphp
        <div class="rm-filter-bar" style="margin-bottom:20px; {{ $isCity ? '' : 'justify-content:flex-start;' }}">
          @foreach($availableArchives->take(8) as $arch)
            @php
              $isSel = ((int)$arch->year === (int)$selectedYear && (int)$arch->month === (int)$selectedMonth);
            @endphp
            <a href="{{ $baseRoute . '?year=' . $arch->year . '&month=' . $arch->month }}"
               class="{{ $pillClass }} {{ $isSel ? 'is-active' : '' }}">
              {{ date('M', mktime(0, 0, 0, $arch->month, 1)) }} {{ $arch->year }}
            </a>
          @endforeach
        </div>
      @endif

      <!-- Archive Selectors Form -->
      @php
        $yearOptions = collect($availableArchives ?? collect())
            ->pluck('year')
            ->push((int) date('Y'))
            ->push((int) $selectedYear)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();
      @endphp
      <form method="GET" action="{{ $baseRoute }}"
            class="editorial-light-panel"
            style="padding:20px 24px; margin-bottom:40px; display:flex; align-items:center; justify-content:center; gap:16px; flex-wrap:wrap;">
        <span style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }};">Select Archive:</span>

        <select name="year" aria-label="Archive Year" class="editorial-form-select" style="width:auto; min-width:120px; padding:8px 16px;">
          @foreach($yearOptions as $y)
            <option value="{{ $y }}" {{ (int) $selectedYear === (int) $y ? 'selected' : '' }}>Year {{ $y }}</option>
          @endforeach
        </select>

        <select name="month" aria-label="Archive Month" class="editorial-form-select" style="width:auto; min-width:150px; padding:8px 16px;">
          @for($m = 1; $m <= 12; $m++)
            <option value="{{ $m }}" {{ (int) $selectedMonth === $m ? 'selected' : '' }}>
              {{ date('F', mktime(0, 0, 0, $m, 1)) }}
            </option>
          @endfor
        </select>

        <button type="submit" class="{{ $isCity ? 'btn-pill' : 'vogue-btn-red' }}" style="{{ $isCity ? 'margin-top:0; background:var(--vogue-red); padding:8px 24px;' : '' }}">
          View Archive Record
        </button>
      </form>

      <div style="font-size:0.75rem; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; color:{{ $isCity ? 'var(--text-dim)' : 'var(--vogue-muted)' }}; text-align:center; margin-bottom:32px;">
        {{ date('F', mktime(0, 0, 0, $selectedMonth, 1)) }} {{ $selectedYear }} Edition · {{ $cName }} Record ({{ $entries->count() }} Profiles)
      </div>

      @if($entries->count() > 0)
        @if($isCity)
          <div class="rm-container-blog">
            <div class="rm-blog-stream">
              @foreach($entries as $person)
                <article class="rm-blog-card">
                  <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="rm-blog-media" aria-label="{{ $person->name }}">
                    @php $pImg = $person->portrait_image ?: $person->cover_image; @endphp
                    @if($pImg)
                      <img src="{{ $pImg }}" alt="{{ $person->name }}" loading="lazy">
                    @else
                      <div class="ci-img-fallback"><span>{{ $person->name }}</span></div>
                    @endif
                  </a>

                  <div class="rm-blog-content">
                    <div>
                      <span class="cat-italic">{{ $person->category ? $person->category->name : 'Icon' }}</span>
                      <h2 class="rm-blog-title">
                        <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}">{{ $person->name }}</a>
                      </h2>
                      <div class="rm-blog-excerpt">
                        {{ $person->tagline ?: ($person->profession . ' in ' . $cName . ' documenting verified achievement and lasting contribution to the permanent record.') }}
                      </div>
                    </div>

                    <div class="rm-blog-footer">
                      <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="rm-explore-link">
                        View Profile &rarr;
                      </a>
                    </div>
                  </div>
                </article>
              @endforeach
            </div>
          </div>
        @else
          <div class="vogue-4col-grid">
            @foreach($entries as $person)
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
                    {{ $person->category ? $person->category->name : 'Icon' }}{{ $person->city ? ' · ' . $person->city->name : '' }}
                  </span>
                  <h2 class="vogue-card__title">{{ $person->name }}</h2>
                  <div style="font-size:0.78rem; color:var(--vogue-muted); margin-top:auto;">
                    {{ $person->profession }}
                  </div>
                </div>
              </a>
            @endforeach
          </div>
        @endif
      @else
        <div class="editorial-light-panel" style="padding:48px; text-align:center;">
          <p style="font-size:1.05rem; margin-bottom:16px; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }};">
            No published records found for {{ date('F', mktime(0, 0, 0, $selectedMonth, 1)) }} {{ $selectedYear }}{{ $isCity ? ' in ' . $cName : '' }}.
          </p>
          <a href="{{ $baseRoute }}" class="{{ $isCity ? 'btn-pill' : 'vogue-btn-red' }}" style="{{ $isCity ? 'background:var(--vogue-red); margin-top:0;' : '' }}">
            View Latest Archive
          </a>
        </div>
      @endif

      @if(isset($undatedEntries) && $undatedEntries->isNotEmpty())
        <div style="margin-top:56px; padding-top:36px; border-top:1px solid {{ $isCity ? 'var(--border-dark)' : 'var(--vogue-border)' }};">
          <div style="font-size:0.75rem; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; color:{{ $isCity ? 'var(--text-dim)' : 'var(--vogue-muted)' }}; text-align:center; margin-bottom:28px;">
            Ongoing Permanent Archive · {{ $cName }} ({{ $undatedEntries->count() }} Profiles)
          </div>
          <div class="vogue-4col-grid">
            @foreach($undatedEntries as $person)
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
                    {{ $person->category ? $person->category->name : 'Icon' }}{{ $person->city ? ' · ' . $person->city->name : '' }}
                  </span>
                  <h2 class="vogue-card__title">{{ $person->name }}</h2>
                </div>
              </a>
            @endforeach
          </div>
        </div>
      @endif

    </div>
  </div>

</x-layouts.app>
