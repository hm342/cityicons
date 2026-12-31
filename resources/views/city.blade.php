@php
  $cityId = is_object($city) ? $city->slug : ($city ?? 'city');
  $cityName = is_object($city) ? $city->name : ucfirst($cityId);
  $isFlagship = is_object($city) ? (bool) ($city->is_flagship ?? false) : false;
  $heroCover = ($city && is_object($city) && $city->hero_image) ? $city->hero_image : null;
  $cityOgFallback = $heroCover ?: ($featuredIcons ?? collect())->first()?->portrait_image ?: ($featuredIcons ?? collect())->first()?->cover_image;
  $pageTitle = $cityName . ' Icons — ' . ($isFlagship ? 'Flagship Edition' : 'City Edition') . ' · CITYICONS';
  $subscribeLabel = $siteSettings['header_subscribe_label'] ?? 'Subscribe';
  $showSearch = ($siteSettings['header_show_search'] ?? '1') === '1';

  $cityAccent = (is_object($city) && !empty($city->accent_color)) ? $city->accent_color : '#b51622';
  $cityState = is_object($city) ? ($city->state ?? null) : null;
  $cityTagline = is_object($city) ? ($city->tagline ?? null) : null;
  $sectionsList = $citySections ?? (is_object($city) ? \App\Support\PageSections::resolveCitySections($city) : []);
  $heroEnabled = ($sectionsList['hero']['enabled'] ?? true);
  $cityCanonical = url('/' . $cityId);
  $cityDesc = $cityTagline
    ?: "Independent city-focused documentation of icons and living cultural heritage across {$cityName}.";
  $cityOgImage = $cityOgFallback
    ? (str_starts_with($cityOgFallback, 'http') ? $cityOgFallback : asset(ltrim($cityOgFallback, '/')))
    : null;
  $citySchema = [
    '@context' => 'https://schema.org',
    '@type' => 'CollectionPage',
    'name' => $pageTitle,
    'description' => $cityDesc,
    'url' => $cityCanonical,
  ];
  $cityBreadcrumb = [
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
      ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
      ['@type' => 'ListItem', 'position' => 2, 'name' => $cityName, 'item' => $cityCanonical],
    ],
  ];
@endphp

<x-layouts.app
  :title="$pageTitle"
  :description="$cityDesc"
  :canonical="$cityCanonical"
  :ogImage="$cityOgImage"
  :ogImageAlt="$cityName . ' Icons'"
  :city="$city"
  activeCity="city-home"
  :transparentHeader="true"
  :darkTheme="true"
>
  @push('schema')
    <script type="application/ld+json">{!! json_encode($citySchema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <script type="application/ld+json">{!! json_encode($cityBreadcrumb, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
  @endpush

  @if(!$heroEnabled)
    <x-slot:header>
      <x-city-header :city="$city" active="city-home" />
    </x-slot:header>
    <h1 class="sr-only">{{ $cityName }} Icons</h1>
  @endif

  @foreach($sectionsList as $secKey => $secCfg)
    @if(!($secCfg['enabled'] ?? true))
      @continue
    @endif

    @if($secKey === 'hero')
      <!-- ════════════════════════════════════════════════════════════
           1. HERO SECTION (Real Moments Full-Bleed Hero & Minimal Header)
           ════════════════════════════════════════════════════════════ -->
      <div id="sec-hero"></div>
      <div class="rm-hero-wrap" id="rm-hero-wrap" style="--city-accent: {{ $cityAccent }};">

        <!-- Top Floating Header Overlay (No Horizontal Subnav) -->
        <header class="rm-header-overlay" id="rm-header-overlay">
          <div class="rm-header-row">
            <div class="rm-header-left">
              <button class="rm-menu-btn" id="btn-open-drawer" aria-label="Open Navigation Menu" aria-controls="vogue-drawer" aria-expanded="false">
                <i class="fas fa-bars"></i>
              </button>
            </div>

            <x-city-logo :city="$city" theme="white" />

            <div class="rm-header-right">
              @if(($siteSettings['header_show_subscribe'] ?? '1') === '1')
                <button type="button" class="rm-header-btn-nominate" data-open-subscribe data-subscribe-source="header">
                  {{ $subscribeLabel }}
                </button>
              @endif
              @if($showSearch)
                <button class="rm-menu-btn" id="btn-open-search" aria-label="Search" aria-controls="vogue-search-modal" aria-expanded="false">
                  <i class="fas fa-search"></i>
                </button>
              @endif
            </div>
          </div>
        </header>

        @php $slideCount = isset($heroSlides) ? $heroSlides->count() : 0; @endphp

        @forelse($heroSlides as $idx => $slide)
          <div class="rm-hero-slide {{ $idx === 0 ? 'active is-active' : '' }}">
            @php
              $slideBg = ($slide instanceof \App\Models\Person)
                ? ($slide->hero_image ?: $heroCover)
                : ($slide->cover_image ?: $heroCover);
              $slideTitle = $slide->name ?? $slide->title;
              $slideUrl = method_exists($slide, 'publicUrl')
                ? $slide->publicUrl()
                : url('/person/' . ($slide->slug ?: $slide->id));
              $slideCta = ($slide instanceof \App\Models\Person) ? 'View Profile' : 'View Post';
            @endphp
            @if($slideBg)
              <img
                src="{{ $slideBg }}"
                alt="{{ $slideTitle }}"
                class="rm-hero-bg"
                decoding="async"
                loading="{{ $idx === 0 ? 'eager' : 'lazy' }}"
                @if($idx === 0) fetchpriority="high" @endif
              >
            @else
              <div class="rm-hero-bg" data-rm-parallax="hero" style="background:#141417;"></div>
            @endif
            <div class="rm-hero-overlay"></div>
            <div class="rm-hero-content">
              <span class="cat-italic">{{ $slide->category ? $slide->category->name : ($isFlagship ? 'Flagship Edition' : 'City Edition') }}</span>
              @if($idx === 0)
                <h1 class="rm-hero-title">{{ $slideTitle }}</h1>
              @else
                <h2 class="rm-hero-title">{{ $slideTitle }}</h2>
              @endif
              <a href="{{ $slideUrl }}" class="btn-pill rm-btn-effect">
                <span>{{ $slideCta }}</span>
                <span aria-hidden="true">&rarr;</span>
              </a>
            </div>
          </div>
        @empty
          <div class="rm-hero-slide active is-active {{ $heroCover ? '' : 'rm-hero-slide--fallback' }}">
            @if($heroCover)
              <img
                src="{{ $heroCover }}"
                alt="{{ $secCfg['title'] ?? $cityName }}"
                class="rm-hero-bg"
                decoding="async"
                loading="eager"
                fetchpriority="high"
              >
            @endif
            <div class="rm-hero-overlay"></div>
            <div class="rm-hero-content">
              <span class="cat-italic">
                {{ $cityState ? $cityState . ' · ' : '' }}{{ $secCfg['subtitle'] ?: ($isFlagship ? 'Flagship Edition' : 'City Edition') }}
              </span>
              <h1 class="rm-hero-title">{{ $secCfg['title'] ?? "{$cityName}, Documented." }}</h1>
              <p class="rm-hero-tagline">
                {{ $cityTagline ?: "Documenting verified icons across leadership, design, craftsmanship, and living culture in {$cityName}." }}
              </p>
              <div class="rm-hero-actions">
                <a href="#sec-featured-icons" class="ci-city-hero-ghost-btn">
                  Explore Icons &darr;
                </a>
              </div>
            </div>
          </div>
        @endforelse

        @if($slideCount > 1)
          <button type="button" class="rm-hero-arrow prev" id="rm-edge-prev" aria-label="Previous Slide">
            <i class="fas fa-chevron-left" aria-hidden="true"></i>
          </button>
          <button type="button" class="rm-hero-arrow next" id="rm-edge-next" aria-label="Next Slide">
            <i class="fas fa-chevron-right" aria-hidden="true"></i>
          </button>

          <div class="rm-hero-dots">
            @foreach($heroSlides as $idx => $s)
              <button type="button" class="rm-hero-dot {{ $idx === 0 ? 'active is-active' : '' }}" aria-label="Slide {{ $idx + 1 }}" @if($idx === 0) aria-current="true" @endif></button>
            @endforeach
          </div>
        @endif

      </div>

    @elseif($secKey === 'manifesto')
      @if(isset($adBanners) && $adBanners->isNotEmpty())
        <x-ad-banner :ad="$adBanners->first()" :city="$city" />
      @endif
      <!-- ════════════════════════════════════════════════════════════
           2. EDITORIAL MANIFESTO
           ════════════════════════════════════════════════════════════ -->
      <section id="sec-manifesto" style="padding:48px 0; border-bottom:1px solid var(--border-dark);">
        <div class="rm-container">
          <div style="max-width:740px; margin:0 auto; text-align:center;">
            <h2 style="font-family:var(--font-main); font-size:clamp(1.85rem, 3.2vw, 2.5rem); font-weight:700; letter-spacing:-0.025em; color:#ffffff; margin-bottom:10px; line-height:1.14;">
              {{ $secCfg['title'] }}
            </h2>
            <p style="font-family:var(--font-sans); font-size:1rem; color:var(--text-muted); max-width:640px; margin:0 auto 10px; line-height:1.56;">
              {{ $secCfg['subtitle'] }}
            </p>
            <p style="font-family:var(--font-italic-cat); font-style:italic; font-size:1.18rem; line-height:1.38; color:var(--text-dim); margin:0;">
              We focus on evidence, context and impact, not popularity alone.
            </p>
          </div>
        </div>
      </section>

    @elseif($secKey === 'featured_icons')
      <!-- ════════════════════════════════════════════════════════════
           3. STREET VIEWS & MOST RECENT ICONS (Real Moments Styling + Live Rotation)
           ════════════════════════════════════════════════════════════ -->
      @php
        $streetIcons = ($featuredIcons ?? collect())->take(5)->values();
        $recentIcons = ($featuredIcons ?? collect())->slice(5)->values();
        $cityIconsPool = ($featuredIcons ?? collect())->map(function ($ic) {
          return [
            'id' => $ic->id,
            'name' => $ic->name,
            'category' => $ic->category ? $ic->category->name : 'Icon',
            'image' => $ic->portrait_image ?: $ic->cover_image ?: '',
            'url' => url('/person/' . ($ic->slug ?: $ic->id)),
          ];
        })->values();
      @endphp
      <section id="sec-featured-icons" data-city-rotator-root style="padding:56px 0 64px; border-top:1px solid #2b2b2b; border-bottom:1px solid #2b2b2b; background:#222222;">
        @if($cityIconsPool->isNotEmpty())
          <script type="application/json" data-city-icons-pool>{!! json_encode($cityIconsPool, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        @endif

        <div class="rm-container-wide">
          @if($featuredIcons && $featuredIcons->count() > 0)
            <!-- Subsection A: Real Moments Street Views 5-Card Asymmetric Spotlight -->
            <div id="sec-street-views" class="rm-street-views">
              <div class="rm-section-head">
                <h2 class="rm-section-kicker">{{ $secCfg['title'] ?: ($cityName . ' Street Views') }}</h2>
                @if(!empty($secCfg['subtitle']))
                  <p class="rm-section-sub">{{ $secCfg['subtitle'] }}</p>
                @endif
              </div>

              <div class="rm-street-grid {{ $streetIcons->count() < 5 ? 'rm-street-grid--compact' : '' }}">
                @foreach($streetIcons as $idx => $icon)
                  @php
                    $icImg = $icon->portrait_image ?: $icon->cover_image;
                    $isPrimary = ($idx === 0 && $streetIcons->count() >= 5);
                  @endphp
                  <a
                    href="{{ url('/person/' . ($icon->slug ?: $icon->id)) }}"
                    class="rm-street-card {{ $isPrimary ? 'rm-street-card--primary' : 'rm-street-card--secondary' }}"
                    data-rotator-slot="{{ $idx }}"
                  >
                    @if($icImg)
                      <img src="{{ $icImg }}" alt="{{ $icon->name }}" class="rm-street-card__img" decoding="async" loading="{{ $idx < 3 ? 'eager' : 'lazy' }}">
                    @else
                      <div class="rm-street-card__img ci-img-fallback" aria-hidden="true"></div>
                    @endif
                    <div class="rm-street-card__overlay"></div>
                    <div class="rm-street-card__body">
                      <span class="cat-italic" data-rotator-category>{{ $icon->category ? $icon->category->name : 'Icon' }}</span>
                      <h3 class="rm-street-card__title" data-rotator-title>{{ $icon->name }}</h3>
                      @if($isPrimary)
                        <span class="btn-pill rm-btn-effect" aria-hidden="true">
                          <span>View Profile</span>
                          <span>&rarr;</span>
                        </span>
                      @endif
                    </div>
                  </a>
                @endforeach
              </div>
            </div>

            <!-- Subsection B: Real Moments Most Recent 3-Column Portrait Grid -->
            @if($recentIcons->isNotEmpty())
              <div id="sec-most-recent" class="rm-most-recent-band">
                <div class="rm-section-head">
                  <h3 class="rm-section-kicker">Most Recent</h3>
                </div>

                <div class="rm-grid-cards rm-recent-grid">
                  @foreach($recentIcons as $rIdx => $icon)
                    @php $icImg = $icon->portrait_image ?: $icon->cover_image; @endphp
                    <a
                      href="{{ url('/person/' . ($icon->slug ?: $icon->id)) }}"
                      class="rm-grid-card rm-recent-card"
                      data-rotator-slot="{{ 5 + $rIdx }}"
                    >
                      @if($icImg)
                        <img src="{{ $icImg }}" alt="{{ $icon->name }}" class="rm-grid-card-img" decoding="async" loading="lazy">
                      @else
                        <div class="rm-grid-card-img ci-img-fallback" aria-hidden="true"></div>
                      @endif
                      <div class="rm-grid-card-overlay"></div>
                      <div class="rm-grid-card-body">
                        <span class="cat-italic" data-rotator-category>{{ $icon->category ? $icon->category->name : 'Icon' }}</span>
                        <h3 class="rm-grid-card-title" data-rotator-title>{{ $icon->name }}</h3>
                        <span class="rm-recent-card__cta" aria-hidden="true">View Profile &rarr;</span>
                      </div>
                    </a>
                  @endforeach
                </div>
              </div>
            @endif

            <div class="rm-explore-footer">
              <a href="{{ url('/' . $cityId . '/icons') }}" class="rm-explore-link">
                Explore All Icons &rarr;
              </a>
            </div>
          @else
            <div style="text-align:center; padding:32px 24px; border:1px solid var(--border-dark); border-radius:4px; background:var(--bg-surface);">
              <p style="font-size:0.98rem; color:var(--text-muted); margin:0 0 18px;">
                Curated {{ $cityName }} Icons are currently being prepared for publication.
              </p>
              <a href="{{ url('/' . $cityId . '/nominate') }}" class="btn-pill">
                Nominate a {{ $cityName }} Icon &rarr;
              </a>
            </div>
          @endif
        </div>
      </section>

    @elseif($secKey === 'magazine')
      <!-- ════════════════════════════════════════════════════════════
           7. MAGAZINE (Single-Rack 3D Digital Bookshelf)
           ════════════════════════════════════════════════════════════ -->
      @php
        $shelfEditions = isset($magazineRack) && $magazineRack->isNotEmpty()
          ? $magazineRack
          : collect([$magazine])->filter();
      @endphp
      @if($shelfEditions->isNotEmpty())
        <section id="sec-magazine" style="padding:52px 0; background:var(--bg-dark);">
          <div class="rm-container-wide">
            <div class="ci-bookshelf-showcase ci-bookshelf-showcase--single">
              <div class="ci-bookshelf-showcase__head">
                <h2 class="ci-bookshelf-showcase__title">Explore Our Collection</h2>
                <a href="{{ url('/' . $cityId . '/magazine') }}" class="ci-bookshelf-showcase__more">
                  <span>Explore More Magazines</span>
                  <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </a>
              </div>

              <x-magazine-shelf-rack :editions="$shelfEditions" />
            </div>
          </div>
        </section>
      @endif

            @elseif($secKey === 'closing')
      <!-- ════════════════════════════════════════════════════════════
           9. CLOSING MANIFESTO
           ════════════════════════════════════════════════════════════ -->
      <section id="sec-closing" style="padding:24px 0 48px;">
        <div class="rm-container">
          <div style="border-top:1px solid rgba(255,255,255,0.08); padding-top:32px; text-align:center;">
            <div style="font-family:var(--font-italic-cat); font-style:italic; font-size:clamp(1.6rem, 2.8vw, 2.25rem); color:#ffffff; line-height:1.22; margin-bottom:6px;">
              {{ $secCfg['title'] }}
            </div>
            <div style="font-family:var(--font-sans); font-size:clamp(1.35rem, 2.2vw, 1.85rem); font-weight:700; color:var(--vogue-red-text, #ff7b82); line-height:1.22; margin-bottom:12px;">
              {{ $secCfg['subtitle'] }}
            </div>
            <p style="font-size:0.96rem; color:var(--text-muted); max-width:640px; margin:0 auto 10px; line-height:1.52;">
              {{ $cityName }} Icons documents the people helping shape the identity and future of the city.
            </p>
            <div style="font-size:0.75rem; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--text-dim);">
              Selected with purpose. Documented with responsibility.
            </div>
          </div>
        </div>
      </section>
    @endif
  @endforeach

</x-layouts.app>
