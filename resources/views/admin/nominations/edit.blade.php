@extends('layouts.admin')

@section('header_title', 'Edit Nomination: ' . $nomination->nominee_name)

@section('content')

  <form action="{{ route('admin.nominations.update', $nomination->id) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <div style="display:grid; grid-template-columns:2fr 1fr; gap:24px; align-items:start;">
      <div>
        <div class="card">
          <h2 class="card-title" style="margin-bottom:20px;">Nominee Details</h2>

          <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <div class="form-group">
              <label class="form-label" for="nominee_name">Nominee Full Name *</label>
              <input type="text" id="nominee_name" name="nominee_name" value="{{ old('nominee_name', $nomination->nominee_name) }}" required class="form-control">
            </div>

            <div class="form-group">
              <label class="form-label" for="nominee_city">City Edition *</label>
              <select id="nominee_city" name="nominee_city" required class="form-control">
                @php $cityMatched = false; @endphp
                @foreach($cities as $city)
                  @php
                    $isMatch = strcasecmp(old('nominee_city', $nomination->nominee_city), $city->name) === 0;
                    if ($isMatch) { $cityMatched = true; }
                  @endphp
                  <option value="{{ $city->name }}" {{ $isMatch ? 'selected' : '' }}>
                    {{ $city->name }} ({{ $city->state }})
                  </option>
                @endforeach
                @if(!$cityMatched && $nomination->nominee_city)
                  <option value="{{ $nomination->nominee_city }}" selected>{{ $nomination->nominee_city }}</option>
                @endif
              </select>
            </div>
          </div>

          <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <div class="form-group">
              <label class="form-label" for="nominee_profession">Profession / Role</label>
              <input type="text" id="nominee_profession" name="nominee_profession" value="{{ old('nominee_profession', $nomination->nominee_profession) }}" class="form-control">
            </div>

            <div class="form-group">
              <label class="form-label" for="nominee_category_id">Field / Category</label>
              <select id="nominee_category_id" name="nominee_category_id" class="form-control">
                <option value="">General / Unspecified</option>
                @foreach($categories as $cat)
                  <option value="{{ $cat->id }}" {{ old('nominee_category_id', $nomination->nominee_category_id) == $cat->id ? 'selected' : '' }}>
                    {{ $cat->name }}
                  </option>
                @endforeach
              </select>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="nominee_description">Nomination Narrative &amp; Achievements</label>
            <textarea id="nominee_description" name="nominee_description" rows="5" class="form-control">{{ old('nominee_description', $nomination->nominee_description) }}</textarea>
          </div>

          <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px;">
            <div class="form-group">
              <label class="form-label" for="nominee_social_instagram">Instagram</label>
              <input type="text" id="nominee_social_instagram" name="nominee_social_instagram" value="{{ old('nominee_social_instagram', $nomination->nominee_social_instagram) }}" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="nominee_social_linkedin">LinkedIn URL</label>
              <input type="url" id="nominee_social_linkedin" name="nominee_social_linkedin" value="{{ old('nominee_social_linkedin', $nomination->nominee_social_linkedin) }}" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="nominee_website">Website URL</label>
              <input type="url" id="nominee_website" name="nominee_website" value="{{ old('nominee_website', $nomination->nominee_website) }}" class="form-control">
            </div>
          </div>
        </div>

        <div class="card">
          <h2 class="card-title" style="margin-bottom:20px;">Nominator Details</h2>

          <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <div class="form-group">
              <label class="form-label" for="nominator_name">Nominator Name *</label>
              <input type="text" id="nominator_name" name="nominator_name" value="{{ old('nominator_name', $nomination->nominator_name) }}" required class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="nominator_email">Nominator Email *</label>
              <input type="email" id="nominator_email" name="nominator_email" value="{{ old('nominator_email', $nomination->nominator_email) }}" required class="form-control">
            </div>
          </div>

          <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <div class="form-group" style="margin-bottom:0;">
              <label class="form-label" for="nominator_phone">Phone Number</label>
              <input type="text" id="nominator_phone" name="nominator_phone" value="{{ old('nominator_phone', $nomination->nominator_phone) }}" class="form-control">
            </div>
            <div class="form-group" style="margin-bottom:0;">
              <label class="form-label" for="relationship_to_nominee">Relationship to Nominee</label>
              <input type="text" id="relationship_to_nominee" name="relationship_to_nominee" value="{{ old('relationship_to_nominee', $nomination->relationship_to_nominee) }}" class="form-control">
            </div>
          </div>
        </div>
      </div>

      <div>
        <div class="card">
          <h2 class="card-title" style="margin-bottom:16px;">Workflow &amp; Status</h2>

          <div class="form-group">
            <label class="form-label" for="status">Review Status *</label>
            <select id="status" name="status" class="form-control">
              <option value="pending" {{ old('status', $nomination->status) === 'pending' ? 'selected' : '' }}>Pending Review</option>
              <option value="reviewed" {{ old('status', $nomination->status) === 'reviewed' ? 'selected' : '' }}>Under Review</option>
              <option value="approved" {{ old('status', $nomination->status) === 'approved' ? 'selected' : '' }}>Approved</option>
              <option value="rejected" {{ old('status', $nomination->status) === 'rejected' ? 'selected' : '' }}>Rejected</option>
              <option value="converted" {{ old('status', $nomination->status) === 'converted' ? 'selected' : '' }}>Converted to Profile</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="admin_notes">Internal Editorial Notes</label>
            <textarea id="admin_notes" name="admin_notes" rows="4" class="form-control">{{ old('admin_notes', $nomination->admin_notes) }}</textarea>
          </div>

          @php
            $nomDocPath = (string) ($nomination->nominee_image_path ?? '');
            $nomIsPdf = $nomDocPath !== '' && str_ends_with(strtolower($nomDocPath), '.pdf');
            $nomDocUrl = $nomDocPath !== '' ? route('admin.nominations.document', $nomination->id) : null;
          @endphp
          @if($nomIsPdf && $nomDocUrl)
            <div style="margin-bottom:12px; padding:10px 12px; border:1px solid var(--border-color); border-radius:8px; background:#f8fafc; display:flex; align-items:center; justify-content:space-between; gap:10px;">
              <span style="font-size:12px; font-weight:600; color:var(--text-dark);"><i class="fa-solid fa-file-pdf" style="color:var(--primary); margin-right:6px;"></i>Supporting PDF attached</span>
              <a href="{{ $nomDocUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">Download PDF</a>
            </div>
          @endif
          <x-admin.image-upload name="nominee_image_file" label="Supporting Photo / Portrait" :currentImage="(!$nomIsPdf && $nomDocUrl) ? $nomDocUrl : null" helper="Upload to replace existing photo (max 5 MB)" />

          <div style="margin-top:20px; display:flex; gap:10px;">
            <button type="submit" class="btn btn-primary" style="flex:1; justify-content:center; padding:12px;">
              <i class="fa-solid fa-check"></i> Update Nomination
            </button>
            <a href="{{ route('admin.nominations.show', $nomination->id) }}" class="btn btn-secondary">Back</a>
          </div>
        </div>
      </div>
    </div>
  </form>

@endsection
