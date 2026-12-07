@props([
  'title' => null,
  'description' => null,
  'activeCity' => 'all',
  'city' => null,
  'transparentHeader' => false,
  'darkTheme' => false
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  @php
    $siteBrand = $siteSettings['site_name'] ?? 'CITYICONS';
    $siteTagline = !empty($siteSettings['tagline']) ? $siteSettings['tagline'] : "India's City Magazine";
    $defaultMetaDesc = "{$siteBrand} — {$siteTagline}. Independent city-focused editorial documentation across India.";
    $logoMetaUrl = !empty($siteSettings['site_logo_light']) ? asset(ltrim($siteSettings['site_logo_light'], '/')) : asset('images/logo-cityicons.png');
  @endphp
  <meta name="description" content="{{ $description ?? $defaultMetaDesc }}">
  <title>{{ $title ?? "{$siteBrand} — {$siteTagline}" }}</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:ital,opsz,wght@0,6..96,400;0,6..96,500;0,6..96,600;0,6..96,700&family=Caveat:wght@600;700&family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,600&family=Montserrat:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&display=swap">

  <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
  <link rel="apple-touch-icon" href="{{ asset('images/logo-cityicons-square.png') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="{{ asset('css/main.css') }}?v=20261207c">

  <meta property="og:title" content="{{ $title ?? "{$siteBrand} — {$siteTagline}" }}">
  <meta property="og:description" content="{{ $description ?? $defaultMetaDesc }}">
  <meta property="og:image" content="{{ $logoMetaUrl }}">
  <meta property="og:type" content="website">
  <style>
    #site-progress-bar {
      position: fixed;
      top: 0;
      left: 0;
      height: 2px;
      width: 0%;
      background-color: var(--vogue-red, #c81620);
      z-index: 99999;
      opacity: 0;
      transition: width 0.25s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.2s ease;
      pointer-events: none;
    }
    #main-content {
      opacity: 1;
      transition: opacity 0.18s ease-in-out;
    }
    #main-content.is-filtering {
      opacity: 0.45;
      pointer-events: none;
    }
  </style>
  @stack('styles')
  <x-google-analytics />
</head>
<body class="{{ $darkTheme ? 'rm-dark-theme' : '' }}">
  <!-- Global Top Progress Bar -->
  <div id="site-progress-bar"></div>

  <!-- Full-Screen Editorial Navigation Slidebar -->
  <x-drawer :city="$city" />

  @if(!$transparentHeader)
    <!-- Site Master Header (No Horizontal Navbar) -->
    <x-header :city="$city" />
  @endif

  <!-- Main Content Slot -->
  <main id="main-content">
    {{ $slot }}
  </main>

  <!-- Single-Part Site Footer -->
  <x-footer :city="$city" />

  <!-- Search Modal Overlay -->
  <x-search-modal />

  <!-- Simple Subscribe Box Modal -->
  <x-subscribe-modal :city="$city" />

  <!-- Floating Back-to-Top Button -->
  <button class="rm-back-to-top" id="rm-back-to-top" aria-label="Back to Top">
    <i class="fas fa-arrow-up"></i>
  </button>

  <!-- Scripts -->
  @stack('modals')
  <script src="{{ asset('js/app.js') }}?v=20261207c"></script>
  @stack('scripts')
</body>
</html>
