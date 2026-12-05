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
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Bodoni+Moda:ital,opsz,wght@0,6..96,400;0,6..96,700;1,6..96,400&display=swap" rel="stylesheet">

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
      : (!$canAllCities && $citiesCollection->isNotEmpty() ? 'View ' . $citiesCollection->first()->name : 'View Live Portal');
  @endphp

  <!-- Progress Bar for SPA content navigation -->
  <div id="admin-progress-bar"></div>
  <div class="admin-sidebar-backdrop" id="admin-sidebar-backdrop"></div>

  <!-- Sidebar -->
  <aside class="admin-sidebar">
    <a href="{{ route('admin.dashboard') }}" class="admin-brand">
      <img src="{{ asset('images/logo-cityicons-white.png') }}" alt="City Icons" class="admin-brand__img">
      <div class="admin-brand__text">
        <span class="admin-brand__title">CITYICONS</span>
        <span class="admin-brand__sub">{{ $canAllCities ? 'Super Control' : 'City Workspace' }}</span>
      </div>
    </a>

    <nav class="admin-nav">
      <span class="nav-label">Workspace</span>
      <a href="{{ route('admin.dashboard') }}" class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
        <i class="fa-solid fa-chart-line"></i>
        <span>Dashboard</span>
      </a>

      @if($canAllCities && $currentUser && $currentUser->hasAnyPermission(['settings.manage', 'navigation.manage', 'pages.manage']))
        <span class="nav-label">Landing Portal (National)</span>
        @if($currentUser->hasPermission('settings.manage'))
          <a href="{{ route('admin.homepage.index') }}" class="nav-item {{ request()->routeIs('admin.homepage.*') ? 'active' : '' }}">
            <i class="fa-solid fa-table-cells-large"></i>
            <span>Homepage Builder</span>
          </a>
          <a href="{{ route('admin.settings.index') }}" class="nav-item {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
            <i class="fa-solid fa-sliders"></i>
            <span>Header, Footer &amp; Site</span>
          </a>
        @endif
        @if($currentUser->hasPermission('navigation.manage'))
          <a href="{{ route('admin.navigation.index') }}" class="nav-item {{ request()->routeIs('admin.navigation.*') ? 'active' : '' }}">
            <i class="fa-solid fa-bars-staggered"></i>
            <span>Navigation &amp; Cities Box</span>
          </a>
        @endif
        @if($currentUser->hasPermission('pages.manage'))
          <a href="{{ route('admin.pages.index') }}" class="nav-item {{ request()->routeIs('admin.pages.*') ? 'active' : '' }}">
            <i class="fa-solid fa-file-lines"></i>
            <span>Custom Menu Pages</span>
          </a>
        @endif
      @endif

      @if($currentUser && ($currentUser->hasPermission('city_sections.manage') || ($canAllCities && $currentUser->hasPermission('cities.manage')) || (!$canAllCities && $currentUser->hasPermission('pages.manage'))))
        <span class="nav-label">City Edition Controls</span>
        @if($canAllCities && $currentUser->hasPermission('cities.manage'))
          <a href="{{ route('admin.cities.index') }}" class="nav-item {{ request()->routeIs('admin.cities.*') ? 'active' : '' }}">
            <i class="fa-solid fa-city"></i>
            <span>City Editions Network</span>
            <span class="nav-badge">{{ $citiesCollection->count() }}</span>
          </a>
        @endif
        @if($currentUser->hasPermission('city_sections.manage'))
          <a href="{{ route('admin.city-sections.index') }}" class="nav-item {{ request()->routeIs('admin.city-sections.*') ? 'active' : '' }}">
            <i class="fa-solid fa-layer-group"></i>
            <span>City Sections &amp; Nav</span>
          </a>
        @endif
        @if(!$canAllCities && $currentUser->hasPermission('pages.manage'))
          <a href="{{ route('admin.pages.index') }}" class="nav-item {{ request()->routeIs('admin.pages.*') ? 'active' : '' }}">
            <i class="fa-solid fa-file-lines"></i>
            <span>City Custom Pages</span>
          </a>
        @endif
      @endif

      @if($currentUser && $currentUser->hasAnyPermission(['articles.view', 'people.view', 'nominations.view']))
        <span class="nav-label">Editorial Content</span>
        @if($currentUser->hasPermission('articles.view'))
          <a href="{{ route('admin.articles.index') }}" class="nav-item {{ request()->routeIs('admin.articles.*') ? 'active' : '' }}">
            <i class="fa-solid fa-newspaper"></i>
            <span>Articles &amp; Stories</span>
          </a>
        @endif
        @if($currentUser->hasPermission('people.view'))
          <a href="{{ route('admin.people.index') }}" class="nav-item {{ request()->routeIs('admin.people.*') ? 'active' : '' }}">
            <i class="fa-solid fa-users"></i>
            <span>People Directory</span>
          </a>
        @endif
        @if($currentUser->hasPermission('nominations.view'))
          <a href="{{ route('admin.nominations.index') }}" class="nav-item {{ request()->routeIs('admin.nominations.*') ? 'active' : '' }}">
            <i class="fa-solid fa-inbox"></i>
            <span>Nominations</span>
            @if(($pendingNominationsCount ?? 0) > 0)
              <span class="nav-badge danger">{{ $pendingNominationsCount }}</span>
            @endif
          </a>
        @endif
      @endif

      @if($currentUser && $currentUser->hasAnyPermission(['categories.view', 'tags.view', 'brands.view', 'magazine.view', 'subscribers.view']))
        <span class="nav-label">Taxonomy &amp; Growth</span>
        @if($currentUser->hasPermission('categories.view'))
          <a href="{{ route('admin.categories.index') }}" class="nav-item {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
            <i class="fa-solid fa-folder-tree"></i>
            <span>Categories</span>
          </a>
        @endif
        @if($currentUser->hasPermission('tags.view'))
          <a href="{{ route('admin.tags.index') }}" class="nav-item {{ request()->routeIs('admin.tags.*') ? 'active' : '' }}">
            <i class="fa-solid fa-tags"></i>
            <span>Tags</span>
          </a>
        @endif
        @if($currentUser->hasPermission('brands.view'))
          <a href="{{ route('admin.brands.index') }}" class="nav-item {{ request()->routeIs('admin.brands.*') ? 'active' : '' }}">
            <i class="fa-solid fa-handshake"></i>
            <span>Featured Partners</span>
          </a>
        @endif
        @if($currentUser->hasPermission('magazine.view'))
          <a href="{{ route('admin.magazine-editions.index') }}" class="nav-item {{ request()->routeIs('admin.magazine-editions.*') ? 'active' : '' }}">
            <i class="fa-solid fa-book-open"></i>
            <span>Magazine Editions</span>
          </a>
        @endif
        @if($currentUser->hasPermission('subscribers.view'))
          <a href="{{ route('admin.subscribers.index') }}" class="nav-item {{ request()->routeIs('admin.subscribers.*') ? 'active' : '' }}">
            <i class="fa-solid fa-envelope-open-text"></i>
            <span>Subscribers</span>
          </a>
        @endif
      @endif

      @if($canAllCities && $currentUser && $currentUser->hasAnyPermission(['roles.manage', 'users.manage']))
        <span class="nav-label">Access Control</span>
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
      @endif

      <span class="nav-label">Public Portal</span>
      <a href="{{ $livePortalUrl }}" target="_blank" class="nav-item">
        <i class="fa-solid fa-arrow-up-right-from-square"></i>
        <span>{{ $livePortalLabel }}</span>
      </a>
    </nav>

    <div class="admin-sidebar-footer">
      <div class="sidebar-user-card">
        <div class="sidebar-user-card__avatar">{{ strtoupper(substr($currentUser->name ?? 'A', 0, 1)) }}</div>
        <div class="sidebar-user-card__meta">
          <div class="sidebar-user-card__name">{{ $currentUser->name ?? 'Admin' }}</div>
          <div class="sidebar-user-card__role">
            {{ $roleDisplay }} · {{ $canAllCities ? 'All Cities' : ($citiesCollection->pluck('name')->join(', ') ?: 'Scoped') }}
          </div>
        </div>
      </div>
    </div>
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
            <div class="city-scope-lock-pill" title="Your role is scoped exclusively to {{ $lockedCity->name }}">
              <i class="fa-solid fa-lock"></i>
              <span>{{ $lockedCity->name }} Only</span>
            </div>
          @endif
        @else
          <div style="display:flex; align-items:center; gap:8px;">
            <label for="admin-city-switcher" style="font-size:11px; font-weight:700; text-transform:uppercase; color:var(--text-muted); letter-spacing:0.5px; display:flex; align-items:center; gap:4px;">
              <i class="fa-solid fa-location-dot" style="color:var(--primary);"></i> City:
            </label>
            <select id="admin-city-switcher" onchange="if(window.switchAdminCity) { window.switchAdminCity(this.value); } else { window.location.href=this.value; }" style="padding:6px 12px; border-radius:20px; font-weight:600; font-size:12px; border:1px solid {{ $activeAdminCity ? 'var(--primary)' : 'var(--border-color)' }}; background:{{ $activeAdminCity ? 'var(--primary-light)' : '#ffffff' }}; color:{{ $activeAdminCity ? 'var(--primary-dark)' : 'var(--text-dark)' }}; cursor:pointer; outline:none; transition:all 0.2s;">
              @if($canAllCities)
                <option value="{{ route('admin.switch-city', 'all') }}" {{ !$activeAdminCity ? 'selected' : '' }}>
                  All Cities (National)
                </option>
              @endif
              <optgroup label="{{ $canAllCities ? 'City Editions' : 'Assigned Cities' }}">
                @foreach($citiesCollection as $cOption)
                  <option value="{{ route('admin.switch-city', $cOption->id) }}" {{ $activeAdminCity && $activeAdminCity->id === $cOption->id ? 'selected' : '' }}>
                    {{ $cOption->name }} ({{ $cOption->state }})
                  </option>
                @endforeach
              </optgroup>
            </select>
            @if($canAllCities && $activeAdminCity)
              <a href="{{ route('admin.switch-city', 'all') }}" title="Clear city filter & view all cities" style="font-size:11px; color:#ef4444; text-decoration:none; display:flex; align-items:center; gap:2px; font-weight:600; padding:4px 8px; background:#fee2e2; border-radius:12px;">
                <i class="fa-solid fa-xmark"></i> Reset
              </a>
            @endif
          </div>
        @endif

        @if($currentUser && $currentUser->hasPermission('articles.create'))
          <a href="{{ route('admin.articles.create') }}" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus"></i> New Story
          </a>
        @endif

        <div class="user-pill">
          <div class="user-avatar">{{ strtoupper(substr($currentUser->name ?? 'A', 0, 1)) }}</div>
          <span class="user-name">{{ $currentUser->name ?? 'Admin' }}</span>
          <span class="role-badge">{{ $roleDisplay }}</span>
        </div>

        <form action="{{ route('admin.logout') }}" method="POST" data-no-pjax style="display:inline;">
          @csrf
          <button type="submit" class="btn btn-secondary btn-sm" title="Log out">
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

      @if($activeAdminCity)
        <div class="alert alert-info" style="justify-content:space-between; margin-bottom:22px;">
          <div style="display:flex; align-items:center; gap:10px;">
            <i class="fa-solid fa-location-dot" style="color:#2563eb;"></i>
            <span>
              Active Workspace: <strong>{{ $activeAdminCity->name }} Icons</strong>
              @if(!$canAllCities)
                (Locked City Scope — Only {{ $activeAdminCity->name }} data is visible or editable by your role)
              @else
                — All stories, profiles, categories, and submissions shown are isolated to {{ $activeAdminCity->name }}.
              @endif
            </span>
          </div>
          @if($canAllCities)
            <a href="{{ route('admin.switch-city', 'all') }}" style="color:#1e40af; font-weight:700; text-decoration:underline; font-size:12px; white-space:nowrap;">
              Exit City Filter &rarr;
            </a>
          @endif
        </div>
      @endif

      @yield('content')
    </main>
  </div>

  <!-- Quill WYSIWYG -->
  <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
  @stack('scripts')
</body>
</html>
