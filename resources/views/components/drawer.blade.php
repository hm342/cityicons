@props(['city' => null])

@php
  $hasCity = !empty($city);
  $cSlug = $hasCity ? (is_object($city) ? $city->slug : (string)$city) : null;
  $cName = $hasCity ? (is_object($city) ? $city->name : ucfirst($cSlug)) : null;
  $policyBase = $hasCity ? url('/' . $cSlug . '/policies') : url('/policies');
@endphp

<!-- ══ OFFCANVAS SLIDEOUT DRAWER (ADAPTIVE LIGHT / DARK) ══════════ -->
<div class="vogue-overlay" id="vogue-overlay"></div>
<aside class="vogue-drawer" id="vogue-drawer" role="dialog" aria-modal="true" aria-label="Site Navigation" aria-hidden="true">
  <button class="vogue-drawer__close" id="btn-close-drawer" aria-label="Close navigation menu">&times;</button>

  <div style="margin-bottom:12px;">
    @if($hasCity)
      <x-city-logo :city="$city" theme="white" size="sm" />
    @else
      <a href="{{ url('/') }}" aria-label="CityIcons Home" style="display:inline-block;">
        <img src="{{ asset('images/logo-cityicons.png') }}" alt="CityIcons" style="height:40px; width:auto; display:block; object-fit:contain;">
      </a>
    @endif
  </div>

  <div style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:var(--vogue-red); margin-bottom:4px;">
    @if($hasCity)
      {{ $cName }} Icons · {{ $cSlug === 'bhavnagar' ? 'Flagship Edition' : 'City Edition' }}
    @else
      CityIcons · All-India Editorial Network
    @endif
  </div>
  <p style="font-family:var(--font-garamond); font-size:1rem; font-style:italic; color:{{ $hasCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; margin-bottom:20px;">
    Selected with purpose. Documented with responsibility.
  </p>

  <!-- Main Navigation -->
  <div class="vogue-drawer__title">{{ $hasCity ? $cName . ' Sections' : 'Editorial Portal' }}</div>
  <ul class="vogue-drawer__menu">
    <li><a href="{{ url('/') }}">All-India Home</a></li>
    @if($hasCity)
      <li><a href="{{ url('/' . $cSlug) }}" style="color:var(--vogue-red); font-weight:700;">{{ $cName }} Home</a></li>
      <li><a href="{{ url('/' . $cSlug . '/icons') }}">Icons Directory</a></li>
      <li><a href="{{ url('/' . $cSlug . '/rising') }}">Rising Talent</a></li>
      <li><a href="{{ url('/' . $cSlug . '/stories') }}">Editorial Stories</a></li>
      <li><a href="{{ url('/' . $cSlug . '/the-list') }}">The List</a></li>
      <li><a href="{{ url('/' . $cSlug . '/magazine') }}">Magazine Archive</a></li>
      <li><a href="{{ url('/' . $cSlug . '/in-' . $cSlug) }}">In {{ $cName }}</a></li>
      <li><a href="{{ url('/' . $cSlug . '/featured-brands') }}">Featured Brands</a></li>
      <li><a href="{{ url('/' . $cSlug . '/about') }}">About {{ $cName }} Icons</a></li>
      <li><a href="{{ url('/' . $cSlug . '/nominate') }}" style="color:var(--vogue-red); font-weight:700;">Nominate a Story</a></li>
    @else
      <li><a href="{{ url('/stories') }}">All Stories</a></li>
      <li><a href="{{ url('/search') }}">Search Archive</a></li>
      <li><a href="{{ url('/about') }}">About CityIcons</a></li>
      <li><a href="{{ url('/contact') }}">Contact Editorial Desk</a></li>
      <li><a href="{{ url('/nominate') }}" style="color:var(--vogue-red); font-weight:700;">Nominate a Story</a></li>
    @endif
  </ul>

  <!-- City Editions Directory -->
  <div class="vogue-drawer__title">City Editions</div>
  <div class="vogue-drawer__city-grid" id="drawer-cities-grid">
    @foreach($navCities ?? [] as $cityItem)
      @php
        $ciSlug = is_object($cityItem) ? $cityItem->slug : (is_array($cityItem) ? ($cityItem['slug'] ?? '') : (string)$cityItem);
        $ciName = is_object($cityItem) ? $cityItem->name : (is_array($cityItem) ? ($cityItem['name'] ?? ucfirst($ciSlug)) : ucfirst($ciSlug));
      @endphp
      <a href="{{ url('/' . $ciSlug) }}" class="vogue-drawer__city-chip" style="{{ $cSlug === $ciSlug ? 'border-color:var(--vogue-red); color:var(--vogue-red); font-weight:700;' : '' }}">
        {{ $ciName }}
      </a>
    @endforeach
  </div>

  <!-- Editorial Policies -->
  <div class="vogue-drawer__title" style="margin-top:24px;">Standards &amp; Policies</div>
  <ul style="list-style:none; font-size:0.75rem; line-height:2.2; text-transform:uppercase; letter-spacing:0.06em; font-weight:600; color:{{ $hasCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }};">
    <li><a href="{{ $policyBase . '/editorial' }}">Editorial Policy</a></li>
    <li><a href="{{ $policyBase . '/selection' }}">Selection Policy</a></li>
    <li><a href="{{ $policyBase . '/fact-checking' }}">Fact-Checking Policy</a></li>
    <li><a href="{{ $policyBase . '/paid-content' }}">Commercial Disclosures</a></li>
    <li><a href="{{ $hasCity ? url('/' . $cSlug . '/contact') : url('/contact') }}">Contact &amp; Submissions</a></li>
  </ul>
</aside>
