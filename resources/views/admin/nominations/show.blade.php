@extends('layouts.admin')

@section('header_title', 'Nomination Review: ' . $nomination->nominee_name)

@section('content')

  <div style="display:grid; grid-template-columns:2fr 1.2fr; gap:24px; align-items:start;">
    
    <!-- Left Column: Full Nomination Details -->
    <div>
      <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; border-bottom:1px solid var(--border-color); padding-bottom:18px; margin-bottom:20px;">
          <div>
            <span class="badge" style="background:#f4f4f7; color:#333; margin-bottom:6px;">
              {{ $nomination->category->name ?? 'Category Unspecified' }}
            </span>
            <h1 style="font-size:24px; font-weight:800; color:var(--text-dark); margin:0;">
              {{ $nomination->nominee_name }}
            </h1>
            <div style="font-size:14px; color:var(--text-muted); margin-top:4px;">
              {{ $nomination->nominee_profession }} · <strong>{{ $nomination->nominee_city }}</strong>
            </div>
          </div>
          <div>
            @if($nomination->status === 'pending')
              <span class="badge badge-danger" style="font-size:13px; padding:6px 12px;">Pending Review</span>
            @elseif($nomination->status === 'approved')
              <span class="badge badge-success" style="font-size:13px; padding:6px 12px;">Approved</span>
            @elseif($nomination->status === 'converted')
              <span class="badge badge-info" style="font-size:13px; padding:6px 12px;">Converted to Profile</span>
            @else
              <span class="badge badge-warning" style="font-size:13px; padding:6px 12px;">{{ ucfirst($nomination->status) }}</span>
            @endif
          </div>
        </div>

        <h3 style="font-size:12px; font-weight:800; letter-spacing:1px; text-transform:uppercase; color:var(--text-muted); margin-bottom:12px;">
          Nomination Narrative &amp; Justification
        </h3>
        <div style="background:#f9f9fb; border:1px solid var(--border-color); border-radius:8px; padding:18px; line-height:1.7; font-size:14px; white-space:pre-line; margin-bottom:24px;">
          {{ $nomination->nominee_description }}
        </div>

        @if($nomination->nominee_website)
          @php $safeNomineeUrl = \App\Support\HtmlSanitizer::safeUrl($nomination->nominee_website); @endphp
          <div style="margin-bottom:24px;">
            <strong style="font-size:12px; text-transform:uppercase; color:var(--text-muted);">Website / Social Link:</strong>
            <div style="margin-top:4px;">
              @if($safeNomineeUrl)
                <a href="{{ $safeNomineeUrl }}" target="_blank" rel="noopener noreferrer" style="color:var(--primary); font-weight:600;">
                  {{ $nomination->nominee_website }} <i class="fa-solid fa-arrow-up-right-from-square" style="font-size:11px;"></i>
                </a>
              @else
                <span style="color:var(--text-muted);">{{ $nomination->nominee_website }}</span>
              @endif
            </div>
          </div>
        @endif

        @if($nomination->nominee_image_path)
          @php
            $docUrl = route('admin.nominations.document', $nomination->id);
            $isPdfAttachment = strtolower(pathinfo((string) $nomination->nominee_image_path, PATHINFO_EXTENSION)) === 'pdf';
          @endphp
          <div style="margin-bottom:24px;">
            <strong style="font-size:12px; text-transform:uppercase; color:var(--text-muted); display:block; margin-bottom:8px;">Supporting Attachment:</strong>
            @if($isPdfAttachment)
              <a href="{{ $docUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-file-pdf"></i> Open Supporting PDF Document
              </a>
            @else
              <img src="{{ $docUrl }}" alt="Nomination supporting image" style="max-width:100%; max-height:280px; object-fit:cover; border-radius:8px; border:1px solid var(--border-color); display:block; margin-bottom:8px;">
              <a href="{{ $docUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-download"></i> View Full Attachment
              </a>
            @endif
          </div>
        @endif

        @if(!empty($nomination->custom_answers) && is_array($nomination->custom_answers))
          <h3 style="font-size:12px; font-weight:800; letter-spacing:1px; text-transform:uppercase; color:var(--text-muted); margin-bottom:12px; border-top:1px solid var(--border-color); padding-top:20px;">
            Custom Form Responses
          </h3>
          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:14px; margin-bottom:24px;">
            @foreach($nomination->custom_answers as $ans)
              <div style="background:#f9fafb; border:1px solid var(--border-color); border-radius:6px; padding:12px;">
                <div style="font-size:11px; font-weight:700; color:var(--text-muted); text-transform:uppercase; margin-bottom:4px;">
                  {{ $ans['label'] ?? $ans['key'] ?? 'Field' }}
                </div>
                <div style="font-size:13px; color:var(--text-dark); word-break:break-word;">
                  @if(($ans['type'] ?? '') === 'file' && !empty($ans['value']) && !empty($ans['key']))
                    <a href="{{ route('admin.nominations.document', ['id' => $nomination->id, 'field' => $ans['key']]) }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">
                      <i class="fa-solid fa-paperclip"></i> Open Uploaded File
                    </a>
                  @else
                    {{ $ans['value'] ?? '—' }}
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        @endif

        <!-- Nominator Info -->
        <h3 style="font-size:12px; font-weight:800; letter-spacing:1px; text-transform:uppercase; color:var(--text-muted); margin-bottom:12px; border-top:1px solid var(--border-color); padding-top:20px;">
          Submitted By
        </h3>
        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px; font-size:13px;">
          <div>
            <div style="color:var(--text-muted); font-size:11px; text-transform:uppercase;">Nominator Name</div>
            <strong style="color:var(--text-dark);">{{ $nomination->nominator_name }}</strong>
          </div>
          <div>
            <div style="color:var(--text-muted); font-size:11px; text-transform:uppercase;">Email</div>
            <a href="mailto:{{ $nomination->nominator_email }}" style="color:var(--primary); font-weight:600;">{{ $nomination->nominator_email }}</a>
          </div>
          <div>
            <div style="color:var(--text-muted); font-size:11px; text-transform:uppercase;">Phone</div>
            <strong style="color:var(--text-dark);">{{ $nomination->nominator_phone ?? 'Not provided' }}</strong>
          </div>
        </div>

      </div>

      <!-- Legal & Consent Verification (Page 16 of Handover PDF) -->
      @php
        $consentChecks = [
          ['ok' => (bool) $nomination->consent_accuracy, 'label' => 'Confirmed accuracy of submitted materials'],
          ['ok' => (bool) $nomination->consent_sharing, 'label' => 'Confirmed permission to share media and documentation'],
          ['ok' => (bool) $nomination->consent_editorial, 'label' => 'Consented to editorial review and verification contact'],
          ['ok' => (bool) $nomination->consent_no_payment, 'label' => 'Acknowledged that editorial recognition cannot be purchased'],
          ['ok' => (bool) $nomination->consent_terms, 'label' => 'Agreed to Privacy Policy and editorial terms'],
        ];
      @endphp
      <div class="card">
        <h2 class="card-title" style="margin-bottom:16px;">Verified Consent &amp; Commitments</h2>
        <div style="display:flex; flex-direction:column; gap:10px; font-size:13px;">
          @foreach($consentChecks as $chk)
            <div style="display:flex; align-items:center; gap:10px; color:{{ $chk['ok'] ? '#15803d' : '#b45309' }};">
              <i class="fa-solid {{ $chk['ok'] ? 'fa-circle-check' : 'fa-circle-xmark' }}"></i>
              <span>{{ $chk['label'] }}@if(!$chk['ok']) <em style="color:var(--text-muted);">(Not recorded)</em>@endif</span>
            </div>
          @endforeach
        </div>
      </div>
    </div>

    <!-- Right Column: Status & Conversion Workflow -->
    <div>
      @php $canManageNom = Auth::user() && Auth::user()->hasPermission('nominations.manage'); @endphp
      
      @if($canManageNom)
      <!-- One-Click Convert to Profile -->
      <div class="card" style="border:2px solid var(--primary); background:#fffdfd;">
        <h2 class="card-title" style="color:var(--primary); margin-bottom:10px;">
          <i class="fa-solid fa-wand-magic-sparkles"></i> Convert to Profile
        </h2>
        <p style="font-size:13px; color:var(--text-dark); line-height:1.5; margin-bottom:18px;">
          Approved this nomination? Automatically generate a complete People profile draft pre-filled with this nominee's details.
        </p>

        @if($nomination->converted_to_person_id)
          <div class="alert alert-info" style="margin-bottom:0;">
            <i class="fa-solid fa-circle-info"></i>
            <div>
              Already converted!
              @if(Auth::user()?->hasPermission('people.edit'))
                <a href="{{ route('admin.people.edit', $nomination->converted_to_person_id) }}" style="font-weight:700; text-decoration:underline;">
                  View Created Profile →
                </a>
              @else
                <a href="{{ url('/person/' . ($nomination->convertedPerson?->slug ?: $nomination->converted_to_person_id)) }}" target="_blank" rel="noopener noreferrer" style="font-weight:700; text-decoration:underline;">
                  View Profile →
                </a>
              @endif
            </div>
          </div>
        @else
          <form action="{{ route('admin.nominations.convert', $nomination->id) }}" method="POST">
            @csrf
            <input type="hidden" name="type" value="icon">

            <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center; padding:12px;">
              <i class="fa-solid fa-user-plus"></i> Convert to Icon Profile
            </button>
          </form>
        @endif
      </div>

      <!-- Editorial Status & Notes -->
      <div class="card">
        <h2 class="card-title" style="margin-bottom:16px;">Editorial Decision &amp; Notes</h2>

        <form action="{{ route('admin.nominations.status', $nomination->id) }}" method="POST">
          @csrf

          <div class="form-group">
            <label class="form-label" for="status_select">Review Status *</label>
            <select name="status" id="status_select" class="form-control" style="font-weight:700;">
              <option value="pending" {{ $nomination->status === 'pending' ? 'selected' : '' }}>Pending Review</option>
              <option value="reviewed" {{ $nomination->status === 'reviewed' ? 'selected' : '' }}>Under Review</option>
              <option value="approved" {{ $nomination->status === 'approved' ? 'selected' : '' }}>Approved</option>
              <option value="rejected" {{ $nomination->status === 'rejected' ? 'selected' : '' }}>Rejected</option>
              <option value="converted" {{ $nomination->status === 'converted' ? 'selected' : '' }}>Converted to Profile</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="admin_notes">Internal Editorial Notes</label>
            <textarea name="admin_notes" id="admin_notes" rows="4" class="form-control" placeholder="Add confidential verification notes, contact log, or reasons for decision...">{{ old('admin_notes', $nomination->admin_notes) }}</textarea>
          </div>

          <button type="submit" class="btn btn-dark" style="width:100%; justify-content:center; padding:11px;">
            <i class="fa-solid fa-save"></i> Save Status &amp; Notes
          </button>
        </form>

        <div style="border-top:1px solid var(--border-color); padding-top:16px; margin-top:20px; display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
          <a href="{{ route('admin.nominations.index') }}" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-arrow-left"></i> Back to Inbox
          </a>

          @if($canManageNom)
            <div style="display:flex; gap:8px; align-items:center;">
              <a href="{{ route('admin.nominations.edit', $nomination->id) }}" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-pen-to-square"></i> Edit Details
              </a>
              <form action="{{ route('admin.nominations.destroy', $nomination->id) }}" method="POST" data-confirm="Permanently delete this nomination?">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn-sm">
                  <i class="fa-solid fa-trash"></i> Delete
                </button>
              </form>
            </div>
          @endif
        </div>
      </div>
      @else
        <div class="card">
          <a href="{{ route('admin.nominations.index') }}" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-arrow-left"></i> Back to Inbox
          </a>
        </div>
      @endif

    </div>

  </div>

@endsection
