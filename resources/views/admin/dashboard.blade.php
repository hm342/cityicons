@extends('layouts.admin')

@section('header_title', 'Editorial Platform Overview')

@section('content')
  @php
    $user = Auth::user();
    $canAllCities = $userHasAllCities ?? ($user ? $user->hasAllCitiesAccess() : true);
    $scopeText = $activeAdminCity
      ? $activeAdminCity->name . ' Icons Edition'
      : ($canAllCities ? 'All Cities · National Network' : ($accessibleCities->pluck('name')->join(', ') ?: 'Scoped City'));
  @endphp

  <!-- Workspace Hero Banner -->
  <div class="admin-hero-banner">
    <div>
      <div class="admin-hero-banner__kicker">
        <i class="fa-solid fa-shield-halved" style="margin-right:4px;"></i>
        {{ $user?->roleDisplayName() ?? 'Editorial' }} · {{ $scopeText }}
      </div>
      <h1 class="admin-hero-banner__title">
        Welcome back, {{ $user->name ?? 'Editor' }}
      </h1>
      <p class="admin-hero-banner__desc">
        @if($activeAdminCity)
          Managing isolated stories, profiles, categories, and sections for <strong>{{ $activeAdminCity->name }}</strong>.
        @elseif($user && $user->isSuperAdmin())
          All-India portal controls, city editions, custom pages, editorial desks, and team access.
        @else
          Managing editorial content across {{ $accessibleCities->count() }} assigned city {{ $accessibleCities->count() === 1 ? 'edition' : 'editions' }}.
        @endif
      </p>
    </div>

    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      @if($user && $user->hasPermission('articles.create'))
        <a href="{{ route('admin.articles.create') }}" class="btn btn-primary btn-sm">
          <i class="fa-solid fa-plus"></i> New Article
        </a>
      @endif
      @if($user && $user->hasPermission('people.create'))
        <a href="{{ route('admin.people.create') }}" class="btn btn-secondary btn-sm">
          <i class="fa-solid fa-user-plus"></i> Add Profile
        </a>
      @endif
      @if($user && $user->hasPermission('city_sections.manage'))
        <a href="{{ route('admin.city-sections.index') }}" class="btn btn-secondary btn-sm">
          <i class="fa-solid fa-layer-group"></i> City Sections
        </a>
      @endif
      @if($canAllCities && $user && $user->hasPermission('pages.manage'))
        <a href="{{ route('admin.pages.create') }}" class="btn btn-secondary btn-sm">
          <i class="fa-solid fa-file-circle-plus"></i> Add Menu Page
        </a>
      @endif
      @if($canAllCities && $user && $user->hasPermission('cities.manage'))
        <a href="{{ route('admin.cities.create') }}" class="btn btn-secondary btn-sm">
          <i class="fa-solid fa-city"></i> Add City Edition
        </a>
      @endif
      @if($canAllCities && $user && $user->hasPermission('roles.manage'))
        <a href="{{ route('admin.roles.create') }}" class="btn btn-secondary btn-sm">
          <i class="fa-solid fa-key"></i> Define Role
        </a>
      @endif
    </div>
  </div>

  <!-- Permission-Aware KPI Cards Grid -->
  <div class="admin-kpi-grid">
    @if($user && $user->hasPermission('articles.view'))
      <a href="{{ route('admin.articles.index') }}" class="admin-kpi-card">
        <div class="admin-kpi-icon" style="background:#eff6ff; color:#2563eb;">
          <i class="fa-solid fa-newspaper"></i>
        </div>
        <div>
          <div class="admin-kpi-val">{{ $stats['articles_count'] }}</div>
          <div class="admin-kpi-label">Articles &amp; Stories</div>
          <div class="admin-kpi-sub" style="color:#16a34a;">{{ $stats['published_articles'] }} Published</div>
        </div>
      </a>
    @endif

    @if($user && $user->hasPermission('people.view'))
      <a href="{{ route('admin.people.index') }}" class="admin-kpi-card">
        <div class="admin-kpi-icon" style="background:#fef2f2; color:var(--primary);">
          <i class="fa-solid fa-users"></i>
        </div>
        <div>
          <div class="admin-kpi-val">{{ $stats['people_count'] }}</div>
          <div class="admin-kpi-label">Documented People</div>
          <div class="admin-kpi-sub" style="color:var(--text-muted);">{{ $stats['icons_count'] }} Icons · {{ $stats['rising_count'] }} Rising</div>
        </div>
      </a>
    @endif

    @if($user && $user->hasPermission('nominations.view'))
      <a href="{{ route('admin.nominations.index') }}" class="admin-kpi-card">
        <div class="admin-kpi-icon" style="background:#fef9c3; color:#ca8a04;">
          <i class="fa-solid fa-inbox"></i>
        </div>
        <div>
          <div class="admin-kpi-val">{{ $stats['nominations_count'] }}</div>
          <div class="admin-kpi-label">Nominations</div>
          <div class="admin-kpi-sub" style="color:{{ $stats['pending_nominations'] > 0 ? 'var(--primary)' : '#16a34a' }};">
            {{ $stats['pending_nominations'] }} Pending Review
          </div>
        </div>
      </a>
    @endif

    @if($user && $user->hasPermission('subscribers.view'))
      <a href="{{ route('admin.subscribers.index') }}" class="admin-kpi-card">
        <div class="admin-kpi-icon" style="background:#f0fdf4; color:#16a34a;">
          <i class="fa-solid fa-envelope-open-text"></i>
        </div>
        <div>
          <div class="admin-kpi-val">{{ $stats['subscribers_count'] }}</div>
          <div class="admin-kpi-label">Subscribers</div>
          <div class="admin-kpi-sub" style="color:var(--text-muted);">{{ $activeAdminCity ? $activeAdminCity->name . ' list' : 'Active newsletter list' }}</div>
        </div>
      </a>
    @endif

    @if($user && $user->hasPermission('pages.manage'))
      <a href="{{ route('admin.pages.index') }}" class="admin-kpi-card">
        <div class="admin-kpi-icon" style="background:#fff7ed; color:#ea580c;">
          <i class="fa-solid fa-file-lines"></i>
        </div>
        <div>
          <div class="admin-kpi-val">{{ $stats['pages_count'] }}</div>
          <div class="admin-kpi-label">Custom Menu Pages</div>
          <div class="admin-kpi-sub" style="color:var(--text-muted);">Dynamic data &amp; copy</div>
        </div>
      </a>
    @endif

    @if($canAllCities && $user && $user->hasPermission('cities.manage'))
      <a href="{{ route('admin.cities.index') }}" class="admin-kpi-card">
        <div class="admin-kpi-icon" style="background:#f3e8ff; color:#7c3aed;">
          <i class="fa-solid fa-city"></i>
        </div>
        <div>
          <div class="admin-kpi-val">{{ $stats['cities_count'] }}</div>
          <div class="admin-kpi-label">City Editions</div>
          <div class="admin-kpi-sub" style="color:var(--text-muted);">Isolated city portals</div>
        </div>
      </a>
    @endif
  </div>

  <!-- Super Admin City-by-City Health Matrix -->
  @if($cityHealthList->isNotEmpty())
    <div class="card">
      <div class="card-header">
        <div>
          <h2 class="card-title"><i class="fa-solid fa-city" style="color:var(--primary); margin-right:8px;"></i> City Editions Health &amp; Isolation Overview</h2>
          <div class="form-text">Each city edition runs on isolated content. Switch workspace into a city to edit its data, or configure its sections directly.</div>
        </div>
        @if($user->hasPermission('cities.manage'))
          <a href="{{ route('admin.cities.create') }}" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus"></i> Add City Edition
          </a>
        @endif
      </div>

      <div class="table-responsive">
        <table class="admin-table">
          <thead>
            <tr>
              <th>City Edition</th>
              <th>Content Status</th>
              <th>Landing Showcase</th>
              <th>Section Nav</th>
              <th style="text-align:right;">Quick Control</th>
            </tr>
          </thead>
          <tbody>
            @foreach($cityHealthList as $cHealth)
              @php $vol = $cHealth->articles_count + $cHealth->people_count + $cHealth->magazine_editions_count + $cHealth->brands_count; @endphp
              <tr>
                <td>
                  <strong>{{ $cHealth->name }}</strong>
                  <span style="font-size:11px; color:var(--text-muted);">(/{{ $cHealth->slug }})</span>
                </td>
                <td>
                  @if($vol === 0)
                    <span class="badge badge-info">No content yet</span>
                  @else
                    <span style="font-size:12px; font-weight:600;">
                      {{ $cHealth->articles_count }} Stories · {{ $cHealth->people_count }} People
                    </span>
                  @endif
                </td>
                <td>
                  @if($cHealth->show_on_home)
                    <span class="badge badge-success">{{ ucfirst($cHealth->home_layout ?? 'grid') }}</span>
                  @else
                    <span class="badge" style="background:#f1f2f6; color:#666;">Hidden</span>
                  @endif
                </td>
                <td>
                  @if($user->hasPermission('city_sections.manage'))
                    <a href="{{ route('admin.city-sections.index', ['city_id' => $cHealth->id]) }}" class="btn btn-secondary btn-sm">
                      <i class="fa-solid fa-layer-group"></i> Sections
                    </a>
                  @else
                    <span style="font-size:12px; color:var(--text-muted);">&mdash;</span>
                  @endif
                </td>
                <td style="text-align:right; white-space:nowrap;">
                  @if(!$activeAdminCity || $activeAdminCity->id !== $cHealth->id)
                    <a href="{{ route('admin.switch-city', $cHealth->id) }}" class="btn btn-sm" style="background:#e0f2fe; color:#0369a1;">
                      <i class="fa-solid fa-arrow-right-arrow-left"></i> Switch
                    </a>
                  @else
                    <span class="badge badge-success" style="margin-right:4px;">Active</span>
                  @endif
                  <a href="{{ url('/' . $cHealth->slug) }}" target="_blank" class="btn btn-secondary btn-sm" title="View Live">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                  </a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif

  <!-- Main Workspace Split Grid -->
  <div class="admin-grid-2" style="grid-template-columns:1.55fr 1fr; align-items:start;">

    <!-- Left Column: Recent Articles -->
    @if($user && $user->hasPermission('articles.view'))
      <div class="card">
        <div class="card-header">
          <h2 class="card-title"><i class="fa-solid fa-newspaper" style="color:var(--primary); margin-right:8px;"></i> Recent Stories &amp; Articles</h2>
          <a href="{{ route('admin.articles.index') }}" class="btn btn-secondary btn-sm">View All ({{ $stats['articles_count'] }})</a>
        </div>

        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Story</th>
                <th>City</th>
                <th>Status</th>
                <th style="text-align:right;">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse($recentArticles as $art)
                <tr>
                  <td>
                    <div style="display:flex; align-items:center; gap:12px;">
                      @if($art->cover_image)
                        <img src="{{ $art->cover_image }}" alt="" style="width:42px; height:42px; object-fit:cover; border-radius:6px; flex-shrink:0;">
                      @else
                        <div style="width:42px; height:42px; background:#f1f2f6; border-radius:6px; display:flex; align-items:center; justify-content:center; color:#999; flex-shrink:0;">
                          <i class="fa-solid fa-image"></i>
                        </div>
                      @endif
                      <div>
                        @if($user->hasPermission('articles.edit'))
                          <a href="{{ route('admin.articles.edit', $art->id) }}" style="font-weight:700; color:var(--text-dark); text-decoration:none; display:block; line-height:1.3;">
                            {{ Str::limit($art->title, 46) }}
                          </a>
                        @else
                          <span style="font-weight:700; color:var(--text-dark); display:block; line-height:1.3;">
                            {{ Str::limit($art->title, 46) }}
                          </span>
                        @endif
                        <span style="font-size:11px; color:var(--text-muted);">
                          {{ $art->category->name ?? 'General' }} · {{ $art->created_at->diffForHumans() }}
                        </span>
                      </div>
                    </div>
                  </td>
                  <td>
                    <span class="badge" style="background:#f4f4f7; color:#333;">
                      {{ $art->city->name ?? 'National' }}
                    </span>
                  </td>
                  <td>
                    @if($art->status === 'published')
                      <span class="badge badge-success">Published</span>
                    @else
                      <span class="badge badge-warning">{{ ucfirst($art->status) }}</span>
                    @endif
                  </td>
                  <td style="text-align:right;">
                    @if($user->hasPermission('articles.edit'))
                      <a href="{{ route('admin.articles.edit', $art->id) }}" class="btn btn-secondary btn-sm" title="Edit">
                        <i class="fa-solid fa-pen-to-square"></i>
                      </a>
                    @else
                      <a href="{{ url('/article/' . $art->id) }}" target="_blank" class="btn btn-secondary btn-sm" title="View">
                        <i class="fa-solid fa-eye"></i>
                      </a>
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" style="text-align:center; padding:32px; color:var(--text-muted);">
                    No stories yet in this workspace.
                    @if($user->hasPermission('articles.create'))
                      <a href="{{ route('admin.articles.create') }}">Write first story</a>
                    @endif
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    @endif

    <!-- Right Column: Nominations + Role Clarity Box -->
    <div style="display:flex; flex-direction:column; gap:20px;">
      @if($user && $user->hasPermission('nominations.view'))
        <div class="card" style="margin-bottom:0;">
          <div class="card-header">
            <h2 class="card-title"><i class="fa-solid fa-inbox" style="color:var(--primary); margin-right:8px;"></i> Recent Nominations</h2>
            <a href="{{ route('admin.nominations.index') }}" class="btn btn-secondary btn-sm">All</a>
          </div>

          <div class="table-responsive">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Nominee</th>
                  <th>Status</th>
                  <th style="text-align:right;">Action</th>
                </tr>
              </thead>
              <tbody>
                @forelse($recentNominations as $nom)
                  <tr>
                    <td>
                      <div style="font-weight:700; color:var(--text-dark);">{{ $nom->nominee_name }}</div>
                      <div style="font-size:11px; color:var(--text-muted);">{{ $nom->nominee_profession }} · {{ $nom->nominee_city }}</div>
                    </td>
                    <td>
                      @if($nom->status === 'pending')
                        <span class="badge badge-danger">Pending</span>
                      @elseif($nom->status === 'approved')
                        <span class="badge badge-success">Approved</span>
                      @elseif($nom->status === 'converted')
                        <span class="badge badge-info">Profile</span>
                      @else
                        <span class="badge badge-warning">{{ $nom->status }}</span>
                      @endif
                    </td>
                    <td style="text-align:right;">
                      <a href="{{ route('admin.nominations.show', $nom->id) }}" class="btn btn-secondary btn-sm">
                        Review
                      </a>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="3" style="text-align:center; padding:28px; color:var(--text-muted);">
                      No nominations submitted for this workspace.
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      @endif

      <!-- Compact Account & City Scope Card -->
      <div class="card" style="margin-bottom:0;">
        <div class="card-header">
          <h2 class="card-title"><i class="fa-solid fa-user-check" style="color:var(--primary); margin-right:8px;"></i> Your Access Scope</h2>
          <span class="badge {{ $canAllCities ? 'badge-success' : 'badge-danger' }}">
            {{ $canAllCities ? 'All Cities' : 'City Locked' }}
          </span>
        </div>

        <p style="font-size:13px; color:var(--text-muted); margin:0 0 12px;">
          Signed in as <strong style="color:var(--text-dark);">{{ $user?->roleDisplayName() }}</strong>
          with access to <strong>{{ $canAllCities ? 'National & All City Editions' : ($accessibleCities->pluck('name')->join(', ') ?: 'Assigned Cities') }}</strong>.
        </p>

        @if(!empty($roleCapabilityGroups))
          <div style="display:flex; flex-wrap:wrap; gap:6px;">
            @foreach($roleCapabilityGroups as $capGroup)
              <span class="badge" style="background:#f4f5f8; color:var(--text-dark); font-size:11px; padding:5px 10px;">
                <i class="{{ $capGroup['icon'] }}" style="color:var(--primary); margin-right:4px;"></i>
                {{ $capGroup['label'] }} ({{ count($capGroup['items']) }})
              </span>
            @endforeach
          </div>
        @endif
      </div>
    </div>

  </div>

@endsection
