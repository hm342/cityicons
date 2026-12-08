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
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400;0,500;0,600;1,400;1,500;1,600&family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&display=swap">

  <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
  <link rel="apple-touch-icon" href="{{ asset('images/logo-cityicons-square.png') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="{{ asset('css/main.css') }}?v=20261208a">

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

  <div id="ci-flash-bridge" hidden
    data-success="{{ session('success') }}"
    data-error="{{ session('error') }}"
    data-validation-error="{{ isset($errors) && $errors->any() ? $errors->first() : '' }}"></div>

  <!-- Custom Editorial Alert & Confirm Dialog -->
  <div class="ci-pub-alert-backdrop" id="ci-public-alert-modal" role="alertdialog" aria-modal="true" aria-labelledby="ci-pub-alert-title" aria-describedby="ci-pub-alert-message" aria-hidden="true">
    <div class="ci-pub-alert-box">
      <div class="ci-pub-alert-icon is-info" id="ci-pub-alert-icon">
        <i class="fas fa-circle-info"></i>
      </div>
      <h3 class="ci-pub-alert-title" id="ci-pub-alert-title">Notice</h3>
      <p class="ci-pub-alert-message" id="ci-pub-alert-message"></p>
      <div class="ci-pub-alert-actions">
        <button type="button" class="ci-pub-btn ci-pub-btn--secondary" id="ci-pub-alert-cancel">Cancel</button>
        <button type="button" class="ci-pub-btn ci-pub-btn--primary" id="ci-pub-alert-confirm">OK</button>
      </div>
    </div>
  </div>
  <div class="ci-pub-toast-stack" id="ci-public-toast-stack" aria-live="polite"></div>

  <!-- Scripts -->
  @stack('modals')
  <script src="{{ asset('js/app.js') }}?v=20261207f"></script>
  @stack('scripts')
</body>
</html>
