@php
  $isCity = !empty($city);
  $cName = $isCity ? $city->name : ($siteSettings['site_name'] ?? 'CityIcons');
  $cSlug = $isCity ? $city->slug : null;
  $backUrl = $isCity ? url('/' . $cSlug) : url('/');
  $backLabel = $isCity ? "Back to {$cName} Edition" : 'Back to Home';
  $pageTitle = !empty($page->meta_title)
    ? $page->meta_title
    : ($page->title . ' — ' . ($isCity ? "{$cName} Icons" : ($siteSettings['site_name'] ?? 'CITYICONS')));
@endphp

<x-layouts.app
  :title="$pageTitle"
  :description="$page->meta_description ?: $page->subtitle"
  :canonical="$isCity ? url('/' . $cSlug . '/p/' . $page->slug) : url('/p/' . $page->slug)"
  :ogImage="$page->hero_image ? asset(ltrim($page->hero_image, '/')) : null"
  :city="$city ?? null"
  :darkTheme="$isCity"
  :transparentHeader="$isCity"
>

  @if($isCity)
    <x-slot:header>
      <x-city-header :city="$city" active="custom-page" />
    </x-slot:header>
  @endif

  <div style="padding: 24px 0 64px;">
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
            <a href="{{ $backUrl }}" style="font-size:0.78rem; font-weight:600; text-decoration:underline;">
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
          <img src="{{ $page->hero_image }}" alt="{{ $page->title }}" style="width:100%; max-height:460px; object-fit:cover;">
        </div>
      @endif

      @if($page->body && trim(strip_tags($page->safe_body)) !== '')
        <div class="ci-editorial-prose {{ $isCity ? 'ci-editorial-prose--dark' : '' }}" style="margin-bottom:36px;">
          {!! $page->safe_body !!}
        </div>
      @endif

      @if(isset($articles) && $articles->isNotEmpty())
        @if($isCity)
          <div class="rm-grid-cards" style="margin-bottom:48px;">
            @foreach($articles as $art)
              <a href="{{ $art->publicUrl() }}" class="rm-grid-card">
                @if($art->cover_image)
                  <img src="{{ $art->cover_image }}" alt="{{ $art->title }}" class="rm-grid-card-img" loading="lazy">
                @else
                  <div class="rm-grid-card-img ci-img-fallback"></div>
                @endif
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
          <div class="vogue-4col-grid" style="margin-bottom:56px;">
            @foreach($articles as $art)
              <a href="{{ $art->publicUrl() }}" class="vogue-4col-card">
                <div class="vogue-4col-card__media">
                  @if($art->cover_image)
                    <img src="{{ $art->cover_image }}" alt="{{ $art->title }}" loading="lazy">
                  @else
                    <div class="ci-img-fallback"><span>{{ $art->category ? $art->category->name : 'Editorial' }}</span></div>
                  @endif
                </div>
                <span class="vogue-4col-card__rubric">
                  {{ $art->category ? $art->category->name : 'Editorial' }}{{ $art->city ? ' · ' . $art->city->name : '' }}
                </span>
                <h3 class="vogue-4col-card__hed">{{ $art->title }}</h3>
                <div class="vogue-4col-card__byline">
                  <span class="vogue-4col-card__author">BY {{ strtoupper($art->author_name ?? 'Editorial Staff') }}</span>
                  @if($art->published_at)
                    <span class="vogue-4col-card__date">{{ $art->published_at->format('j F Y') }}</span>
                  @endif
                </div>
              </a>
            @endforeach
          </div>
        @endif
      @endif

      @if(isset($people) && $people->isNotEmpty())
        @if($isCity)
          <div class="rm-grid-cards" style="margin-bottom:48px;">
            @foreach($people as $person)
              <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="rm-grid-card">
                @php $pImg = $person->portrait_image ?: $person->cover_image; @endphp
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
                  <h2 class="rm-grid-card-title">{{ $person->name }}</h2>
                  <p style="font-size:0.82rem; color:var(--text-muted); margin-bottom:10px;">{{ $person->profession }}</p>
                </div>
              </a>
            @endforeach
          </div>
        @else
          <div class="vogue-4col-grid" style="margin-bottom:56px;">
            @foreach($people as $person)
              <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="vogue-4col-card">
                <div class="vogue-4col-card__media">
                  @if($person->portrait_image ?: $person->cover_image)
                    <img src="{{ $person->portrait_image ?: $person->cover_image }}" alt="{{ $person->name }}" loading="lazy">
                  @else
                    <div class="ci-img-fallback"><span>{{ $person->name }}</span></div>
                  @endif
                </div>
                @if($person->category || $person->city)
                  <span class="vogue-4col-card__rubric">
                    {{ collect([$person->category?->name, $person->city?->name])->filter()->implode(' · ') }}
                  </span>
                @endif
                <h3 class="vogue-4col-card__hed">{{ $person->name }}</h3>
                <div class="vogue-4col-card__byline"><span>{{ $person->profession }}</span></div>
              </a>
            @endforeach
          </div>
        @endif
      @endif

    </div>

    @if(isset($pageSections) && $pageSections->isNotEmpty())
      @foreach($pageSections as $entry)
        <x-cms.section-renderer :section="$entry['section']" :data="$entry['data']" :isCity="$isCity" :isFirstHero="false" />
      @endforeach
    @endif
  </div>

</x-layouts.app>
