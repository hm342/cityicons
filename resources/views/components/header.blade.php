@props(['city' => null])

@php
  $cSlug = $city ? (is_object($city) ? $city->slug : $city) : null;
  $cName = $city ? (is_object($city) ? $city->name : ucfirst($cSlug)) : null;
@endphp

<!-- ══ 1. DESIGN 1: NATIONAL PORTAL MASTER HEADER ═══════════════ -->
<header class="site-master-header">
  <div class="vogue-container">
    <div class="header-main-grid">
      <!-- Left: Menu Toggle -->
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
          <img src="{{ asset('images/logo-cityicons.png') }}" alt="CityIcons" class="cityicon-logo-img">
        </a>
      </div>

      <!-- Right: Nominate a Story & Search -->
      <div class="header-right">
        <a href="{{ $cSlug ? url('/' . $cSlug . '/nominate') : url('/nominate') }}" class="btn-header-subscribe">
          Nominate a Story
        </a>
        <button class="btn-header-search" id="btn-open-search" aria-label="Search" aria-controls="vogue-search-modal" aria-expanded="false">
          <i class="fas fa-search"></i>
        </button>
      </div>
    </div>
  </div>
</header>
