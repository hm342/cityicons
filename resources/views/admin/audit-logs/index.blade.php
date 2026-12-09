@extends('layouts.admin')

@section('header_title', 'Security & Editorial Audit Log')

@section('content')

  <div class="card" style="margin-bottom:20px;">
    <div class="card-header" style="flex-wrap:wrap; gap:12px;">
      <div>
        <h2 class="card-title"><i class="fa-solid fa-clock-rotate-left" style="color:var(--primary); margin-right:8px;"></i> Security &amp; Editorial Audit Log</h2>
        <div class="form-text">Append-only trail of authentication events, privilege changes, editorial publishing, and deletions.</div>
      </div>
    </div>

    <div class="card-body">
      <form method="GET" action="{{ route('admin.audit-logs.index') }}" style="display:flex; flex-wrap:wrap; gap:12px; align-items:flex-end;">
        <div style="flex:1; min-width:180px;">
          <label class="form-label" for="audit-action-filter">Action</label>
          <input id="audit-action-filter" type="text" name="action" class="form-control" value="{{ request('action') }}" placeholder="e.g. auth.login, user.updated">
        </div>
        <div style="min-width:160px;">
          <label class="form-label" for="audit-user-filter">Team Member</label>
          <select id="audit-user-filter" name="user_id" class="form-control">
            <option value="">All users</option>
            @foreach($users as $u)
              <option value="{{ $u->id }}" {{ (string) request('user_id') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
            @endforeach
          </select>
        </div>
        <div style="min-width:160px;">
          <label class="form-label" for="audit-resource-filter">Resource</label>
          <select id="audit-resource-filter" name="resource_type" class="form-control">
            <option value="">All resources</option>
            @foreach($resourceTypes as $type)
              <option value="{{ $type }}" {{ request('resource_type') === $type ? 'selected' : '' }}>{{ ucfirst($type) }}</option>
            @endforeach
          </select>
        </div>
        <div style="min-width:150px;">
          <label class="form-label" for="audit-city-filter">City</label>
          <select id="audit-city-filter" name="city_id" class="form-control">
            <option value="">All cities</option>
            @foreach($cities as $c)
              <option value="{{ $c->id }}" {{ (string) request('city_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
            @endforeach
          </select>
        </div>
        <div style="display:flex; gap:8px;">
          <button type="submit" class="btn btn-primary btn-sm">Filter</button>
          @if(request()->hasAny(['action', 'user_id', 'resource_type', 'city_id']))
            <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-secondary btn-sm">Reset</a>
          @endif
        </div>
      </form>
    </div>

    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Timestamp</th>
            <th>Actor</th>
            <th>Action</th>
            <th>Resource</th>
            <th>City</th>
            <th>IP Address</th>
            <th>Details</th>
          </tr>
        </thead>
        <tbody>
          @forelse($logs as $log)
            <tr>
              <td style="white-space:nowrap; font-size:12px;">
                {{ $log->created_at ? $log->created_at->format('Y-m-d H:i:s') : '—' }}
              </td>
              <td>
                <strong>{{ $log->actor_name ?: ($log->user?->name ?? 'System / Guest') }}</strong>
                @if($log->user_id)
                  <div class="form-text">#{{ $log->user_id }}</div>
                @endif
              </td>
              <td>
                <span class="badge badge-dark">{{ $log->action }}</span>
              </td>
              <td style="font-size:13px;">
                @if($log->resource_type)
                  <span>{{ $log->resource_type }}</span>@if($log->resource_id)<span class="form-text"> #{{ $log->resource_id }}</span>@endif
                @else
                  <span class="form-text">—</span>
                @endif
              </td>
              <td>
                {{ $log->city?->name ?? 'National' }}
              </td>
              <td style="font-size:12px; font-family:monospace;">
                {{ $log->ip_address ?: '—' }}
              </td>
              <td style="font-size:12px; max-width:280px; word-break:break-word;">
                @if(!empty($log->metadata))
                  <code>{{ json_encode($log->metadata, JSON_UNESCAPED_SLASHES) }}</code>
                @else
                  <span class="form-text">—</span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" style="text-align:center; padding:32px; color:var(--text-muted);">
                No audit log events match the current filter criteria.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  @if($logs->hasPages())
    <div style="margin-top:16px;">
      {{ $logs->links() }}
    </div>
  @endif

@endsection
