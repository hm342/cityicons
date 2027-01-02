@extends('layouts.admin')

@section('header_title', 'Articles & Stories Management')

@section('content')
  @php
    $u = Auth::user();
    $canCreate = $u && $u->hasPermission('articles.create');
    $canEdit = $u && $u->hasPermission('articles.edit');
    $canPublish = $u && $u->hasPermission('articles.publish');
    $canDelete = $u && $u->hasPermission('articles.delete');
    $canBulk = $canPublish || $canDelete;
    $canAllCities = $userHasAllCities ?? ($u ? $u->hasAllCitiesAccess() : true);
  @endphp

  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title">All Editorial Stories</h2>
        <div class="form-text">Manage covers, features, city stories, and editorial dispatches.</div>
      </div>
      <div style="display:flex; gap:10px; flex-wrap:wrap;">
        @if($canDelete)
          <a href="{{ route('admin.articles.index') }}" class="btn {{ empty($showTrashed) ? 'btn-dark' : 'btn-secondary' }} btn-sm">
            Active
          </a>
          <a href="{{ route('admin.articles.index', ['trashed' => 1]) }}" class="btn {{ !empty($showTrashed) ? 'btn-dark' : 'btn-secondary' }} btn-sm">
            Trash ({{ $trashedCount ?? 0 }})
          </a>
        @endif
        @if($canCreate)
          <a href="{{ route('admin.articles.create') }}" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus"></i> Write New Story
          </a>
        @endif
      </div>
    </div>

    <!-- Filters & Search -->
    <form method="GET" action="{{ route('admin.articles.index') }}" style="display:flex; gap:12px; margin-bottom:20px; flex-wrap:wrap;">
      @if(!empty($showTrashed))
        <input type="hidden" name="trashed" value="1">
      @endif
      <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by title, author, excerpt..." class="form-control" style="flex:1; min-width:200px;">

      <select name="category_id" class="form-control" style="width:180px;">
        <option value="">All Categories</option>
        @foreach($categories as $cat)
          <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
            {{ $cat->name }}
          </option>
        @endforeach
      </select>

      @if($canAllCities && !$activeCityId)
        <select name="city_id" class="form-control" style="width:180px;">
          <option value="">All Cities / National</option>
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
        <option value="archived" {{ request('status') === 'archived' ? 'selected' : '' }}>Archived</option>
      </select>

      <button type="submit" class="btn btn-dark">
        <i class="fa-solid fa-filter"></i> Filter
      </button>

      @if(request()->anyFilled(['search', 'category_id', 'city_id', 'status']))
        <a href="{{ route('admin.articles.index', !empty($showTrashed) ? ['trashed' => 1] : []) }}" class="btn btn-secondary">Clear</a>
      @endif
    </form>

    @if($canBulk && $articles->isNotEmpty())
      <form id="articles-bulk-form" action="{{ route('admin.articles.bulk') }}" method="POST" data-confirm="Apply this bulk action to the selected items?" data-confirm-title="Confirm Bulk Action" data-confirm-btn="Apply Action">
        @csrf
        <div class="admin-bulk-bar">
          <div style="display:flex; align-items:center; gap:10px;">
            <label style="display:flex; align-items:center; gap:6px; font-size:12px; font-weight:700; cursor:pointer;">
              <input type="checkbox" data-bulk-master style="accent-color:var(--primary); width:16px; height:16px;">
              <span>Select All</span>
            </label>
          </div>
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
                  <option value="archive">Archive Selected</option>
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
            <th style="width:60px;">Image</th>
            <th>Story Title</th>
            <th>Category</th>
            <th>City</th>
            <th>Badges</th>
            <th>Status</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($articles as $art)
            <tr>
              @if($canBulk)
                <td>
                  <input type="checkbox" name="ids[]" value="{{ $art->id }}" form="articles-bulk-form" data-bulk-item style="accent-color:var(--primary); width:16px; height:16px;">
                </td>
              @endif
              <td>
                @if($art->cover_image)
                  <img src="{{ $art->cover_image }}" alt="" style="width:48px; height:48px; object-fit:cover; border-radius:4px;">
                @else
                  <div style="width:48px; height:48px; background:#eee; border-radius:4px; display:flex; align-items:center; justify-content:center; color:#999;">
                    <i class="fa-solid fa-image"></i>
                  </div>
                @endif
              </td>
              <td>
                @if(empty($showTrashed) && $canEdit)
                  <a href="{{ route('admin.articles.edit', $art->id) }}" style="font-weight:700; color:var(--text-dark); text-decoration:none; display:block; font-size:14px; line-height:1.3;">
                    {{ $art->title }}
                  </a>
                @else
                  <strong style="display:block; font-size:14px;">{{ $art->title }}</strong>
                @endif
                <div style="font-size:11px; color:var(--text-muted); margin-top:3px;">
                  By {{ $art->author_name ?? 'Editorial Staff' }} · {{ $art->read_time ?? '5 min read' }} · {{ $art->created_at->format('M d, Y') }}
                </div>
              </td>
              <td>
                <span class="badge" style="background:#f4f4f7; color:#333;">
                  {{ $art->category->name ?? 'General' }}
                </span>
              </td>
              <td>{{ $art->city->name ?? 'National' }}</td>
              <td>
                @if($art->is_cover)
                  <span class="badge badge-dark">Cover</span>
                @endif
                @if($art->is_featured)
                  <span class="badge badge-info">Featured</span>
                @endif
              </td>
              <td>
                @if($art->status === 'published')
                  <span class="badge badge-success">Published</span>
                @elseif($art->status === 'draft')
                  <span class="badge badge-warning">Draft</span>
                @else
                  <span class="badge badge-danger">Archived</span>
                @endif
              </td>
              <td style="text-align:right; white-space:nowrap;">
                @if(!empty($showTrashed))
                  @if($canDelete)
                    <form action="{{ route('admin.articles.restore', $art->id) }}" method="POST" style="display:inline;">
                      @csrf
                      <button type="submit" class="btn btn-secondary btn-sm" title="Restore">
                        <i class="fa-solid fa-rotate-left"></i> Restore
                      </button>
                    </form>
                    <form action="{{ route('admin.articles.force-destroy', $art->id) }}" method="POST" style="display:inline;" data-confirm="Permanently delete this story?">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-danger btn-sm" title="Delete Permanently" aria-label="Permanently delete {{ $art->title }}">
                        <i class="fa-solid fa-trash"></i>
                      </button>
                    </form>
                  @endif
                @else
                  @if($canEdit)
                    <a href="{{ route('admin.articles.edit', $art->id) }}" class="btn btn-secondary btn-sm" title="Edit Story">
                      <i class="fa-solid fa-pen-to-square"></i>
                    </a>
                  @endif
                  <a href="{{ url('/article/' . $art->id) }}" target="_blank" class="btn btn-secondary btn-sm" title="Preview Public">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                  </a>
                  @if($canDelete)
                    <form action="{{ route('admin.articles.destroy', $art->id) }}" method="POST" style="display:inline;" data-confirm="Move this story to trash?">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-danger btn-sm" title="Move to Trash" aria-label="Move {{ $art->title }} to Trash">
                        <i class="fa-solid fa-trash"></i>
                      </button>
                    </form>
                  @endif
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="{{ $canBulk ? 8 : 7 }}" style="text-align:center; padding:40px; color:var(--text-muted);">
                No articles found matching criteria.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div style="margin-top:20px;">
      {{ $articles->links() }}
    </div>
  </div>

@endsection
