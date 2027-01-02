@props(['slug' => 'editorial', 'city' => null])

@php
  $isCity = !empty($city);
  $cName = $isCity ? (is_object($city) ? $city->name : ucfirst($city)) : 'CityIcons';
  $cSlug = $isCity ? (is_object($city) ? $city->slug : strtolower($city)) : null;
  $backUrl = $isCity ? url('/' . $cSlug) : url('/');
  $backLabel = $isCity ? "Back to {$cName} Subsite" : "Back to All-India Home";
  $policies = \App\Support\DefaultPolicies::resolveAll($siteSettings ?? []);

  $contactEmail = !empty($siteSettings['contact_email']) ? $siteSettings['contact_email'] : 'editorial@cityicons.in';
  $grievanceName = !empty($siteSettings['grievance_officer_name']) ? $siteSettings['grievance_officer_name'] : 'Editorial & Privacy Desk';
  $grievanceEmail = !empty($siteSettings['grievance_officer_email']) ? $siteSettings['grievance_officer_email'] : $contactEmail;
  $officeAddress = !empty($siteSettings['contact_office_address']) ? $siteSettings['contact_office_address'] : 'India · Independent Editorial Network';
  $current = $policies[$slug] ?? $policies['editorial'];
  $renderedContent = str_replace(
      ['editorial@cityicons.in', '__GRIEVANCE_NAME__', '__GRIEVANCE_EMAIL__', '__OFFICE_ADDRESS__'],
      [e($contactEmail), e($grievanceName), e($grievanceEmail), e($officeAddress)],
      $current['content']
  );
  $safeCName = e($cName);
  $safeSiteName = e($siteSettings['site_name'] ?? 'CityIcons');
  if ($isCity && $cName !== 'Bhavnagar') {
      $renderedContent = str_replace('Bhavnagar Icons', $safeCName . ' Icons', $renderedContent);
      $renderedContent = str_replace('to Bhavnagar', 'to ' . $safeCName, $renderedContent);
      $renderedContent = str_replace('connected to Bhavnagar', 'connected to ' . $safeCName, $renderedContent);
      $renderedContent = str_replace('Bhavnagar, Gujarat', $safeCName . ', India', $renderedContent);
  } elseif (!$isCity) {
      $renderedContent = str_replace('"CityIcons", "Bhavnagar Icons"', '"' . $safeSiteName . '"', $renderedContent);
      $renderedContent = str_replace('Bhavnagar Icons', $safeSiteName, $renderedContent);
      $renderedContent = str_replace('to Bhavnagar', "to India's cities", $renderedContent);
      $renderedContent = str_replace('connected to Bhavnagar', "connected to India's cities", $renderedContent);
      $renderedContent = str_replace('competent courts in Bhavnagar, Gujarat', 'competent courts in India', $renderedContent);
  }
  $renderedContent = \App\Support\HtmlSanitizer::clean($renderedContent, true);
  $policyCanonical = $cSlug ? url('/' . $cSlug . '/policies/' . $slug) : url('/policies/' . $slug);
@endphp

<x-layouts.app
  :title="$current['title'] . ' — ' . ($isCity ? $cName . ' Icons' : 'CityIcons') . ' Policies'"
  :description="$current['title'] . ' governing editorial independence, verification, and reader privacy at ' . ($isCity ? $cName . ' Icons' : ($siteSettings['site_name'] ?? 'CityIcons')) . '.'"
  :canonical="$policyCanonical"
  :city="$city ?? null"
  :darkTheme="$isCity"
  :transparentHeader="$isCity"
>

  @if($isCity)
    <x-slot:header>
      <x-city-header :city="$city" active="policies" />
    </x-slot:header>
  @endif

  <div style="padding: 24px 0 64px;">
    <div class="{{ $isCity ? 'rm-container' : 'vogue-container' }}">

      @if($isCity)
        <div class="rm-page-header">
          <div style="margin-bottom:10px;">
            <a href="{{ $backUrl }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:var(--text-dim); text-decoration:underline;">
              &larr; {{ $backLabel }}
            </a>
          </div>
          <h1 class="rm-page-header-title">{{ $current['title'] }}</h1>
          <p class="rm-page-header-sub">Selected with purpose. Documented with responsibility.</p>
        </div>
      @else
        <div class="editorial-page-header">
          <div class="editorial-page-header__top" style="justify-content:flex-end;">
            <a href="{{ $backUrl }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:underline;">
              &larr; {{ $backLabel }}
            </a>
          </div>
          <h1 class="editorial-page-header__title">{{ $current['title'] }}</h1>
          <p class="editorial-page-header__dek" style="font-style:italic;">
            Selected with purpose. Documented with responsibility.
          </p>
        </div>
      @endif

      <div class="editorial-split-2col">

        <!-- Policy Content Body -->
        <div class="editorial-light-card">
          <div class="editorial-policy-prose">
            {!! $renderedContent !!}
          </div>
        </div>

        <!-- Policy Navigation Sidebar -->
        <div class="editorial-light-panel">
          <h2 style="font-size:0.75rem; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; margin-bottom:16px; border-bottom:1px solid {{ $isCity ? 'var(--border-dark)' : 'var(--vogue-border)' }}; padding-bottom:8px;">
            Policies Directory
          </h2>

          <ul style="list-style:none; font-size:0.8125rem; line-height:2.2; font-weight:600; text-transform:uppercase; letter-spacing:0.04em;">
            @foreach($policies as $key => $p)
              <li>
                <a href="{{ $cSlug ? url('/' . $cSlug . '/policies/' . $key) : url('/policies/' . $key) }}"
                   style="{{ $slug === $key ? 'color:var(--vogue-red); font-weight:700;' : ($isCity ? 'color:var(--text-muted);' : 'color:var(--vogue-muted);') }}">
                  {{ $p['title'] }}
                </a>
              </li>
            @endforeach
          </ul>

          <div style="margin-top:24px; border-top:1px solid {{ $isCity ? 'var(--border-dark)' : 'var(--vogue-border)' }}; padding-top:16px; font-size:0.8125rem; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }};">
            <strong>Editorial Desk</strong><br>
            <a href="mailto:{{ $contactEmail }}" style="text-decoration:underline; color:{{ $isCity ? '#ffffff' : 'var(--vogue-black)' }};">{{ $contactEmail }}</a>
          </div>
        </div>

      </div>

    </div>
  </div>

</x-layouts.app>
