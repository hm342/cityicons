@php
  $cityId = is_object($city) ? $city->slug : ($city ?? 'city');
  $cityName = is_object($city) ? $city->name : ucfirst($cityId);
  $isFlagship = is_object($city) ? (bool) ($city->is_flagship ?? false) : false;
  $heroCover = ($heroArticle && $heroArticle->cover_image)
    ? $heroArticle->cover_image
    : ($city && is_object($city) && $city->hero_image ? $city->hero_image : null);
  $pageTitle = $cityName . ' Icons — ' . ($isFlagship ? 'Flagship Edition' : 'City Edition') . ' · CITYICONS';
  $subscribeLabel = $siteSettings['header_subscribe_label'] ?? 'Subscribe';
  $showSearch = ($siteSettings['header_show_search'] ?? '1') === '1';

  $cityAccent = (is_object($city) && !empty($city->accent_color)) ? $city->accent_color : '#b51622';
  $cityState = is_object($city) ? ($city->state ?? null) : null;
  $cityTagline = is_object($city) ? ($city->tagline ?? null) : null;
  $sectionsList = $citySections ?? (is_object($city) ? \App\Support\PageSections::resolveCitySections($city) : []);
  $heroEnabled = ($sectionsList['hero']['enabled'] ?? true);
@endphp

<x-layouts.app :title="$pageTitle" :city="$city" activeCity="city-home" :transparentHeader="true" :darkTheme="true">

  @if(!$heroEnabled)
    <x-city-header :city="$city" active="city-home" />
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
              <button type="button" class="rm-header-btn-nominate" data-open-subscribe data-subscribe-source="header">
                {{ $subscribeLabel }}
              </button>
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
            <div class="rm-hero-bg" data-rm-parallax="hero" style="{{ ($slide->cover_image ?: $heroCover) ? "background-image: url('" . ($slide->cover_image ?: $heroCover) . "');" : 'background:#141417;' }}"></div>
            <div class="rm-hero-overlay"></div>
            <div class="rm-hero-content">
              <span class="cat-italic">{{ $slide->category ? $slide->category->name : ($isFlagship ? 'Flagship Edition' : 'City Edition') }}</span>
              @if($idx === 0)
                <h1 class="rm-hero-title">{{ $slide->title }}</h1>
              @else
                <h2 class="rm-hero-title">{{ $slide->title }}</h2>
              @endif
              <a href="{{ url('/article/' . $slide->id) }}" class="btn-pill rm-btn-effect">
                <span>View Post</span>
                <span aria-hidden="true">&rarr;</span>
              </a>
            </div>
          </div>
        @empty
          <div class="rm-hero-slide active is-active {{ $heroCover ? '' : 'rm-hero-slide--fallback' }}">
            @if($heroCover)
              <div class="rm-hero-bg" data-rm-parallax="hero" style="background-image: url('{{ $heroCover }}');"></div>
            @endif
            <div class="rm-hero-overlay"></div>
            <div class="rm-hero-content">
              <span class="cat-italic">
                {{ $cityState ? $cityState . ' · ' : '' }}{{ $secCfg['subtitle'] ?: ($isFlagship ? 'Flagship Edition' : 'City Edition') }}
              </span>
              <h1 class="rm-hero-title">{{ $secCfg['title'] ?? "{$cityName}, Documented." }}</h1>
              <p class="rm-hero-tagline">
                {{ $cityTagline ?: "Curating verified stories in fashion, living culture, craftsmanship, and defining leadership across {$cityName}." }}
              </p>
              <div class="rm-hero-actions">
                <button type="button" class="btn-pill" data-open-subscribe data-subscribe-source="homepage">
                  {{ $subscribeLabel }}
                </button>
                <a href="#sec-manifesto" class="ci-city-hero-ghost-btn">
                  Explore Edition &darr;
                </a>
              </div>
            </div>
          </div>
        @endforelse

        @if($slideCount > 1)
          <div class="rm-hero-arrow prev" id="rm-edge-prev" role="button" tabindex="0" aria-label="Previous Slide">
            <i class="fas fa-chevron-left"></i>
          </div>
          <div class="rm-hero-arrow next" id="rm-edge-next" role="button" tabindex="0" aria-label="Next Slide">
            <i class="fas fa-chevron-right"></i>
          </div>

          <div class="rm-hero-dots">
            @foreach($heroSlides as $idx => $s)
              <span class="rm-hero-dot {{ $idx === 0 ? 'active is-active' : '' }}" role="button" tabindex="0" aria-label="Slide {{ $idx + 1 }}"></span>
            @endforeach
          </div>
        @endif

      </div>

    @elseif($secKey === 'manifesto')
      <!-- ════════════════════════════════════════════════════════════
           2. EDITORIAL MANIFESTO
           ════════════════════════════════════════════════════════════ -->
      <section id="sec-manifesto" style="padding:72px 0; border-bottom:1px solid var(--border-dark);">
        <div class="rm-container">
          <div style="max-width:760px; margin:0 auto; text-align:center;">
            <h2 style="font-family:var(--font-didot); font-size:clamp(2rem, 3.6vw, 2.75rem); font-weight:500; letter-spacing:-0.025em; color:#ffffff; margin-bottom:14px; line-height:1.18;">
              {{ $secCfg['title'] }}
            </h2>
            <p style="font-family:var(--font-sans); font-size:1rem; color:var(--text-muted); max-width:680px; margin:0 auto 14px; line-height:1.7;">
              {{ $secCfg['subtitle'] }}
            </p>
            <p style="font-family:var(--font-italic-cat); font-style:italic; font-size:1.3rem; color:var(--text-dim); margin:0;">
              We focus on evidence, context and impact, not popularity alone.
            </p>
          </div>
        </div>
      </section>

    @elseif($secKey === 'featured_icons')
      <!-- ════════════════════════════════════════════════════════════
           3. FEATURED ICONS
           ════════════════════════════════════════════════════════════ -->
      <section id="sec-featured-icons" style="padding:64px 0 72px;">
        <div class="section-head">
          <h2 style="font-family:var(--font-didot); font-size:clamp(1.85rem, 3.2vw, 2.45rem); font-weight:500; letter-spacing:-0.025em; color:#fff; margin-top:0;">
            {{ $secCfg['title'] }}
          </h2>
          <p style="font-size:0.95rem; color:var(--text-dim); max-width:640px; margin:8px auto 0;">
            {{ $secCfg['subtitle'] }}
          </p>
        </div>

        <div class="rm-container">
          @if($featuredIcons && $featuredIcons->count() > 0)
            @php
              $iconsList = $featuredIcons->values();
              $leftTop = $iconsList->get(0);
              $centerTall = $iconsList->get(1);
              $rightTop = $iconsList->get(2);
              $leftBottom = $iconsList->get(3);
              $rightBottom = $iconsList->get(4);
            @endphp

            @if($iconsList->count() >= 3)
              <div class="rm-tiles-2">
                @if($leftTop)
                  <a href="{{ url('/person/' . ($leftTop->slug ?: $leftTop->id)) }}" class="tile-card">
                    <img src="{{ $leftTop->portrait_image ?: $leftTop->cover_image }}" alt="{{ $leftTop->name }}" class="tile-card-img" loading="lazy">
                    <div class="tile-card-overlay"></div>
                    <div class="tile-card-body">
                      <span class="cat-italic">{{ $leftTop->category ? $leftTop->category->name : 'Lifestyle' }}</span>
                      <h3 class="tile-title">{{ $leftTop->name }}</h3>
                    </div>
                  </a>
                @endif

                @if($centerTall)
                  <a href="{{ url('/person/' . ($centerTall->slug ?: $centerTall->id)) }}" class="tile-card tile-tall">
                    <img src="{{ $centerTall->portrait_image ?: $centerTall->cover_image }}" alt="{{ $centerTall->name }}" class="tile-card-img" loading="lazy">
                    <div class="tile-card-overlay"></div>
                    <div class="tile-card-body">
                      <span class="cat-italic">{{ $centerTall->category ? $centerTall->category->name : 'Style' }}</span>
                      <h3 class="tile-title">{{ $centerTall->tagline ?? $centerTall->name }}</h3>
                      <span class="btn-pill">View Profile</span>
                    </div>
                  </a>
                @endif

                @if($rightTop)
                  <a href="{{ url('/person/' . ($rightTop->slug ?: $rightTop->id)) }}" class="tile-card">
                    <img src="{{ $rightTop->portrait_image ?: $rightTop->cover_image }}" alt="{{ $rightTop->name }}" class="tile-card-img" loading="lazy">
                    <div class="tile-card-overlay"></div>
                    <div class="tile-card-body">
                      <span class="cat-italic">{{ $rightTop->category ? $rightTop->category->name : 'Interior' }}</span>
                      <h3 class="tile-title">{{ $rightTop->name }}</h3>
                    </div>
                  </a>
                @endif

                @if($leftBottom)
                  <a href="{{ url('/person/' . ($leftBottom->slug ?: $leftBottom->id)) }}" class="tile-card">
                    <img src="{{ $leftBottom->portrait_image ?: $leftBottom->cover_image }}" alt="{{ $leftBottom->name }}" class="tile-card-img" loading="lazy">
                    <div class="tile-card-overlay"></div>
                    <div class="tile-card-body">
                      <span class="cat-italic">{{ $leftBottom->category ? $leftBottom->category->name : 'Heritage' }}</span>
                      <h3 class="tile-title">{{ $leftBottom->name }}</h3>
                    </div>
                  </a>
                @endif

                @if($rightBottom)
                  <a href="{{ url('/person/' . ($rightBottom->slug ?: $rightBottom->id)) }}" class="tile-card">
                    <img src="{{ $rightBottom->portrait_image ?: $rightBottom->cover_image }}" alt="{{ $rightBottom->name }}" class="tile-card-img" loading="lazy">
                    <div class="tile-card-overlay"></div>
                    <div class="tile-card-body">
                      <span class="cat-italic">{{ $rightBottom->category ? $rightBottom->category->name : 'Design' }}</span>
                      <h3 class="tile-title">{{ $rightBottom->name }}</h3>
                    </div>
                  </a>
                @endif
              </div>
            @else
              <div class="rm-grid-cards">
                @foreach($iconsList as $icon)
                  <a href="{{ url('/person/' . ($icon->slug ?: $icon->id)) }}" class="rm-grid-card">
                    <img src="{{ $icon->portrait_image ?: $icon->cover_image }}" alt="{{ $icon->name }}" class="rm-grid-card-img" loading="lazy">
                    <div class="rm-grid-card-overlay"></div>
                    <div class="rm-grid-card-body">
                      <span class="cat-italic">{{ $icon->category ? $icon->category->name : 'Icon' }}</span>
                      <h3 class="rm-grid-card-title">{{ $icon->name }}</h3>
                    </div>
                  </a>
                @endforeach
              </div>
            @endif
          @else
            <div class="ci-city-empty-card" style="--city-accent: {{ $cityAccent }};">
              <span class="ci-city-empty-card__badge">Edition Roster Open</span>
              <h3 class="ci-city-empty-card__title">{{ $cityName }} Icons Selection Underway</h3>
              <p class="ci-city-empty-card__desc">
                Profiles of cultural leaders, designers, artisans, and institution builders shaping {{ $cityName }} are currently under editorial review.
              </p>
            </div>
          @endif

          <div style="text-align:center; margin-top:36px;">
            <a href="{{ url('/' . $cityId . '/icons') }}" class="rm-explore-link">
              Explore All Icons &rarr;
            </a>
          </div>
        </div>
      </section>

    @elseif($secKey === 'rising')
      <!-- ════════════════════════════════════════════════════════════
           4. RISING TALENT
           ════════════════════════════════════════════════════════════ -->
      <section id="sec-rising" style="padding:72px 0; background:var(--bg-surface); border-top:1px solid var(--border-dark); border-bottom:1px solid var(--border-dark);">
        <div class="section-head" style="padding-top:8px;">
          <h2 style="font-family:var(--font-didot); font-size:clamp(1.85rem, 3.2vw, 2.45rem); font-weight:500; letter-spacing:-0.025em; color:#fff; margin-top:0;">
            {{ $secCfg['title'] }}
          </h2>
          <p style="font-size:0.95rem; color:var(--text-dim); max-width:640px; margin:8px auto 0;">
            {{ $secCfg['subtitle'] }}
          </p>
        </div>

        <div class="rm-container">
          @if($risingPeople && $risingPeople->count() > 0)
            @php
              $risingList = $risingPeople->values();
              $tallLeft = $risingList->get(0);
              $gridRight = $risingList->slice(1, 4);
            @endphp

            @if($risingList->count() >= 3)
              <div class="rm-tiles-1">
                @if($tallLeft)
                  <a href="{{ url('/person/' . ($tallLeft->slug ?: $tallLeft->id)) }}" class="tile-card tile-tall">
                    <img src="{{ $tallLeft->portrait_image ?: $tallLeft->cover_image }}" alt="{{ $tallLeft->name }}" class="tile-card-img" loading="lazy">
                    <div class="tile-card-overlay"></div>
                    <div class="tile-card-body">
                      <span class="cat-italic">{{ $tallLeft->category ? $tallLeft->category->name : 'Lifestyle' }}</span>
                      <h3 class="tile-title">{{ $tallLeft->tagline ?? $tallLeft->name }}</h3>
                      <span class="btn-pill">View Profile</span>
                    </div>
                  </a>
                @endif

                @foreach($gridRight as $person)
                  <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="tile-card">
                    <img src="{{ $person->portrait_image ?: $person->cover_image }}" alt="{{ $person->name }}" class="tile-card-img" loading="lazy">
                    <div class="tile-card-overlay"></div>
                    <div class="tile-card-body">
                      <span class="cat-italic">{{ $person->category ? $person->category->name : 'Style' }}</span>
                      <h4 class="tile-title">{{ $person->name }}</h4>
                    </div>
                  </a>
                @endforeach
              </div>
            @else
              <div class="rm-grid-cards">
                @foreach($risingList as $person)
                  <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="rm-grid-card">
                    <img src="{{ $person->portrait_image ?: $person->cover_image }}" alt="{{ $person->name }}" class="rm-grid-card-img" loading="lazy">
                    <div class="rm-grid-card-overlay"></div>
                    <div class="rm-grid-card-body">
                      <span class="cat-italic">{{ $person->category ? $person->category->name : 'Rising' }}</span>
                      <h3 class="rm-grid-card-title">{{ $person->name }}</h3>
                    </div>
                  </a>
                @endforeach
              </div>
            @endif
          @else
            <div class="ci-city-empty-card" style="--city-accent: {{ $cityAccent }};">
              <span class="ci-city-empty-card__badge">New Voices Desk</span>
              <h3 class="ci-city-empty-card__title">Rising Talent for {{ $cityName }}</h3>
              <p class="ci-city-empty-card__desc">
                Emerging studios, independent founders, and next-generation creators from {{ $cityName }} will appear here once published.
              </p>
            </div>
          @endif

          <div style="text-align:center; margin-top:36px;">
            <a href="{{ url('/' . $cityId . '/rising') }}" class="rm-explore-link">
              Discover Rising &rarr;
            </a>
          </div>
        </div>
      </section>

    @elseif($secKey === 'stories')
      <!-- ════════════════════════════════════════════════════════════
           5. EDITORIAL STORIES & ARTICLES
           ════════════════════════════════════════════════════════════ -->
      <section id="sec-stories" style="padding:72px 0;">
        <div class="section-head" style="padding-top:8px;">
          <h2 style="font-family:var(--font-didot); font-size:clamp(1.85rem, 3.2vw, 2.45rem); font-weight:500; letter-spacing:-0.025em; color:#fff; margin-top:0;">
            {{ $secCfg['title'] }}
          </h2>
          <p style="font-size:0.95rem; color:var(--text-dim); max-width:640px; margin:8px auto 0;">
            {{ $secCfg['subtitle'] }}
          </p>
        </div>

        <div class="rm-container">
          @if($stories && $stories->count() > 0)
            @php
              $storiesList = $stories->values();
              $topStories = $storiesList->slice(0, 2);
              $bottomStories = $storiesList->slice(2, 3);
            @endphp

            <div class="rm-tiles-3-top">
              @foreach($topStories as $story)
                <a href="{{ url('/article/' . $story->id) }}" class="tile-card">
                  @if($story->cover_image)
                    <img src="{{ $story->cover_image }}" alt="{{ $story->title }}" class="tile-card-img" loading="lazy">
                  @else
                    <div class="tile-card-img ci-img-fallback"></div>
                  @endif
                  <div class="tile-card-overlay"></div>
                  <div class="tile-card-body">
                    <span class="cat-italic">{{ $story->category ? $story->category->name : 'Editorial' }}</span>
                    <h3 class="tile-title" style="font-size:1.45rem;">{{ $story->title }}</h3>
                  </div>
                </a>
              @endforeach
            </div>

            <div class="rm-tiles-3-bottom">
              @foreach($bottomStories as $story)
                <a href="{{ url('/article/' . $story->id) }}" class="tile-card">
                  @if($story->cover_image)
                    <img src="{{ $story->cover_image }}" alt="{{ $story->title }}" class="tile-card-img" loading="lazy">
                  @else
                    <div class="tile-card-img ci-img-fallback"></div>
                  @endif
                  <div class="tile-card-overlay"></div>
                  <div class="tile-card-body">
                    <span class="cat-italic">{{ $story->category ? $story->category->name : 'Feature' }}</span>
                    <h4 class="tile-title" style="font-size:1.15rem;">{{ $story->title }}</h4>
                  </div>
                </a>
              @endforeach
            </div>
          @else
            <div class="ci-city-empty-card" style="--city-accent: {{ $cityAccent }};">
              <span class="ci-city-empty-card__badge">Editorial Desk</span>
              <h3 class="ci-city-empty-card__title">Long-Form Reporting for {{ $cityName }}</h3>
              <p class="ci-city-empty-card__desc">
                In-depth essays, design chronicles, and verified cultural stories from {{ $cityName }} are being commissioned for upcoming dispatches.
              </p>
            </div>
          @endif

          <div style="display:flex; justify-content:center; align-items:center; flex-wrap:wrap; gap:24px; margin-top:36px;">
            <a href="{{ url('/' . $cityId . '/stories') }}" class="rm-explore-link">
              Explore Stories &rarr;
            </a>
            @if(($cityArticlesCount ?? 0) > 0)
              <a href="{{ url('/' . $cityId . '/stories?type=article') }}" class="rm-explore-link">
                Explore All Articles &rarr;
              </a>
            @endif
            @if(($cityBlogsCount ?? 0) > 0)
              <a href="{{ url('/' . $cityId . '/stories?type=story') }}" class="rm-explore-link">
                Explore Blogs &rarr;
              </a>
            @endif
          </div>
        </div>
      </section>

    @elseif($secKey === 'the_list')
      <!-- ════════════════════════════════════════════════════════════
           6. THE LIST
           ════════════════════════════════════════════════════════════ -->
      <section id="sec-the-list" style="padding:72px 0; background:var(--bg-surface); border-top:1px solid var(--border-dark); border-bottom:1px solid var(--border-dark);">
        <div class="section-head" style="padding-top:8px;">
          <h2 style="font-family:var(--font-didot); font-size:clamp(1.85rem, 3.2vw, 2.45rem); font-weight:500; letter-spacing:-0.025em; color:#fff; margin-top:0;">
            {{ $secCfg['title'] }}
          </h2>
          <p style="font-size:0.95rem; color:var(--text-dim); max-width:640px; margin:8px auto 0;">
            {{ $secCfg['subtitle'] }}
          </p>
        </div>

        <div class="rm-container-blog">
          @if($listPeople && $listPeople->count() > 0)
            <div class="rm-blog-stream">
              @foreach($listPeople as $person)
                <article class="rm-blog-card">
                  <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="rm-blog-media" aria-label="{{ $person->name }}">
                    <img src="{{ $person->portrait_image ?: $person->cover_image }}" alt="{{ $person->name }}" loading="lazy">
                  </a>

                  <div class="rm-blog-content">
                    <div>
                      <span class="cat-italic">{{ $person->category ? $person->category->name : 'Lifestyle' }}</span>
                      <h3 class="rm-blog-title">
                        <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}">{{ $person->name }}</a>
                      </h3>
                      @if($person->profession)
                        <div class="rm-blog-role">{{ $person->profession }}{{ $person->organization ? ' · ' . $person->organization : '' }}</div>
                      @endif
                      <div class="rm-blog-excerpt">
                        {{ $person->tagline ?: ($person->bio ? Str::limit(strip_tags($person->bio), 160) : ($person->profession . ' in ' . $cityName . ' documenting verified achievement and lasting contribution to the permanent record.')) }}
                      </div>
                    </div>

                    <div class="rm-blog-footer">
                      <a href="{{ url('/person/' . ($person->slug ?: $person->id)) }}" class="rm-explore-link">
                        View Profile &rarr;
                      </a>
                    </div>
                  </div>
                </article>
              @endforeach
            </div>
          @else
            <div class="ci-city-empty-card" style="--city-accent: {{ $cityAccent }};">
              <span class="ci-city-empty-card__badge">Monthly Archive</span>
              <h3 class="ci-city-empty-card__title">The Permanent {{ $cityName }} Record</h3>
              <p class="ci-city-empty-card__desc">
                Monthly selections of noteworthy contributors across architecture, heritage, business, and the arts will be indexed here.
              </p>
            </div>
          @endif

          <div style="text-align:center; margin-top:28px;">
            <a href="{{ url('/' . $cityId . '/the-list') }}" class="rm-explore-link">
              View The List &rarr;
            </a>
          </div>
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
      <section id="sec-magazine" style="padding:72px 0; background:var(--bg-dark);">
        <div class="rm-container-wide">
          @if($shelfEditions->isNotEmpty())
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
          @else
            <div class="ci-city-empty-card" style="--city-accent: {{ $cityAccent }};">
              <h3 class="ci-city-empty-card__title">{{ $cityName }} Magazine Editions</h3>
              <p class="ci-city-empty-card__desc">
                Collectors' print volumes and digital quarterly issues dedicated to {{ $cityName }} will appear here upon release.
              </p>
              <a href="{{ url('/' . $cityId . '/magazine') }}" class="btn-pill" style="padding:10px 28px; font-size:0.82rem; background:#2c2c2c; margin-top:16px;">
                View Magazine Archive &rarr;
              </a>
            </div>
          @endif
        </div>
      </section>

    @elseif($secKey === 'in_city')
      <!-- ════════════════════════════════════════════════════════════
           8. IN [CITY]
           ════════════════════════════════════════════════════════════ -->
      <section id="sec-in-city" style="padding:72px 0; background:var(--bg-surface); border-top:1px solid var(--border-dark); border-bottom:1px solid var(--border-dark);">
        <div class="section-head" style="padding-top:8px;">
          <h2 style="font-family:var(--font-didot); font-size:clamp(1.85rem, 3.2vw, 2.45rem); font-weight:500; letter-spacing:-0.025em; color:#fff; margin-top:0;">
            {{ $secCfg['title'] }}
          </h2>
          <p style="font-size:0.95rem; color:var(--text-dim); max-width:640px; margin:8px auto 0;">
            {{ $secCfg['subtitle'] }}
          </p>
        </div>

        <div class="rm-container">
          @if($inCityStories && $inCityStories->count() > 0)
            <div class="rm-grid-cards">
              @foreach($inCityStories as $art)
                <a href="{{ url('/article/' . $art->id) }}" class="rm-grid-card">
                  @if($art->cover_image)
                    <img src="{{ $art->cover_image }}" alt="{{ $art->title }}" class="rm-grid-card-img" loading="lazy">
                  @else
                    <div class="rm-grid-card-img ci-img-fallback"></div>
                  @endif
                  <div class="rm-grid-card-overlay"></div>
                  <div class="rm-grid-card-body">
                    <span class="cat-italic">{{ $art->category ? $art->category->name : 'Culture' }}</span>
                    <h3 class="rm-grid-card-title">{{ $art->title }}</h3>
                    <div class="post-share-inline" style="margin-top:8px;">
                      <span class="share-txt">Read Story &rarr;</span>
                      <span style="margin-left:auto; font-size:0.75rem; color:var(--text-dim);">{{ $art->read_time ?? '5 min' }}</span>
                    </div>
                  </div>
                </a>
              @endforeach
            </div>
          @else
            <div class="ci-city-empty-card" style="--city-accent: {{ $cityAccent }};">
              <span class="ci-city-empty-card__badge">City Dispatches</span>
              <h3 class="ci-city-empty-card__title">Spaces, Addresses &amp; Neighbourhoods in {{ $cityName }}</h3>
              <p class="ci-city-empty-card__desc">
                Field notes on heritage landmarks, culinary ateliers, and cultural venues across {{ $cityName }} are being prepared.
              </p>
            </div>
          @endif

          <div style="text-align:center; margin-top:36px;">
            <a href="{{ url('/' . $cityId . '/in-' . $cityId) }}" class="rm-explore-link">
              Explore In {{ $cityName }} &rarr;
            </a>
          </div>
        </div>
      </section>

    @elseif($secKey === 'closing')
      <!-- ════════════════════════════════════════════════════════════
           9. CLOSING MANIFESTO
           ════════════════════════════════════════════════════════════ -->
      <section id="sec-closing" style="padding:30px 0 60px;">
        <div class="rm-container">
          <div style="border-top:1px solid rgba(255,255,255,0.08); padding-top:40px; text-align:center;">
            <div style="font-family:var(--font-italic-cat); font-style:italic; font-size:clamp(1.8rem, 3vw, 2.5rem); color:#ffffff; line-height:1.25; margin-bottom:6px;">
              {{ $secCfg['title'] }}
            </div>
            <div style="font-family:var(--font-sans); font-size:clamp(1.5rem, 2.5vw, 2.1rem); font-weight:700; color:var(--vogue-red); line-height:1.25; margin-bottom:16px;">
              {{ $secCfg['subtitle'] }}
            </div>
            <p style="font-size:1rem; color:var(--text-muted); max-width:680px; margin:0 auto 12px; line-height:1.6;">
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
