@props(['city' => null])

@php
  $subscribeLabel = $siteSettings['header_subscribe_label'] ?? 'Subscribe';
  $showSearch = ($siteSettings['header_show_search'] ?? '1') === '1';
@endphp

<!-- ══ MASTER EDITORIAL HEADER (MINIMAL TOP BAR) ═════════════════ -->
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

      <!-- Center: CITYICONS Official Brand Masthead -->
      <div class="header-center">
        <a href="{{ url('/') }}" class="cityicon-main-logo" aria-label="CityIcons Home">
          <img src="{{ asset('images/logo-cityicons.png') }}" alt="{{ $siteSettings['site_name'] ?? 'CityIcons' }}" class="cityicon-logo-img">
        </a>
      </div>

      <!-- Right: Subscribe CTA & Search -->
      <div class="header-right">
        <button type="button" class="btn-header-subscribe" data-open-subscribe data-subscribe-source="header">
          {{ $subscribeLabel }}
        </button>
        @if($showSearch)
          <button class="btn-header-search" id="btn-open-search" aria-label="Search" aria-controls="vogue-search-modal" aria-expanded="false">
            <i class="fas fa-search"></i>
          </button>
        @endif
      </div>
    </div>
  </div>
</header>
