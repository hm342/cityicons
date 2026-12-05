<x-layouts.app title="CITYICONS — India's City Magazine" activeCity="home">

  @foreach($landingSections ?? [] as $landingBlock)
    @if(!($landingBlock['enabled'] ?? true))
      @continue
    @endif

    @if($landingBlock['key'] === 'hero_cover')
      <!-- ══ 1. HERO BIG BANNER (National Cover Story) ═══════════════ -->
      <section class="hero-section-wrap">
        <div class="vogue-container">
          @if($coverArticle)
            <div class="hero-big-banner" id="hero-banner">
              <a href="{{ url('/article/' . $coverArticle->id) }}" class="hero-big-banner__img-wrap" style="display:block;" aria-label="{{ $coverArticle->title }}">
                @if($coverArticle->cover_image)
                  <img src="{{ $coverArticle->cover_image }}" alt="{{ $coverArticle->title }}" loading="eager">
                @else
                  <div class="ci-img-fallback ci-img-fallback--hero"><span>{{ $coverArticle->city ? $coverArticle->city->name . ' Icons' : 'CityIcons Cover Feature' }}</span></div>
                @endif
                <div class="hero-big-banner__top-shade"></div>
                <div class="hero-big-banner__brand-stamp">
                  <img src="{{ asset('images/logo-cityicons-white.png') }}" alt="CityIcons" style="height:clamp(24px, 3vw, 36px); width:auto; display:block;">
                </div>
                <div class="hero-big-banner__bottom-shade"></div>

                <div class="hero-big-banner__content-overlay">
                  <div class="hero-big-banner__content-box">
                    <h1 class="hero-big-banner__hed">{{ $coverArticle->title }}</h1>
                  </div>
                </div>
              </a>

              <a href="{{ url('/article/' . $coverArticle->id) }}" class="hero-big-banner__details" style="display:block;">
                <span class="vogue-rubric vogue-rubric--red">
                  {{ $coverArticle->category ? $coverArticle->category->name : 'Editorial' }} · {{ $landingBlock['title'] ?? 'Cover Feature' }}
                </span>
                <p class="hero-big-banner__dek">{{ $coverArticle->excerpt }}</p>
                <div class="vogue-byline">
                  <span>By {{ $coverArticle->author_name ?? 'Editorial Staff' }}</span>
                  @if($coverArticle->published_at)
                    <span class="dot"></span>
                    <span>{{ $coverArticle->published_at->format('j F Y') }}</span>
                  @endif
                  <span class="dot"></span>
                  <span>{{ $coverArticle->read_time ?? '8 min read' }}</span>
                </div>
              </a>
            </div>
          @else
            <div class="hero-big-banner hero-big-banner--fallback" id="hero-banner">
              <div class="hero-big-banner__img-wrap hero-big-banner__fallback-canvas">
                <div class="hero-big-banner__top-shade"></div>
                <div class="hero-big-banner__brand-stamp">
                  <img src="{{ asset('images/logo-cityicons-white.png') }}" alt="{{ $siteSettings['site_name'] ?? 'CityIcons' }}" style="height:clamp(24px, 3vw, 36px); width:auto; display:block;">
                </div>
                <div class="hero-big-banner__content-overlay hero-big-banner__fallback-overlay">
                  <div class="hero-big-banner__content-box">
                    <span class="vogue-rubric" style="color:rgba(255,255,255,0.82); margin-bottom:14px;">
                      {{ $siteSettings['site_name'] ?? 'CITYICONS' }} · All-India Editorial Network
                    </span>
                    <h1 class="hero-big-banner__hed">
                      {{ $siteSettings['hero_headline'] ?? 'Stories, People & Cities Across India.' }}
                    </h1>
                    <p class="hero-big-banner__fallback-dek">
                      {{ $siteSettings['hero_tagline'] ?? 'Curating the defining voices in fashion, living culture, architecture, hospitality, and modern heritage.' }}
                    </p>
                    <div class="hero-big-banner__fallback-actions">
                      <button type="button" class="btn-header-subscribe" data-open-subscribe data-subscribe-source="landing-hero">
                        {{ $siteSettings['header_subscribe_label'] ?? 'Subscribe' }}
                      </button>
                      <a href="{{ url('/about') }}" class="hero-big-banner__ghost-btn">
                        About the Publication &rarr;
                      </a>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          @endif
        </div>
      </section>

    @elseif($landingBlock['key'] === 'city_news_strip' && $newsStrip && $newsStrip->count() > 0)
      <!-- ══ 2. CITY NEWS CAROUSEL / DISPATCH STRIP ══════════════════ -->
      <section class="city-news-strip-section">
        <div class="vogue-container">
          <div class="news-strip-header">
            <span class="news-strip-title">{{ $landingBlock['title'] ?? 'Latest City Dispatch · Across India' }}</span>
            <div class="news-strip-controls">
              <button class="strip-control-btn" id="btn-strip-prev" aria-label="Previous news"><i class="fas fa-chevron-left"></i></button>
              <button class="strip-control-btn" id="btn-strip-next" aria-label="Next news"><i class="fas fa-chevron-right"></i></button>
            </div>
          </div>
          <div class="city-news-track" id="city-news-track">
            @foreach($newsStrip as $art)
              <a href="{{ url('/article/' . $art->id) }}" class="city-news-mini-card">
                <div class="city-news-mini-card__img">
                  @if($art->cover_image)
                    <img src="{{ $art->cover_image }}" alt="{{ $art->title }}" loading="lazy">
                  @else
                    <div class="ci-img-fallback"><span>{{ $art->city ? $art->city->name : 'Dispatch' }}</span></div>
                  @endif
                </div>
                <span class="city-news-mini-card__city">{{ $art->city ? $art->city->name : 'National' }}</span>
                <h3 class="city-news-mini-card__hed">{{ $art->title }}</h3>
              </a>
            @endforeach
          </div>
        </div>
      </section>

    @elseif($landingBlock['key'] === 'city_showcases')
      <!-- ══ 3. DYNAMIC ADMIN-CONFIGURED CITY SECTIONS (1, 2 OR MULTIPLE) ═ -->
      @forelse($homeCitySections as $section)
        @php
          $secCity = $section['city'];
          $secLead = $section['lead'];
          $secItems = $section['items'];
          $secSlug = $secCity->slug;
          $hasCityStories = $secLead !== null || $secItems->isNotEmpty();
        @endphp

        @if(!$hasCityStories)
          <section id="sec-{{ $secSlug }}" class="city-edition-section">
            <div class="vogue-container">
              <div class="section-hed-bar">
                <h2 class="section-hed-title">{{ $secCity->name }}</h2>
                <a href="{{ url('/' . $secSlug) }}" class="section-hed-link">
                  <span>Explore {{ $secCity->name }} Edition</span>
                  <i class="fas fa-arrow-right"></i>
                </a>
              </div>

              <a href="{{ url('/' . $secSlug) }}"
                 class="ci-city-showcase-empty"
                 style="--city-accent: {{ $secCity->accent_color ?: '#b51622' }};{{ $secCity->hero_image ? " background-image: linear-gradient(120deg, rgba(12,12,15,0.88), rgba(12,12,15,0.58)), url('{$secCity->hero_image}');" : '' }}">
                <div class="ci-city-showcase-empty__inner">
                  <h3 class="ci-city-showcase-empty__title">{{ $secCity->name }} Icons</h3>
                  <p class="ci-city-showcase-empty__desc">
                    {{ $secCity->tagline ?: 'Independent city-focused documentation of culture, design, entrepreneurship, and defining figures in ' . $secCity->name . '.' }}
                  </p>
                  <span class="ci-city-showcase-empty__cta">
                    Open {{ $secCity->name }} Edition <i class="fas fa-arrow-right"></i>
                  </span>
                </div>
              </a>
            </div>
          </section>
        @elseif($section['layout'] === 'cinema')
          <section class="city-cinema-section" id="sec-{{ $secSlug }}">
            <div class="vogue-container">
              <div class="section-hed-bar">
                <h2 class="section-hed-title">{{ $secCity->name }}</h2>
                <a href="{{ url('/' . $secSlug) }}" class="section-hed-link">
                  <span>Explore {{ $secCity->name }} Edition</span>
                  <i class="fas fa-arrow-right"></i>
                </a>
              </div>

              @if($secLead)
                <a href="{{ url('/article/' . $secLead->id) }}" class="city-cinema-banner" style="display:block;">
                  @if($secLead->cover_image)
                    <img src="{{ $secLead->cover_image }}" alt="{{ $secLead->title }}">
                  @else
                    <div class="ci-img-fallback"></div>
                  @endif
                  <div class="city-cinema-overlay"></div>
                  <div class="city-cinema-content">
                    <span class="vogue-rubric">{{ $secLead->category ? $secLead->category->name : 'Culture' }} · {{ $secCity->name }} Showcase</span>
                    <h2 class="city-cinema-hed">{{ $secLead->title }}</h2>
                    <p class="city-cinema-dek">{{ $secLead->excerpt }}</p>
                    <div class="vogue-byline" style="color:rgba(255,255,255,0.85); margin-top:12px;">
                      <span>By {{ $secLead->author_name ?? 'Editorial Staff' }}</span>
                      @if($secLead->published_at)
                        <span class="dot"></span>
                        <span>{{ $secLead->published_at->format('j F Y') }}</span>
                      @endif
                    </div>
                  </div>
                </a>
              @endif

              @if($secItems->count() > 0)
                <div class="city-cinema-carousel-wrap">
                  <div class="city-cinema-carousel-header">
                    <span style="font-family:var(--font-sans); font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase;">More From {{ $secCity->name }}</span>
                    <div class="news-strip-controls">
                      <button class="strip-control-btn" data-track-prev="cinema-track-{{ $secSlug }}" aria-label="Previous story"><i class="fas fa-chevron-left"></i></button>
                      <button class="strip-control-btn" data-track-next="cinema-track-{{ $secSlug }}" aria-label="Next story"><i class="fas fa-chevron-right"></i></button>
                    </div>
                  </div>
                  <div class="city-cinema-carousel-track" id="cinema-track-{{ $secSlug }}">
                    @foreach($secItems as $a)
                      <a href="{{ url('/article/' . $a->id) }}" class="city-cinema-card">
                        <div class="city-cinema-card__media">
                          @if($a->cover_image)
                            <img src="{{ $a->cover_image }}" alt="{{ $a->title }}" loading="lazy">
                          @else
                            <div class="ci-img-fallback"><span>{{ $secCity->name }}</span></div>
                          @endif
                        </div>
                        <span class="vogue-rubric" style="font-size:0.6875rem;">{{ $a->category ? $a->category->name : 'Story' }}</span>
                        <h3 class="city-cinema-card__hed">{{ $a->title }}</h3>
                        <div class="vogue-byline">
                          <span>By {{ $a->author_name ?? 'Editorial Staff' }}</span>
                        </div>
                      </a>
                    @endforeach
                  </div>
                </div>
              @endif
            </div>
          </section>
        @else
          <section id="sec-{{ $secSlug }}" class="city-edition-section">
            <div class="vogue-container">
              <div class="section-hed-bar">
                <h2 class="section-hed-title">{{ $secCity->name }}</h2>
                <a href="{{ url('/' . $secSlug) }}" class="section-hed-link">
                  <span>Explore {{ $secCity->name }} Edition</span>
                  <i class="fas fa-arrow-right"></i>
                </a>
              </div>

              <div class="vogue-sticky-section">
                <div class="vogue-sticky-col">
                  <article class="vogue-sticky-lead">
                    @if($secLead)
                      <a href="{{ url('/article/' . $secLead->id) }}" class="vogue-sticky-lead__card">
                        @if($secLead->cover_image)
                          <img class="vogue-sticky-lead__img" src="{{ $secLead->cover_image }}" alt="{{ $secLead->title }}" loading="lazy">
                        @else
                          <div class="vogue-sticky-lead__img ci-img-fallback"></div>
                        @endif
                        <div class="vogue-sticky-lead__overlay"></div>
                        <div class="vogue-sticky-lead__content">
                          <span class="vogue-sticky-lead__rubric">{{ $secLead->category ? $secLead->category->name : 'Editorial' }} · {{ $secCity->name }}</span>
                          <h2 class="vogue-sticky-lead__hed">{{ $secLead->title }}</h2>
                          <div class="vogue-sticky-lead__byline">BY {{ strtoupper($secLead->author_name ?? 'Editorial Staff') }}</div>
                        </div>
                      </a>
                    @endif
                  </article>
                </div>

                <div class="vogue-scroll-right-grid">
                  @foreach($secItems->take(6) as $a)
                    <a href="{{ url('/article/' . $a->id) }}" class="vogue-sub-card">
                      <div class="vogue-sub-card__media">
                        @if($a->cover_image)
                          <img src="{{ $a->cover_image }}" alt="{{ $a->title }}" loading="lazy">
                        @else
                          <div class="ci-img-fallback"><span>{{ $secCity->name }}</span></div>
                        @endif
                      </div>
                      <span class="vogue-sub-card__rubric">{{ $a->category ? $a->category->name : 'Story' }}</span>
                      <h3 class="vogue-sub-card__hed">{{ $a->title }}</h3>
                      <div class="vogue-sub-card__byline">
                        <span>BY {{ strtoupper($a->author_name ?? 'Editorial Staff') }}</span>
                        @if($a->published_at)
                          <span class="vogue-sub-card__date">{{ $a->published_at->format('j F Y') }}</span>
                        @endif
                      </div>
                    </a>
                  @endforeach
                </div>
              </div>
            </div>
          </section>
        @endif
      @empty
        <section class="city-edition-section">
          <div class="vogue-container">
            <div class="section-hed-bar">
              <h2 class="section-hed-title">City Editions</h2>
              <a href="{{ url('/stories') }}" class="section-hed-link">
                <span>Explore Dispatches</span>
                <i class="fas fa-arrow-right"></i>
              </a>
            </div>
            <div class="ci-landing-editions-empty">
              <span class="vogue-rubric vogue-rubric--red">Independent City Desks</span>
              <h3>Every city documented on its own terms.</h3>
              <p>CityIcons launches dedicated cultural bureaus across India. Subscribe below to receive first dispatches as each city edition opens.</p>
              <div class="ci-landing-editions-empty__actions">
                <button type="button" class="btn-header-subscribe" data-open-subscribe data-subscribe-source="landing-editions">
                  {{ $siteSettings['header_subscribe_label'] ?? 'Subscribe' }}
                </button>
                <a href="{{ url('/contact') }}" class="section-hed-link">Contact Editorial &rarr;</a>
              </div>
            </div>
          </div>
        </section>
      @endforelse

    @elseif($landingBlock['key'] === 'weddings' && $weddingArticles && $weddingArticles->count() > 0)
      <!-- ══ 4. WEDDINGS & CELEBRATIONS (4-Column Grid) ══════════════ -->
      <section id="sec-weddings" class="vogue-weddings-section">
        <div class="vogue-container">
          <div class="section-hed-bar">
            <h2 class="section-hed-title">{{ $landingBlock['title'] ?? 'Weddings & Celebrations' }}</h2>
            <a href="{{ !empty($landingBlock['category_slug']) ? url('/category/' . $landingBlock['category_slug']) : url('/stories') }}" class="section-hed-link">
              <span>Explore All Stories</span>
              <i class="fas fa-arrow-right"></i>
            </a>
          </div>

          <div class="vogue-4col-grid" id="weddings-4col-grid">
            @foreach($weddingArticles as $a)
              <a href="{{ url('/article/' . $a->id) }}" class="vogue-4col-card">
                <div class="vogue-4col-card__media">
                  @if($a->cover_image)
                    <img src="{{ $a->cover_image }}" alt="{{ $a->title }}" loading="lazy">
                  @else
                    <div class="ci-img-fallback"><span>{{ $a->category ? $a->category->name : 'Editorial' }}</span></div>
                  @endif
                  <span class="vogue-card-badge-gallery" aria-label="Gallery">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                      <rect x="3" y="3" width="13" height="13" rx="2" ry="2"></rect>
                      <path d="M8 21h13V8"></path>
                    </svg>
                  </span>
                </div>
                <span class="vogue-4col-card__rubric">{{ $a->category ? $a->category->name : 'Weddings' }}</span>
                <h3 class="vogue-4col-card__hed">{{ $a->title }}</h3>
                <div class="vogue-4col-card__byline">
                  <span class="vogue-4col-card__author">BY {{ strtoupper($a->author_name ?? 'Editorial Staff') }}</span>
                  @if($a->published_at)
                    <span class="vogue-4col-card__date">{{ $a->published_at->format('j F Y') }}</span>
                  @endif
                </div>
              </a>
            @endforeach
          </div>
        </div>
      </section>
    @endif
  @endforeach

</x-layouts.app>
