@extends('layouts.admin')

@section('header_title', 'Upload Magazine')

@section('content')

  <div style="max-width:680px;">
    <div class="card">
      <div class="card-header">
        <div>
          <h2 class="card-title">New Magazine</h2>
          <div class="form-text">Upload the cover page image and PDF file. Everything else is handled automatically.</div>
        </div>
        <a href="{{ route('admin.magazine-editions.index') }}" class="btn btn-secondary btn-sm">
          <i class="fa-solid fa-arrow-left"></i> Back
        </a>
      </div>

      <form action="{{ route('admin.magazine-editions.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="is_active" value="1">
        @if($selectedCityId ?? null)
          <input type="hidden" name="city_id" value="{{ $selectedCityId }}">
        @endif

        <div class="form-group" style="margin-bottom:22px;">
          <x-admin.image-upload
            name="cover_image_file"
            label="1. Magazine Cover Page Image *"
            helper="Upload your magazine cover image (PNG, JPG, or WebP from your device)."
          />
        </div>

        <div style="border-top:1px solid var(--border-color); padding-top:20px;">
          <label class="form-label" style="margin-bottom:10px; display:block;">2. Magazine PDF File *</label>
          <x-admin.pdf-book-upload />
        </div>

        <div style="margin-top:24px; display:flex; gap:10px;">
          <button type="submit" class="btn btn-primary" style="padding:12px 26px;">
            <i class="fa-solid fa-check"></i> Publish Magazine
          </button>
          <a href="{{ route('admin.magazine-editions.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
      </form>
    </div>
  </div>

@endsection
