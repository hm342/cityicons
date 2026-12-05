@php
  $isCity = !empty($city);
  $cName = $isCity ? (is_object($city) ? $city->name : ucfirst($city)) : 'CityIcons';
  $cSlug = $isCity ? (is_object($city) ? $city->slug : strtolower($city)) : null;
  $baseRoute = $isCity ? url('/' . $cSlug . '/category/' . $category->slug) : url('/category/' . $category->slug);
  $pageTitle = $isCity
    ? "{$category->name} in {$cName} · CITYICONS"
    : "{$category->name} — Editorial Features · CITYICONS";
@endphp

<x-layouts.app :title="$pageTitle" :city="$city ?? null" :darkTheme="$isCity" :transparentHeader="$isCity">

  @if($isCity)
    <x-city-header :city="$city" active="stories" />
  @endif

  <main style="padding: 40px 0 80px;">
    <div class="{{ $isCity ? 'rm-container' : 'vogue-container' }}">

      @if($isCity)
        <div class="rm-page-header">
          <h1 class="rm-page-header-title">{{ $category->name }}</h1>
          @if($category->description)
            <p class="rm-page-header-desc">{{ $category->description }}</p>
          @else
            <p class="rm-page-header-desc">Curated {{ strtolower($category->name) }} features, profiles, and editorial dispatches from {{ $cName }}.</p>
          @endif
        </div>
      @else
        <div class="editorial-page-header">
          <div class="editorial-page-header__top" style="justify-content:flex-end;">
            <a href="{{ url('/') }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:underline;">
              &larr; Back to Home
            </a>
          </div>
          <h1 class="editorial-page-header__title">{{ $category->name }}</h1>
          <p class="editorial-page-header__dek">
            {{ $category->description ?: "Curated stories, dispatches, and editorial perspectives in {$category->name} across India." }}
          </p>
        </div>
      @endif

      <!-- Category Switcher & Search -->
      <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; margin-bottom:32px; padding-bottom:20px; border-bottom:1px solid {{ $isCity ? 'var(--border-dark)' : 'var(--vogue-border)' }};">
        <div class="rm-filter-bar" style="margin-bottom:0; justify-content:flex-start;">
          @foreach($categories as $catItem)
            <a href="{{ $isCity ? url('/' . $cSlug . '/category/' . $catItem->slug) : url('/category/' . $catItem->slug) }}"
               class="editorial-filter-pill {{ $catItem->id === $category->id ? 'is-active' : '' }}">
              {{ $catItem->name }}
            </a>
          @endforeach
        </div>

        <form method="GET" action="{{ $baseRoute }}" style="width:100%; max-width:300px; display:flex;">
          <input type="text" name="q" value="{{ request('q') }}" placeholder="Search in {{ $category->name }}"
                 class="editorial-form-input" style="border-radius:4px 0 0 4px; padding:10px 14px;">
          <button type="submit" style="background:var(--vogue-red); color:#fff; border:none; padding:0 16px; cursor:pointer; border-radius:0 4px 4px 0;" aria-label="Search category">
            <i class="fas fa-search"></i>
          </button>
        </form>
      </div>

      @if($articles->count() > 0)
        @if($isCity)
          <div class="rm-grid-cards">
            @foreach($articles as $story)
              <a href="{{ url('/article/' . $story->id) }}" class="rm-grid-card">
                <img src="{{ $story->cover_image }}" alt="{{ $story->title }}" class="rm-grid-card-img" loading="lazy">
                <div class="rm-grid-card-overlay"></div>
                <div class="rm-grid-card-body">
                  <span class="cat-italic">{{ $story->category ? $story->category->name : $category->name }}</span>
                  <h3 class="rm-grid-card-title">{{ $story->title }}</h3>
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
            @foreach($articles as $story)
              <a href="{{ url('/article/' . $story->id) }}" class="vogue-card">
                <div class="vogue-card__img-wrap">
                  <img src="{{ $story->cover_image }}" alt="{{ $story->title }}" loading="lazy">
                </div>
                <div class="vogue-card__body">
                  <span class="vogue-rubric vogue-rubric--red">
                    {{ $story->category ? $story->category->name : $category->name }}{{ $story->city ? ' · ' . $story->city->name : '' }}
                  </span>
                  <h3 class="vogue-card__title">{{ $story->title }}</h3>
                  <div style="font-size:0.75rem; color:var(--vogue-muted); margin-top:auto;">
                    By {{ $story->author_name ?? 'Editorial Staff' }} · {{ $story->read_time ?? '5 min' }}
                  </div>
                </div>
              </a>
            @endforeach
          </div>
        @endif

        <div class="rm-pagination">
          {{ $articles->links() }}
        </div>
      @else
        <div class="editorial-empty-state">
          <div class="editorial-empty-state__title">No stories published in {{ $category->name }} yet</div>
          <p class="editorial-empty-state__copy">
            @if(request('q'))
              Try clearing your search filter or exploring another category.
            @else
              New editorial features in {{ $category->name }} will appear here soon.
            @endif
          </p>
        </div>
      @endif

    </div>
  </main>

</x-layouts.app>
