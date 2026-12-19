@extends('layouts.admin')

@section('header_title', 'Add New City Edition')

@section('content')

  <div style="max-width:800px;">
    <div class="card">
      <div class="card-header">
        <h2 class="card-title">Create City Edition</h2>
        <a href="{{ route('admin.cities.index') }}" class="btn btn-secondary btn-sm">
          <i class="fa-solid fa-arrow-left"></i> Back to Cities
        </a>
      </div>

      <form action="{{ route('admin.cities.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
          <div class="form-group">
            <label class="form-label" for="name">City Name *</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required class="form-control" placeholder="e.g. Pune, Hyderabad, Chandigarh">
          </div>
          <div class="form-group">
            <label class="form-label" for="slug">URL Slug (Optional)</label>
            <input type="text" id="slug" name="slug" value="{{ old('slug') }}" class="form-control" placeholder="e.g. pune (auto-generated if empty)">
            <div class="form-text">Will be accessible at: /your-slug</div>
          </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
          <div class="form-group">
            <label class="form-label" for="state">State / Region *</label>
            <input type="text" id="state" name="state" value="{{ old('state') }}" required class="form-control" placeholder="e.g. Maharashtra, Telangana, Punjab">
          </div>
          <div class="form-group">
            <label class="form-label" for="tagline">Official Tagline</label>
            <input type="text" id="tagline" name="tagline" value="{{ old('tagline') }}" class="form-control" placeholder="e.g. The Cultural Hub of Maharashtra">
          </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
          <div class="form-group">
            <label class="form-label" for="accent_color">Accent Color (Hex) *</label>
            <div style="display:flex; gap:10px; align-items:center;">
              <input type="color" id="accent_color" name="accent_color" value="{{ old('accent_color', '#E50914') }}" class="form-control" style="width:60px; height:42px; padding:4px;" onchange="document.getElementById('accent_hex').value = this.value">
              <input type="text" id="accent_hex" value="{{ old('accent_color', '#E50914') }}" class="form-control" style="flex:1;" readonly>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label" for="sort_order">Sort Order</label>
            <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', 11) }}" class="form-control" placeholder="e.g. 11">
          </div>
        </div>

        <!-- Hero Image & City Logo (Local Upload Only) -->
        <div style="border-top:1px solid var(--border-color); padding-top:20px; margin-top:10px; display:grid; grid-template-columns:1fr 1fr; gap:18px;">
          <div>
            <h3 style="font-size:13px; font-weight:700; text-transform:uppercase; margin-bottom:14px;">Hero Header Image</h3>
            <x-admin.image-upload
              name="hero_image_file"
              label="Upload City Hero Banner"
              helper="Recommended 1600×900px JPG, PNG, or WebP from your computer."
            />
          </div>
          <div>
            <h3 style="font-size:13px; font-weight:700; text-transform:uppercase; margin-bottom:14px;">City Logo</h3>
            <x-admin.image-upload
              name="logo_image_file"
              label="Upload City Logo (Auto Header &amp; Footer)"
              previewFit="contain"
              previewBg="dark"
              helper="Automatically trimmed to full size and converted to crisp white across this city's header, drawer, and footer."
            />
          </div>
        </div>

        <div style="border-top:1px solid var(--border-color); padding-top:16px; margin-top:20px; display:flex; flex-direction:column; gap:12px;">
          <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
            <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} style="accent-color:var(--primary); width:18px; height:18px;">
            <div>
              <strong style="font-size:13px;">Active City Edition</strong>
              <div class="form-text" style="margin:0;">Make this edition accessible via city routes and city switcher</div>
            </div>
          </label>

          <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
            <input type="checkbox" name="show_in_nav" value="1" {{ old('show_in_nav', true) ? 'checked' : '' }} style="accent-color:var(--primary); width:18px; height:18px;">
            <div>
              <strong style="font-size:13px;">Show in Nav Cities Box</strong>
              <div class="form-text" style="margin:0;">Include this city inside the bottom Cities Box of the full-screen navigation</div>
            </div>
          </label>

          <div class="admin-grid-2" style="padding-top:8px;">
            <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
              <input type="checkbox" name="show_on_home" value="1" {{ old('show_on_home', false) ? 'checked' : '' }} style="accent-color:var(--primary); width:18px; height:18px;">
              <div>
                <strong style="font-size:13px;">Feature Section on Homepage</strong>
                <div class="form-text" style="margin:0;">Display this city's Icons showcase on the All-India homepage</div>
              </div>
            </label>

            <div class="form-group" style="margin-bottom:0;">
              <label class="form-label" for="home_layout">Homepage Section Layout</label>
              <select id="home_layout" name="home_layout" class="form-control">
                <option value="grid" {{ old('home_layout', 'grid') === 'grid' ? 'selected' : '' }}>Sticky Lead + 6-Icon Grid</option>
                <option value="cinema" {{ old('home_layout') === 'cinema' ? 'selected' : '' }}>Cinema Banner + Carousel</option>
              </select>
            </div>
          </div>

          <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
            <input type="checkbox" name="is_flagship" value="1" {{ old('is_flagship', false) ? 'checked' : '' }} style="accent-color:var(--primary); width:18px; height:18px;">
            <div>
              <strong style="font-size:13px;">Flagship City Edition</strong>
              <div class="form-text" style="margin:0;">Mark as flagship edition across headers and footers</div>
            </div>
          </label>
        </div>

        <div style="margin-top:28px; display:flex; gap:12px;">
          <button type="submit" class="btn btn-primary" style="padding:12px 24px;">
            <i class="fa-solid fa-plus"></i> Create City Edition
          </button>
          <a href="{{ route('admin.cities.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
      </form>
    </div>
  </div>

@endsection
