@php
  $isCity = !empty($city);
  $cName = $isCity ? (is_object($city) ? $city->name : ucfirst($city)) : 'CityIcons';
  $cSlug = $isCity ? (is_object($city) ? $city->slug : strtolower($city)) : null;
  $baseRoute = $isCity ? url('/' . $cSlug . '/stories') : url('/stories');
  $pageTitle = $isCity
    ? "Stories — {$cName} Editorial Profiles & Features · CITYICONS"
    : "Editorial Stories — All-India Profiles & Features · CITYICONS";
  $pageDesc = $isCity
    ? "Long-form editorial stories, profiles, cultural narratives, and features connected to {$cName}."
    : "Long-form profiles, architecture features, cultural narratives, and dispatches across CityIcons India.";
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
      <x-city-header :city="$city" active="stories" />
    </x-slot:header>
  @endif

  <div style="padding: 40px 0 80px;">
    <div class="{{ $isCity ? 'rm-container' : 'vogue-container' }}">

      @if($isCity)
        <div class="rm-page-header">
          <h1 class="rm-page-header-title">{{ $cName }} Stories</h1>
          <p class="rm-page-header-sub">The complete story beyond the headline.</p>
          <p class="rm-page-header-desc">
            Explore profiles, cultural narratives, city stories and editorial features documenting meaningful work and defining journeys connected to {{ $cName }}.
          </p>
        </div>
      @else
        <div class="editorial-page-header">
          <div class="editorial-page-header__top" style="justify-content:flex-end;">
            <a href="{{ url('/') }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:underline;">
              &larr; Back to All-India Home
            </a>
          </div>
          <h1 class="editorial-page-header__title">Editorial Stories</h1>
          <p class="editorial-page-header__dek">
            Long-form profiles, cultural narratives, architecture and dispatches across all CityIcons editions.
          </p>
        </div>
      @endif

      <!-- Search & Filters -->
      @php
        $pillClass = $isCity ? 'rm-filter-pill' : 'editorial-filter-pill';
        $typeSuffix = request('type') ? '&type=' . urlencode(request('type')) : '';
        $typeLead = match (strtolower((string) request('type'))) {
            'article' => 'Articles',
            'story', 'blog' => 'Blogs & Stories',
            default => 'All',
        };
      @endphp
      <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; margin-bottom:28px; padding-bottom:20px; border-bottom:1px solid {{ $isCity ? 'var(--border-dark)' : 'var(--vogue-border)' }};">
        <div style="display:flex; flex-direction:column; gap:10px;">
          <div class="rm-filter-bar" style="margin-bottom:0; justify-content:flex-start;">
            <a href="{{ $baseRoute . (request('type') ? '?type=' . urlencode(request('type')) : '') }}" class="{{ $pillClass }} {{ !request('category') && !request('city') ? 'is-active' : '' }}">All {{ $typeLead === 'All' ? 'Stories' : $typeLead }}</a>
            @foreach($categories->unique('slug')->take(10) as $cat)
              <a href="{{ $baseRoute . '?category=' . $cat->slug . $typeSuffix }}" class="{{ $pillClass }} {{ request('category') === $cat->slug ? 'is-active' : '' }}">
                {{ $cat->name }}
              </a>
            @endforeach
          </div>
          <div class="rm-filter-bar" style="margin-bottom:0; justify-content:flex-start;">
            @php $catParam = request('category') ? '?category=' . urlencode(request('category')) : ''; @endphp
            <a href="{{ $baseRoute . $catParam }}" class="{{ $pillClass }} {{ !request('type') ? 'is-active' : '' }}" style="font-size:0.7rem; padding:5px 12px;">All Formats</a>
            <a href="{{ $baseRoute . ($catParam ? $catParam . '&' : '?') . 'type=article' }}" class="{{ $pillClass }} {{ request('type') === 'article' ? 'is-active' : '' }}" style="font-size:0.7rem; padding:5px 12px;">Articles</a>
            <a href="{{ $baseRoute . ($catParam ? $catParam . '&' : '?') . 'type=story' }}" class="{{ $pillClass }} {{ request('type') === 'story' ? 'is-active' : '' }}" style="font-size:0.7rem; padding:5px 12px;">Blogs &amp; Stories</a>
          </div>
        </div>

        <form method="GET" action="{{ $baseRoute }}" style="width:100%; max-width:{{ $isCity ? '320px' : '460px' }}; display:flex; gap:8px;">
          @if(request('category'))
            <input type="hidden" name="category" value="{{ request('category') }}">
          @endif
          @if(request('type'))
            <input type="hidden" name="type" value="{{ request('type') }}">
          @endif
          @if(!$isCity && isset($cities) && $cities->isNotEmpty())
            <select name="city" onchange="this.form.submit()" class="editorial-form-select" style="max-width:155px; padding:9px 10px;" aria-label="Filter by City">
              <option value="">All Cities</option>
              @foreach($cities as $cOpt)
                <option value="{{ $cOpt->slug }}" {{ request('city') === $cOpt->slug ? 'selected' : '' }}>{{ $cOpt->name }}</option>
              @endforeach
            </select>
          @endif
          <div style="display:flex; flex:1;">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search stories"
                   class="editorial-form-input" style="border-radius:4px 0 0 4px; padding:10px 14px;">
            <button type="submit" style="background:var(--vogue-red); color:#fff; border:none; padding:0 16px; cursor:pointer; border-radius:0 4px 4px 0;" aria-label="Search stories">
              <i class="fas fa-search"></i>
            </button>
          </div>
        </form>
      </div>

      @if(isset($categoryGroups) && $categoryGroups->count() > 1 && !request('category') && !request('q') && request('page', 1) == 1)
        @foreach($categoryGroups as $cGroup)
          <section style="margin-bottom:52px;" aria-label="{{ $cGroup->category->name }}">
            <div style="display:flex; justify-content:space-between; align-items:flex-end; gap:12px; flex-wrap:wrap; padding-bottom:12px; margin-bottom:24px; border-bottom:1px solid {{ $isCity ? 'var(--border-dark)' : 'var(--vogue-border)' }};">
              <h2 style="font-family:var(--font-didot, Georgia, serif); font-size:clamp(1.5rem, 2.6vw, 2rem); font-weight:500; letter-spacing:-0.02em; color:{{ $isCity ? '#ffffff' : 'var(--vogue-text)' }}; margin:0;">
                {{ $cGroup->category->name }}
              </h2>
              <a href="{{ $baseRoute . '?category=' . $cGroup->category->slug . $typeSuffix }}" class="{{ $isCity ? 'rm-explore-link' : 'vogue-btn-outline' }}">
                Explore {{ $cGroup->category->name }} &rarr;
              </a>
            </div>
            @if($isCity)
              <div class="rm-grid-cards">
                @foreach($cGroup->items as $gStory)
                  <a href="{{ $gStory->publicUrl() }}" class="rm-grid-card">
                    <img src="{{ $gStory->cover_image }}" alt="{{ $gStory->title }}" class="rm-grid-card-img" loading="lazy">
                    <div class="rm-grid-card-overlay"></div>
                    <div class="rm-grid-card-body">
                      <span class="cat-italic">{{ $cGroup->category->name }}</span>
                      <h3 class="rm-grid-card-title">{{ $gStory->title }}</h3>
                    </div>
                  </a>
                @endforeach
              </div>
            @else
              <div class="vogue-4col-grid">
                @foreach($cGroup->items as $gStory)
                  <a href="{{ $gStory->publicUrl() }}" class="vogue-card">
                    <div class="vogue-card__img-wrap">
                      <img src="{{ $gStory->cover_image }}" alt="{{ $gStory->title }}" loading="lazy">
                    </div>
                    <div class="vogue-card__body">
                      <span class="vogue-rubric vogue-rubric--red">
                        {{ $cGroup->category->name }}{{ $gStory->city ? ' · ' . $gStory->city->name : '' }}
                      </span>
                      <h3 class="vogue-card__title">{{ $gStory->title }}</h3>
                      <div style="font-size:0.75rem; color:var(--vogue-muted); margin-top:auto;">
                        By {{ $gStory->author_name ?? 'Editorial Staff' }} &middot; {{ $gStory->read_time ?? '5 min' }}
                      </div>
                    </div>
                  </a>
                @endforeach
              </div>
            @endif
          </section>
        @endforeach
      @elseif($stories->count() > 0)
        @if($isCity)
          <div class="rm-grid-cards">
                @foreach($stories as $story)
                  <a href="{{ $story->publicUrl() }}" class="rm-grid-card">
                    @if($story->cover_image)
                      <img src="{{ $story->cover_image }}" alt="{{ $story->title }}" class="rm-grid-card-img" loading="lazy">
                    @else
                      <div class="rm-grid-card-img ci-img-fallback"></div>
                    @endif
                    <div class="rm-grid-card-overlay"></div>
                    <div class="rm-grid-card-body">
                      <span class="cat-italic">{{ $story->category ? $story->category->name : 'Story' }}</span>
                      <h2 class="rm-grid-card-title">{{ $story->title }}</h2>
                  <div class="post-share-inline" style="margin-top:8px;">
                    <span class="share-txt">Read Story &rarr;</span>
                    <span style="margin-left:auto; font-size:0.75rem; color:var(--text-dim);">{{ $story->read_time ?? '5 min' }}</span>
                  </div>
                </div>
              </a>
            @endforeach
          </div>
        @else
          <div class="vogue-4col-grid">
            @foreach($stories as $story)
              <a href="{{ $story->publicUrl() }}" class="vogue-card">
                <div class="vogue-card__img-wrap">
                  @if($story->cover_image)
                    <img src="{{ $story->cover_image }}" alt="{{ $story->title }}" loading="lazy">
                  @else
                    <div class="ci-img-fallback"><span>{{ $story->category ? $story->category->name : 'Story' }}</span></div>
                  @endif
                </div>
                <div class="vogue-card__body">
                  <span class="vogue-rubric vogue-rubric--red">
                    {{ $story->category ? $story->category->name : 'Story' }}{{ $story->city ? ' · ' . $story->city->name : '' }}
                  </span>
                  <h2 class="vogue-card__title">{{ $story->title }}</h2>
                  <div style="font-size:0.75rem; color:var(--vogue-muted); margin-top:auto;">
                    By {{ $story->author_name ?? 'Editorial Staff' }} · {{ $story->read_time ?? '5 min' }}
                  </div>
                </div>
              </a>
            @endforeach
          </div>
        @endif

        <div class="rm-pagination">
          {{ $stories->links() }}
        </div>
      @else
        <div class="editorial-light-panel" style="text-align:center; padding:48px;">
          <p style="font-size:1.1rem; margin-bottom:16px; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }};">
            No stories found{{ $isCity ? ' in ' . $cName : '' }} matching your selection.
          </p>
          <a href="{{ $baseRoute }}" class="{{ $isCity ? 'btn-pill' : 'vogue-btn-red' }}" style="{{ $isCity ? 'background:var(--vogue-red); margin-top:0;' : '' }}">
            View All Stories
          </a>
        </div>
      @endif

    </div>
  </div>

</x-layouts.app>
