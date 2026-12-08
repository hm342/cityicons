@php
  $siteBrand = $siteSettings['site_name'] ?? 'CityIcons';
  $cName = isset($city) ? (is_object($city) ? $city->name : ucfirst($city)) : $siteBrand;
  $cSlug = isset($city) ? (is_object($city) ? $city->slug : strtolower($city)) : null;
  $baseRoute = $cSlug ? url('/' . $cSlug . '/in-' . $cSlug) : url('/stories');
@endphp

<x-layouts.app
  :title="'In ' . $cName . ' — Events, culture and moments shaping the city · CITYICONS'"
  :description="'Selective coverage of events, exhibitions, performances, and cultural moments in ' . $cName . '.'"
  :canonical="$baseRoute"
  :city="$city ?? null"
  :darkTheme="true"
  :transparentHeader="true"
>

  <x-slot:header>
    <!-- Real Moments Subpage Navigation Header -->
    <x-city-header :city="$city" active="in-city" />
  </x-slot:header>

  <div style="padding: 40px 0 80px;">
    <div class="rm-container">
      
      <!-- Page Header -->
      <div class="rm-page-header">
        <h1 class="rm-page-header-title">In {{ $cName }}</h1>
        <p class="rm-page-header-sub">The city, as it happens.</p>
        <p class="rm-page-header-desc">
          Selective coverage of notable events, performances, exhibitions, conversations and cultural moments across {{ $cName }}, documented through an independent editorial lens with paid associations clearly disclosed.
        </p>
      </div>

      <!-- Search & Category Filters Bar -->
      <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; margin-bottom:32px; padding-bottom:20px; border-bottom:1px solid var(--border-dark);">
        <div class="rm-filter-bar" style="margin-bottom:0; justify-content:flex-start;">
          <a href="{{ $baseRoute . (request('q') ? '?q=' . urlencode(request('q')) : '') }}" class="rm-filter-pill {{ !request('category') ? 'is-active' : '' }}">All In {{ $cName }}</a>
          @if(isset($categories))
            @foreach($categories->unique('slug')->take(10) as $cat)
              @php $qStr = request('q') ? '&q=' . urlencode(request('q')) : ''; @endphp
              <a href="{{ $baseRoute . '?category=' . $cat->slug . $qStr }}" class="rm-filter-pill {{ request('category') === $cat->slug ? 'is-active' : '' }}">
                {{ $cat->name }}
              </a>
            @endforeach
          @endif
        </div>

        <!-- Search Input -->
        <form method="GET" action="{{ $baseRoute }}" style="width:100%; max-width:320px; display:flex;">
          @if(request('category'))
            <input type="hidden" name="category" value="{{ request('category') }}">
          @endif
          <input type="text" name="q" value="{{ request('q') }}" placeholder="Search in {{ $cName }}"
                 class="editorial-form-input" style="border-radius:4px 0 0 4px; padding:10px 14px;">
          <button type="submit" style="background:var(--vogue-red); color:#fff; border:none; padding:0 16px; cursor:pointer; border-radius:0 4px 4px 0;" aria-label="Search">
            <i class="fas fa-search"></i>
          </button>
        </form>
      </div>

      <!-- Real Moments 3-Column Card Grid -->
      @if($articles->count() > 0)
        <div class="rm-grid-cards">
          @foreach($articles as $art)
            <a href="{{ url('/article/' . $art->id) }}" class="rm-grid-card">
              @if($art->cover_image)
                <img src="{{ $art->cover_image }}" alt="{{ $art->title }}" class="rm-grid-card-img" loading="lazy">
              @else
                <div class="rm-grid-card-img ci-img-fallback"></div>
              @endif
              <div class="rm-grid-card-overlay"></div>
              <div class="rm-grid-card-body">
                <span class="cat-italic">{{ $art->category ? $art->category->name : 'Culture' }}</span>
                <h2 class="rm-grid-card-title">{{ $art->title }}</h2>
                <div class="post-share-inline">
                  <span class="share-txt">Explore Moment &rarr;</span>
                  <span style="margin-left:auto; font-size:0.75rem; color:var(--text-dim);">
                    {{ $art->published_at ? $art->published_at->format('M d, Y') : 'Recent' }}
                  </span>
                </div>
              </div>
            </a>
          @endforeach
        </div>

        <!-- Pagination -->
        <div class="rm-pagination">
          {{ $articles->links() }}
        </div>
      @else
        <div class="editorial-light-panel" style="padding:48px; text-align:center; color:var(--text-muted);">
          <p style="font-size:1.1rem; margin-bottom:16px;">No living culture moments found matching your query.</p>
          <a href="{{ $baseRoute }}" class="rm-explore-link">Reset Filters &rarr;</a>
        </div>
      @endif

    </div>
  </div>

</x-layouts.app>
