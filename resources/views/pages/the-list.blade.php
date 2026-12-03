@php
  $isCity = !empty($city);
  $cName = $isCity ? (is_object($city) ? $city->name : ucfirst($city)) : 'All-India';
  $cSlug = $isCity ? (is_object($city) ? $city->slug : strtolower($city)) : null;
  $baseRoute = $isCity ? url('/' . $cSlug . '/the-list') : url('/the-list');
  $pageTitle = $isCity
    ? "The List — {$cName} Monthly Editorial Archive · CITYICONS"
    : "The List — All-India Monthly Editorial Archive · CITYICONS";
@endphp

<x-layouts.app :title="$pageTitle" :city="$city ?? null" :darkTheme="$isCity" :transparentHeader="$isCity">

  @if($isCity)
    <x-city-header :city="$city" active="the-list" />
  @endif

  <main style="padding: 40px 0 80px;">
    <div class="{{ $isCity ? 'rm-container' : 'vogue-container' }}">

      @if($isCity)
        <div class="rm-page-header">
          <span class="section-head-title">{{ strtoupper($cName) }} · MONTHLY EDITORIAL ARCHIVE</span>
          <h1 class="rm-page-header-title">The List · {{ $cName }}</h1>
          <p class="rm-page-header-sub">A month in people and stories.</p>
          <p class="rm-page-header-desc">
            The List brings together profiles published by {{ $cName }} Icons during each month. Names are presented alphabetically. Inclusion is based on editorial selection and does not represent a ranking, competition, award or comparative judgment.
          </p>
        </div>
      @else
        <div class="editorial-page-header">
          <div class="editorial-page-header__top">
            <span class="vogue-rubric vogue-rubric--red">CITYICONS · MONTHLY EDITORIAL ARCHIVE</span>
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
      <form method="GET" action="{{ $baseRoute }}"
            class="editorial-light-panel"
            style="padding:20px 24px; margin-bottom:40px; display:flex; align-items:center; justify-content:center; gap:16px; flex-wrap:wrap;">
        <span style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }};">Select Archive:</span>

        <select name="year" class="editorial-form-select" style="width:auto; min-width:120px; padding:8px 16px;">
          @for($y = date('Y'); $y >= 2024; $y--)
            <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>Year {{ $y }}</option>
          @endfor
        </select>

        <select name="month" class="editorial-form-select" style="width:auto; min-width:150px; padding:8px 16px;">
          @for($m = 1; $m <= 12; $m++)
            <option value="{{ $m }}" {{ $selectedMonth == $m ? 'selected' : '' }}>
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
                    <img src="{{ $person->portrait_image ?: $person->cover_image }}" alt="{{ $person->name }}" loading="lazy">
                  </a>

                  <div class="rm-blog-content">
                    <div>
                      <span class="cat-italic">{{ $person->category ? $person->category->name : 'Icon' }}</span>
                      <h3 class="rm-blog-title">
                        <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}">{{ $person->name }}</a>
                      </h3>
                      <div class="rm-blog-excerpt">
                        {{ $person->bio_summary ?: ($person->profession . ' in ' . $cName . ' documenting verified achievement and lasting contribution to the permanent record.') }}
                      </div>
                    </div>

                    <div>
                      <div class="post-share-inline">
                        <span class="share-txt">Share &rarr;</span>
                        <a href="https://api.whatsapp.com/send?text={{ urlencode($person->name . ' — ' . url('/person/' . ($person->slug ?: $person->id))) }}" target="_blank" rel="noopener" aria-label="Share on WhatsApp"><i class="fab fa-whatsapp"></i></a>
                        <a href="https://facebook.com/sharer/sharer.php?u={{ urlencode(url('/person/' . ($person->slug ?: $person->id))) }}" target="_blank" rel="noopener" aria-label="Share on Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="https://twitter.com/intent/tweet?url={{ urlencode(url('/person/' . ($person->slug ?: $person->id))) }}" target="_blank" rel="noopener" aria-label="Share on X"><i class="fab fa-x-twitter"></i></a>
                      </div>
                      <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="btn-pill">
                        View Profile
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

    </div>
  </main>

</x-layouts.app>
