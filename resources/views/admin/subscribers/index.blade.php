@extends('layouts.admin')

@section('header_title', 'Newsletter Subscribers')

@section('content')

  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title">Editorial Newsletter Network</h2>
        <div style="font-size:12px; color:var(--text-muted); margin-top:2px;">
          Subscribers who have opted in for CityIcons weekly dispatches and issue releases.
        </div>
      </div>
      <div style="display:flex; gap:10px; flex-wrap:wrap;">
        @if(Auth::user() && Auth::user()->hasPermission('subscribers.manage'))
          <a href="{{ route('admin.subscribers.create') }}" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus"></i> Add Subscriber
          </a>
        @endif
        <a href="{{ route('admin.subscribers.export') }}" class="btn btn-dark btn-sm" data-no-pjax download>
          <i class="fa-solid fa-file-csv"></i> Export to CSV
        </a>
      </div>
    </div>

    <!-- Filters & Search -->
    <form method="GET" action="{{ route('admin.subscribers.index') }}" style="display:flex; gap:12px; margin-bottom:20px; flex-wrap:wrap;">
      <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by email or name..." class="form-control" style="flex:1; min-width:200px;">
      
      <select name="source" class="form-control" style="width:180px;">
        <option value="">All Sources</option>
        <option value="homepage" {{ request('source') === 'homepage' ? 'selected' : '' }}>Homepage / Header</option>
        <option value="footer" {{ request('source') === 'footer' ? 'selected' : '' }}>Footer Signup</option>
        <option value="article" {{ request('source') === 'article' ? 'selected' : '' }}>Article Reader</option>
        <option value="nominate" {{ request('source') === 'nominate' ? 'selected' : '' }}>Nomination Opt-in</option>
        <option value="advertise" {{ request('source') === 'advertise' ? 'selected' : '' }}>Advertise Opt-in</option>
        <option value="other" {{ request('source') === 'other' ? 'selected' : '' }}>Manual / Other</option>
      </select>

      <button type="submit" class="btn btn-dark">
        <i class="fa-solid fa-filter"></i> Filter
      </button>

      @if(request()->anyFilled(['search', 'source']))
        <a href="{{ route('admin.subscribers.index') }}" class="btn btn-secondary">Clear</a>
      @endif
    </form>

    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Email Address</th>
            <th>Name</th>
            <th>City</th>
            <th>Source</th>
            <th>Subscribed Date</th>
            <th>Status</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($subscribers as $sub)
            <tr>
              <td>
                <strong style="color:var(--text-dark); font-size:14px;">{{ $sub->email }}</strong>
              </td>
              <td>
                {{ $sub->name ?? '—' }}
              </td>
              <td>
                @if($sub->city)
                  <span class="badge" style="background:var(--primary-light); color:var(--primary-dark); font-weight:700;">
                    <i class="fas fa-city" style="font-size:9px;"></i> {{ $sub->city->name }}
                  </span>
                @else
                  <span class="badge" style="background:#e5e7eb; color:#374151; font-weight:600;">
                    National
                  </span>
                @endif
              </td>
              <td>
                <span class="badge" style="background:#f4f4f7; color:#333;">
                  {{ ucfirst($sub->source) }}
                </span>
              </td>
              <td>
                <span style="font-size:12px; color:var(--text-muted);">
                  {{ $sub->subscribed_at ? $sub->subscribed_at->format('M d, Y · H:i') : $sub->created_at->format('M d, Y') }}
                </span>
              </td>
              <td>
                @if($sub->is_active)
                  <span class="badge badge-success">Active</span>
                @else
                  <span class="badge badge-warning">Unsubscribed</span>
                @endif
              </td>
              <td style="text-align:right; white-space:nowrap;">
                @if(Auth::user() && Auth::user()->hasPermission('subscribers.manage'))
                  <form action="{{ route('admin.subscribers.toggle', $sub->id) }}" method="POST" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm" title="{{ $sub->is_active ? 'Unsubscribe' : 'Reactivate' }}">
                      <i class="fa-solid {{ $sub->is_active ? 'fa-pause' : 'fa-play' }}"></i>
                    </button>
                  </form>
                  <a href="{{ route('admin.subscribers.edit', $sub->id) }}" class="btn btn-secondary btn-sm" title="Edit">
                    <i class="fa-solid fa-pen-to-square"></i>
                  </a>
                  <form action="{{ route('admin.subscribers.destroy', $sub->id) }}" method="POST" style="display:inline;" data-confirm="Remove subscriber?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm" title="Remove" aria-label="Remove {{ $sub->email }}">
                      <i class="fa-solid fa-trash"></i>
                    </button>
                  </form>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" style="text-align:center; padding:40px; color:var(--text-muted);">
                No subscribers recorded yet.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div style="margin-top:20px;">
      {{ $subscribers->links() }}
    </div>
  </div>

@endsection
