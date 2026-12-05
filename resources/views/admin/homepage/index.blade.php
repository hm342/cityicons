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
      <a href="{{ route('admin.settings.index') }}" class="btn btn-secondary btn-sm">
        <i class="fa-solid fa-sliders"></i> Brand &amp; Cities Settings
      </a>
    </div>
  </div>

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
