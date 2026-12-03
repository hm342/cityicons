@props(['city' => null])

@php
  $hasCity = !empty($city);
  $cSlug = $hasCity ? (is_object($city) ? $city->slug : (string)$city) : null;
  $cName = $hasCity ? (is_object($city) ? $city->name : ucfirst($cSlug)) : null;
  $policyBase = $hasCity ? url('/' . $cSlug . '/policies') : url('/policies');
  $contactUrl = $hasCity ? url('/' . $cSlug . '/contact') : url('/contact');
  $aboutUrl   = $hasCity ? url('/' . $cSlug . '/about') : url('/about');
  $nominateUrl = $hasCity ? url('/' . $cSlug . '/nominate') : url('/nominate');
@endphp

<!-- ══ OFFICIAL SITE FOOTER (SCOPED TO NATIONAL OR CITY) ═════════ -->
<footer class="vogue-footer">
  <div class="vogue-container">

    <!-- Top Brand Block -->
    <div class="vogue-footer__logo-wrap" style="margin-bottom:24px; text-align:center;">
      @if($hasCity)
        <x-city-logo :city="$city" theme="white" size="lg" />
        <div style="font-family:var(--font-sans); font-size:0.75rem; font-weight:700; letter-spacing:0.14em; text-transform:uppercase; color:var(--vogue-red); margin-top:12px; margin-bottom:8px;">
          {{ $cName }} Icons · {{ $cSlug === 'bhavnagar' ? 'Flagship Edition' : 'City Edition' }}
        </div>
      @else
        <a href="{{ url('/') }}" style="display:inline-block; margin-bottom:12px;" aria-label="CityIcons Home">
          <img src="{{ asset('images/logo-cityicons-white.png') }}" alt="CityIcons" class="vogue-footer-logo-img">
        </a>
        <div style="font-family:var(--font-sans); font-size:0.75rem; font-weight:700; letter-spacing:0.14em; text-transform:uppercase; color:var(--vogue-red); margin-bottom:8px;">
          CityIcons · All-India Editorial Network
        </div>
      @endif
      <p style="font-family:var(--font-garamond); font-size:1.15rem; color:rgba(255,255,255,0.75); max-width:600px; margin:0 auto 4px;">
        Independent city-focused editorial documentation.
      </p>
      <p style="font-family:var(--font-garamond); font-size:1rem; font-style:italic; color:rgba(255,255,255,0.55);">
        Selected with purpose. Documented with responsibility.
      </p>
    </div>

    <!-- Social Media Links -->
    <div class="vogue-footer__social">
      <a href="https://instagram.com/cityicons.in" target="_blank" rel="noopener" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
      <a href="https://facebook.com/cityicons.in" target="_blank" rel="noopener" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
      <a href="https://linkedin.com/company/cityicons" target="_blank" rel="noopener" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
      <a href="https://x.com/cityicons_in" target="_blank" rel="noopener" aria-label="X (Twitter)"><i class="fab fa-x-twitter"></i></a>
      <a href="https://threads.net/@cityicons.in" target="_blank" rel="noopener" aria-label="Threads"><i class="fa-brands fa-threads"></i></a>
      <a href="https://pinterest.com/cityicons" target="_blank" rel="noopener" aria-label="Pinterest"><i class="fab fa-pinterest-p"></i></a>
    </div>

    <!-- Navigation Columns Grid -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:32px; border-top:1px solid rgba(255,255,255,0.12); border-bottom:1px solid rgba(255,255,255,0.12); padding:32px 0; margin-bottom:32px; text-align:left;">

      <!-- Explore -->
      <div>
        <div style="font-size:0.75rem; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:#ffffff; margin-bottom:12px;">Explore</div>
        <ul style="list-style:none; font-size:0.8125rem; line-height:2.2; color:rgba(255,255,255,0.7);">
          @if($hasCity)
            <li><a href="{{ url('/' . $cSlug . '/icons') }}">{{ $cName }} Icons</a></li>
            <li><a href="{{ url('/' . $cSlug . '/rising') }}">{{ $cName }} Rising</a></li>
            <li><a href="{{ url('/' . $cSlug . '/stories') }}">{{ $cName }} Stories</a></li>
            <li><a href="{{ url('/' . $cSlug . '/the-list') }}">The List</a></li>
            <li><a href="{{ url('/' . $cSlug . '/magazine') }}">Magazine</a></li>
            <li><a href="{{ url('/' . $cSlug . '/in-' . $cSlug) }}">In {{ $cName }}</a></li>
            <li><a href="{{ url('/' . $cSlug . '/featured-brands') }}">Featured Brands</a></li>
            <li><a href="{{ url('/') }}">All-India Portal</a></li>
          @else
            <li><a href="{{ url('/') }}">All-India Home</a></li>
            <li><a href="{{ url('/stories') }}">Editorial Stories</a></li>
            <li><a href="{{ url('/search') }}">Search Archive</a></li>
            <li><a href="{{ url('/bhavnagar') }}">Bhavnagar (Flagship)</a></li>
            <li><a href="{{ url('/bhavnagar/icons') }}">Bhavnagar Icons</a></li>
            <li><a href="{{ url('/bhavnagar/magazine') }}">Magazine Editions</a></li>
          @endif
        </ul>
      </div>

      <!-- Information -->
      <div>
        <div style="font-size:0.75rem; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:#ffffff; margin-bottom:12px;">Information</div>
        <ul style="list-style:none; font-size:0.8125rem; line-height:2.2; color:rgba(255,255,255,0.7);">
          <li><a href="{{ $aboutUrl }}">{{ $hasCity ? 'About ' . $cName . ' Icons' : 'About CityIcons' }}</a></li>
          <li><a href="{{ $nominateUrl }}">Nominate a Story</a></li>
          <li><a href="{{ $hasCity ? url('/' . $cSlug . '/featured-brands#advertise') : url('/contact') }}">Advertise with Us</a></li>
          <li><a href="{{ $contactUrl }}">Contact Team</a></li>
        </ul>
      </div>

      <!-- Policies -->
      <div>
        <div style="font-size:0.75rem; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:#ffffff; margin-bottom:12px;">Policies &amp; Standards</div>
        <ul style="list-style:none; font-size:0.8125rem; line-height:2.1; color:rgba(255,255,255,0.7);">
          <li><a href="{{ $policyBase . '/editorial' }}">Editorial Policy</a></li>
          <li><a href="{{ $policyBase . '/selection' }}">Selection Policy</a></li>
          <li><a href="{{ $policyBase . '/fact-checking' }}">Fact-Checking Policy</a></li>
          <li><a href="{{ $policyBase . '/editorial-integrity' }}">Editorial Integrity</a></li>
          <li><a href="{{ $policyBase . '/political' }}">Political Policy</a></li>
          <li><a href="{{ $policyBase . '/corrections' }}">Corrections Policy</a></li>
          <li><a href="{{ $policyBase . '/paid-content' }}">Paid Content Disclosure</a></li>
          <li><a href="{{ $policyBase . '/privacy' }}">Privacy Policy</a></li>
          <li><a href="{{ $policyBase . '/cookies' }}">Cookie Policy</a></li>
          <li><a href="{{ $policyBase . '/terms' }}">Terms Of Use</a></li>
          <li><a href="{{ $policyBase . '/accessibility' }}">Accessibility Statement</a></li>
        </ul>
      </div>

      <!-- Contact & Editorial Office -->
      <div>
        <div style="font-size:0.75rem; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:#ffffff; margin-bottom:12px;">Contact Office</div>
        <p style="font-size:0.8125rem; line-height:1.8; color:rgba(255,255,255,0.7); margin-bottom:12px;">
          <strong style="color:#ffffff;">Editorial, Nominations &amp; Corrections:</strong><br>
          <a href="mailto:editorial@cityicons.in" style="color:#ffffff; text-decoration:underline;">editorial@cityicons.in</a>
        </p>
        <p style="font-size:0.8125rem; line-height:1.8; color:rgba(255,255,255,0.7); margin-bottom:16px;">
          <strong style="color:#ffffff;">Advertising &amp; Collaborations:</strong><br>
          <a href="mailto:advertise@cityicons.in" style="color:#ffffff; text-decoration:underline;">advertise@cityicons.in</a>
        </p>
        <div style="border-top:1px solid rgba(255,255,255,0.1); padding-top:12px; font-size:0.75rem; color:var(--vogue-red); font-weight:700; letter-spacing:0.06em; text-transform:uppercase;">
          Recognition cannot be bought. Visibility can.
        </div>
      </div>

    </div>

    <!-- City Network Strip -->
    <div class="vogue-footer__cities-title">City Editions Network · India</div>
    <div class="vogue-footer__cities">
      @foreach($navCities ?? [] as $cityItem)
        @php
          $ciSlug = is_object($cityItem) ? $cityItem->slug : (is_array($cityItem) ? ($cityItem['slug'] ?? '') : (string)$cityItem);
          $ciName = is_object($cityItem) ? $cityItem->name : (is_array($cityItem) ? ($cityItem['name'] ?? ucfirst($ciSlug)) : ucfirst($ciSlug));
        @endphp
        <a href="{{ url('/' . $ciSlug) }}" style="{{ $cSlug === $ciSlug ? 'color:#ffffff; font-weight:700;' : '' }}">
          {{ $ciName }}{{ $ciSlug === 'bhavnagar' ? ' (Flagship)' : '' }}
        </a>
        @if(!$loop->last) · @endif
      @endforeach
    </div>

    <!-- Final Brand Line & Copyright -->
    <div class="vogue-footer__legal">
      <div style="font-family:var(--font-didot); font-size:1.125rem; color:#ffffff; letter-spacing:0.06em; margin-bottom:8px;">
        Every city has people worth remembering.
      </div>
      &copy; {{ date('Y') }} CityIcons. All rights reserved. Selected with purpose. Documented with responsibility.
    </div>
  </div>
</footer>
