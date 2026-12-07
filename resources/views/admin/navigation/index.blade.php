@extends('layouts.admin')

@section('header_title', 'Landing Main Menu')

@section('content')
  @php
    $globalCategories = $categories->whereNull('city_id')->unique('slug')->values();
  @endphp

  <div style="display:grid; grid-template-columns:1.25fr 1fr; gap:24px; align-items:start;">
    <!-- 1. Landing Main Menu = Checkmark Selection on Categories -->
    <div class="card">
      <div class="card-header">
        <div>
          <h2 class="card-title"><i class="fa-solid fa-check-double" style="color:var(--primary); margin-right:8px;"></i> Landing Main Menu Categories</h2>
          <div class="form-text">Tick the categories you want to display in your website navigation menu. Nothing else needed.</div>
        </div>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-secondary btn-sm">
          <i class="fa-solid fa-plus"></i> Add Category
        </a>
      </div>

      <form action="{{ route('admin.navigation.menu-categories') }}" method="POST">
        @csrf

        @if($globalCategories->isEmpty())
          <div style="padding:28px; text-align:center; border:1px dashed var(--border-color); border-radius:8px; color:var(--text-muted); margin-bottom:18px;">
            No categories created yet. <a href="{{ route('admin.categories.index') }}" style="color:var(--primary); font-weight:700;">Create a category first &rarr;</a>
          </div>
        @else
          <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(165px, 1fr)); gap:10px; margin-bottom:20px;">
            @foreach($globalCategories as $cat)
              <label style="display:flex; align-items:center; gap:10px; padding:12px 14px; border:1px solid {{ $cat->show_in_menu ? 'var(--primary)' : 'var(--border-color)' }}; background:{{ $cat->show_in_menu ? '#fff5f5' : '#ffffff' }}; border-radius:8px; cursor:pointer; font-size:13px; font-weight:700;">
                <input
                  type="checkbox"
                  name="menu_category_ids[]"
                  value="{{ $cat->id }}"
                  {{ $cat->show_in_menu ? 'checked' : '' }}
                  style="accent-color:var(--primary); width:17px; height:17px; cursor:pointer;"
                >
                <span>{{ $cat->name }}</span>
              </label>
            @endforeach
          </div>
        @endif

        <div style="display:flex; gap:10px; align-items:center;">
          <button type="submit" class="btn btn-primary" style="padding:11px 24px;">
            <i class="fa-solid fa-check"></i> Save Main Menu
          </button>
          <a href="{{ url('/') }}" target="_blank" class="btn btn-secondary">
            <i class="fa-solid fa-arrow-up-right-from-square"></i> View Live Menu
          </a>
        </div>
      </form>
    </div>

    <!-- 2. Simple Cities Box Control -->
    <div class="card">
      <h2 class="card-title" style="margin-bottom:6px;"><i class="fa-solid fa-city" style="color:var(--primary); margin-right:8px;"></i> Explore Cities Box</h2>
      <div class="form-text" style="margin-bottom:16px;">Choose which cities appear inside the slide-out menu's Cities panel.</div>

      <form action="{{ route('admin.navigation.cities-box') }}" method="POST">
        @csrf

        <div class="form-group">
          <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:700;">
            <input type="checkbox" name="nav_show_cities_box" value="1" {{ ($settings['nav_show_cities_box'] ?? '1') === '1' ? 'checked' : '' }} style="accent-color:var(--primary);">
            <span>Show Cities Panel in Menu</span>
          </label>
        </div>

        <input type="hidden" name="nav_cities_box_title" value="{{ $settings['nav_cities_box_title'] ?? 'Explore Cities' }}">

        <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(145px, 1fr)); gap:8px; margin-bottom:20px;">
          @foreach($cities as $city)
            <label style="display:flex; align-items:center; gap:8px; padding:8px 10px; border:1px solid var(--border-color); border-radius:6px; cursor:pointer; font-size:12px; font-weight:600;">
              <input type="checkbox" name="city_nav_ids[]" value="{{ $city->id }}" {{ $city->show_in_nav ? 'checked' : '' }} style="accent-color:var(--primary);">
              <span>{{ $city->name }}</span>
              <input type="hidden" name="city_orders[{{ $city->id }}]" value="{{ $city->sort_order ?? 0 }}">
            </label>
          @endforeach
        </div>

        <button type="submit" class="btn btn-secondary" style="width:100%; justify-content:center;">
          <i class="fa-solid fa-check"></i> Save Cities List
        </button>
      </form>
    </div>
  </div>
@endsection
