@extends('layouts.admin')

@section('header_title', $activeAdminCity ? ($activeAdminCity->name . ' Edition Workspace') : 'Main Site Dashboard')

@section('content')
  @php
    $user = Auth::user();
    $canAllCities = $userHasAllCities ?? ($user ? $user->hasAllCitiesAccess() : true);
    $isCityMode = (bool) $activeAdminCity || !$canAllCities;
    $cityTitle = $activeAdminCity ? $activeAdminCity->name : ($accessibleCities->pluck('name')->join(', ') ?: 'City Edition');
    $scopeText = $activeAdminCity
      ? $activeAdminCity->name . ' Edition'
      : ($canAllCities ? 'Main Site · All-India' : $cityTitle);
  @endphp

  <!-- Workspace Hero Banner -->
  <div class="admin-hero-banner">
    <div>
      <div class="admin-hero-banner__kicker">
        <i class="fa-solid fa-shield-halved" style="margin-right:4px;"></i>
        {{ $user?->roleDisplayName() ?? 'Editorial' }} · {{ $scopeText }}
      </div>
      <h1 class="admin-hero-banner__title">
        @if($isCityMode)
          {{ $cityTitle }} Workspace
        @else
          Main Site Administration
        @endif
      </h1>
      <p class="admin-hero-banner__desc">
        @if($isCityMode)
          Managing isolated articles, icons directory, magazine editions, advertisements, and nominations strictly for <strong>{{ $cityTitle }}</strong>.
        @else
          Manage main menu categories, advertisements, contact, nominations, and about/site settings — or open any City Edition below to add articles, icons &amp; magazines.
        @endif
      </p>
    </div>

    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      @if($isCityMode)
        @if($user && $user->hasPermission('articles.create'))
          <a href="{{ route('admin.articles.create') }}" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus"></i> New Article
          </a>
        @endif
        @if($user && $user->hasPermission('people.create'))
          <a href="{{ route('admin.people.create') }}" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-user-plus"></i> Add Icon
          </a>
        @endif
        @if($user && $user->hasPermission('magazine.manage'))
          <a href="{{ route('admin.magazine-editions.create') }}" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-book-medical"></i> Upload Magazine
          </a>
        @endif
        @if($canAllCities)
          <a href="{{ route('admin.switch-city', 'all') }}" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-arrow-left"></i> Back to Main Site
          </a>
        @endif
      @else
        @if($user && $user->hasPermission('navigation.manage'))
          <a href="{{ route('admin.navigation.index') }}" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-bars-staggered"></i> Landing Main Menu
          </a>
        @endif
        @if($user && $user->hasPermission('categories.view'))
          <a href="{{ route('admin.categories.index') }}" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-folder-plus"></i> Categories
          </a>
        @endif
        @if($user && $user->hasPermission('brands.manage'))
          <a href="{{ route('admin.ad-banners.create') }}" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-rectangle-ad"></i> Add Advertisement
          </a>
        @endif
        @if($user && $user->hasPermission('settings.manage'))
          <a href="{{ route('admin.settings.index', ['tab' => 'pages-copy']) }}" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-file-pen"></i> About &amp; Contact Copy
          </a>
        @endif
        @if($user && $user->hasPermission('cities.manage'))
          <a href="{{ route('admin.cities.create') }}" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-city"></i> Add City Edition
          </a>
        @endif
      @endif
    </div>
  </div>

  <!-- Mode-Specific KPI Cards Grid -->
  <div class="admin-kpi-grid">
    @if($isCityMode)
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
            <div class="admin-kpi-label">Icons &amp; People</div>
            <div class="admin-kpi-sub" style="color:var(--text-muted);">{{ $stats['icons_count'] }} Icons · {{ $stats['rising_count'] }} Rising</div>
          </div>
        </a>
      @endif

      @if($user && $user->hasPermission('magazine.view'))
        <a href="{{ route('admin.magazine-editions.index') }}" class="admin-kpi-card">
          <div class="admin-kpi-icon" style="background:#fff7ed; color:#ea580c;">
            <i class="fa-solid fa-book-open"></i>
          </div>
          <div>
            <div class="admin-kpi-val">{{ $stats['magazines_count'] }}</div>
            <div class="admin-kpi-label">Magazine Editions</div>
            <div class="admin-kpi-sub" style="color:var(--text-muted);">Cover &amp; PDF issues</div>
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

      @if($user && $user->hasAnyPermission(['nominations.view', 'brands.view', 'settings.manage']))
        <a href="{{ route('admin.inquiries.index') }}" class="admin-kpi-card">
          <div class="admin-kpi-icon" style="background:#f3e8ff; color:#7c3aed;">
            <i class="fa-solid fa-envelope"></i>
          </div>
          <div>
            <div class="admin-kpi-val">{{ $stats['inquiries_count'] }}</div>
            <div class="admin-kpi-label">Contact &amp; Inquiries</div>
            <div class="admin-kpi-sub" style="color:{{ $stats['new_inquiries_count'] > 0 ? 'var(--primary)' : 'var(--text-muted)' }};">
              {{ $stats['new_inquiries_count'] }} New Messages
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
            <div class="admin-kpi-sub" style="color:var(--text-muted);">{{ $cityTitle }} list</div>
          </div>
        </a>
      @endif
    @else
      @if($user && $user->hasPermission('categories.view'))
        <a href="{{ route('admin.categories.index') }}" class="admin-kpi-card">
          <div class="admin-kpi-icon" style="background:#eff6ff; color:#2563eb;">
            <i class="fa-solid fa-folder-tree"></i>
          </div>
          <div>
            <div class="admin-kpi-val">{{ $stats['categories_count'] }}</div>
            <div class="admin-kpi-label">Category Pages</div>
            <div class="admin-kpi-sub" style="color:#16a34a;">{{ $stats['menu_categories_count'] }} Active in Menu</div>
          </div>
        </a>
      @endif

      @if($user && $user->hasPermission('brands.view'))
        <a href="{{ route('admin.ad-banners.index') }}" class="admin-kpi-card">
          <div class="admin-kpi-icon" style="background:#fef2f2; color:var(--primary);">
            <i class="fa-solid fa-rectangle-ad"></i>
          </div>
          <div>
            <div class="admin-kpi-val">{{ $stats['ads_count'] }}</div>
            <div class="admin-kpi-label">Advertisements</div>
            <div class="admin-kpi-sub" style="color:#16a34a;">{{ $stats['active_ads_count'] }} Active</div>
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

      @if($user && $user->hasAnyPermission(['nominations.view', 'brands.view', 'settings.manage']))
        <a href="{{ route('admin.inquiries.index') }}" class="admin-kpi-card">
          <div class="admin-kpi-icon" style="background:#fff7ed; color:#ea580c;">
            <i class="fa-solid fa-envelope"></i>
          </div>
          <div>
            <div class="admin-kpi-val">{{ $stats['inquiries_count'] }}</div>
            <div class="admin-kpi-label">Contact &amp; Inquiries</div>
            <div class="admin-kpi-sub" style="color:{{ $stats['new_inquiries_count'] > 0 ? 'var(--primary)' : 'var(--text-muted)' }};">
              {{ $stats['new_inquiries_count'] }} New Messages
            </div>
          </div>
        </a>
      @endif

      @if($user && $user->hasPermission('brands.view'))
        <a href="{{ route('admin.media-kits.index') }}" class="admin-kpi-card">
          <div class="admin-kpi-icon" style="background:#f0fdf4; color:#16a34a;">
            <i class="fa-solid fa-file-pdf"></i>
          </div>
          <div>
            <div class="admin-kpi-val">{{ $stats['media_kits_count'] }}</div>
            <div class="admin-kpi-label">Media Kits</div>
            <div class="admin-kpi-sub" style="color:var(--text-muted);">Advertise downloads</div>
          </div>
        </a>
      @endif

      @if($user && $user->hasPermission('cities.manage'))
        <a href="{{ route('admin.cities.index') }}" class="admin-kpi-card">
          <div class="admin-kpi-icon" style="background:#f3e8ff; color:#7c3aed;">
            <i class="fa-solid fa-city"></i>
          </div>
          <div>
            <div class="admin-kpi-val">{{ $stats['cities_count'] }}</div>
            <div class="admin-kpi-label">City Editions</div>
            <div class="admin-kpi-sub" style="color:var(--text-muted);">Open a city to edit content</div>
          </div>
        </a>
      @endif
    @endif
  </div>

  @if(!$isCityMode && $cityHealthList->isNotEmpty())
    <!-- Main Site Mode: Select a City Edition to Manage City Articles, Icons & Magazines -->
    <div class="card">
      <div class="card-header">
        <div>
          <h2 class="card-title"><i class="fa-solid fa-city" style="color:var(--primary); margin-right:8px;"></i> Select a City Edition to Edit Content</h2>
          <div class="form-text">Articles, Icons, and Magazines live inside each City Edition. Click <strong>Open Workspace</strong> on any city to view and manage only that city's data.</div>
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
              <th>City Content Volume</th>
              <th>Status</th>
              <th style="text-align:right;">Open City Workspace</th>
            </tr>
          </thead>
          <tbody>
            @foreach($cityHealthList as $cHealth)
              @php $vol = $cHealth->articles_count + $cHealth->people_count + $cHealth->magazine_editions_count; @endphp
              <tr>
                <td>
                  <strong>{{ $cHealth->name }}</strong>
                  <span style="font-size:11px; color:var(--text-muted);">(/{{ $cHealth->slug }})</span>
                </td>
                <td>
                  @if($vol === 0)
                    <span class="badge badge-info">Ready for content</span>
                  @else
                    <span style="font-size:12px; font-weight:600;">
                      {{ $cHealth->articles_count }} {{ \Illuminate\Support\Str::plural('Article', $cHealth->articles_count) }} · {{ $cHealth->people_count }} {{ \Illuminate\Support\Str::plural('Icon', $cHealth->people_count) }} · {{ $cHealth->magazine_editions_count }} {{ \Illuminate\Support\Str::plural('Magazine', $cHealth->magazine_editions_count) }}
                    </span>
                  @endif
                </td>
                <td>
                  @if($cHealth->is_active)
                    <span class="badge badge-success">Active</span>
                  @else
                    <span class="badge" style="background:#f1f2f6; color:#666;">Hidden</span>
                  @endif
                </td>
                <td style="text-align:right; white-space:nowrap;">
                  <a href="{{ route('admin.switch-city', $cHealth->id) }}" class="btn btn-sm btn-primary">
                    <i class="fa-solid fa-arrow-right"></i> Open {{ $cHealth->name }}
                  </a>
                  <a href="{{ url('/' . $cHealth->slug) }}" target="_blank" class="btn btn-secondary btn-sm" title="View Public {{ $cHealth->name }} Page" aria-label="View Public {{ $cHealth->name }} Page">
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

  <!-- Mode-Aware Split Grid -->
  <div class="admin-grid-2" style="grid-template-columns:1.55fr 1fr; align-items:start;">

    <!-- Left Column: Recent City Articles (City Mode) OR Recent Contact/Advertise Inquiries (Main Site Mode) -->
    @if($isCityMode)
      @if($user && $user->hasPermission('articles.view'))
        <div class="card">
          <div class="card-header">
            <h2 class="card-title"><i class="fa-solid fa-newspaper" style="color:var(--primary); margin-right:8px;"></i> Recent {{ $cityTitle }} Articles</h2>
            <a href="{{ route('admin.articles.index') }}" class="btn btn-secondary btn-sm">View All ({{ $stats['articles_count'] }})</a>
          </div>

          <div class="table-responsive">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Story</th>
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
                              {{ Str::limit($art->title, 52) }}
                            </a>
                          @else
                            <span style="font-weight:700; color:var(--text-dark); display:block; line-height:1.3;">
                              {{ Str::limit($art->title, 52) }}
                            </span>
                          @endif
                          <span style="font-size:11px; color:var(--text-muted);">
                            {{ $art->category->name ?? 'General' }} · {{ $art->created_at->diffForHumans() }}
                          </span>
                        </div>
                      </div>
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
                    <td colspan="3" style="text-align:center; padding:32px; color:var(--text-muted);">
                      No articles yet for {{ $cityTitle }}.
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
    @else
      @if($user && $user->hasAnyPermission(['nominations.view', 'brands.view', 'settings.manage']))
        <div class="card">
          <div class="card-header">
            <h2 class="card-title"><i class="fa-solid fa-envelope" style="color:var(--primary); margin-right:8px;"></i> Recent Contact &amp; Advertise Inquiries</h2>
            <a href="{{ route('admin.inquiries.index') }}" class="btn btn-secondary btn-sm">View All ({{ $stats['inquiries_count'] }})</a>
          </div>

          <div class="table-responsive">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Sender</th>
                  <th>Type</th>
                  <th>Status</th>
                  <th style="text-align:right;">Action</th>
                </tr>
              </thead>
              <tbody>
                @forelse($recentInquiries as $inq)
                  <tr>
                    <td>
                      <div style="font-weight:700; color:var(--text-dark);">{{ $inq->fullName() }}</div>
                      <div style="font-size:11px; color:var(--text-muted);">{{ $inq->email }} · {{ $inq->created_at->diffForHumans() }}</div>
                    </td>
                    <td>
                      <span class="badge" style="background:{{ $inq->type === 'advertise' ? '#fef2f2' : '#f1f5f9' }}; color:{{ $inq->type === 'advertise' ? 'var(--primary)' : '#334155' }};">
                        {{ $inq->type === 'advertise' ? 'Advertise' : 'Contact' }}
                      </span>
                    </td>
                    <td>
                      <span class="badge {{ $inq->status === 'new' ? 'badge-danger' : 'badge-info' }}">
                        {{ \App\Models\Inquiry::STATUSES[$inq->status] ?? ucfirst($inq->status) }}
                      </span>
                    </td>
                    <td style="text-align:right;">
                      <a href="{{ route('admin.inquiries.show', $inq->id) }}" class="btn btn-secondary btn-sm">Open</a>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="4" style="text-align:center; padding:32px; color:var(--text-muted);">
                      No contact or advertise inquiries yet.
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      @endif
    @endif

    <!-- Right Column: Nominations + Access Scope -->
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
                        <span class="badge badge-warning">{{ ucfirst($nom->status) }}</span>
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
                      No nominations submitted {{ $isCityMode ? 'for ' . $cityTitle : 'yet' }}.
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      @endif

      <!-- Compact Access Scope Card -->
      <div class="card" style="margin-bottom:0;">
        <div class="card-header">
          <h2 class="card-title"><i class="fa-solid fa-user-check" style="color:var(--primary); margin-right:8px;"></i> Your Access Scope</h2>
          <span class="badge {{ $canAllCities ? 'badge-success' : 'badge-danger' }}">
            {{ $canAllCities ? 'All Cities' : 'City Locked' }}
          </span>
        </div>

        <p style="font-size:13px; color:var(--text-muted); margin:0 0 12px;">
          Signed in as <strong style="color:var(--text-dark);">{{ $user?->roleDisplayName() }}</strong>
          with access to <strong>{{ $canAllCities ? 'Main Site & All City Editions' : $cityTitle }}</strong>.
        </p>

        @if($user && !$user->isSuperAdmin() && !empty($roleCapabilityGroups))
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
