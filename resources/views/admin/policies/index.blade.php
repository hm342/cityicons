@extends('layouts.admin')

@section('header_title', 'Policy Control')

@section('content')

  <div class="card">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
      <div>
        <h2 class="card-title" style="margin-bottom:4px;">Editorial, Legal &amp; Compliance Policies</h2>
        <p style="font-size:13px; color:var(--text-muted); margin:0;">
          Edit any public policy document below. Updates publish immediately across <code>/policies/*</code> and every City Edition sub-page.
        </p>
      </div>
      <a href="{{ url('/policies/editorial') }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">
        <i class="fa-solid fa-arrow-up-right-from-square"></i> Preview Live Policies
      </a>
    </div>

    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Policy Title</th>
            <th>Public URL Slug</th>
            <th>Status</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @foreach($policies as $p)
            <tr>
              <td style="font-family:monospace; color:var(--text-muted);">{{ $p['num'] }}</td>
              <td>
                <strong style="color:var(--text-dark);">{{ $p['title'] }}</strong>
                @if($p['title'] !== $p['default_title'])
                  <div style="font-size:11px; color:var(--text-muted);">Default: {{ $p['default_title'] }}</div>
                @endif
              </td>
              <td>
                <a href="{{ url('/policies/' . $p['slug']) }}" target="_blank" rel="noopener noreferrer" style="color:var(--primary); font-family:monospace; font-size:12px;">
                  /policies/{{ $p['slug'] }}
                </a>
              </td>
              <td>
                @if($p['is_customized'])
                  <span class="badge badge-success">Custom Edited</span>
                @else
                  <span class="badge badge-info">Default Text</span>
                @endif
              </td>
              <td style="text-align:right; white-space:nowrap;">
                <a href="{{ url('/policies/' . $p['slug']) }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm" title="View Live">
                  <i class="fa-solid fa-eye"></i>
                </a>
                <a href="{{ route('admin.policies.edit', $p['slug']) }}" class="btn btn-primary btn-sm">
                  <i class="fa-solid fa-pen-to-square"></i> Edit Policy
                </a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

@endsection
