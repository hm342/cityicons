@props([
  'city' => null,
  'theme' => 'white', // 'white' (default on dark city header) or 'dark' (on light bg)
  'size' => 'normal',  // 'sm', 'normal', 'lg'
  'href' => null,
  'class' => ''
])

@php
  $siteFallback = $siteSettings['site_name'] ?? 'CityIcons';
  $cSlug = $city ? (is_object($city) ? $city->slug : (string)$city) : null;
  $cName = $city ? (is_object($city) ? $city->name : ucfirst((string)$city)) : $siteFallback;
  $url = $href ?? ($cSlug ? url('/' . $cSlug) : url('/'));
  
  $isWhite = ($theme === 'white' || $theme === 'light-text');
  $uploadedLogo = is_object($city) && !empty($city->logo_image) ? trim((string) $city->logo_image) : null;
  $uploadedLogoUrl = $uploadedLogo
    ? (str_starts_with($uploadedLogo, 'http') ? $uploadedLogo : asset(ltrim($uploadedLogo, '/')))
    : null;

  $suffix = $isWhite ? '-white' : '';
  $imageRelPath = $cSlug ? ('images/logo-' . $cSlug . $suffix . '.png') : ('images/logo-cityicons' . ($isWhite ? '-white' : '') . '.png');
  $imageExists = $uploadedLogoUrl !== null || file_exists(public_path($imageRelPath));
  $logoSrc = $uploadedLogoUrl ?? asset($imageRelPath);
  
  $themeClass = $isWhite ? 'rm-city-brand-logo--white' : 'rm-city-brand-logo--dark';
@endphp

<a href="{{ $url }}" class="rm-city-brand-logo {{ $themeClass }} rm-city-brand-logo--{{ $size }} {{ $class }}" aria-label="{{ $cName }} Icons">
  @if($imageExists)
    <img src="{{ $logoSrc }}" alt="{{ $cName }} Icons" class="rm-city-brand-logo__img" loading="eager" decoding="async">
  @else
    {{-- Dynamic Typographic Editorial Lockup Fallback for Any Newly Added City --}}
    <span class="rm-city-brand-logo__lockup">
      <span class="rm-city-brand-logo__cap-i">I</span>
      <span class="rm-city-brand-logo__col">
        <span class="rm-city-brand-logo__city">{{ strtoupper($cName) }}</span>
        <span class="rm-city-brand-logo__cons">cons</span>
      </span>
    </span>
  @endif
</a>
