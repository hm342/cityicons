@extends('layouts.admin')

@section('header_title', 'Edit Magazine: ' . $edition->title)

@section('content')

  <div style="max-width:680px;">
    <div class="card">
      <div class="card-header">
        <div>
          <h2 class="card-title">Update Magazine Cover &amp; PDF</h2>
          <div class="form-text">{{ $edition->title }}</div>
        </div>
        <a href="{{ route('admin.magazine-editions.index') }}" class="btn btn-secondary btn-sm">
          <i class="fa-solid fa-arrow-left"></i> Back
        </a>
      </div>

      <form action="{{ route('admin.magazine-editions.update', $edition->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <input type="hidden" name="city_id" value="{{ $edition->city_id }}">
        <input type="hidden" name="issue_number" value="{{ $edition->issue_number }}">
        <input type="hidden" name="title" value="{{ $edition->title }}">
        <input type="hidden" name="is_active" value="{{ $edition->is_active ? '1' : '0' }}">

        <div class="form-group" style="margin-bottom:22px;">
          <x-admin.image-upload
            name="cover_image_file"
            label="1. Magazine Cover Page Image"
            :currentImage="$edition->cover_image"
            helper="Upload a cover image from your device."
          />
        </div>

        <div style="border-top:1px solid var(--border-color); padding-top:20px;">
          <label class="form-label" style="margin-bottom:10px; display:block;">2. Magazine PDF File</label>
          <x-admin.pdf-book-upload :existingPdf="$edition->pdf_path" :existingPageCount="$edition->page_count" />
        </div>

        <div style="margin-top:24px; display:flex; gap:10px;">
          <button type="submit" class="btn btn-primary" style="padding:12px 26px;">
            <i class="fa-solid fa-check"></i> Save Magazine
          </button>
          <a href="{{ route('admin.magazine-editions.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
      </form>
    </div>
  </div>

@endsection
