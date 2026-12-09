<x-layouts.app
  title="Search CityIcons — People, stories, categories or subjects"
  description="Search verified editorial profiles, city stories, living culture, and categories across CityIcons India."
  :canonical="url('/search')"
  robots="noindex, follow"
  activeCity="search"
>

  <section style="padding: 40px 0 80px;">
    <div class="vogue-container">

      <!-- Page Header -->
      <div class="editorial-page-header">
        <h1 class="editorial-page-header__title">Search CityIcons</h1>
        <p class="editorial-page-header__dek">
          Search people, stories, categories or subjects across every edition.
        </p>
      </div>

      <!-- Search Box -->
      <form method="GET" action="{{ url('/search') }}" style="max-width:760px; margin-bottom:48px;">
        <div style="display:flex; align-items:center; border-bottom:2px solid var(--vogue-black); padding-bottom:8px;">
          <label for="search-page-input" class="sr-only">Search people, stories or cities</label>
          <input id="search-page-input" type="text" name="q" value="{{ $term ?? '' }}" placeholder="Search people, stories or cities" autofocus
                 style="width:100%; border:none; font-family:var(--font-didot); font-size:clamp(1.4rem, 2.5vw, 1.85rem); background:transparent; color:var(--vogue-black);">
          <button type="submit" style="min-width:44px; min-height:44px; display:inline-flex; align-items:center; justify-content:center; font-size:1.25rem; color:var(--vogue-black);" aria-label="Search">
            <i class="fas fa-search"></i>
          </button>
        </div>
      </form>

      @if(!empty($term))
        <div style="margin-bottom:32px; font-size:1rem; color:var(--vogue-muted);">
          Search results for: <strong style="color:var(--vogue-black);">"{{ $term }}"</strong> ({{ $articles->count() + $people->count() }} matches)
        </div>

        <!-- Documented People Matches -->
        @if($people->count() > 0)
          <div style="margin-bottom:48px;">
            <h2 style="font-family:var(--font-didot); font-size:1.6rem; font-weight:500; margin-bottom:20px; border-bottom:1px solid var(--vogue-border); padding-bottom:8px;">
              Documented People ({{ $people->count() }})
            </h2>
            <div class="vogue-4col-grid">
              @foreach($people as $p)
                <a href="{{ url('/person/' . ($p->slug ?: $p->id)) }}" class="vogue-card">
                  <div class="vogue-card__img-wrap">
                    @php $pImg = $p->portrait_image ?: $p->cover_image; @endphp
                    @if($pImg)
                      <img src="{{ $pImg }}" alt="{{ $p->name }}" loading="lazy">
                    @else
                      <div class="ci-img-fallback"><span>{{ $p->name }}</span></div>
                    @endif
                  </div>
                  <div class="vogue-card__body">
                    <span class="vogue-rubric vogue-rubric--red">{{ strtoupper($p->type) }}</span>
                    <h3 class="vogue-card__title">{{ $p->name }}</h3>
                    <div style="font-size:0.8125rem; color:var(--vogue-muted);">
                      {{ $p->profession }}{{ $p->city ? ' · ' . $p->city->name : '' }}
                    </div>
                  </div>
                </a>
              @endforeach
            </div>
          </div>
        @endif

        <!-- Editorial Stories Matches -->
        @if($articles->count() > 0)
          <div style="margin-bottom:48px;">
            <h2 style="font-family:var(--font-didot); font-size:1.6rem; font-weight:500; margin-bottom:20px; border-bottom:1px solid var(--vogue-border); padding-bottom:8px;">
              Editorial Stories ({{ $articles->count() }})
            </h2>
            <div class="vogue-4col-grid">
              @foreach($articles as $art)
                <a href="{{ $art->publicUrl() }}" class="vogue-card">
                  <div class="vogue-card__img-wrap">
                    @if($art->cover_image)
                      <img src="{{ $art->cover_image }}" alt="{{ $art->title }}" loading="lazy">
                    @else
                      <div class="ci-img-fallback"><span>{{ $art->category ? $art->category->name : 'Story' }}</span></div>
                    @endif
                  </div>
                  <div class="vogue-card__body">
                    <span class="vogue-rubric">
                      {{ $art->category ? $art->category->name : 'STORY' }}{{ $art->city ? ' · ' . $art->city->name : '' }}
                    </span>
                    <h3 class="vogue-card__title">{{ $art->title }}</h3>
                    <div style="font-size:0.75rem; color:var(--vogue-muted);">
                      By {{ $art->author_name ?? 'Editorial Staff' }} · {{ $art->read_time ?? '5 min read' }}
                    </div>
                  </div>
                </a>
              @endforeach
            </div>
          </div>
        @endif

        @if($articles->count() === 0 && $people->count() === 0)
          <div class="editorial-light-panel" style="padding:48px; text-align:center;">
            <p style="font-family:var(--font-garamond); font-size:1.35rem; color:var(--vogue-text); margin-bottom:8px;">
              No matching stories or profiles were found for "{{ $term }}".
            </p>
            <p style="font-size:0.875rem; color:var(--vogue-muted);">
              Try searching for another individual's name, city, or category.
            </p>
          </div>
        @endif
      @endif

    </div>
  </section>

</x-layouts.app>
