@extends('layouts.admin')

@section('header_title', 'Tags Taxonomy')

@section('content')
  @php $canManageTags = Auth::user() && Auth::user()->hasPermission('tags.manage'); @endphp

  <div style="display:grid; grid-template-columns:{{ $canManageTags ? '1.8fr 1fr' : '1fr' }}; gap:24px; align-items:start;">
    
    <!-- Left: Tags Cloud & List -->
    <div class="card">
      <div class="card-header">
        <h2 class="card-title">Editorial Tags</h2>
        <span style="font-size:12px; color:var(--text-muted);">{{ $tags->total() }} Total Tags</span>
      </div>

      <!-- Tag Search -->
      <form method="GET" action="{{ route('admin.tags.index') }}" style="margin-bottom:20px; display:flex; gap:10px;">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search tag by name..." class="form-control" style="flex:1;">
        <button type="submit" class="btn btn-dark"><i class="fa-solid fa-search"></i></button>
        @if(request('search'))
          <a href="{{ route('admin.tags.index') }}" class="btn btn-secondary">Clear</a>
        @endif
      </form>

      <!-- Tag Cloud -->
      <div style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:24px; padding:16px; background:#fafafc; border:1px solid var(--border-color); border-radius:8px;">
        @foreach($tags as $t)
          <div style="display:inline-flex; align-items:center; gap:6px; background:#fff; border:1px solid #d5d5de; padding:4px 10px; border-radius:20px; font-size:12px; font-weight:600;">
            <span>#{{ $t->name }}</span>
            @if($t->city)
              <span style="font-size:9px; background:var(--primary-light); color:var(--primary-dark); font-weight:700; padding:1px 5px; border-radius:10px;">
                {{ $t->city->name }}
              </span>
            @endif
            <span style="font-size:10px; background:#f0f0f4; color:#666; padding:1px 6px; border-radius:10px;">
              {{ $t->articles_count + $t->people_count }}
            </span>
            @if($canManageTags)
              @php
                $tagEditPayload = [
                  'url' => route('admin.tags.update', $t->id),
                  'name' => $t->name,
                  'is_global' => $t->city_id === null,
                ];
              @endphp
              <button
                type="button"
                title="Edit #{{ $t->name }}"
                data-edit="{{ json_encode($tagEditPayload) }}"
                onclick="openTagEditModal(JSON.parse(this.dataset.edit))"
                style="background:none; border:none; color:#4f46e5; cursor:pointer; font-size:10px; padding:0 2px;"
              >
                <i class="fa-solid fa-pen"></i>
              </button>
              <form action="{{ route('admin.tags.destroy', $t->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Delete #{{ $t->name }}?');">
                @csrf
                @method('DELETE')
                <button type="submit" style="background:none; border:none; color:#dc2626; cursor:pointer; font-size:10px; padding:0 2px;">
                  <i class="fa-solid fa-xmark"></i>
                </button>
              </form>
            @endif
          </div>
        @endforeach
      </div>

      <div>
        {{ $tags->links() }}
      </div>
    </div>

    @if($canManageTags)
    <!-- Right: Add New Tag Form -->
    <div class="card">
      <h2 class="card-title" style="margin-bottom:16px;">Create New Tag</h2>

      <form action="{{ route('admin.tags.store') }}" method="POST">
        @csrf

        <div class="form-group">
          <label class="form-label" for="name">Tag Name *</label>
          <input type="text" id="name" name="name" required class="form-control" placeholder="e.g. Sustainable Fashion">
          <div class="form-text">Will be automatically formatted and slugified.</div>
        </div>

        @if($activeAdminCity)
          <div class="form-group">
            <label class="form-label">City Scope</label>
            <div style="background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:8px 12px; margin-bottom:8px;">
              <div style="font-size:12px; font-weight:700; color:#1a1a1e;">
                <i class="fas fa-city" style="color:var(--primary); margin-right:4px;"></i> {{ $activeAdminCity->name }} Exclusive
              </div>
            </div>
            @if($userHasAllCities ?? true)
              <label style="display:flex; align-items:center; gap:6px; font-size:12px; cursor:pointer;">
                <input type="checkbox" name="is_global" value="1" style="accent-color:var(--primary);">
                <span>Make available globally across all cities</span>
              </label>
            @endif
          </div>
        @endif

        <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center; padding:12px;">
          <i class="fa-solid fa-plus"></i> Add Tag
        </button>
      </form>
    </div>

    <!-- Edit Tag Modal -->
    <div id="edit-tag-modal" style="display:none; position:fixed; inset:0; background:rgba(17,17,22,0.55); z-index:9999; align-items:center; justify-content:center; padding:20px;">
      <div class="card" style="width:100%; max-width:400px; margin:0;">
        <div class="card-header" style="margin-bottom:14px;">
          <h2 class="card-title">Edit Tag</h2>
          <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('edit-tag-modal').style.display='none';">&times;</button>
        </div>
        <form id="edit-tag-form" method="POST">
          @csrf
          @method('PUT')
          <div class="form-group">
            <label class="form-label" for="edit-tag-name">Tag Name *</label>
            <input type="text" id="edit-tag-name" name="name" required class="form-control">
          </div>
          @if($userHasAllCities ?? true)
            <div class="form-group">
              <label style="display:flex; align-items:center; gap:6px; font-size:12px; cursor:pointer;">
                <input type="hidden" name="is_global" value="0">
                <input type="checkbox" id="edit-tag-global" name="is_global" value="1" style="accent-color:var(--primary);">
                <span>Global (Available Across All Cities)</span>
              </label>
            </div>
          @endif
          <div style="display:flex; gap:10px; margin-top:16px;">
            <button type="submit" class="btn btn-primary" style="flex:1; justify-content:center;">Update Tag</button>
            <button type="button" class="btn btn-secondary" onclick="document.getElementById('edit-tag-modal').style.display='none';">Cancel</button>
          </div>
        </form>
      </div>
    </div>

    <script>
      function openTagEditModal(data) {
        const modal = document.getElementById('edit-tag-modal');
        document.getElementById('edit-tag-form').action = data.url;
        document.getElementById('edit-tag-name').value = data.name;
        const gEl = document.getElementById('edit-tag-global');
        if (gEl) gEl.checked = !!data.is_global;
        modal.style.display = 'flex';
      }
    </script>
    @endif

  </div>

@endsection
