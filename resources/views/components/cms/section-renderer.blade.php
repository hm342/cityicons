@props([
  'section',
  'data' => [],
  'isCity' => false,
  'isFirstHero' => true,
])

@php
  $type = $section->section_type ?? 'articles_grid';
  $layout = $section->layout ?? '4col';
  $tone = $section->background_tone ?? 'default';
  $toneStyle = match ($tone) {
      'paper' => 'background-color: var(--vogue-bg-light, #f7f6f3); padding: 56px 0;',
      'ink' => 'background-color: #141418; color: #f5f5f5; padding: 56px 0;',
      default => '',
  };
  $toneClass = $tone === 'ink' ? 'rm-dark-theme' : '';
  $containerClass = $isCity ? 'rm-container-wide' : 'vogue-container';
  $siteBrandName = $siteSettings['site_name'] ?? 'CITYICONS';
  $logoWhite = !empty($siteSettings['site_logo_dark']) ? asset(ltrim($siteSettings['site_logo_dark'], '/')) : asset('images/logo-cityicons-white.png');
@endphp

@if($type === 'hero_banner')
  @php
    $coverArticle = $data['coverArticle'] ?? null;
    $heroIcons = ($data['heroIcons'] ?? collect())->values();
  @endphp
  <section class="hero-section-wrap" @if($toneStyle) style="{{ $toneStyle }}" @endif>
    <div class="{{ $containerClass }}">
      @if($section->image_path && $section->title)
        <div class="hero-big-banner" id="hero-banner-{{ $section->id ?? 'main' }}">
          <a href="{{ $data['cta_url'] ?? url('/icons') }}" class="hero-big-banner__img-wrap" style="display:block;" aria-label="{{ $section->title }}">
            <img src="{{ $section->image_path }}" alt="{{ $section->title }}" loading="eager">
            <div class="hero-big-banner__top-shade"></div>
            <div class="hero-big-banner__brand-stamp">
              <img src="{{ $logoWhite }}" alt="{{ $siteBrandName }}" style="height:clamp(24px, 3vw, 36px); width:auto; display:block;">
            </div>
            <div class="hero-big-banner__bottom-shade"></div>
            <div class="hero-big-banner__content-overlay">
              <div class="hero-big-banner__content-box">
                @if($isFirstHero)
                  <h1 class="hero-big-banner__hed">{{ $section->title }}</h1>
                @else
                  <h2 class="hero-big-banner__hed">{{ $section->title }}</h2>
                @endif
              </div>
            </div>
          </a>
          @if($section->subtitle)
            <div class="hero-big-banner__details">
              <p class="hero-big-banner__dek">{{ $section->subtitle }}</p>
            </div>
          @endif
        </div>
      @elseif($heroIcons->isNotEmpty())
        <div class="hero-big-banner hero-big-banner--spotlight" id="hero-banner-{{ $section->id ?? 'main' }}" data-hero-spotlight>
          <div class="hero-big-banner__img-wrap hero-big-banner__spotlight-stage">
            <div class="hero-big-banner__top-shade"></div>
            <div class="hero-big-banner__brand-stamp">
              <img src="{{ $logoWhite }}" alt="{{ $siteBrandName }}" style="height:clamp(24px, 3vw, 36px); width:auto; display:block;">
            </div>

            @foreach($heroIcons as $hIdx => $heroIcon)
              @php
                $heroImg = $heroIcon->portrait_image ?: $heroIcon->cover_image;
                $heroUrl = url('/person/' . ($heroIcon->slug ?: $heroIcon->id));
                $heroMeta = collect([$heroIcon->category?->name, $heroIcon->city?->name])->filter()->implode(' · ');
                $heroSummary = $heroIcon->tagline ?: $heroIcon->profession;
              @endphp
              <div class="hero-spotlight-slide {{ $hIdx === 0 ? 'is-active' : '' }}" data-hero-slide="{{ $hIdx }}" @if($hIdx !== 0) aria-hidden="true" @endif>
                <img
                  src="{{ $heroImg }}"
                  alt="{{ $heroIcon->name }}"
                  class="hero-spotlight-slide__img"
                  loading="{{ $hIdx === 0 ? 'eager' : 'lazy' }}"
                  @if($hIdx === 0) fetchpriority="high" @endif
                  decoding="async"
                >
                <div class="hero-big-banner__bottom-shade"></div>
                <div class="hero-big-banner__content-overlay">
                  <div class="hero-big-banner__content-box">
                    @if($heroMeta)
                      <span class="vogue-rubric" style="color:rgba(255,255,255,0.85); margin-bottom:10px;">
                        {{ $heroMeta }}
                      </span>
                    @endif
                    @if($isFirstHero && $hIdx === 0)
                      <h1 class="hero-big-banner__hed">{{ $heroIcon->name }}</h1>
                    @else
                      <h2 class="hero-big-banner__hed">{{ $heroIcon->name }}</h2>
                    @endif
                    @if($heroSummary)
                      <p class="hero-big-banner__fallback-dek" style="margin-bottom:20px;">
                        {{ $heroSummary }}
                      </p>
                    @endif
                    <div class="hero-big-banner__fallback-actions">
                      <a href="{{ $heroUrl }}" class="hero-big-banner__ghost-btn">
                        View Icon Profile &rarr;
                      </a>
                    </div>
                  </div>
                </div>
              </div>
            @endforeach

            @if($heroIcons->count() > 1)
              <button type="button" class="hero-spotlight-arrow prev" data-hero-prev aria-label="Previous Icon">
                <i class="fas fa-chevron-left" aria-hidden="true"></i>
              </button>
              <button type="button" class="hero-spotlight-arrow next" data-hero-next aria-label="Next Icon">
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
              </button>
              <div class="hero-spotlight-dots">
                @foreach($heroIcons as $hIdx => $heroIcon)
                  <button
                    type="button"
                    class="hero-spotlight-dot {{ $hIdx === 0 ? 'is-active' : '' }}"
                    data-hero-dot="{{ $hIdx }}"
                    aria-label="Show {{ $heroIcon->name }}"
                    @if($hIdx === 0) aria-current="true" @endif
                  ></button>
                @endforeach
              </div>
            @endif
          </div>
        </div>
      @else
        <div class="hero-big-banner hero-big-banner--fallback" id="hero-banner">
          <div class="hero-big-banner__img-wrap hero-big-banner__fallback-canvas">
            <div class="hero-big-banner__top-shade"></div>
            <div class="hero-big-banner__brand-stamp">
              <img src="{{ $logoWhite }}" alt="{{ $siteBrandName }}" style="height:clamp(24px, 3vw, 36px); width:auto; display:block;">
            </div>
            <div class="hero-big-banner__content-overlay hero-big-banner__fallback-overlay">
              <div class="hero-big-banner__content-box">
                <span class="vogue-rubric" style="color:rgba(255,255,255,0.82); margin-bottom:14px;">
                  {{ $siteBrandName }} · {{ $siteSettings['tagline'] ?? 'All-India Icons Directory' }}
                </span>
                @if($isFirstHero)
                  <h1 class="hero-big-banner__hed">
                    {{ $section->title ?: ($siteSettings['hero_headline'] ?? "India's Living Record of Icons.") }}
                  </h1>
                @else
                  <h2 class="hero-big-banner__hed">
                    {{ $section->title ?: ($siteSettings['hero_headline'] ?? "India's Living Record of Icons.") }}
                  </h2>
                @endif
                <p class="hero-big-banner__fallback-dek">
                  {{ $section->subtitle ?: ($siteSettings['hero_tagline'] ?? ($siteSettings['hero_subline'] ?? 'Documenting defining leaders, creators, architects, and changemakers across India.')) }}
                </p>
                <div class="hero-big-banner__fallback-actions">
                  <a href="{{ $data['cta_url'] ?? url('/icons') }}" class="hero-big-banner__ghost-btn">
                    {{ $data['cta_label'] ?? 'Explore All Icons' }} &rarr;
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>
      @endif
    </div>
  </section>

@elseif($type === 'city_news_strip')
  @php $items = $data['items'] ?? collect(); @endphp
  @if($items->count() > 0)
    <section class="city-news-strip-section {{ $toneClass }}" @if($toneStyle) style="{{ $toneStyle }}" @endif>
      <div class="{{ $containerClass }}">
        <div class="news-strip-header">
          <span class="news-strip-title">{{ $section->title ?: 'Latest City Dispatch · Across India' }}</span>
          <div class="news-strip-controls">
            <button class="strip-control-btn" id="btn-strip-prev" aria-label="Previous news"><i class="fas fa-chevron-left"></i></button>
            <button class="strip-control-btn" id="btn-strip-next" aria-label="Next news"><i class="fas fa-chevron-right"></i></button>
          </div>
        </div>
        <div class="city-news-track" id="city-news-track">
          @foreach($items as $art)
            <a href="{{ $art->publicUrl() }}" class="city-news-mini-card">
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
  @endif

@elseif($type === 'city_showcases')
  @php $homeCitySections = $data['homeCitySections'] ?? collect(); @endphp
  @forelse($homeCitySections as $citySec)
    @php
      $secCity = $citySec['city'];
      $secLead = $citySec['lead'];
      $secItems = $citySec['items'];
      $secSlug = $secCity->slug;
      $hasCityStories = $secLead !== null || $secItems->isNotEmpty();
    @endphp
    @if(!$hasCityStories)
      <section id="sec-{{ $secSlug }}" class="city-edition-section">
        <div class="{{ $containerClass }}">
          <div class="section-hed-bar">
            <h2 class="section-hed-title">{{ $secCity->name }}</h2>
            <a href="{{ url('/' . $secSlug) }}" class="section-hed-link">
              <span>Explore {{ $secCity->name }} Edition</span>
              <i class="fas fa-arrow-right"></i>
            </a>
          </div>
          <a href="{{ url('/' . $secSlug) }}"
             class="ci-city-showcase-empty"
             style="--city-accent: {{ $secCity->accent_color ?: '#b51622' }};{{ $secCity->hero_image ? " background-image: linear-gradient(120deg, rgba(12,12,15,0.88), rgba(12,12,15,0.58)), url('" . e($secCity->hero_image) . "');" : '' }}">
            <div class="ci-city-showcase-empty__inner">
              <h3 class="ci-city-showcase-empty__title">{{ $secCity->name }} Icons</h3>
              <p class="ci-city-showcase-empty__desc">
                {{ $secCity->tagline ?: 'Independent city-focused documentation of culture, design, entrepreneurship, and defining figures in ' . $secCity->name . '.' }}
              </p>
              <span class="ci-city-showcase-empty__cta">Open {{ $secCity->name }} Edition <i class="fas fa-arrow-right"></i></span>
            </div>
          </a>
        </div>
      </section>
    @elseif($citySec['layout'] === 'cinema')
      <section class="city-cinema-section" id="sec-{{ $secSlug }}">
        <div class="{{ $containerClass }}">
          <div class="section-hed-bar">
            <h2 class="section-hed-title">{{ $secCity->name }}</h2>
            <a href="{{ url('/' . $secSlug) }}" class="section-hed-link">
              <span>Explore {{ $secCity->name }} Edition</span>
              <i class="fas fa-arrow-right"></i>
            </a>
          </div>
          @if($secLead)
            @php
              $leadImg = $secLead->portrait_image ?: $secLead->cover_image;
              $leadUrl = url('/person/' . ($secLead->slug ?: $secLead->id));
            @endphp
            <a href="{{ $leadUrl }}" class="city-cinema-banner" style="display:block;">
              @if($leadImg)
                <img src="{{ $leadImg }}" alt="{{ $secLead->name }}">
              @else
                <div class="ci-img-fallback"></div>
              @endif
              <div class="city-cinema-overlay"></div>
              <div class="city-cinema-content">
                <span class="vogue-rubric">{{ $secLead->category ? $secLead->category->name . ' · ' : '' }}{{ $secCity->name }} Icons</span>
                <h2 class="city-cinema-hed">{{ $secLead->name }}</h2>
                @if($secLead->tagline || $secLead->profession)
                  <p class="city-cinema-dek">{{ $secLead->tagline ?: $secLead->profession }}</p>
                @endif
              </div>
            </a>
          @endif
          @if($secItems->count() > 0)
            <div class="city-cinema-carousel-wrap">
              <div class="city-cinema-carousel-header">
                <span style="font-family:var(--font-sans); font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase;">More Icons From {{ $secCity->name }}</span>
                <div class="news-strip-controls">
                  <button class="strip-control-btn" data-track-prev="cinema-track-{{ $secSlug }}" aria-label="Previous icon"><i class="fas fa-chevron-left"></i></button>
                  <button class="strip-control-btn" data-track-next="cinema-track-{{ $secSlug }}" aria-label="Next icon"><i class="fas fa-chevron-right"></i></button>
                </div>
              </div>
              <div class="city-cinema-carousel-track" id="cinema-track-{{ $secSlug }}">
                @foreach($secItems as $person)
                  @php $pImg = $person->portrait_image ?: $person->cover_image; @endphp
                  <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="city-cinema-card">
                    <div class="city-cinema-card__media">
                      @if($pImg)
                        <img src="{{ $pImg }}" alt="{{ $person->name }}" loading="lazy">
                      @else
                        <div class="ci-img-fallback"><span>{{ $person->name }}</span></div>
                      @endif
                    </div>
                    @if($person->category)
                      <span class="vogue-rubric" style="font-size:0.6875rem;">{{ $person->category->name }}</span>
                    @endif
                    <h3 class="city-cinema-card__hed">{{ $person->name }}</h3>
                  </a>
                @endforeach
              </div>
            </div>
          @endif
        </div>
      </section>
    @else
      <section id="sec-{{ $secSlug }}" class="city-edition-section">
        <div class="{{ $containerClass }}">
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
                  @php
                    $leadImg = $secLead->portrait_image ?: $secLead->cover_image;
                    $leadUrl = url('/person/' . ($secLead->slug ?: $secLead->id));
                  @endphp
                  <a href="{{ $leadUrl }}" class="vogue-sticky-lead__card">
                    @if($leadImg)
                      <img class="vogue-sticky-lead__img" src="{{ $leadImg }}" alt="{{ $secLead->name }}" loading="lazy">
                    @else
                      <div class="vogue-sticky-lead__img ci-img-fallback"></div>
                    @endif
                    <div class="vogue-sticky-lead__overlay"></div>
                    <div class="vogue-sticky-lead__content">
                      <span class="vogue-sticky-lead__rubric">{{ $secLead->category ? $secLead->category->name . ' · ' : '' }}{{ $secCity->name }}</span>
                      <h2 class="vogue-sticky-lead__hed">{{ $secLead->name }}</h2>
                      @if($secLead->profession)
                        <div class="vogue-sticky-lead__byline">{{ strtoupper($secLead->profession) }}</div>
                      @endif
                    </div>
                  </a>
                @endif
              </article>
            </div>
            <div class="vogue-scroll-right-grid">
              @foreach($secItems->take(6) as $person)
                @php $pImg = $person->portrait_image ?: $person->cover_image; @endphp
                <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="vogue-sub-card">
                  <div class="vogue-sub-card__media">
                    @if($pImg)
                      <img src="{{ $pImg }}" alt="{{ $person->name }}" loading="lazy">
                    @else
                      <div class="ci-img-fallback"><span>{{ $person->name }}</span></div>
                    @endif
                  </div>
                  @if($person->category)
                    <span class="vogue-sub-card__rubric">{{ $person->category->name }}</span>
                  @endif
                  <h3 class="vogue-sub-card__hed">{{ $person->name }}</h3>
                  @if($person->profession)
                    <div class="vogue-sub-card__byline">
                      <span>{{ $person->profession }}</span>
                    </div>
                  @endif
                </a>
              @endforeach
            </div>
          </div>
        </div>
      </section>
    @endif
  @empty
    <section class="city-edition-section">
      <div class="{{ $containerClass }}">
        <div class="section-hed-bar">
          <h2 class="section-hed-title">City Editions</h2>
          <a href="{{ url('/icons') }}" class="section-hed-link"><span>Explore Icons</span><i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="ci-landing-editions-empty">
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

@elseif($type === 'magazine_shelf')
  @php $magazines = $data['items'] ?? collect(); @endphp
  @if($magazines->count() > 0)
    <section class="vogue-weddings-section {{ $toneClass }}" @if($toneStyle) style="{{ $toneStyle }}" @endif>
      <div class="{{ $containerClass }}">
        <div class="ci-bookshelf-showcase">
          <div class="ci-bookshelf-showcase__head">
            <h2 class="ci-bookshelf-showcase__title">{{ $section->title ?: 'Explore Our Collection' }}</h2>
            <a href="{{ $data['cta_url'] ?? url('/magazine') }}" class="ci-bookshelf-showcase__more">
              <span>{{ $data['cta_label'] ?: 'Explore More Magazines' }}</span>
              <i class="fas fa-arrow-right" aria-hidden="true"></i>
            </a>
          </div>
          <x-magazine-shelf-rack :editions="$magazines" />
        </div>
      </div>
    </section>
  @endif

@elseif($type === 'people_directory')
  @php $peopleItems = $data['items'] ?? collect(); @endphp
  @if($peopleItems->count() > 0)
    <section class="vogue-weddings-section {{ $toneClass }}" @if($toneStyle) style="{{ $toneStyle }}" @endif>
      <div class="{{ $containerClass }}">
        <div class="section-hed-bar">
          <h2 class="section-hed-title">{{ $section->title ?: 'Featured People' }}</h2>
          @if(!empty($data['cta_url']))
            <a href="{{ $data['cta_url'] }}" class="section-hed-link">
              <span>{{ $data['cta_label'] ?: 'View Full Directory' }}</span>
              <i class="fas fa-arrow-right"></i>
            </a>
          @endif
        </div>
        <div class="vogue-4col-grid">
          @foreach($peopleItems as $person)
            <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="vogue-4col-card">
              <div class="vogue-4col-card__media">
                @if($person->portrait_image ?: $person->cover_image)
                  <img src="{{ $person->portrait_image ?: $person->cover_image }}" alt="{{ $person->name }}" loading="lazy">
                @else
                  <div class="ci-img-fallback"><span>{{ $person->name }}</span></div>
                @endif
              </div>
              @if($person->category || $person->city)
                <span class="vogue-4col-card__rubric">{{ collect([$person->category?->name, $person->city?->name])->filter()->implode(' · ') }}</span>
              @endif
              <h3 class="vogue-4col-card__hed">{{ $person->name }}</h3>
              @if($person->profession)
                <div class="vogue-4col-card__byline"><span>{{ $person->profession }}</span></div>
              @endif
            </a>
          @endforeach
        </div>
      </div>
    </section>
  @endif

@elseif($type === 'brands_grid')
  @php $brands = $data['items'] ?? collect(); @endphp
  @if($brands->count() > 0)
    <section class="vogue-weddings-section {{ $toneClass }}" @if($toneStyle) style="{{ $toneStyle }}" @endif>
      <div class="{{ $containerClass }}">
        <div class="section-hed-bar">
          <h2 class="section-hed-title">{{ $section->title ?: 'Featured Partners' }}</h2>
          @if(!empty($data['cta_url']))
            <a href="{{ $data['cta_url'] }}" class="section-hed-link">
              <span>{{ $data['cta_label'] ?: 'Explore Partners' }}</span>
              <i class="fas fa-arrow-right"></i>
            </a>
          @endif
        </div>
        <div class="vogue-4col-grid">
          @foreach($brands as $brand)
            <div style="border-top:1px solid var(--vogue-border); padding-top:16px;">
              @if($brand->logo_image)
                <img src="{{ $brand->logo_image }}" alt="{{ $brand->name }}" style="height:44px; width:auto; object-fit:contain; margin-bottom:12px;">
              @endif
              <h3 style="font-family:var(--font-didot); font-size:1.25rem; font-weight:600; margin-bottom:6px;">{{ $brand->name }}</h3>
              @if($brand->city)
                <div style="font-size:0.75rem; color:var(--vogue-muted); margin-bottom:6px;">{{ $brand->city->name }}</div>
              @endif
              @if($brand->description)
                <p style="font-size:0.86rem; color:var(--vogue-muted); line-height:1.55;">{{ \Illuminate\Support\Str::limit($brand->description, 120) }}</p>
              @endif
            </div>
          @endforeach
        </div>
      </div>
    </section>
  @endif

@elseif($type === 'editorial_html')
  <section class="vogue-weddings-section {{ $toneClass }}" @if($toneStyle) style="{{ $toneStyle }}" @endif>
    <div class="{{ $containerClass }}">
      @if($section->title)
        <div class="section-hed-bar">
          <h2 class="section-hed-title">{{ $section->title }}</h2>
          @if(!empty($data['cta_url']))
            <a href="{{ $data['cta_url'] }}" class="section-hed-link">
              <span>{{ $data['cta_label'] ?: 'Learn More' }}</span>
              <i class="fas fa-arrow-right"></i>
            </a>
          @endif
        </div>
      @endif
      @if($section->image_path)
        <div style="margin-bottom:28px;">
          <img src="{{ $section->image_path }}" alt="{{ $section->title }}" style="width:100%; max-height:460px; object-fit:cover;">
        </div>
      @endif
      @if($section->subtitle)
        <p style="font-family:var(--font-garamond); font-size:clamp(1.25rem, 1.8vw, 1.55rem); line-height:1.45; margin-bottom:20px; max-width:820px;">
          {{ $section->subtitle }}
        </p>
      @endif
      @if(!empty($data['body']))
        <div class="editorial-policy-prose" style="max-width:860px;">
          {!! $data['body'] !!}
        </div>
      @endif
    </div>
  </section>

@else
  {{-- Default: 'articles_grid' (Flexible Category / City / Custom Filtered Feed) --}}
  @php
    $articles = $data['items'] ?? collect();
    $lead = $articles->first();
    $rest = $articles->slice(1);
    $sectionTitle = $section->title ?: ($section->category ? $section->category->name : 'Featured Stories');
  @endphp
  @if($articles->count() > 0)
    <section class="vogue-weddings-section {{ $toneClass }}" @if($toneStyle) style="{{ $toneStyle }}" @endif>
      <div class="{{ $containerClass }}">
        <div class="section-hed-bar">
          <h2 class="section-hed-title">{{ $sectionTitle }}</h2>
          @if(!empty($data['cta_url']))
            <a href="{{ $data['cta_url'] }}" class="section-hed-link">
              <span>{{ $data['cta_label'] ?: 'Explore All Stories' }}</span>
              <i class="fas fa-arrow-right"></i>
            </a>
          @endif
        </div>

        @if($layout === 'sticky_lead' && $lead)
          <div class="vogue-sticky-section">
            <div class="vogue-sticky-col">
              <article class="vogue-sticky-lead">
                <a href="{{ $lead->publicUrl() }}" class="vogue-sticky-lead__card">
                  @if($lead->cover_image)
                    <img class="vogue-sticky-lead__img" src="{{ $lead->cover_image }}" alt="{{ $lead->title }}" loading="lazy">
                  @else
                    <div class="vogue-sticky-lead__img ci-img-fallback"></div>
                  @endif
                  <div class="vogue-sticky-lead__overlay"></div>
                  <div class="vogue-sticky-lead__content">
                    <span class="vogue-sticky-lead__rubric">{{ $lead->category ? $lead->category->name : 'Editorial' }}{{ $lead->city ? ' · ' . $lead->city->name : '' }}</span>
                    <h2 class="vogue-sticky-lead__hed">{{ $lead->title }}</h2>
                    <div class="vogue-sticky-lead__byline">BY {{ strtoupper($lead->author_name ?? 'Editorial Staff') }}</div>
                  </div>
                </a>
              </article>
            </div>
            <div class="vogue-scroll-right-grid">
              @foreach($rest->take(6) as $a)
                <a href="{{ $a->publicUrl() }}" class="vogue-sub-card">
                  <div class="vogue-sub-card__media">
                    @if($a->cover_image)
                      <img src="{{ $a->cover_image }}" alt="{{ $a->title }}" loading="lazy">
                    @else
                      <div class="ci-img-fallback"><span>{{ $a->category ? $a->category->name : 'Story' }}</span></div>
                    @endif
                  </div>
                  <span class="vogue-sub-card__rubric">{{ $a->category ? $a->category->name : 'Story' }}</span>
                  <h3 class="vogue-sub-card__hed">{{ $a->title }}</h3>
                </a>
              @endforeach
            </div>
          </div>
        @elseif($layout === 'list')
          <div style="border-top:1px solid var(--vogue-border);">
            @foreach($articles as $a)
              <a href="{{ $a->publicUrl() }}" style="display:grid; grid-template-columns:160px minmax(0,1fr); gap:24px; padding:22px 0; border-bottom:1px solid var(--vogue-border); align-items:center;">
                <div style="aspect-ratio:16/9; overflow:hidden; background:#eee;">
                  @if($a->cover_image)
                    <img src="{{ $a->cover_image }}" alt="{{ $a->title }}" style="width:100%; height:100%; object-fit:cover; object-position:center 15%;" loading="lazy">
                  @endif
                </div>
                <div>
                  <span class="vogue-4col-card__rubric">{{ $a->category ? $a->category->name : 'Editorial' }}{{ $a->city ? ' · ' . $a->city->name : '' }}</span>
                  <h3 style="font-family:var(--font-didot); font-size:1.35rem; font-weight:600; margin:4px 0 6px;">{{ $a->title }}</h3>
                  @if($a->excerpt)
                    <p style="font-size:0.9rem; color:var(--vogue-muted); line-height:1.5;">{{ \Illuminate\Support\Str::limit($a->excerpt, 150) }}</p>
                  @endif
                </div>
              </a>
            @endforeach
          </div>
        @else
          <div class="vogue-4col-grid">
            @foreach($articles as $a)
              <a href="{{ $a->publicUrl() }}" class="vogue-4col-card">
                <div class="vogue-4col-card__media">
                  @if($a->cover_image)
                    <img src="{{ $a->cover_image }}" alt="{{ $a->title }}" loading="lazy">
                  @else
                    <div class="ci-img-fallback"><span>{{ $a->category ? $a->category->name : 'Editorial' }}</span></div>
                  @endif
                </div>
                <span class="vogue-4col-card__rubric">{{ $a->category ? $a->category->name : 'Editorial' }}{{ $a->city ? ' · ' . $a->city->name : '' }}</span>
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
        @endif
      </div>
    </section>
  @endif
@endif
