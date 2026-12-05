@php
  $isCity = !empty($city);
  $cName = $isCity ? $city->name : 'CityIcons';
  $cSlug = $isCity ? $city->slug : null;
  $backUrl = $isCity ? url('/' . $cSlug) : url('/');
  $backLabel = $isCity ? "Back to {$cName} Edition" : 'Back to All-India Home';
  $pageTitle = $page->title . ' — ' . ($isCity ? "{$cName} Icons" : 'CITYICONS');
@endphp

<x-layouts.app :title="$pageTitle" :city="$city ?? null" :darkTheme="$isCity" :transparentHeader="$isCity">

  @if($isCity)
    <x-city-header :city="$city" active="custom-page" />
  @endif

  <main style="padding: 40px 0 80px;">
    <div class="{{ $isCity ? 'rm-container' : 'vogue-container' }}">

      @if($isCity)
        <div class="rm-page-header">
          <h1 class="rm-page-header-title">{{ $page->title }}</h1>
          @if($page->subtitle)
            <p class="rm-page-header-sub">{{ $page->subtitle }}</p>
          @endif
        </div>
      @else
        <div class="editorial-page-header">
          <div class="editorial-page-header__top" style="justify-content:flex-end;">
            <a href="{{ $backUrl }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:underline;">
              &larr; {{ $backLabel }}
            </a>
          </div>
          <h1 class="editorial-page-header__title">{{ $page->title }}</h1>
          @if($page->subtitle)
            <p class="editorial-page-header__dek">{{ $page->subtitle }}</p>
          @endif
        </div>
      @endif

      @if($page->hero_image)
        <div style="margin-bottom:36px;">
          <img src="{{ $page->hero_image }}" alt="{{ $page->title }}" style="width:100%; max-height:460px; object-fit:cover; border-radius:8px;">
        </div>
      @endif

      @if($page->body && trim(strip_tags($page->safe_body)) !== '')
        <div class="editorial-light-panel" style="margin-bottom:44px;">
          <div class="editorial-policy-prose">
            {!! $page->safe_body !!}
          </div>
        </div>
      @endif

      @if(isset($articles) && $articles->isNotEmpty())
        @if($isCity)
          <div class="rm-grid-cards">
            @foreach($articles as $art)
              <a href="{{ url('/article/' . $art->id) }}" class="rm-grid-card">
                <img src="{{ $art->cover_image }}" alt="{{ $art->title }}" class="rm-grid-card-img" loading="lazy">
                <div class="rm-grid-card-overlay"></div>
                <div class="rm-grid-card-body">
                  <span class="cat-italic">{{ $art->category ? $art->category->name : 'Story' }}</span>
                  <h3 class="rm-grid-card-title">{{ $art->title }}</h3>
                  <div class="post-share-inline" style="margin-top:8px;">
                    <span class="share-txt">Read Story &rarr;</span>
                  </div>
                </div>
              </a>
            @endforeach
          </div>
        @else
          <div class="vogue-4col-grid">
            @foreach($articles as $art)
              <a href="{{ url('/article/' . $art->id) }}" class="vogue-card">
                <div class="vogue-card__img-wrap">
                  <img src="{{ $art->cover_image }}" alt="{{ $art->title }}" loading="lazy">
                </div>
                <div class="vogue-card__body">
                  <span class="vogue-rubric vogue-rubric--red">
                    {{ $art->category ? $art->category->name : 'Editorial' }}{{ $art->city ? ' · ' . $art->city->name : '' }}
                  </span>
                  <h3 class="vogue-card__title">{{ $art->title }}</h3>
                  <div style="font-size:0.78rem; color:var(--vogue-muted); margin-top:auto;">
                    By {{ $art->author_name ?? 'Editorial Staff' }}
                  </div>
                </div>
              </a>
            @endforeach
          </div>
        @endif
      @endif

      @if(isset($people) && $people->isNotEmpty())
        @if($isCity)
          <div class="rm-grid-cards">
            @foreach($people as $person)
              <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="rm-grid-card">
                <img src="{{ $person->portrait_image ?: $person->cover_image }}" alt="{{ $person->name }}" class="rm-grid-card-img" loading="lazy">
                <div class="rm-grid-card-overlay"></div>
                <div class="rm-grid-card-body">
                  <span class="cat-italic">{{ $person->category ? $person->category->name : strtoupper($person->type ?? 'Icon') }}</span>
                  <h3 class="rm-grid-card-title">{{ $person->name }}</h3>
                  <p style="font-size:0.82rem; color:var(--text-muted); margin-bottom:10px;">{{ $person->profession }}</p>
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
                    {{ $person->category ? $person->category->name : strtoupper($person->type ?? 'Icon') }}{{ $person->city ? ' · ' . $person->city->name : '' }}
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
      @endif

    </div>
  </main>

</x-layouts.app>
