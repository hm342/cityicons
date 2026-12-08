@extends('layouts.admin')

@section('header_title', 'Commercial & Contact Inquiries')

@section('content')

  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title"><i class="fa-solid fa-envelope-open" style="color:var(--primary); margin-right:8px;"></i> Partnership &amp; Contact Inquiries</h2>
        <div class="form-text">Review advertising, Media Kit requests, and reader contact messages submitted across the network.</div>
      </div>
      <div style="display:flex; gap:10px;">
        <a href="{{ url('/advertise') }}" target="_blank" class="btn btn-secondary btn-sm">
          <i class="fa-solid fa-arrow-up-right-from-square"></i> Advertise Page
        </a>
        <a href="{{ url('/contact') }}" target="_blank" class="btn btn-secondary btn-sm">
          <i class="fa-solid fa-arrow-up-right-from-square"></i> Contact Page
        </a>
      </div>
    </div>

    <form method="GET" action="{{ route('admin.inquiries.index') }}" style="display:flex; gap:12px; margin-bottom:20px; flex-wrap:wrap;">
      <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name, company, email, topic..." class="form-control" style="flex:1; min-width:200px;">

      <select name="type" class="form-control" style="width:180px;">
        <option value="">All Inquiry Types</option>
        <option value="advertise" {{ request('type') === 'advertise' ? 'selected' : '' }}>Advertise / Media Kit</option>
        <option value="contact" {{ request('type') === 'contact' ? 'selected' : '' }}>Contact Desk</option>
      </select>

      <select name="status" class="form-control" style="width:160px;">
        <option value="">All Statuses</option>
        @foreach(\App\Models\Inquiry::STATUSES as $sKey => $sLabel)
          <option value="{{ $sKey }}" {{ request('status') === $sKey ? 'selected' : '' }}>{{ $sLabel }}</option>
        @endforeach
      </select>

      <button type="submit" class="btn btn-dark"><i class="fa-solid fa-filter"></i> Filter</button>
      @if(request()->anyFilled(['search', 'type', 'status']))
        <a href="{{ route('admin.inquiries.index') }}" class="btn btn-secondary">Clear</a>
      @endif
    </form>

    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Sender</th>
            <th>Type &amp; Topic</th>
            <th>Location / Edition</th>
            <th>Received</th>
            <th>Status</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($inquiries as $inq)
            <tr>
              <td>
                <div style="font-weight:700; color:var(--text-dark);">{{ $inq->fullName() }}</div>
                <div style="font-size:12px; color:var(--text-muted);">
                  {{ $inq->email }}
                  @if($inq->company) · <strong>{{ $inq->company }}</strong>@endif
                </div>
              </td>
              <td>
                <span class="badge" style="background:{{ $inq->type === 'advertise' ? '#fef2f2' : '#f1f5f9' }}; color:{{ $inq->type === 'advertise' ? 'var(--primary)' : '#334155' }};">
                  {{ $inq->type === 'advertise' ? 'Advertise' : 'Contact' }}
                </span>
                <div style="font-size:12px; color:var(--text-dark); margin-top:4px;">{{ $inq->topic }}</div>
              </td>
              <td style="font-size:12px; color:var(--text-muted);">
                {{ $inq->city?->name ?? 'All-India' }}
                @if($inq->country_or_city)
                  <div>{{ $inq->country_or_city }}</div>
                @endif
              </td>
              <td style="font-size:12px; color:var(--text-muted);">
                {{ $inq->created_at->diffForHumans() }}
              </td>
              <td>
                <span class="badge {{ $inq->status === 'new' ? 'badge-danger' : ($inq->status === 'replied' ? 'badge-success' : 'badge-info') }}">
                  {{ \App\Models\Inquiry::STATUSES[$inq->status] ?? ucfirst($inq->status) }}
                </span>
              </td>
              <td style="text-align:right; white-space:nowrap;">
                <a href="{{ route('admin.inquiries.show', $inq->id) }}" class="btn btn-primary btn-sm">
                  <i class="fa-solid fa-eye"></i> View
                </a>
                <form action="{{ route('admin.inquiries.destroy', $inq->id) }}" method="POST" style="display:inline;" data-confirm="Delete this inquiry?">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-danger btn-sm" title="Delete inquiry" aria-label="Delete inquiry from {{ $inq->fullName() }}"><i class="fa-solid fa-trash"></i></button>
                </form>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" style="text-align:center; padding:32px; color:var(--text-muted);">
                No inquiries received matching this filter yet.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div style="margin-top:16px;">
      {{ $inquiries->links() }}
    </div>
  </div>

@endsection
