@extends('layouts.admin')

@section('header_title', 'Editorial Nominations Inbox')

@section('content')

  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title">Editorial Nominations &amp; Story Leads</h2>
        <div style="font-size:12px; color:var(--text-muted); margin-top:2px;">
          Public nominations and desk-entered leads managed across all CityIcons editions.
        </div>
      </div>
      @if(Auth::user() && Auth::user()->hasPermission('nominations.manage'))
        <div style="display:flex; gap:10px; align-items:center;">
          @if(Auth::user()->hasAllCitiesAccess())
            <a href="{{ route('admin.nomination-fields.index') }}" class="btn btn-secondary btn-sm">
              <i class="fa-solid fa-list-check"></i> Edit Form Fields
            </a>
          @endif
          <a href="{{ route('admin.nominations.create') }}" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus"></i> Add Nomination
          </a>
        </div>
      @endif
    </div>

    <!-- Filters & Search -->
    <form method="GET" action="{{ route('admin.nominations.index') }}" style="display:flex; gap:12px; margin-bottom:20px; flex-wrap:wrap;">
      <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by nominee, nominator, city..." class="form-control" style="flex:1; min-width:200px;">
      
      <select name="status" class="form-control" style="width:180px;">
        <option value="">All Statuses</option>
        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending Review</option>
        <option value="reviewed" {{ request('status') === 'reviewed' ? 'selected' : '' }}>Under Review</option>
        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
        <option value="converted" {{ request('status') === 'converted' ? 'selected' : '' }}>Converted to Profile</option>
      </select>

      <button type="submit" class="btn btn-dark">
        <i class="fa-solid fa-filter"></i> Filter
      </button>

      @if(request()->anyFilled(['search', 'status']))
        <a href="{{ route('admin.nominations.index') }}" class="btn btn-secondary">Clear</a>
      @endif
    </form>

    <!-- Table -->
    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Nominee Information</th>
            <th>Field / Category</th>
            <th>Nominator Details</th>
            <th>Submitted</th>
            <th>Status</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($nominations as $nom)
            <tr>
              <td>
                <div style="font-weight:700; color:var(--text-dark); font-size:14px;">{{ $nom->nominee_name }}</div>
                <div style="font-size:12px; color:var(--text-muted);">
                  {{ $nom->nominee_profession }} · <strong>{{ $nom->nominee_city }}</strong>
                </div>
              </td>
              <td>
                <span class="badge" style="background:#f4f4f7; color:#333;">
                  {{ $nom->category->name ?? 'General' }}
                </span>
              </td>
              <td>
                <div style="font-size:13px; font-weight:600;">{{ $nom->nominator_name }}</div>
                <div style="font-size:11px; color:var(--text-muted);">{{ $nom->nominator_email }} · {{ $nom->nominator_phone }}</div>
              </td>
              <td>
                <span style="font-size:12px; color:var(--text-muted);">
                  {{ $nom->submitted_at ? $nom->submitted_at->diffForHumans() : $nom->created_at->diffForHumans() }}
                </span>
              </td>
              <td>
                @if($nom->status === 'pending')
                  <span class="badge badge-danger">Pending</span>
                @elseif($nom->status === 'approved')
                  <span class="badge badge-success">Approved</span>
                @elseif($nom->status === 'converted')
                  <span class="badge badge-info">Profile Created</span>
                @elseif($nom->status === 'rejected')
                  <span class="badge" style="background:#eee; color:#666;">Rejected</span>
                @else
                  <span class="badge badge-warning">{{ ucfirst($nom->status) }}</span>
                @endif
              </td>
              <td style="text-align:right; white-space:nowrap;">
                <a href="{{ route('admin.nominations.show', $nom->id) }}" class="btn btn-primary btn-sm">
                  <i class="fa-solid fa-eye"></i> Review
                </a>
                @if(Auth::user() && Auth::user()->hasPermission('nominations.manage'))
                  <a href="{{ route('admin.nominations.edit', $nom->id) }}" class="btn btn-secondary btn-sm" title="Edit Nomination" aria-label="Edit {{ $nom->nominee_name }}">
                    <i class="fa-solid fa-pen-to-square"></i>
                  </a>
                  <form action="{{ route('admin.nominations.destroy', $nom->id) }}" method="POST" style="display:inline;" data-confirm="Delete this nomination permanently?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm" title="Delete" aria-label="Delete {{ $nom->nominee_name }}">
                      <i class="fa-solid fa-trash"></i>
                    </button>
                  </form>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" style="text-align:center; padding:40px; color:var(--text-muted);">
                No nominations found matching criteria.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div style="margin-top:20px;">
      {{ $nominations->links() }}
    </div>
  </div>

@endsection
