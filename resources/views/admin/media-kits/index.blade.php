@extends('layouts.admin')

@section('header_title', 'Media Kits')

@section('content')

  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title"><i class="fa-solid fa-file-pdf" style="color:var(--primary); margin-right:8px;"></i> Editorial Media Kits</h2>
        <div class="form-text">
          Manage downloadable Media Kits displayed on <code>/advertise</code>. Upload a PDF document and cover spread image for each kit row.
        </div>
      </div>
      @if(Auth::user() && Auth::user()->hasPermission('brands.manage'))
        <a href="{{ route('admin.media-kits.create') }}" class="btn btn-primary btn-sm">
          <i class="fa-solid fa-plus"></i> Add Media Kit
        </a>
      @endif
    </div>

    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th style="width:116px;">Cover</th>
            <th style="min-width:250px;">Media Kit Title &amp; Summary</th>
            <th style="white-space:nowrap;">City Scope</th>
            <th style="white-space:nowrap;">PDF Attachment</th>
            <th>Downloads</th>
            <th>Status</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($mediaKits as $kit)
            <tr>
              <td>
                @if($kit->cover_image)
                  <img src="{{ $kit->resolvedCoverUrl() }}" alt="{{ $kit->title }}" style="width:96px; height:58px; object-fit:cover; border-radius:4px; border:1px solid #e2e8f0;">
                @else
                  <div style="width:96px; height:58px; background:#f1f2f6; border-radius:4px; display:flex; align-items:center; justify-content:center; color:#999;">
                    <i class="fa-solid fa-image"></i>
                  </div>
                @endif
              </td>
              <td>
                <strong style="font-size:14px; color:var(--text-dark);">{{ $kit->title }}</strong>
                @if($kit->description)
                  <div style="font-size:12px; color:var(--text-muted); max-width:380px;">{{ \Illuminate\Support\Str::limit($kit->description, 110) }}</div>
                @endif
                <div style="font-size:11px; color:var(--text-muted); margin-top:2px;">
                  Button: <strong>{{ $kit->button_label ?: 'Download Now' }}</strong> &middot; Order: {{ $kit->sort_order }}
                </div>
              </td>
              <td style="font-size:12px; color:var(--text-muted);">
                <strong>{{ $kit->city?->name ?? 'All Cities (National)' }}</strong>
              </td>
              <td style="font-size:12px;">
                @if($kit->hasDownloadFile())
                  <a href="{{ $kit->resolvedDownloadUrl() }}" target="_blank" rel="noopener noreferrer" class="badge badge-success" style="text-decoration:none; white-space:nowrap;">
                    <i class="fa-solid fa-file-pdf" style="margin-right:4px;"></i> PDF Ready
                  </a>
                @else
                  <span class="badge" style="background:#fef3c7; color:#92400e; white-space:nowrap;">Inquiry Form</span>
                @endif
              </td>
              <td>
                <span class="badge" style="background:#f1f5f9; color:#334155;">{{ number_format($kit->downloads_count) }}</span>
              </td>
              <td>
                @if($kit->is_active)
                  <span class="badge badge-success">Active</span>
                @else
                  <span class="badge" style="background:#f1f2f6; color:#666;">Paused</span>
                @endif
              </td>
              <td style="text-align:right; white-space:nowrap;">
                @if(Auth::user() && Auth::user()->hasPermission('brands.manage'))
                  <form action="{{ route('admin.media-kits.toggle', $kit->id) }}" method="POST" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm">
                      {{ $kit->is_active ? 'Pause' : 'Activate' }}
                    </button>
                  </form>
                  <a href="{{ route('admin.media-kits.edit', $kit->id) }}" class="btn btn-secondary btn-sm">
                    <i class="fa-solid fa-pen"></i> Edit
                  </a>
                  <form action="{{ route('admin.media-kits.destroy', $kit->id) }}" method="POST" style="display:inline;" data-confirm="Delete this media kit?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm" title="Delete" aria-label="Delete {{ $kit->title }}"><i class="fa-solid fa-trash"></i></button>
                  </form>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" style="text-align:center; padding:36px; color:var(--text-muted);">
                No media kits uploaded yet. Click <strong>Add Media Kit</strong> to upload your PDF deck and cover preview artwork.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

@endsection
