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

        <div class="admin-grid-2">
          <div class="form-group">
            <label class="form-label" for="title">Edition Title *</label>
            <input type="text" id="title" name="title" value="{{ old('title', $edition->title) }}" required class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label" for="issue_number">Issue Number</label>
            <input type="number" id="issue_number" name="issue_number" min="1" value="{{ old('issue_number', $edition->issue_number) }}" class="form-control">
          </div>
        </div>

        <div class="admin-grid-2">
          <x-admin.city-field
            :cities="$cities"
            :selectedCityId="old('city_id', $edition->city_id)"
            nationalLabel="Select City Edition"
          />

          <div class="form-group">
            <label class="form-label" for="category_id">Category (Optional)</label>
            <select id="category_id" name="category_id" class="form-control">
              <option value="">General Issue</option>
              @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ (string) old('category_id', $edition->category_id) === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
              @endforeach
            </select>
          </div>
        </div>

        <div class="admin-grid-2">
          <div class="form-group">
            <label class="form-label" for="published_date">Published Date</label>
            <input type="date" id="published_date" name="published_date" value="{{ old('published_date', $edition->published_date ? \Illuminate\Support\Carbon::parse($edition->published_date)->format('Y-m-d') : '') }}" class="form-control">
          </div>
          <div class="form-group" style="display:flex; align-items:flex-end; padding-bottom:8px;">
            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600;">
              <input type="hidden" name="is_active" value="0">
              <input type="checkbox" name="is_active" value="1" {{ old('is_active', $edition->is_active) ? 'checked' : '' }} style="accent-color:var(--primary); width:16px; height:16px;">
              <span>Publish Active on Site</span>
            </label>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="description">Edition Description / Editor's Note</label>
          <textarea id="description" name="description" rows="2" class="form-control">{{ old('description', $edition->description) }}</textarea>
        </div>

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
