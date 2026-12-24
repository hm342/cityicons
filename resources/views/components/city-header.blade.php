@props([
  'city' => null,
  'active' => ''
])

@php
  $hasCity = !empty($city);
  $cSlug = $hasCity ? (is_object($city) ? $city->slug : (string)$city) : null;
  $logoCity = $hasCity ? $city : 'cityicons';
  $logoHref = $hasCity ? url('/' . $cSlug) : url('/');
  $subscribeLabel = $siteSettings['header_subscribe_label'] ?? 'Subscribe';
  $showSubscribe = ($siteSettings['header_show_subscribe'] ?? '1') === '1';
  $showSearch = ($siteSettings['header_show_search'] ?? '1') === '1';
@endphp

<!-- ══ CITY EDITION DARK SUBPAGE HEADER (NO HORIZONTAL SUBNAV) ═══ -->
<header class="rm-subpage-header" id="rm-subpage-header">
  <div class="rm-container">
    <div class="rm-header-row">
      <!-- Left: 3-Line Drawer Menu -->
      <div class="rm-header-left">
        <button class="rm-menu-btn" id="btn-open-drawer" aria-label="Open Navigation Menu" aria-controls="vogue-drawer" aria-expanded="false">
          <i class="fas fa-bars"></i>
        </button>
      </div>

      <!-- Center: Brand Editorial Logo -->
      <x-city-logo :city="$logoCity" :href="$logoHref" theme="white" />

      <!-- Right: Subscribe Button & Search -->
      <div class="rm-header-right">
        @if($showSubscribe)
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
  </div>
</header>
