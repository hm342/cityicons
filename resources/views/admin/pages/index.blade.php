@extends('layouts.admin')

@section('header_title', 'Custom Menu Pages Builder')

@section('content')

  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title"><i class="fa-solid fa-file-lines" style="color:var(--primary); margin-right:8px;"></i> Dynamic Custom Pages</h2>
        <div class="form-text">Create pages with your chosen name, slug, and data feed (category stories, selected cities, people directory, or custom copy) and bind them to menus.</div>
      </div>
      <a href="{{ route('admin.pages.create') }}" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-plus"></i> Create Custom Page
      </a>
    </div>

    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Page Name &amp; URL</th>
            <th>Content Source</th>
            <th>Scope &amp; City</th>
            <th>Status</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($pages as $p)
            <tr>
              <td>
                <a href="{{ route('admin.pages.edit', $p->id) }}" style="font-weight:700; color:var(--text-dark); text-decoration:none; font-size:14px;">
                  {{ $p->title }}
                </a>
                <div class="form-text">
                  {{ $p->scope === 'city' && $p->city ? '/' . $p->city->slug . '/p/' . $p->slug : '/p/' . $p->slug }}
                </div>
              </td>
              <td>
                <span class="badge" style="background:#f1f2f6; color:#333;">
                  {{ \App\Models\CustomPage::CONTENT_TYPES[$p->content_type] ?? $p->content_type }}
                </span>
                @if($p->category)
                  <div class="form-text">Category: {{ $p->category->name }}</div>
                @endif
              </td>
              <td>
                <span class="badge badge-info">{{ ucfirst($p->scope) }}</span>
                @if($p->city)
                  <span class="badge" style="background:var(--primary-light); color:var(--primary-dark);">{{ $p->city->name }}</span>
                @endif
              </td>
              <td>
                @if($p->is_active)
                  <span class="badge badge-success">Active</span>
                @else
                  <span class="badge badge-warning">Hidden</span>
                @endif
              </td>
              <td style="text-align:right; white-space:nowrap;">
                <a href="{{ route('admin.pages.edit', $p->id) }}" class="btn btn-secondary btn-sm" title="Edit">
                  <i class="fa-solid fa-pen-to-square"></i> Edit
                </a>
                <a href="{{ $p->resolveUrl() }}" target="_blank" class="btn btn-secondary btn-sm" title="View Live">
                  <i class="fa-solid fa-arrow-up-right-from-square"></i>
                </a>
                <form action="{{ route('admin.pages.destroy', $p->id) }}" method="POST" style="display:inline;" data-confirm="Delete custom page {{ $p->title }}?">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-danger btn-sm" title="Delete" aria-label="Delete {{ $p->title }}">
                    <i class="fa-solid fa-trash"></i>
                  </button>
                </form>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" style="text-align:center; padding:40px; color:var(--text-muted);">
                No custom pages created yet. <a href="{{ route('admin.pages.create') }}">Build your first custom menu page</a>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div style="margin-top:20px;">
      {{ $pages->links() }}
    </div>
  </div>

@endsection
