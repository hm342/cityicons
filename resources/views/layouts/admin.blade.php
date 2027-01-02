<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ $title ?? 'Dashboard' }} — CityIcons Editorial Administration</title>
  <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
  <link rel="apple-touch-icon" href="{{ asset('images/logo-cityicons-square.png') }}">

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Lora:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">

  <!-- FontAwesome & Quill -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet" />

  @vite(['resources/css/admin.css', 'resources/js/admin.js'])
  @stack('styles')
</head>
<body>
  @php
    $currentUser = Auth::user();
    $roleDisplay = $currentUser ? $currentUser->roleDisplayName() : 'Admin';
    $canAllCities = $userHasAllCities ?? ($currentUser ? $currentUser->hasAllCitiesAccess() : true);
    $citiesCollection = $globalAdminCities ?? collect();
    $livePortalUrl = $activeAdminCity
      ? url('/' . $activeAdminCity->slug)
      : (!$canAllCities && $citiesCollection->isNotEmpty() ? url('/' . $citiesCollection->first()->slug) : url('/'));
    $livePortalLabel = $activeAdminCity
      ? 'View ' . $activeAdminCity->name
      : (!$canAllCities && $citiesCollection->isNotEmpty() ? 'View ' . $citiesCollection->first()->name : 'View Main Site');
  @endphp

  <!-- Progress Bar for SPA content navigation -->
  <div id="admin-progress-bar"></div>
  <div class="admin-sidebar-backdrop" id="admin-sidebar-backdrop"></div>

  <!-- Sidebar -->
  <aside class="admin-sidebar">
    <a href="{{ route('admin.dashboard') }}" class="admin-brand">
      <img src="{{ asset('images/logo-cityicons-white.png') }}" alt="City Icons" class="admin-brand__img">
    </a>

    <nav class="admin-nav">
      <span class="nav-label">{{ $activeAdminCity ? strtoupper($activeAdminCity->name) . ' Workspace' : 'Main Site' }}</span>
      <a href="{{ route('admin.dashboard') }}" class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
        <i class="fa-solid fa-chart-line"></i>
        <span>Dashboard</span>
      </a>

      @if($activeAdminCity || !$canAllCities)
        {{-- ══ CITY EDITION MODE: City-Scoped Content & Desk ══ --}}
        @if($currentUser && $currentUser->hasAnyPermission(['people.view', 'categories.view', 'magazine.view', 'brands.view']))
          <span class="nav-label">{{ $activeAdminCity ? $activeAdminCity->name . ' Content' : 'City Content' }}</span>
          @if($currentUser->hasPermission('people.view'))
            <a href="{{ route('admin.people.index') }}" class="nav-item {{ request()->routeIs('admin.people.*') ? 'active' : '' }}">
              <i class="fa-solid fa-users"></i>
              <span>Icons Directory</span>
            </a>
          @endif
          @if($currentUser->hasPermission('categories.view'))
            <a href="{{ route('admin.categories.index') }}" class="nav-item {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
              <i class="fa-solid fa-tags"></i>
              <span>Categories</span>
            </a>
          @endif
          @if($currentUser->hasPermission('magazine.view'))
            <a href="{{ route('admin.magazine-editions.index') }}" class="nav-item {{ request()->routeIs('admin.magazine-editions.*') ? 'active' : '' }}">
              <i class="fa-solid fa-book-open"></i>
              <span>Magazine Editions</span>
            </a>
          @endif
          @if($currentUser->hasPermission('brands.view'))
            <a href="{{ route('admin.ad-banners.index') }}" class="nav-item {{ request()->routeIs('admin.ad-banners.*') ? 'active' : '' }}">
              <i class="fa-solid fa-rectangle-ad"></i>
              <span>Advertisements</span>
            </a>
            <a href="{{ route('admin.brands.index') }}" class="nav-item {{ request()->routeIs('admin.brands.*') ? 'active' : '' }}">
              <i class="fa-solid fa-award"></i>
              <span>Featured Brands</span>
            </a>
            <a href="{{ route('admin.media-kits.index') }}" class="nav-item {{ request()->routeIs('admin.media-kits.*') ? 'active' : '' }}">
              <i class="fa-solid fa-file-pdf"></i>
              <span>Media Kits</span>
            </a>
          @endif
        @endif

        @if($currentUser && $currentUser->hasAnyPermission(['nominations.view', 'brands.view', 'settings.manage', 'subscribers.view', 'cities.manage', 'pages.manage']))
          <span class="nav-label">{{ $activeAdminCity ? $activeAdminCity->name . ' Desk' : 'City Desk' }}</span>
          @if($currentUser->hasPermission('nominations.view'))
            <a href="{{ route('admin.nominations.index') }}" class="nav-item {{ request()->routeIs('admin.nominations.*') ? 'active' : '' }}">
              <i class="fa-solid fa-inbox"></i>
              <span>Nominations</span>
              @if(($pendingNominationsCount ?? 0) > 0)
                <span class="nav-badge danger">{{ $pendingNominationsCount }}</span>
              @endif
            </a>
          @endif
          @if($currentUser->hasAnyPermission(['nominations.view', 'brands.view', 'settings.manage']))
            <a href="{{ route('admin.inquiries.index') }}" class="nav-item {{ request()->routeIs('admin.inquiries.*') ? 'active' : '' }}">
              <i class="fa-solid fa-envelope"></i>
              <span>Contact &amp; Inquiries</span>
              @if(($newInquiriesCount ?? 0) > 0)
                <span class="nav-badge danger">{{ $newInquiriesCount }}</span>
              @endif
            </a>
          @endif
          @if($currentUser->hasPermission('subscribers.view'))
            <a href="{{ route('admin.subscribers.index') }}" class="nav-item {{ request()->routeIs('admin.subscribers.*') ? 'active' : '' }}">
              <i class="fa-solid fa-envelope-open-text"></i>
              <span>Subscribers</span>
            </a>
          @endif
          @if($currentUser->hasPermission('pages.manage'))
            <a href="{{ route('admin.pages.index') }}" class="nav-item {{ request()->routeIs('admin.pages.*') ? 'active' : '' }}">
              <i class="fa-solid fa-file-lines"></i>
              <span>Custom Pages</span>
            </a>
          @endif
          @if($canAllCities && $activeAdminCity && $currentUser->hasPermission('cities.manage'))
            <a href="{{ route('admin.cities.edit', $activeAdminCity->id) }}" class="nav-item {{ request()->routeIs('admin.cities.edit') ? 'active' : '' }}">
              <i class="fa-solid fa-sliders"></i>
              <span>City Edition Settings</span>
            </a>
          @endif
        @endif

        @if($canAllCities)
          <span class="nav-label">Switch Scope</span>
          <a href="{{ route('admin.switch-city', 'all') }}" class="nav-item">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Back to Main Site</span>
          </a>
        @endif
      @else
        {{-- ══ MAIN SITE MODE (National) ══ --}}
        <span class="nav-label">Main Portal</span>
        @if($currentUser && $currentUser->hasPermission('navigation.manage'))
          <a href="{{ route('admin.navigation.index') }}" class="nav-item {{ request()->routeIs('admin.navigation.*') ? 'active' : '' }}">
            <i class="fa-solid fa-bars-staggered"></i>
            <span>Landing Main Menu</span>
          </a>
        @endif
        @if($currentUser && $currentUser->hasPermission('categories.view'))
          <a href="{{ route('admin.categories.index') }}" class="nav-item {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
            <i class="fa-solid fa-folder-tree"></i>
            <span>Categories</span>
          </a>
        @endif
        @if($currentUser && $currentUser->hasPermission('brands.view'))
          <a href="{{ route('admin.ad-banners.index') }}" class="nav-item {{ request()->routeIs('admin.ad-banners.*') ? 'active' : '' }}">
            <i class="fa-solid fa-rectangle-ad"></i>
            <span>Advertisements</span>
          </a>
          <a href="{{ route('admin.brands.index') }}" class="nav-item {{ request()->routeIs('admin.brands.*') ? 'active' : '' }}">
            <i class="fa-solid fa-award"></i>
            <span>Featured Brands</span>
          </a>
          <a href="{{ route('admin.media-kits.index') }}" class="nav-item {{ request()->routeIs('admin.media-kits.*') ? 'active' : '' }}">
            <i class="fa-solid fa-file-pdf"></i>
            <span>Media Kits</span>
          </a>
        @endif
        @if($currentUser && $currentUser->hasPermission('nominations.view'))
          <a href="{{ route('admin.nominations.index') }}" class="nav-item {{ request()->routeIs('admin.nominations.*') ? 'active' : '' }}">
            <i class="fa-solid fa-inbox"></i>
            <span>Nominations</span>
            @if(($pendingNominationsCount ?? 0) > 0)
              <span class="nav-badge danger">{{ $pendingNominationsCount }}</span>
            @endif
          </a>
          <a href="{{ route('admin.nomination-fields.index') }}" class="nav-item {{ request()->routeIs('admin.nomination-fields.*') ? 'active' : '' }}">
            <i class="fa-solid fa-list-check"></i>
            <span>Nomination Form Fields</span>
          </a>
        @endif
        @if($currentUser && $currentUser->hasAnyPermission(['nominations.view', 'brands.view', 'settings.manage']))
          <a href="{{ route('admin.inquiries.index') }}" class="nav-item {{ request()->routeIs('admin.inquiries.*') ? 'active' : '' }}">
            <i class="fa-solid fa-envelope"></i>
            <span>Contact &amp; Inquiries</span>
            @if(($newInquiriesCount ?? 0) > 0)
              <span class="nav-badge danger">{{ $newInquiriesCount }}</span>
            @endif
          </a>
        @endif
        @if($currentUser && $currentUser->hasPermission('settings.manage'))
          <a href="{{ route('admin.homepage.index') }}" class="nav-item {{ request()->routeIs('admin.homepage.*') ? 'active' : '' }}">
            <i class="fa-solid fa-table-columns"></i>
            <span>Homepage Builder</span>
          </a>
        @endif
        @if($currentUser && $currentUser->hasPermission('pages.manage'))
          <a href="{{ route('admin.pages.index') }}" class="nav-item {{ request()->routeIs('admin.pages.*') ? 'active' : '' }}">
            <i class="fa-solid fa-file-lines"></i>
            <span>Custom Pages</span>
          </a>
        @endif
        @if($currentUser && $currentUser->hasPermission('settings.manage'))
          <a href="{{ route('admin.settings.index') }}" class="nav-item {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
            <i class="fa-solid fa-sliders"></i>
            <span>About &amp; Site Settings</span>
          </a>
          <a href="{{ route('admin.policies.index') }}" class="nav-item {{ request()->routeIs('admin.policies.*') ? 'active' : '' }}">
            <i class="fa-solid fa-scale-balanced"></i>
            <span>Policy Control</span>
          </a>
        @endif

        @if($currentUser && $currentUser->hasPermission('cities.manage'))
          <span class="nav-label">City Editions</span>
          <a href="{{ route('admin.cities.index') }}" class="nav-item {{ request()->routeIs('admin.cities.*') ? 'active' : '' }}">
            <i class="fa-solid fa-city"></i>
            <span>City Editions &amp; Icons</span>
            <span class="nav-badge">{{ $citiesCollection->count() }}</span>
          </a>
        @endif

        @if($currentUser && $currentUser->hasAnyPermission(['subscribers.view', 'roles.manage', 'users.manage']))
          <span class="nav-label">Audience &amp; Access</span>
          @if($currentUser->hasPermission('subscribers.view'))
            <a href="{{ route('admin.subscribers.index') }}" class="nav-item {{ request()->routeIs('admin.subscribers.*') ? 'active' : '' }}">
              <i class="fa-solid fa-envelope-open-text"></i>
              <span>Subscribers</span>
            </a>
          @endif
          @if($currentUser->hasPermission('roles.manage'))
            <a href="{{ route('admin.roles.index') }}" class="nav-item {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}">
              <i class="fa-solid fa-key"></i>
              <span>Roles &amp; Permissions</span>
            </a>
          @endif
          @if($currentUser->hasPermission('users.manage'))
            <a href="{{ route('admin.users.index') }}" class="nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
              <i class="fa-solid fa-user-shield"></i>
              <span>Team &amp; Users</span>
            </a>
          @endif
          @if($currentUser->hasPermission('roles.manage') || $currentUser->hasPermission('users.manage'))
            <a href="{{ route('admin.audit-logs.index') }}" class="nav-item {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}">
              <i class="fa-solid fa-clock-rotate-left"></i>
              <span>Audit Log</span>
            </a>
          @endif
        @endif
      @endif

      <span class="nav-label">Public Site</span>
      <a href="{{ $livePortalUrl }}" target="_blank" rel="noopener noreferrer" class="nav-item">
        <i class="fa-solid fa-arrow-up-right-from-square"></i>
        <span>{{ $livePortalLabel }}</span>
      </a>
    </nav>
  </aside>

  <!-- Main Content -->
  <div class="admin-main">
    <header class="admin-header">
      <div class="admin-header-left">
        <button type="button" class="admin-mobile-toggle" id="admin-mobile-toggle" aria-label="Toggle admin sidebar">
          <i class="fa-solid fa-bars"></i>
        </button>
        <div class="header-title">
          @yield('header_title', 'Editorial Dashboard')
        </div>
      </div>

      <div class="header-actions">
        <!-- Smart City Workspace Switcher / Scoped Indicator -->
        @if(!$canAllCities && $citiesCollection->count() <= 1)
          @php $lockedCity = $activeAdminCity ?? $citiesCollection->first(); @endphp
          @if($lockedCity)
            <div class="city-scope-lock-pill" title="Scoped exclusively to {{ $lockedCity->name }}">
              <i class="fa-solid fa-lock"></i>
              <span>{{ $lockedCity->name }}</span>
            </div>
          @endif
        @else
          <div class="admin-city-switcher-wrap">
            <i class="fa-solid fa-location-dot" style="color:var(--primary); font-size:12px;"></i>
            <select id="admin-city-switcher" aria-label="Workspace City Switcher" onchange="if(window.switchAdminCity) { window.switchAdminCity(this.value); } else { window.location.href=this.value; }" style="padding:6px 12px; border-radius:20px; font-weight:600; font-size:12px; border:1px solid {{ $activeAdminCity ? 'var(--primary)' : 'var(--border-color)' }}; background:{{ $activeAdminCity ? 'var(--primary-light)' : '#ffffff' }}; color:{{ $activeAdminCity ? 'var(--primary-dark)' : 'var(--text-dark)' }}; cursor:pointer; transition:all 0.2s;">
              @if($canAllCities)
                <option value="{{ route('admin.switch-city', 'all') }}" {{ !$activeAdminCity ? 'selected' : '' }}>
                  Main Site (All-India)
                </option>
              @endif
              <optgroup label="{{ $canAllCities ? 'Switch to City Edition' : 'Assigned Cities' }}">
                @foreach($citiesCollection as $cOption)
                  <option value="{{ route('admin.switch-city', $cOption->id) }}" {{ $activeAdminCity && $activeAdminCity->id === $cOption->id ? 'selected' : '' }}>
                    {{ $cOption->name }}
                  </option>
                @endforeach
              </optgroup>
            </select>
            @if($canAllCities && $activeAdminCity)
              <a href="{{ route('admin.switch-city', 'all') }}" title="Back to Main Site" style="font-size:11px; color:#dc2626; text-decoration:none; display:inline-flex; align-items:center; gap:4px; font-weight:700; padding:5px 9px; background:#fee2e2; border-radius:12px; white-space:nowrap;">
                <i class="fa-solid fa-arrow-left"></i> Main Site
              </a>
            @endif
          </div>
        @endif

        @if($activeAdminCity && $currentUser && $currentUser->hasPermission('articles.create') && !request()->routeIs('admin.articles.create'))
          <a href="{{ route('admin.articles.create') }}" class="btn btn-primary btn-sm" style="white-space:nowrap;">
            <i class="fa-solid fa-plus"></i> New Article
          </a>
        @endif

        <div class="user-pill">
          <div class="user-avatar">{{ strtoupper(substr($currentUser->name ?? 'A', 0, 1)) }}</div>
          <span class="user-name">{{ $currentUser->name ?? 'Admin' }}</span>
          <span class="role-badge">{{ $roleDisplay }}</span>
        </div>

        <form action="{{ route('admin.logout') }}" method="POST" data-no-pjax style="display:inline;">
          @csrf
          <button type="submit" class="btn btn-secondary btn-sm" title="Log out" style="white-space:nowrap;">
            <i class="fa-solid fa-arrow-right-from-bracket"></i>
            <span>Logout</span>
          </button>
        </form>
      </div>
    </header>

    <main class="admin-content">
      @if(session('success'))
        <div class="alert alert-success">
          <i class="fa-solid fa-circle-check"></i>
          <span>{{ session('success') }}</span>
        </div>
      @endif

      @if(session('error'))
        <div class="alert alert-error">
          <i class="fa-solid fa-triangle-exclamation"></i>
          <span>{{ session('error') }}</span>
        </div>
      @endif

      @if($errors->any())
        <div class="alert alert-error">
          <i class="fa-solid fa-triangle-exclamation"></i>
          <div>
            @foreach($errors->all() as $err)
              <div>• {{ $err }}</div>
            @endforeach
          </div>
        </div>
      @endif

      @if($activeAdminCity && $canAllCities)
        <div class="alert alert-info" style="justify-content:space-between; margin-bottom:20px;">
          <div style="display:flex; align-items:center; gap:10px;">
            <i class="fa-solid fa-location-dot" style="color:#2563eb;"></i>
            <span>
              Viewing <strong>{{ $activeAdminCity->name }}</strong> workspace &mdash; lists and new items default to {{ $activeAdminCity->name }}.
            </span>
          </div>
          <a href="{{ route('admin.switch-city', 'all') }}" style="color:#1e40af; font-weight:700; text-decoration:underline; font-size:12px; white-space:nowrap;">
            Back to All Cities &rarr;
          </a>
        </div>
      @endif

      @yield('content')
      @stack('scripts')
    </main>
  </div>

  <!-- Custom Editorial Alert & Confirm Box -->
  <div class="ci-alert-backdrop" id="ci-alert-modal" role="dialog" aria-modal="true" aria-labelledby="ci-alert-title" aria-hidden="true">
    <div class="ci-alert-box">
      <div class="ci-alert-icon is-danger" id="ci-alert-icon">
        <i class="fa-solid fa-triangle-exclamation"></i>
      </div>
      <h3 class="ci-alert-title" id="ci-alert-title">Confirm Action</h3>
      <p class="ci-alert-message" id="ci-alert-message">Are you sure you want to continue?</p>
      <div class="ci-alert-actions">
        <button type="button" class="btn btn-secondary" id="ci-alert-cancel">Cancel</button>
        <button type="button" class="btn btn-primary" id="ci-alert-confirm">Confirm</button>
      </div>
    </div>
  </div>

  <!-- Custom Floating Toast Notifications -->
  <div class="ci-toast-stack" id="ci-toast-stack" aria-live="polite"></div>

  <!-- Quill WYSIWYG -->
  <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
</body>
</html>
