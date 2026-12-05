@extends('layouts.admin')

@section('header_title', 'Create New Nomination')

@section('content')

  <form action="{{ route('admin.nominations.store') }}" method="POST" enctype="multipart/form-data">
    @csrf

    <div style="display:grid; grid-template-columns:2fr 1fr; gap:24px; align-items:start;">
      <div>
        <div class="card">
          <h2 class="card-title" style="margin-bottom:20px;">Nominee Details</h2>

          <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <div class="form-group">
              <label class="form-label" for="nominee_name">Nominee Full Name *</label>
              <input type="text" id="nominee_name" name="nominee_name" value="{{ old('nominee_name') }}" required class="form-control" placeholder="e.g. Meera Desai">
            </div>

            <div class="form-group">
              <label class="form-label" for="nominee_city">City Edition *</label>
              <select id="nominee_city" name="nominee_city" required class="form-control">
                <option value="">-- Select City --</option>
                @foreach($cities as $city)
                  <option value="{{ $city->name }}" {{ (old('nominee_city') === $city->name || (!old('nominee_city') && ($selectedCityId ?? null) == $city->id)) ? 'selected' : '' }}>
                    {{ $city->name }} ({{ $city->state }})
                  </option>
                @endforeach
              </select>
            </div>
          </div>

          <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <div class="form-group">
              <label class="form-label" for="nominee_profession">Profession / Role</label>
              <input type="text" id="nominee_profession" name="nominee_profession" value="{{ old('nominee_profession') }}" class="form-control" placeholder="e.g. Classical Architect">
            </div>

            <div class="form-group">
              <label class="form-label" for="nominee_category_id">Field / Category</label>
              <select id="nominee_category_id" name="nominee_category_id" class="form-control">
                <option value="">General / Unspecified</option>
                @foreach($categories as $cat)
                  <option value="{{ $cat->id }}" {{ old('nominee_category_id') == $cat->id ? 'selected' : '' }}>
                    {{ $cat->name }}
                  </option>
                @endforeach
              </select>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="nominee_description">Nomination Narrative &amp; Achievements</label>
            <textarea id="nominee_description" name="nominee_description" rows="5" class="form-control" placeholder="Describe verifiable impact, body of work, and community relevance...">{{ old('nominee_description') }}</textarea>
          </div>

          <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px;">
            <div class="form-group">
              <label class="form-label" for="nominee_social_instagram">Instagram</label>
              <input type="text" id="nominee_social_instagram" name="nominee_social_instagram" value="{{ old('nominee_social_instagram') }}" class="form-control" placeholder="@username">
            </div>
            <div class="form-group">
              <label class="form-label" for="nominee_social_linkedin">LinkedIn URL</label>
              <input type="url" id="nominee_social_linkedin" name="nominee_social_linkedin" value="{{ old('nominee_social_linkedin') }}" class="form-control" placeholder="https://linkedin.com/in/...">
            </div>
            <div class="form-group">
              <label class="form-label" for="nominee_website">Website URL</label>
              <input type="url" id="nominee_website" name="nominee_website" value="{{ old('nominee_website') }}" class="form-control" placeholder="https://...">
            </div>
          </div>
        </div>

        <div class="card">
          <h2 class="card-title" style="margin-bottom:20px;">Nominator Details</h2>

          <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <div class="form-group">
              <label class="form-label" for="nominator_name">Nominator Name *</label>
              <input type="text" id="nominator_name" name="nominator_name" value="{{ old('nominator_name', Auth::user()->name ?? '') }}" required class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="nominator_email">Nominator Email *</label>
              <input type="email" id="nominator_email" name="nominator_email" value="{{ old('nominator_email', Auth::user()->email ?? '') }}" required class="form-control">
            </div>
          </div>

          <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <div class="form-group" style="margin-bottom:0;">
              <label class="form-label" for="nominator_phone">Phone Number</label>
              <input type="text" id="nominator_phone" name="nominator_phone" value="{{ old('nominator_phone') }}" class="form-control" placeholder="+91 ...">
            </div>
            <div class="form-group" style="margin-bottom:0;">
              <label class="form-label" for="relationship_to_nominee">Relationship to Nominee</label>
              <input type="text" id="relationship_to_nominee" name="relationship_to_nominee" value="{{ old('relationship_to_nominee', 'Editorial Desk') }}" class="form-control">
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
              <option value="pending" {{ old('status', 'pending') === 'pending' ? 'selected' : '' }}>Pending Review</option>
              <option value="reviewed" {{ old('status') === 'reviewed' ? 'selected' : '' }}>Under Review</option>
              <option value="approved" {{ old('status') === 'approved' ? 'selected' : '' }}>Approved</option>
              <option value="rejected" {{ old('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="admin_notes">Internal Editorial Notes</label>
            <textarea id="admin_notes" name="admin_notes" rows="4" class="form-control" placeholder="Verification and desk review notes...">{{ old('admin_notes') }}</textarea>
          </div>

          <x-admin.image-upload name="nominee_image_file" label="Supporting Photo / Portrait" helper="Optional image (max 5 MB)" />

          <div style="margin-top:20px; display:flex; gap:10px;">
            <button type="submit" class="btn btn-primary" style="flex:1; justify-content:center; padding:12px;">
              <i class="fa-solid fa-check"></i> Save Nomination
            </button>
            <a href="{{ route('admin.nominations.index') }}" class="btn btn-secondary">Cancel</a>
          </div>
        </div>
      </div>
    </div>
  </form>

@endsection
