@extends('layouts.admin')

@section('header_title', 'Inquiry: ' . $inquiry->fullName())

@section('content')

  <div style="display:grid; grid-template-columns:2fr 1.2fr; gap:24px; align-items:start;">
    <div class="card">
      <div style="border-bottom:1px solid var(--border-color); padding-bottom:16px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:flex-start;">
        <div>
          <span class="badge" style="background:{{ $inquiry->type === 'advertise' ? '#fef2f2' : '#f1f5f9' }}; color:{{ $inquiry->type === 'advertise' ? 'var(--primary)' : '#334155' }};">
            {{ \App\Models\Inquiry::TYPES[$inquiry->type] ?? ucfirst($inquiry->type) }}
          </span>
          <h1 style="font-size:22px; font-weight:800; margin:8px 0 4px;">{{ $inquiry->fullName() }}</h1>
          <div style="font-size:13px; color:var(--text-muted);">
            <a href="mailto:{{ $inquiry->email }}" style="color:var(--primary); font-weight:600;">{{ $inquiry->email }}</a>
            @if($inquiry->company) · {{ $inquiry->company }} @endif
            @if($inquiry->job_title) ({{ $inquiry->job_title }}) @endif
          </div>
        </div>
        <span class="badge badge-info">{{ \App\Models\Inquiry::STATUSES[$inquiry->status] ?? ucfirst($inquiry->status) }}</span>
      </div>

      <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:14px; margin-bottom:20px;">
        <div>
          <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase;">Topic</div>
          <strong>{{ $inquiry->topic ?? 'General' }}</strong>
        </div>
        <div>
          <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase;">City / Country</div>
          <strong>{{ $inquiry->country_or_city ?? ($inquiry->city?->name ?? 'All-India') }}</strong>
        </div>
        <div>
          <div style="font-size:11px; color:var(--text-muted); text-transform:uppercase;">Submitted</div>
          <strong>{{ $inquiry->created_at->format('M d, Y H:i') }}</strong>
        </div>
      </div>

      <h3 style="font-size:12px; font-weight:700; text-transform:uppercase; color:var(--text-muted); margin-bottom:8px;">Message</h3>
      <div style="background:#f9fafb; border:1px solid var(--border-color); border-radius:8px; padding:16px; line-height:1.7; white-space:pre-line; font-size:14px;">
        {{ $inquiry->message }}
      </div>
    </div>

    <div class="card">
      <h2 class="card-title" style="margin-bottom:16px;">Status &amp; Internal Notes</h2>
      <form action="{{ route('admin.inquiries.update', $inquiry->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="form-group">
          <label class="form-label" for="inq_status">Inquiry Status *</label>
          <select id="inq_status" name="status" class="form-control" style="font-weight:700;">
            @foreach(\App\Models\Inquiry::STATUSES as $sKey => $sLabel)
              <option value="{{ $sKey }}" {{ $inquiry->status === $sKey ? 'selected' : '' }}>{{ $sLabel }}</option>
            @endforeach
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="inq_notes">Internal Notes</label>
          <textarea id="inq_notes" name="admin_notes" rows="4" class="form-control">{{ old('admin_notes', $inquiry->admin_notes) }}</textarea>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">
          <i class="fa-solid fa-save"></i> Save Response Log
        </button>
      </form>

      <div style="margin-top:16px; padding-top:16px; border-top:1px solid var(--border-color); display:flex; justify-content:space-between;">
        <a href="{{ route('admin.inquiries.index') }}" class="btn btn-secondary btn-sm">
          <i class="fa-solid fa-arrow-left"></i> All Inquiries
        </a>
        <form action="{{ route('admin.inquiries.destroy', $inquiry->id) }}" method="POST" onsubmit="return confirm('Delete this inquiry?');">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn btn-danger btn-sm">Delete</button>
        </form>
      </div>
    </div>
  </div>

@endsection
