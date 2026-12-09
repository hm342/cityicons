@props(['city' => null])

@php
  $subscribeLabel = $siteSettings['header_subscribe_label'] ?? 'Subscribe';
  $showSubscribe = ($siteSettings['header_show_subscribe'] ?? '1') === '1';
  $showSearch = ($siteSettings['header_show_search'] ?? '1') === '1';
  $siteBrand = $siteSettings['site_name'] ?? 'CityIcons';
  $logoLight = !empty($siteSettings['site_logo_light'])
      ? asset(ltrim($siteSettings['site_logo_light'], '/'))
      : asset('images/logo-cityicons.png');
  $headerLinks = collect(($siteNavigation ?? collect())->get('header', collect()))
      ->filter(fn ($item) => $item->scope === 'all' || $item->scope === 'national');
@endphp

<!-- ══ MASTER EDITORIAL HEADER (ADMIN-CONTROLLED NATIONAL BAR) ═════════════════ -->
<header class="site-master-header">
  <div class="vogue-container">
    <div class="header-main-grid">
      <!-- Left: 3-Line Menu Toggle -->
      <div class="header-left">
        <button class="menu-toggle-btn" id="btn-open-drawer" aria-label="Open navigation menu" aria-controls="vogue-drawer" aria-expanded="false">
          <div class="burger-icon">
            <span></span>
            <span></span>
            <span></span>
          </div>
          <span>Menu</span>
        </button>
      </div>

      <!-- Center: Official Brand Masthead -->
      <div class="header-center">
        <a href="{{ url('/') }}" class="cityicon-main-logo" aria-label="{{ $siteBrand }} Home">
          <img src="{{ $logoLight }}" alt="{{ $siteBrand }}" class="cityicon-logo-img" width="180" height="56" decoding="async">
        </a>
      </div>

      <!-- Right: Subscribe CTA & Search -->
      <div class="header-right">
        @if($showSubscribe)
          <button type="button" class="btn-header-subscribe" data-open-subscribe data-subscribe-source="header">
            {{ $subscribeLabel }}
          </button>
        @endif
        @if($showSearch)
          <button class="btn-header-search" id="btn-open-search" aria-label="Search" aria-controls="vogue-search-modal" aria-expanded="false">
            <i class="fas fa-search"></i>
          </button>
        @endif
      </div>
    </div>

    @if($headerLinks->isNotEmpty())
      <nav class="ci-header-top-links" aria-label="Top Editorial Navigation">
        @foreach($headerLinks as $hItem)
          <a
            href="{{ $hItem->resolveUrl(null) }}"
            @if($hItem->open_in_new_tab) target="_blank" rel="noopener" @endif
          >
            {{ $hItem->label }}
          </a>
        @endforeach
      </nav>
    @endif
  </div>
</header>
