@extends('layouts.admin')

@section('header_title', 'Edit Policy: ' . $policy['title'])

@section('content')

  <div class="admin-grid-2-1" style="display:grid; grid-template-columns:2fr 1fr; gap:24px; align-items:start;">
    <div>
      <form action="{{ route('admin.policies.update', $policy['slug']) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="card">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; margin-bottom:18px; flex-wrap:wrap;">
            <div>
              <h2 class="card-title" style="margin-bottom:2px;">{{ $policy['title'] }}</h2>
              <span style="font-size:12px; color:var(--text-muted); font-family:monospace;">/policies/{{ $policy['slug'] }}</span>
            </div>
            <div style="display:flex; gap:8px; align-items:center;">
              <a href="{{ url('/policies/' . $policy['slug']) }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-arrow-up-right-from-square"></i> View Live
              </a>
              <a href="{{ route('admin.policies.index') }}" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-arrow-left"></i> All Policies
              </a>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="title">Policy Heading Title *</label>
            <input type="text" id="title" name="title" value="{{ old('title', $policy['title']) }}" required class="form-control" style="font-weight:700;">
          </div>

          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="quill-editor">Policy Document Body *</label>
            <input type="hidden" name="content" id="body-input" value="{{ old('content', $policy['content']) }}">
            <div id="quill-editor" data-placeholder="Write policy paragraphs, headings, and bullet lists..." style="min-height:380px;">{!! old('content', $policy['content']) !!}</div>
            <div class="form-text" style="margin-top:8px;">
              HTML is automatically sanitized on save. Supported dynamic placeholders: <code>editorial@cityicons.in</code> (site contact email), <code>__GRIEVANCE_NAME__</code>, <code>__GRIEVANCE_EMAIL__</code>, <code>__OFFICE_ADDRESS__</code>.
            </div>
          </div>

          <div style="margin-top:20px; display:flex; gap:10px; flex-wrap:wrap;">
            <button type="submit" class="btn btn-primary" style="padding:12px 24px;">
              <i class="fa-solid fa-check"></i> Save Policy Changes
            </button>
            <a href="{{ route('admin.policies.index') }}" class="btn btn-secondary">Cancel</a>
          </div>
        </div>
      </form>
    </div>

    <div>
      <div class="card">
        <h2 class="card-title" style="margin-bottom:10px;">Policy Status &amp; Reset</h2>
        <p style="font-size:13px; color:var(--text-muted); line-height:1.5; margin-bottom:14px;">
          Status:
          @if($policy['is_customized'])
            <span class="badge badge-success">Custom Edited</span>
          @else
            <span class="badge badge-info">Using Default Text</span>
          @endif
        </p>

        @if($policy['is_customized'])
          <form action="{{ route('admin.policies.reset', $policy['slug']) }}" method="POST" data-confirm="Restore default text for {{ $policy['default_title'] }}? Custom edits will be cleared.">
            @csrf
            <button type="submit" class="btn btn-danger btn-sm" style="width:100%; justify-content:center;">
              <i class="fa-solid fa-rotate-left"></i> Restore Default Copy
            </button>
          </form>
        @endif
      </div>

      <div class="card">
        <h2 class="card-title" style="margin-bottom:12px;">All 12 Policies</h2>
        <div style="display:flex; flex-direction:column; gap:6px;">
          @foreach($allPolicies as $item)
            <a href="{{ route('admin.policies.edit', $item['slug']) }}"
               class="btn btn-sm {{ $item['slug'] === $policy['slug'] ? 'btn-primary' : 'btn-secondary' }}"
               style="justify-content:space-between; text-align:left;">
              <span>{{ $item['title'] }}</span>
              @if($item['is_customized'])
                <span style="font-size:10px; opacity:0.85;">Edited</span>
              @endif
            </a>
          @endforeach
        </div>
      </div>
    </div>
  </div>

@endsection
