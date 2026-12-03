@props([
  'active' => 'home',
  'city' => null
])

@php
  $cSlug = $city ? (is_object($city) ? $city->slug : $city) : null;
  $cName = $city ? (is_object($city) ? $city->name : ucfirst($cSlug)) : null;
@endphp

<!-- ══ 2. DESIGN 1: NATIONAL CITY EDITION MENU BAR (Sticky) ════ -->
<nav class="city-navbar" aria-label="City Editions Navigation">
  <div class="vogue-container">
    <ul class="city-navbar__list" id="city-nav-list">
      <li class="city-navbar__item {{ $active === 'home' ? 'active' : '' }}">
        <a href="{{ url('/') }}">All India</a>
      </li>
      @foreach ($navCities ?? [] as $navCity)
        @php
          $ncSlug = is_object($navCity) ? $navCity->slug : (string)$navCity;
          $ncName = is_object($navCity) ? $navCity->name : ucfirst($ncSlug);
        @endphp
        <li class="city-navbar__item {{ ($cSlug === $ncSlug || $active === $ncSlug) ? 'active' : '' }}">
          <a href="{{ url('/' . $ncSlug) }}">{{ $ncName }}</a>
        </li>
      @endforeach
    </ul>
  </div>
</nav>
