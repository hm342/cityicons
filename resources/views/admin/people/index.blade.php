@extends('layouts.admin')

@section('header_title', 'People Directory (Icons & Rising Stars)')

@section('content')
  @php
    $u = Auth::user();
    $canCreate = $u && $u->hasPermission('people.create');
    $canEdit = $u && $u->hasPermission('people.edit');
    $canPublish = $u && $u->hasPermission('people.publish');
    $canDelete = $u && $u->hasPermission('people.delete');
    $canBulk = $canPublish || $canDelete;
    $canAllCities = $userHasAllCities ?? ($u ? $u->hasAllCitiesAccess() : true);
  @endphp

  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title">Documented People Directory</h2>
        <div class="form-text">Manage city icons and rising innovators featured across CityIcons.</div>
      </div>
      <div style="display:flex; gap:10px; flex-wrap:wrap;">
        @if($canDelete)
          <a href="{{ route('admin.people.index') }}" class="btn {{ empty($showTrashed) ? 'btn-dark' : 'btn-secondary' }} btn-sm">
            Active
          </a>
          <a href="{{ route('admin.people.index', ['trashed' => 1]) }}" class="btn {{ !empty($showTrashed) ? 'btn-dark' : 'btn-secondary' }} btn-sm">
            Trash ({{ $trashedCount ?? 0 }})
          </a>
        @endif
        @if($canCreate)
          <a href="{{ route('admin.people.create') }}" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-user-plus"></i> Add New Profile
          </a>
        @endif
      </div>
    </div>

    <!-- Filters & Search -->
    <form method="GET" action="{{ route('admin.people.index') }}" style="display:flex; gap:12px; margin-bottom:20px; flex-wrap:wrap;">
      @if(!empty($showTrashed))
        <input type="hidden" name="trashed" value="1">
      @endif
      <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name, profession, organization..." class="form-control" style="flex:1; min-width:200px;">

      <select name="type" class="form-control" style="width:180px;">
        <option value="">All Tiers</option>
        <option value="icon" {{ request('type') === 'icon' ? 'selected' : '' }}>Icons (Established)</option>
        <option value="rising" {{ request('type') === 'rising' ? 'selected' : '' }}>Rising Stars</option>
        <option value="voice" {{ request('type') === 'voice' ? 'selected' : '' }}>Voices</option>
      </select>

      @if($canAllCities && !$activeCityId)
        <select name="city_id" class="form-control" style="width:180px;">
          <option value="">All Cities</option>
          @foreach($cities as $city)
            <option value="{{ $city->id }}" {{ request('city_id') == $city->id ? 'selected' : '' }}>
              {{ $city->name }}
            </option>
          @endforeach
        </select>
      @endif

      <select name="status" class="form-control" style="width:140px;">
        <option value="">All Statuses</option>
        <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
        <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
      </select>

      <button type="submit" class="btn btn-dark">
        <i class="fa-solid fa-filter"></i> Filter
      </button>

      @if(request()->anyFilled(['search', 'type', 'city_id', 'status']))
        <a href="{{ route('admin.people.index', !empty($showTrashed) ? ['trashed' => 1] : []) }}" class="btn btn-secondary">Clear</a>
      @endif
    </form>

    @if($canBulk && $people->isNotEmpty())
      <form id="people-bulk-form" action="{{ route('admin.people.bulk') }}" method="POST">
        @csrf
        <div class="admin-bulk-bar">
          <label style="display:flex; align-items:center; gap:6px; font-size:12px; font-weight:700; cursor:pointer;">
            <input type="checkbox" data-bulk-master style="accent-color:var(--primary); width:16px; height:16px;">
            <span>Select All</span>
          </label>
          <div style="display:flex; align-items:center; gap:8px;">
            <select name="action" class="form-control" style="width:auto; padding:6px 12px;" required>
              <option value="">Bulk Action...</option>
              @if(!empty($showTrashed))
                @if($canDelete)
                  <option value="restore">Restore Selected</option>
                  <option value="force_delete">Delete Permanently</option>
                @endif
              @else
                @if($canPublish)
                  <option value="publish">Publish Selected</option>
                  <option value="draft">Move to Draft</option>
                @endif
                @if($canDelete)
                  <option value="delete">Move to Trash</option>
                @endif
              @endif
            </select>
            <button type="submit" class="btn btn-dark btn-sm">Apply</button>
          </div>
        </div>
      </form>
    @endif

    <!-- Table -->
    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            @if($canBulk)
              <th style="width:36px;"></th>
            @endif
            <th style="width:60px;">Portrait</th>
            <th>Name &amp; Designation</th>
            <th>Tier</th>
            <th>City</th>
            <th>The List Date</th>
            <th>Featured</th>
            <th>Status</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($people as $p)
            <tr>
              @if($canBulk)
                <td>
                  <input type="checkbox" name="ids[]" value="{{ $p->id }}" form="people-bulk-form" data-bulk-item style="accent-color:var(--primary); width:16px; height:16px;">
                </td>
              @endif
              <td>
                @if($p->portrait_image)
                  <img src="{{ $p->portrait_image }}" alt="" style="width:48px; height:48px; object-fit:cover; border-radius:50%;">
                @else
                  <div style="width:48px; height:48px; background:#eee; border-radius:50%; display:flex; align-items:center; justify-content:center; color:#999;">
                    <i class="fa-solid fa-user"></i>
                  </div>
                @endif
              </td>
              <td>
                @if(empty($showTrashed) && $canEdit)
                  <a href="{{ route('admin.people.edit', $p->id) }}" style="font-weight:700; color:var(--text-dark); text-decoration:none; display:block; font-size:14px; line-height:1.3;">
                    {{ $p->name }}
                  </a>
                @else
                  <strong style="display:block; font-size:14px;">{{ $p->name }}</strong>
                @endif
                <div style="font-size:11px; color:var(--text-muted); margin-top:2px;">
                  {{ $p->profession ?? 'Nominee' }} {{ $p->organization ? '· ' . $p->organization : '' }}
                </div>
              </td>
              <td>
                @if($p->type === 'icon')
                  <span class="badge" style="background:#fef2f2; color:var(--primary); font-weight:800;">ICON</span>
                @elseif($p->type === 'rising')
                  <span class="badge" style="background:#eff6ff; color:#2563eb; font-weight:800;">RISING</span>
                @else
                  <span class="badge" style="background:#f0fdf4; color:#16a34a; font-weight:800;">VOICE</span>
                @endif
              </td>
              <td>{{ $p->city->name ?? 'National' }}</td>
              <td>
                @if($p->year && $p->month)
                  <span style="font-size:12px; font-weight:600; color:#555;">{{ date("F", mktime(0, 0, 0, $p->month, 1)) }} {{ $p->year }}</span>
                @else
                  <span style="color:#aaa;">—</span>
                @endif
              </td>
              <td>
                @if($p->is_featured)
                  <span class="badge badge-info">Featured</span>
                @else
                  <span style="color:#aaa;">—</span>
                @endif
              </td>
              <td>
                @if($p->status === 'published')
                  <span class="badge badge-success">Published</span>
                @else
                  <span class="badge badge-warning">Draft</span>
                @endif
              </td>
              <td style="text-align:right; white-space:nowrap;">
                @if(!empty($showTrashed))
                  @if($canDelete)
                    <form action="{{ route('admin.people.restore', $p->id) }}" method="POST" style="display:inline;">
                      @csrf
                      <button type="submit" class="btn btn-secondary btn-sm"><i class="fa-solid fa-rotate-left"></i> Restore</button>
                    </form>
                    <form action="{{ route('admin.people.force-destroy', $p->id) }}" method="POST" style="display:inline;" data-confirm="Permanently delete this profile?">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-danger btn-sm" title="Delete Permanently" aria-label="Permanently delete {{ $p->name }}"><i class="fa-solid fa-trash"></i></button>
                    </form>
                  @endif
                @else
                  <a href="{{ url('/person/' . ($p->slug ?: $p->id)) }}" target="_blank" class="btn btn-secondary btn-sm" title="View Live Profile">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                  </a>
                  @if($canEdit)
                    <a href="{{ route('admin.people.edit', $p->id) }}" class="btn btn-secondary btn-sm" title="Edit Profile">
                      <i class="fa-solid fa-pen-to-square"></i>
                    </a>
                  @endif
                  @if($canDelete)
                    <form action="{{ route('admin.people.destroy', $p->id) }}" method="POST" style="display:inline;" data-confirm="Move this profile to trash?">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-danger btn-sm" title="Move to Trash" aria-label="Move {{ $p->name }} to Trash">
                        <i class="fa-solid fa-trash"></i>
                      </button>
                    </form>
                  @endif
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="{{ $canBulk ? 9 : 8 }}" style="text-align:center; padding:40px; color:var(--text-muted);">
                No profiles found matching criteria.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div style="margin-top:20px;">
      {{ $people->links() }}
    </div>
  </div>

@endsection
