@props(['city' => null])

@php
  $hasCity = !empty($city);
  $cSlug = $hasCity ? (is_object($city) ? $city->slug : (string) $city) : null;
  $cName = $hasCity ? (is_object($city) ? $city->name : ucfirst($cSlug)) : null;

  $navGroups = $siteNavigation ?? collect();
  $filterScope = fn ($items) => collect($items)->filter(fn ($item) => $item->scope === 'all' || $item->scope === ($hasCity ? 'city' : 'national'));

  $groupFlags = $navGroupFlags ?? [];
  $hasConfiguredMain = (bool) ($groupFlags['main'] ?? false);
  $hasConfiguredPub = (bool) ($groupFlags['publication'] ?? false);
  $hasConfiguredPolicies = (bool) ($groupFlags['policies'] ?? false);

  if ($hasCity) {
      $mainLinks = collect();
      $publicationLinks = \App\Support\EditorialLinks::permanentPublicationLinks($city, collect());
      $policyLinks = \App\Support\EditorialLinks::permanentPolicyLinks($city, $filterScope($navGroups->get('policies', collect())));
  } else {
      $dbMain = $filterScope($navGroups->get('main', collect()))
          ->reject(fn ($item) => in_array(strtolower(trim((string) ($item->target ?? ''), '/')), ['stories', 'rising'], true));
      $adminMenuCats = collect($menuCategories ?? collect())->map(fn ($cat): object => (object) [
          'label' => $cat->name,
          'url' => url('/category/' . $cat->slug),
          'new_tab' => false,
      ]);

      $baseMainLinks = $hasConfiguredMain
          ? $dbMain->map(fn ($item): object => (object) [
              'label' => $item->label,
              'url' => $item->resolveUrl(null),
              'new_tab' => (bool) ($item->open_in_new_tab ?? false),
          ])->values()
          : ($adminMenuCats->isNotEmpty()
              ? collect([(object) ['label' => 'Home', 'url' => url('/'), 'new_tab' => false]])
              : \App\Support\EditorialLinks::permanentMainLinks($dbMain));

      $seenDrawerPaths = [];
      $mainLinks = collect();
      foreach ($baseMainLinks->concat($adminMenuCats) as $dLink) {
          $pKey = strtolower(rtrim(parse_url($dLink->url, PHP_URL_PATH) ?: '/', '/') ?: '/');
          if (isset($seenDrawerPaths[$pKey]) || in_array($pKey, ['/stories', '/rising'], true)) {
              continue;
          }
          $seenDrawerPaths[$pKey] = true;
          $mainLinks->push($dLink);
      }

      $dbPub = $filterScope($navGroups->get('publication', collect()));
      $publicationLinks = $hasConfiguredPub
          ? $dbPub->map(fn ($item): object => (object) [
              'label' => $item->label,
              'url' => $item->resolveUrl(null),
              'new_tab' => (bool) ($item->open_in_new_tab ?? false),
          ])->values()
          : \App\Support\EditorialLinks::permanentPublicationLinks(null, $dbPub);

      $dbPolicies = $filterScope($navGroups->get('policies', collect()));
      $policyLinks = $hasConfiguredPolicies
          ? $dbPolicies->map(fn ($item): object => (object) [
              'label' => $item->label,
              'url' => $item->resolveUrl(null),
              'new_tab' => (bool) ($item->open_in_new_tab ?? false),
          ])->values()
          : \App\Support\EditorialLinks::permanentPolicyLinks(null, $dbPolicies);
  }

  // City editions use single-page section navigation driven by each city's active sections & published data
  $citySectionLinks = collect();
  if ($hasCity) {
      if (is_object($city)) {
          $resolvedCitySections = \App\Support\PageSections::resolveCitySections($city);
          $sectionAvail = \App\Support\PageSections::citySectionAvailability($city);
          $citySectionLinks = collect($resolvedCitySections)
              ->filter(fn (array $s): bool => ($s['enabled'] ?? true) && ($s['show_in_nav'] ?? true) && ($sectionAvail[$s['key']] ?? true))
              ->map(fn (array $s): object => (object) [
                  'label' => $s['nav_label'],
                  'url' => url('/' . $cSlug) . $s['anchor'],
                  'new_tab' => false,
              ])->values();
      }

      if ($citySectionLinks->isEmpty()) {
          $configuredSections = $navGroups->get('city_sections', collect());
          if ($configuredSections->isNotEmpty()) {
              $citySectionLinks = $configuredSections->map(function ($item) use ($cSlug, $cName) {
                  $hash = ltrim((string) $item->target, '/');
                  if (!str_starts_with($hash, '#')) {
                      $hash = '#' . ltrim($hash, '#');
                  }

                  return (object) [
                      'label' => str_ireplace(['{City}', '{city}'], $cName, (string) $item->label),
                      'url' => url('/' . $cSlug) . $hash,
                      'new_tab' => (bool) $item->open_in_new_tab,
                  ];
              });
          } else {
              $citySectionLinks = collect([
                  (object) ['label' => 'Cover & Top Story', 'url' => url('/' . $cSlug) . '#sec-hero', 'new_tab' => false],
                  (object) ['label' => 'Manifesto', 'url' => url('/' . $cSlug) . '#sec-manifesto', 'new_tab' => false],
              ]);
          }
      }
  }

  $themeTone = $siteSettings['nav_theme_tone'] ?? 'black';
  $accentColor = $siteSettings['nav_accent_color'] ?? '#B51622';
  $showSearch = ($siteSettings['nav_show_search'] ?? '1') === '1';
  $showCitiesBox = ($siteSettings['nav_show_cities_box'] ?? '1') === '1';
  $citiesBoxTitle = $siteSettings['nav_cities_box_title'] ?? 'Explore Cities';
  $followHandle = $siteSettings['nav_follow_handle'] ?? ($hasCity ? '/' . strtoupper($cSlug) . 'ICONS' : '@cityicons.in');
  $contactEmail = !empty($siteSettings['contact_email']) ? $siteSettings['contact_email'] : 'editorial@cityicons.in';
  $instagramUrl = !empty($siteSettings['instagram_url']) ? $siteSettings['instagram_url'] : '';
  $logoDark = !empty($siteSettings['site_logo_dark']) ? asset(ltrim($siteSettings['site_logo_dark'], '/')) : asset('images/logo-cityicons-white.png');
@endphp

<!-- ══ FULL-SCREEN NAVIGATION SLIDEBAR (BLACK / CHARCOAL THEME) ════ -->
<div class="vogue-overlay" id="vogue-overlay"></div>
<aside
  class="ci-fs-nav ci-fs-nav--{{ $themeTone === 'gray' ? 'gray' : 'black' }}"
  id="vogue-drawer"
  role="dialog"
  aria-modal="true"
  aria-label="Site Navigation"
  aria-hidden="true"
  inert
  style="--ci-nav-accent: {{ $accentColor }};"
>
  <div class="ci-fs-nav__inner">
    <!-- Top Header Strip -->
    <div class="ci-fs-nav__topbar">
      <div class="ci-fs-nav__brand">
        @if($hasCity)
          <x-city-logo :city="$city" theme="white" size="sm" />
        @else
          <a href="{{ url('/') }}" aria-label="{{ $siteSettings['site_name'] ?? 'CityIcons' }} Home" class="ci-fs-nav__logo-link">
            <img src="{{ $logoDark }}" alt="{{ $siteSettings['site_name'] ?? 'CityIcons' }}" class="ci-fs-nav__logo-img">
          </a>
        @endif
      </div>

      <button type="button" class="ci-fs-nav__close" id="btn-close-drawer" aria-label="Close navigation menu">
        &times;
      </button>
    </div>

    <!-- Main 2-Column Editorial Layout (Left fixed/scrollable, Right scrollable & animated) -->
    <div class="ci-fs-nav__grid">

      <!-- Left Column: Permanent Publication (About & Contact), All Permanent Policies, Follow -->
      <div class="ci-fs-nav__left">
        @if($hasCity)
          <div class="ci-fs-nav__meta-block">
            <div class="ci-fs-nav__meta-label">{{ strtoupper($cName) }} EDITION</div>
            <ul class="ci-fs-nav__meta-list">
              <li>
                <a href="{{ url('/' . $cSlug) }}">{{ $cName }} Single Page</a>
              </li>
              <li>
                <a href="{{ url('/') }}">All-India Portal</a>
              </li>
            </ul>
          </div>
        @endif

        <div class="ci-fs-nav__meta-block">
          <div class="ci-fs-nav__meta-label">PUBLICATION</div>
          <ul class="ci-fs-nav__meta-list">
            @foreach($publicationLinks as $item)
              <li>
                <a href="{{ $item->url }}" @if($item->new_tab) target="_blank" rel="noopener" @endif>
                  {{ $item->label }}
                </a>
              </li>
            @endforeach
          </ul>
        </div>

        <div class="ci-fs-nav__meta-block">
          <div class="ci-fs-nav__meta-label">POLICIES</div>
          <ul class="ci-fs-nav__meta-list ci-fs-nav__meta-list--policies">
            @foreach($policyLinks as $item)
              <li>
                <a href="{{ $item->url }}" @if($item->new_tab) target="_blank" rel="noopener" @endif>
                  {{ $item->label }}
                </a>
              </li>
            @endforeach
          </ul>
        </div>

        <div class="ci-fs-nav__meta-block">
          <div class="ci-fs-nav__meta-label">FOLLOW</div>
          <ul class="ci-fs-nav__meta-list">
            @if(!empty($instagramUrl))
              <li>
                <a href="{{ $instagramUrl }}" target="_blank" rel="noopener">{{ $followHandle }}</a>
              </li>
            @endif
            <li>
              <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
            </li>
          </ul>
        </div>
      </div>

      <!-- Right Column: Single-Page Section Nav (City) OR Main Display Links (National) -->
      <div class="ci-fs-nav__right">
        @if($hasCity)
          <div style="font-size:0.72rem; font-weight:700; letter-spacing:0.16em; text-transform:uppercase; color:rgba(255,255,255,0.48); margin-bottom:10px;">
            {{ $cName }} Sections
          </div>
          <nav aria-label="{{ $cName }} Section Navigation">
            <ul class="ci-fs-nav__main-list">
              @foreach($citySectionLinks as $secItem)
                <li class="ci-fs-nav__main-item" style="--item-index: {{ $loop->index }};">
                  <a href="{{ $secItem->url }}" data-section-nav @if($secItem->new_tab) target="_blank" rel="noopener" @endif>
                    <span>{{ $secItem->label }}</span>
                    <span class="ci-fs-nav__item-arrow" aria-hidden="true">&rarr;</span>
                  </a>
                </li>
              @endforeach
            </ul>
          </nav>

          <div style="display:flex; flex-wrap:wrap; gap:10px 18px; margin-top:14px; padding-top:14px; border-top:1px solid rgba(255,255,255,0.12); font-size:0.78rem; font-weight:600; letter-spacing:0.06em; text-transform:uppercase;">
            <a href="{{ url('/' . $cSlug . '/icons') }}" style="color:rgba(255,255,255,0.85);">Icons Directory</a>
            <a href="{{ url('/' . $cSlug . '/the-list') }}" style="color:rgba(255,255,255,0.85);">The List</a>
            <a href="{{ url('/' . $cSlug . '/magazine') }}" style="color:rgba(255,255,255,0.85);">Magazine</a>
            <a href="{{ url('/' . $cSlug . '/featured-brands') }}" style="color:rgba(255,255,255,0.85);">Featured Brands</a>
            <a href="{{ url('/') }}" style="color:rgba(255,255,255,0.65);">All-India Home &rarr;</a>
          </div>
        @else
          <nav aria-label="Primary Editorial Navigation">
            <ul class="ci-fs-nav__main-list">
              @foreach($mainLinks as $item)
                <li class="ci-fs-nav__main-item" style="--item-index: {{ $loop->index }};">
                  <a href="{{ $item->url }}" @if($item->new_tab) target="_blank" rel="noopener" @endif>
                    <span>{{ $item->label }}</span>
                    <span class="ci-fs-nav__item-arrow" aria-hidden="true">&rarr;</span>
                  </a>
                </li>
              @endforeach
            </ul>
          </nav>
        @endif

        @if($showSearch)
          <form action="{{ url('/search') }}" method="GET" class="ci-fs-nav__search">
            <input type="text" name="q" placeholder="Type here to search" aria-label="Search icons, categories, or cities" class="ci-fs-nav__search-input">
            <button type="submit" class="ci-fs-nav__search-btn">SEARCH</button>
          </form>
        @endif

        <!-- Bottom Admin-Controlled Cities Button & Box -->
        @if($showCitiesBox && isset($navBoxCities) && $navBoxCities->isNotEmpty())
          <div class="ci-fs-nav__cities-wrap" id="ci-fs-cities-wrap">
            <button
              type="button"
              class="ci-fs-nav__cities-toggle"
              id="btn-toggle-nav-cities"
              aria-expanded="false"
              aria-controls="ci-fs-cities-panel"
            >
              <span><i class="fas fa-location-dot" style="margin-right:8px;"></i>{{ $citiesBoxTitle }}</span>
              <i class="fas fa-chevron-down ci-fs-nav__cities-chevron"></i>
            </button>

            <div class="ci-fs-nav__cities-box" id="ci-fs-cities-panel">
              <div class="ci-fs-nav__cities-grid">
                @foreach($navBoxCities as $cityItem)
                  <a
                    href="{{ url('/' . $cityItem->slug) }}"
                    class="ci-fs-nav__city-btn {{ $cSlug === $cityItem->slug ? 'is-active' : '' }}"
                  >
                    {{ $cityItem->name }}
                  </a>
                @endforeach
              </div>
            </div>
          </div>
        @endif
      </div>

    </div>
  </div>
</aside>
