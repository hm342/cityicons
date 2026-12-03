@props([
  'city' => null,
  'active' => ''
])

@php
  $hasCity = !empty($city);
  $cSlug = $hasCity ? (is_object($city) ? $city->slug : (string)$city) : null;
  $cName = $hasCity ? (is_object($city) ? $city->name : ucfirst($cSlug)) : null;
  $logoCity = $hasCity ? $city : 'cityicons';
  $logoHref = $hasCity ? url('/' . $cSlug) : url('/');
@endphp

<!-- ══ DESIGN 2: CITY EDITION DARK SUBPAGE HEADER ═══════════════ -->
<header class="rm-subpage-header" id="rm-subpage-header">
  <div class="rm-container">
    <div class="rm-header-row">
      <!-- Left: Drawer Menu -->
      <div class="rm-header-left">
        <button class="rm-menu-btn" id="btn-open-drawer" aria-label="Open Navigation Menu" aria-controls="vogue-drawer" aria-expanded="false">
          <i class="fas fa-bars"></i>
        </button>
      </div>

      <!-- Center: Brand Editorial Logo -->
      <x-city-logo :city="$logoCity" :href="$logoHref" theme="white" />

      <!-- Right: Nominate Pill & Search -->
      <div class="rm-header-right">
        <a href="{{ $hasCity ? url('/' . $cSlug . '/nominate') : url('/nominate') }}" class="rm-header-btn-nominate">
          Nominate a Story
        </a>
        <button class="rm-menu-btn" id="btn-open-search" aria-label="Search" aria-controls="vogue-search-modal" aria-expanded="false">
          <i class="fas fa-search"></i>
        </button>
      </div>
    </div>

    <!-- Unified 10-Item City Subnav (Matches city.blade.php) -->
    @if($hasCity)
      <nav class="rm-subnav" aria-label="{{ $cName }} City Navigation">
        <ul class="rm-subnav-list">
          <li><a href="{{ url('/' . $cSlug) }}" class="{{ $active === 'home' ? 'is-active' : '' }}">Home</a></li>
          <li><a href="{{ url('/' . $cSlug . '/icons') }}" class="{{ $active === 'icons' ? 'is-active' : '' }}">Icons</a></li>
          <li><a href="{{ url('/' . $cSlug . '/rising') }}" class="{{ $active === 'rising' ? 'is-active' : '' }}">Rising</a></li>
          <li><a href="{{ url('/' . $cSlug . '/stories') }}" class="{{ $active === 'stories' ? 'is-active' : '' }}">Stories</a></li>
          <li><a href="{{ url('/' . $cSlug . '/the-list') }}" class="{{ $active === 'the-list' ? 'is-active' : '' }}">The List</a></li>
          <li><a href="{{ url('/' . $cSlug . '/magazine') }}" class="{{ $active === 'magazine' ? 'is-active' : '' }}">Magazine</a></li>
          <li><a href="{{ url('/' . $cSlug . '/in-' . $cSlug) }}" class="{{ $active === 'in-city' ? 'is-active' : '' }}">In {{ $cName }}</a></li>
          <li><a href="{{ url('/' . $cSlug . '/featured-brands') }}" class="{{ $active === 'brands' ? 'is-active' : '' }}">Brands</a></li>
          <li><a href="{{ url('/' . $cSlug . '/about') }}" class="{{ $active === 'about' ? 'is-active' : '' }}">About</a></li>
          <li><a href="{{ url('/' . $cSlug . '/nominate') }}" class="{{ $active === 'nominate' ? 'is-active' : '' }}">Nominate</a></li>
        </ul>
      </nav>
    @else
      <nav class="rm-subnav" aria-label="CityIcons Network Navigation">
        <ul class="rm-subnav-list">
          <li><a href="{{ url('/') }}">All India</a></li>
          <li><a href="{{ url('/stories') }}" class="{{ $active === 'stories' ? 'is-active' : '' }}">Stories</a></li>
          <li><a href="{{ url('/about') }}" class="{{ $active === 'about' ? 'is-active' : '' }}">About</a></li>
          <li><a href="{{ url('/contact') }}" class="{{ $active === 'contact' ? 'is-active' : '' }}">Contact</a></li>
          <li><a href="{{ url('/nominate') }}" class="{{ $active === 'nominate' ? 'is-active' : '' }}">Nominate</a></li>
        </ul>
      </nav>
    @endif
  </div>
</header>
