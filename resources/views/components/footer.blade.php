@props(['city' => null])

@php
  $hasCity = !empty($city);
  $cSlug = $hasCity ? (is_object($city) ? $city->slug : (string) $city) : null;
  $cName = $hasCity ? (is_object($city) ? $city->name : ucfirst($cSlug)) : null;

  $navGroups = $siteNavigation ?? collect();
  $filterScope = fn ($items) => collect($items)->filter(fn ($item) => $item->scope === 'all' || $item->scope === ($hasCity ? 'city' : 'national'));

  $groupFlags = $navGroupFlags ?? [];
  $hasConfiguredExplore = !$hasCity && (bool) ($groupFlags['footer_explore'] ?? false);
  $hasConfiguredFooterPolicies = !$hasCity && (bool) ($groupFlags['footer_policies'] ?? false);

  $exploreLinks = $filterScope($navGroups->get('footer_explore', collect()))
      ->reject(fn ($item) => in_array(strtolower(trim((string) ($item->target ?? ''), '/')), ['stories', 'rising'], true));
  $permanentPubLinks = \App\Support\EditorialLinks::permanentPublicationLinks($city);

  $dbFooterPolicies = $filterScope($navGroups->get('footer_policies', collect()));
  $policyLinks = (!$hasCity && $hasConfiguredFooterPolicies)
      ? $dbFooterPolicies->map(fn ($item): object => (object) [
          'label' => $item->label,
          'url' => $item->resolveUrl(null),
          'new_tab' => (bool) ($item->open_in_new_tab ?? false),
      ])->values()
      : \App\Support\EditorialLinks::permanentPolicyLinks($city, $dbFooterPolicies);

  $siteBrand = $siteSettings['site_name'] ?? 'CityIcons';
  $logoDark = !empty($siteSettings['site_logo_dark']) ? asset(ltrim($siteSettings['site_logo_dark'], '/')) : asset('images/logo-cityicons-white.png');
  $tagline = $siteSettings['footer_tagline'] ?? 'Independent city-focused editorial documentation.';
  $subline = $siteSettings['footer_subline'] ?? 'Selected with purpose. Documented with responsibility.';
  $contactEmail = !empty($siteSettings['contact_email']) ? $siteSettings['contact_email'] : 'editorial@cityicons.in';
  $advertiseEmail = !empty($siteSettings['advertise_email']) ? $siteSettings['advertise_email'] : 'advertise@cityicons.in';
  $subscribeLabel = $siteSettings['footer_subscribe_label'] ?? 'Subscribe';
  $advertiseLabel = $siteSettings['footer_advertise_label'] ?? 'Advertise with Us';
  $nominateLabel = !empty($siteSettings['footer_nominate_label']) ? $siteSettings['footer_nominate_label'] : 'Nominate with Us';
  $nominateUrl = $hasCity ? url('/' . $cSlug . '/nominate') : url('/nominate');
  $rawAdvUrl = !empty($siteSettings['footer_advertise_url']) ? trim((string) $siteSettings['footer_advertise_url']) : '';
  $isDefaultAdv = $rawAdvUrl === '' || str_contains($rawAdvUrl, '/contact?topic=advertise') || $rawAdvUrl === '/advertise';
  $advertiseUrl = !$isDefaultAdv
      ? (str_starts_with($rawAdvUrl, 'http://') || str_starts_with($rawAdvUrl, 'https://') || str_starts_with($rawAdvUrl, 'mailto:')
          ? $rawAdvUrl
          : url('/' . ltrim($rawAdvUrl, '/')))
      : ($hasCity ? url('/' . $cSlug . '/advertise') : url('/advertise'));
  $copyrightLine = $siteSettings['footer_copyright'] ?? 'Selected with purpose. Documented with responsibility.';

  $showExploreCol = ($siteSettings['footer_show_explore'] ?? '1') === '1';
  $showPoliciesCol = ($siteSettings['footer_show_policies'] ?? '1') === '1';
  $showSocialCol = ($siteSettings['footer_show_social'] ?? '1') === '1';
  $exploreHeading = !empty($siteSettings['footer_explore_title']) ? $siteSettings['footer_explore_title'] : 'Explore';
  $policiesHeading = !empty($siteSettings['footer_policies_title']) ? $siteSettings['footer_policies_title'] : 'Policies';
  $contactHeading = !empty($siteSettings['footer_contact_title']) ? $siteSettings['footer_contact_title'] : 'Contact';

  $socials = array_values(array_filter(array_map(function (array $item): ?array {
      $safe = \App\Support\HtmlSanitizer::safeUrl($item['url'] ?? null);

      return $safe ? ['url' => $safe, 'icon' => $item['icon'], 'label' => $item['label']] : null;
  }, [
      ['url' => $siteSettings['instagram_url'] ?? '', 'icon' => 'fa-brands fa-instagram', 'label' => 'Instagram'],
      ['url' => $siteSettings['facebook_url'] ?? '', 'icon' => 'fa-brands fa-facebook-f', 'label' => 'Facebook'],
      ['url' => $siteSettings['linkedin_url'] ?? '', 'icon' => 'fa-brands fa-linkedin-in', 'label' => 'LinkedIn'],
      ['url' => $siteSettings['twitter_url'] ?? '', 'icon' => 'fa-brands fa-x-twitter', 'label' => 'X (Twitter)'],
      ['url' => $siteSettings['threads_url'] ?? '', 'icon' => 'fa-brands fa-threads', 'label' => 'Threads'],
      ['url' => $siteSettings['pinterest_url'] ?? '', 'icon' => 'fa-brands fa-pinterest-p', 'label' => 'Pinterest'],
  ])));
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
            <a href="{{ url('/') }}" aria-label="{{ $siteBrand }} Home" class="ci-footer-logo-link">
              <img src="{{ $logoDark }}" alt="{{ $siteBrand }}" class="vogue-footer-logo-img" width="180" height="60" decoding="async" style="margin:0;">
            </a>
            <div class="ci-footer-edition-badge">
              {{ $siteBrand }} · {{ $siteSettings['tagline'] ?? 'All-India Editorial Network' }}
            </div>
          @endif
        </div>

        <p class="ci-footer-tagline">{{ $tagline }}</p>
        @if($subline)
          <p class="ci-footer-subline">{{ $subline }}</p>
        @endif

        @if($showSocialCol && !empty($socials))
          <div class="ci-footer-social">
            @foreach($socials as $social)
              <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $social['label'] }}">
                <i class="{{ $social['icon'] }}"></i>
              </a>
            @endforeach
          </div>
        @endif
      </div>

      <!-- Column 2: Explore Pages -->
      @if($showExploreCol || $hasCity)
        <div class="ci-footer-col">
          <div class="ci-footer-col__title">{{ $hasCity ? 'Explore' : $exploreHeading }}</div>
          <ul class="ci-footer-col__list">
            @if($hasCity || !$hasConfiguredExplore)
              <li>
                <a href="{{ url('/') }}">Home</a>
              </li>
              @foreach($permanentPubLinks as $pubItem)
                <li>
                  <a href="{{ $pubItem->url }}">{{ $pubItem->label }}</a>
                </li>
              @endforeach
              @foreach($exploreLinks as $item)
                @if(!in_array(trim((string) $item->target, '/'), ['', 'home', 'about', 'nominate', 'advertise', 'contact'], true))
                  <li>
                    <a href="{{ $item->resolveUrl($city) }}" @if($item->open_in_new_tab) target="_blank" rel="noopener" @endif>
                      {{ $item->label }}
                    </a>
                  </li>
                @endif
              @endforeach
            @else
              @foreach($exploreLinks as $item)
                <li>
                  <a href="{{ $item->resolveUrl(null) }}" @if($item->open_in_new_tab) target="_blank" rel="noopener" @endif>
                    {{ $item->label }}
                  </a>
                </li>
              @endforeach
              @php
                $exploreTargets = $exploreLinks->map(fn ($i) => trim((string) $i->target, '/'))->all();
              @endphp
              @foreach($permanentPubLinks as $pubItem)
                @if(!in_array($pubItem->key, $exploreTargets, true))
                  <li>
                    <a href="{{ $pubItem->url }}">{{ $pubItem->label }}</a>
                  </li>
                @endif
              @endforeach
            @endif
          </ul>
        </div>
      @endif

      <!-- Column 3: Policies -->
      @if($showPoliciesCol || $hasCity)
        <div class="ci-footer-col">
          <div class="ci-footer-col__title">{{ $hasCity ? 'Policies' : $policiesHeading }}</div>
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
      @endif

      <!-- Column 4: Contact + Subscribe & Advertise Buttons -->
      <div class="ci-footer-col ci-footer-contact">
        <div class="ci-footer-col__title">{{ $hasCity ? 'Contact' : $contactHeading }}</div>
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
          <a href="{{ $nominateUrl }}" class="ci-footer-btn ci-footer-btn--outline">
            {{ $nominateLabel }}
          </a>
        </div>
      </div>
    </div>

    <!-- Bottom Legal Line -->
    <div class="vogue-footer__legal">
      &copy; {{ date('Y') }} {{ $siteBrand }}. All rights reserved. {{ $copyrightLine }}
      <span aria-hidden="true"> &middot; </span>
      <button type="button" class="ci-cookie-prefs-trigger" id="btn-cookie-preferences">Cookie Preferences</button>
    </div>

  </div>
</footer>
