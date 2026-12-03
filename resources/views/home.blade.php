<x-layouts.app title="CITYICONS — India's City Magazine" activeCity="home">

  <!-- ══ 1. HERO BIG BANNER (National Cover Story) ═══════════════ -->
  @if($coverArticle)
    <section class="hero-section-wrap">
      <div class="vogue-container">
        <div class="hero-big-banner" id="hero-banner">
          <a href="{{ url('/article/' . $coverArticle->id) }}" class="hero-big-banner__img-wrap" style="display:block;" aria-label="{{ $coverArticle->title }}">
            <img src="{{ $coverArticle->cover_image }}" alt="{{ $coverArticle->title }}" loading="eager">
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
              {{ $coverArticle->category ? $coverArticle->category->name : 'Editorial' }} · Cover Feature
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
      </div>
    </section>
  @endif

  <!-- ══ 2. CITY NEWS CAROUSEL / DISPATCH STRIP ══════════════════ -->
  @if($newsStrip && $newsStrip->count() > 0)
    <section class="city-news-strip-section">
      <div class="vogue-container">
        <div class="news-strip-header">
          <span class="news-strip-title">Latest City Dispatch · Across India</span>
          <div class="news-strip-controls">
            <button class="strip-control-btn" id="btn-strip-prev" aria-label="Previous news"><i class="fas fa-chevron-left"></i></button>
            <button class="strip-control-btn" id="btn-strip-next" aria-label="Next news"><i class="fas fa-chevron-right"></i></button>
          </div>
        </div>
        <div class="city-news-track" id="city-news-track">
          @foreach($newsStrip as $art)
            <a href="{{ url('/article/' . $art->id) }}" class="city-news-mini-card">
              <div class="city-news-mini-card__img">
                <img src="{{ $art->cover_image }}" alt="{{ $art->title }}" loading="lazy">
              </div>
              <span class="city-news-mini-card__city">{{ $art->city ? $art->city->name : 'National' }}</span>
              <h3 class="city-news-mini-card__hed">{{ $art->title }}</h3>
            </a>
          @endforeach
        </div>
      </div>
    </section>
  @endif

  <!-- ══ 3. CITY SECTION 1: BHAVNAGAR ════════════════════════════ -->
  @if($bhavLead || ($bhavGrid && $bhavGrid->count() > 0))
    <section id="sec-bhavnagar" class="city-edition-section">
      <div class="vogue-container">
        <div class="section-hed-bar">
          <h2 class="section-hed-title">Bhavnagar</h2>
          <a href="{{ url('/bhavnagar') }}" class="section-hed-link">
            <span>Explore Bhavnagar Edition</span>
            <i class="fas fa-arrow-right"></i>
          </a>
        </div>

        <div class="vogue-sticky-section">
          <div class="vogue-sticky-col">
            <article class="vogue-sticky-lead" id="bhavnagar-lead">
              @if($bhavLead)
                <a href="{{ url('/article/' . $bhavLead->id) }}" class="vogue-sticky-lead__card">
                  <img class="vogue-sticky-lead__img" src="{{ $bhavLead->cover_image }}" alt="{{ $bhavLead->title }}" loading="lazy">
                  <div class="vogue-sticky-lead__overlay"></div>
                  <div class="vogue-sticky-lead__content">
                    <span class="vogue-sticky-lead__rubric">{{ $bhavLead->category ? $bhavLead->category->name : 'Events' }} · Bhavnagar</span>
                    <h2 class="vogue-sticky-lead__hed">{{ $bhavLead->title }}</h2>
                    <div class="vogue-sticky-lead__byline">BY {{ strtoupper($bhavLead->author_name ?? 'Editorial Staff') }}</div>
                  </div>
                </a>
              @endif
            </article>
          </div>

          <div class="vogue-scroll-right-grid" id="bhavnagar-grid-6">
            @foreach($bhavGrid as $a)
              <a href="{{ url('/article/' . $a->id) }}" class="vogue-sub-card">
                <div class="vogue-sub-card__media">
                  <img src="{{ $a->cover_image }}" alt="{{ $a->title }}" loading="lazy">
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

  <!-- ══ 4. CITY SECTION 2: MUMBAI ═══════════════════════════════ -->
  @if($mumbaiLead || ($mumbaiGrid && $mumbaiGrid->count() > 0))
    <section id="sec-mumbai" class="city-edition-section">
      <div class="vogue-container">
        <div class="section-hed-bar">
          <h2 class="section-hed-title">Mumbai</h2>
          <a href="{{ url('/mumbai') }}" class="section-hed-link">
            <span>Explore Mumbai Edition</span>
            <i class="fas fa-arrow-right"></i>
          </a>
        </div>

        <div class="vogue-sticky-section">
          <div class="vogue-sticky-col">
            <article class="vogue-sticky-lead" id="mumbai-lead">
              @if($mumbaiLead)
                <a href="{{ url('/article/' . $mumbaiLead->id) }}" class="vogue-sticky-lead__card">
                  <img class="vogue-sticky-lead__img" src="{{ $mumbaiLead->cover_image }}" alt="{{ $mumbaiLead->title }}" loading="lazy">
                  <div class="vogue-sticky-lead__overlay"></div>
                  <div class="vogue-sticky-lead__content">
                    <span class="vogue-sticky-lead__rubric">{{ $mumbaiLead->category ? $mumbaiLead->category->name : 'Fashion' }} · Mumbai</span>
                    <h2 class="vogue-sticky-lead__hed">{{ $mumbaiLead->title }}</h2>
                    <div class="vogue-sticky-lead__byline">BY {{ strtoupper($mumbaiLead->author_name ?? 'Editorial Staff') }}</div>
                  </div>
                </a>
              @endif
            </article>
          </div>

          <div class="vogue-scroll-right-grid" id="mumbai-grid-6">
            @foreach($mumbaiGrid as $a)
              <a href="{{ url('/article/' . $a->id) }}" class="vogue-sub-card">
                <div class="vogue-sub-card__media">
                  <img src="{{ $a->cover_image }}" alt="{{ $a->title }}" loading="lazy">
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

  <!-- ══ 5. CITY SECTION 3: AHMEDABAD ════════════════════════════ -->
  @if($ahmdBanner || ($ahmdStories && $ahmdStories->count() > 0))
    <section class="city-cinema-section" id="sec-ahmedabad">
      <div class="vogue-container">
        <div class="section-hed-bar">
          <h2 class="section-hed-title">Ahmedabad</h2>
          <a href="{{ url('/ahmedabad') }}" class="section-hed-link">
            <span>Explore Ahmedabad Edition</span>
            <i class="fas fa-arrow-right"></i>
          </a>
        </div>

        @if($ahmdBanner)
          <a href="{{ url('/article/' . $ahmdBanner->id) }}" class="city-cinema-banner" id="ahmedabad-cinema-banner" style="display:block;">
            <img src="{{ $ahmdBanner->cover_image }}" alt="{{ $ahmdBanner->title }}">
            <div class="city-cinema-overlay"></div>
            <div class="city-cinema-content">
              <span class="vogue-rubric">{{ $ahmdBanner->category ? $ahmdBanner->category->name : 'Culture' }} · Ahmedabad Showcase</span>
              <h2 class="city-cinema-hed">{{ $ahmdBanner->title }}</h2>
              <p class="city-cinema-dek">{{ $ahmdBanner->excerpt }}</p>
              <div class="vogue-byline" style="color:rgba(255,255,255,0.85); margin-top:12px;">
                <span>By {{ $ahmdBanner->author_name ?? 'Editorial Staff' }}</span>
                @if($ahmdBanner->published_at)
                  <span class="dot"></span>
                  <span>{{ $ahmdBanner->published_at->format('j F Y') }}</span>
                @endif
              </div>
            </div>
          </a>
        @endif

        @if($ahmdStories && $ahmdStories->count() > 0)
          <div class="city-cinema-carousel-wrap">
            <div class="city-cinema-carousel-header">
              <span style="font-family:var(--font-sans); font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase;">More From Ahmedabad</span>
              <div class="news-strip-controls">
                <button class="strip-control-btn" id="btn-ahmd-prev" aria-label="Previous story"><i class="fas fa-chevron-left"></i></button>
                <button class="strip-control-btn" id="btn-ahmd-next" aria-label="Next story"><i class="fas fa-chevron-right"></i></button>
              </div>
            </div>
            <div class="city-cinema-carousel-track" id="ahmedabad-cinema-track">
              @foreach($ahmdStories as $a)
                <a href="{{ url('/article/' . $a->id) }}" class="city-cinema-card">
                  <div class="city-cinema-card__media">
                    <img src="{{ $a->cover_image }}" alt="{{ $a->title }}" loading="lazy">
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
  @endif

  <!-- ══ 6. WEDDINGS & CELEBRATIONS (4-Column Grid) ══════════════ -->
  @if($weddingArticles && $weddingArticles->count() > 0)
    <section id="sec-weddings" class="vogue-weddings-section">
      <div class="vogue-container">
        <div class="section-hed-bar">
          <h2 class="section-hed-title">Weddings &amp; Celebrations</h2>
          <a href="{{ url('/stories') }}" class="section-hed-link">
            <span>Explore All Stories</span>
            <i class="fas fa-arrow-right"></i>
          </a>
        </div>

        <div class="vogue-4col-grid" id="weddings-4col-grid">
          @foreach($weddingArticles as $a)
            <a href="{{ url('/article/' . $a->id) }}" class="vogue-4col-card">
              <div class="vogue-4col-card__media">
                <img src="{{ $a->cover_image }}" alt="{{ $a->title }}" loading="lazy">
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

</x-layouts.app>
