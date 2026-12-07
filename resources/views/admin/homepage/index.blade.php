@extends('layouts.admin')

@section('header_title', 'All-India Homepage Builder')

@section('content')
  <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
    <p style="font-size:13px; color:var(--text-muted); margin:0;">
      Manage every dynamic section on the All-India National Homepage (<code>/</code>): add category feeds (e.g. Beauty), hero banners, city editions, people, magazine shelves, or custom editorial blocks.
    </p>
    <div style="display:flex; gap:8px;">
      <a href="{{ url('/') }}" target="_blank" class="btn btn-secondary btn-sm">
        <i class="fa-solid fa-arrow-up-right-from-square"></i> Preview Homepage
      </a>
      <a href="{{ route('admin.categories.index') }}" class="btn btn-secondary btn-sm">
        <i class="fa-solid fa-tags"></i> Manage Categories
      </a>
      <a href="{{ route('admin.settings.index') }}" class="btn btn-secondary btn-sm">
        <i class="fa-solid fa-sliders"></i> Brand &amp; Cities Settings
      </a>
    </div>
  </div>

  <!-- National Category Main Menu Selector -->
  @php $globalMenuCats = $categories->whereNull('city_id'); @endphp
  @if($globalMenuCats->isNotEmpty())
    <div class="card" style="margin-bottom:20px;">
      <div class="card-header" style="margin-bottom:10px;">
        <div>
          <h2 class="card-title">National Main Menu Categories</h2>
          <div style="font-size:12px; color:var(--text-muted); margin-top:2px;">
            Toggle which categories appear in the All-India navigation menu. Clicking a category opens its multi-section hub (Articles, Blogs, Icons &amp; Magazine Editions across all cities).
          </div>
        </div>
        <span style="font-size:12px; font-weight:700; color:var(--primary);">{{ $globalMenuCats->where('show_in_menu', true)->count() }} Active in Menu</span>
      </div>
      <div style="display:flex; flex-wrap:wrap; gap:8px;">
        @foreach($globalMenuCats as $mCat)
          <form action="{{ route('admin.categories.toggle-menu', $mCat->id) }}" method="POST" style="display:inline;">
            @csrf
            <button
              type="submit"
              class="btn btn-sm {{ $mCat->show_in_menu ? 'btn-primary' : 'btn-secondary' }}"
              style="font-size:12px; gap:6px;"
            >
              <i class="fa-solid {{ $mCat->show_in_menu ? 'fa-check' : 'fa-plus' }}"></i>
              {{ $mCat->name }}
            </button>
          </form>
        @endforeach
      </div>
    </div>
  @endif

  <x-admin.sections-manager
    :sections="$sections"
    :storeRoute="route('admin.homepage.store')"
    :updateRoutePattern="route('admin.homepage.update', ['id' => '__ID__'])"
    :toggleRoutePattern="route('admin.homepage.toggle', ['id' => '__ID__'])"
    :moveRoutePattern="route('admin.homepage.move', ['id' => '__ID__'])"
    :destroyRoutePattern="route('admin.homepage.destroy', ['id' => '__ID__'])"
    :categories="$categories"
    :cities="$cities"
    :articles="$articles"
    heading="National Homepage Sections (Ordered Top-to-Bottom)"
  />
@endsection
