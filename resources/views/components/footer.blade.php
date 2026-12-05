@props(['city' => null])

@php
  $hasCity = !empty($city);
  $cSlug = $hasCity ? (is_object($city) ? $city->slug : (string) $city) : null;
  $cName = $hasCity ? (is_object($city) ? $city->name : ucfirst($cSlug)) : null;

  $navGroups = $siteNavigation ?? collect();
  $filterScope = fn ($items) => collect($items)->filter(fn ($item) => $item->scope === 'all' || $item->scope === ($hasCity ? 'city' : 'national'));

  $exploreLinks = $filterScope($navGroups->get('footer_explore', collect()));
  $permanentPubLinks = \App\Support\EditorialLinks::permanentPublicationLinks($city);
  $policyLinks = \App\Support\EditorialLinks::permanentPolicyLinks(
      $city,
      $filterScope($navGroups->get('footer_policies', collect()))
  );

  $tagline = $siteSettings['footer_tagline'] ?? 'Independent city-focused editorial documentation.';
  $subline = $siteSettings['footer_subline'] ?? 'Selected with purpose. Documented with responsibility.';
  $contactEmail = $siteSettings['contact_email'] ?? 'editorial@cityicons.in';
  $advertiseEmail = $siteSettings['advertise_email'] ?? 'advertise@cityicons.in';
  $subscribeLabel = $siteSettings['footer_subscribe_label'] ?? 'Subscribe';
  $advertiseLabel = $siteSettings['footer_advertise_label'] ?? 'Advertise with Us';
  $advertiseUrl = $siteSettings['footer_advertise_url'] ?? ($hasCity ? url('/' . $cSlug . '/featured-brands#advertise') : url('/contact?topic=advertise'));
  $copyrightLine = $siteSettings['footer_copyright'] ?? 'Selected with purpose. Documented with responsibility.';

  $socials = array_filter([
      ['url' => $siteSettings['instagram_url'] ?? 'https://instagram.com/cityicons.in', 'icon' => 'fab fa-instagram', 'label' => 'Instagram'],
      ['url' => $siteSettings['facebook_url'] ?? 'https://facebook.com/cityicons.in', 'icon' => 'fab fa-facebook-f', 'label' => 'Facebook'],
      ['url' => $siteSettings['linkedin_url'] ?? 'https://linkedin.com/company/cityicons', 'icon' => 'fab fa-linkedin-in', 'label' => 'LinkedIn'],
      ['url' => $siteSettings['twitter_url'] ?? 'https://x.com/cityicons_in', 'icon' => 'fab fa-x-twitter', 'label' => 'X (Twitter)'],
      ['url' => $siteSettings['threads_url'] ?? 'https://threads.net/@cityicons.in', 'icon' => 'fa-brands fa-threads', 'label' => 'Threads'],
      ['url' => $siteSettings['pinterest_url'] ?? 'https://pinterest.com/cityicons', 'icon' => 'fab fa-pinterest-p', 'label' => 'Pinterest'],
  ], fn ($s) => !empty($s['url']));
@endphp

<!-- ══ SINGLE-PART SITE FOOTER ════════════════════════════════════ -->
<footer class="vogue-footer ci-footer-single">
  <div class="vogue-container">

    <div class="ci-footer-grid">
      <!-- Column 1 (Left): Logo, Tagline, Socials -->
      <div class="ci-footer-brand">
        <div class="ci-footer-logo-wrap">
          @if($hasCity)
            <x-city-logo :city="$city" theme="white" size="lg" />
            <div class="ci-footer-edition-badge">
              {{ $cName }} Icons · {{ (is_object($city) && $city->is_flagship) ? 'Flagship Edition' : 'City Edition' }}
            </div>
          @else
            <a href="{{ url('/') }}" aria-label="{{ $siteSettings['site_name'] ?? 'CityIcons' }} Home" class="ci-footer-logo-link">
              <img src="{{ asset('images/logo-cityicons-white.png') }}" alt="{{ $siteSettings['site_name'] ?? 'CityIcons' }}" class="vogue-footer-logo-img" style="margin:0;">
            </a>
            <div class="ci-footer-edition-badge">
              {{ $siteSettings['site_name'] ?? 'CityIcons' }} · All-India Editorial Network
            </div>
          @endif
        </div>

        <p class="ci-footer-tagline">{{ $tagline }}</p>
        @if($subline)
          <p class="ci-footer-subline">{{ $subline }}</p>
        @endif

        <div class="ci-footer-social">
          @foreach($socials as $social)
            <a href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['label'] }}">
              <i class="{{ $social['icon'] }}"></i>
            </a>
          @endforeach
        </div>
      </div>

      <!-- Column 2: Explore Pages (Permanent About/Contact + Admin Explore) -->
      <div class="ci-footer-col">
        <div class="ci-footer-col__title">Explore</div>
        <ul class="ci-footer-col__list">
          <li>
            <a href="{{ url('/') }}">Home</a>
          </li>
          @foreach($permanentPubLinks as $pubItem)
            <li>
              <a href="{{ $pubItem->url }}">{{ $pubItem->label }}</a>
            </li>
          @endforeach
          @foreach($exploreLinks as $item)
            @if(!in_array(trim((string) $item->target, '/'), ['', 'home', 'about', 'contact'], true))
              <li>
                <a href="{{ $item->resolveUrl($city) }}" @if($item->open_in_new_tab) target="_blank" rel="noopener" @endif>
                  {{ $item->label }}
                </a>
              </li>
            @endif
          @endforeach
        </ul>
      </div>

      <!-- Column 3: Policies (All Permanent Editorial Policies) -->
      <div class="ci-footer-col">
        <div class="ci-footer-col__title">Policies</div>
        <ul class="ci-footer-col__list">
          @foreach($policyLinks as $item)
            <li>
              <a href="{{ $item->url }}" @if($item->new_tab) target="_blank" rel="noopener" @endif>
                {{ $item->label }}
              </a>
            </li>
          @endforeach
        </ul>
      </div>

      <!-- Column 4: Contact + Subscribe & Advertise Buttons -->
      <div class="ci-footer-col ci-footer-contact">
        <div class="ci-footer-col__title">Contact</div>
        <p class="ci-footer-contact__item">
          <span>Editorial &amp; Corrections</span>
          <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
        </p>
        <p class="ci-footer-contact__item">
          <span>Advertising &amp; Collaborations</span>
          <a href="mailto:{{ $advertiseEmail }}">{{ $advertiseEmail }}</a>
        </p>

        <div class="ci-footer-actions">
          <button type="button" class="ci-footer-btn ci-footer-btn--primary" data-open-subscribe data-subscribe-source="footer">
            {{ $subscribeLabel }}
          </button>
          <a href="{{ $advertiseUrl }}" class="ci-footer-btn ci-footer-btn--outline">
            {{ $advertiseLabel }}
          </a>
        </div>
      </div>
    </div>

    <!-- Bottom Legal Line -->
    <div class="vogue-footer__legal">
      &copy; {{ date('Y') }} {{ $siteSettings['site_name'] ?? 'CityIcons' }}. All rights reserved. {{ $copyrightLine }}
    </div>

  </div>
</footer>
