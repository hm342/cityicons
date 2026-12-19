@extends('layouts.admin')

@section('header_title', 'City Editions Network')

@section('content')

  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title"><i class="fa-solid fa-city" style="color:var(--primary); margin-right:8px;"></i> {{ $cities->count() }} Isolated City Editions</h2>
        <div class="form-text">
          Add new clean city editions (with zero shared data) or delete cities cleanly. Switch into any city workspace to populate its Icons and magazine issues.
        </div>
      </div>
      <div>
        <a href="{{ route('admin.cities.create') }}" class="btn btn-primary btn-sm">
          <i class="fa-solid fa-plus"></i> Add City Edition
        </a>
      </div>
    </div>

    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th style="width:74px;">Hero</th>
            <th>City &amp; State</th>
            <th>Tagline</th>
            <th>Isolated Volume</th>
            <th>Status</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($cities as $city)
            @php
              $totalItems = ($city->articles_count ?? 0) + ($city->people_count ?? 0) + ($city->brands_count ?? 0) + ($city->magazine_editions_count ?? 0);
            @endphp
            <tr style="{{ session('admin_city_id') == $city->id ? 'background:#fff8f8;' : '' }}">
              <td>
                @if($city->hero_image)
                  <img src="{{ $city->hero_image }}" alt="" style="width:62px; height:44px; object-fit:cover; border-radius:6px;">
                @else
                  <div style="width:62px; height:44px; background:#f1f2f6; border-radius:6px; display:flex; align-items:center; justify-content:center; color:#999;">
                    <i class="fa-solid fa-city"></i>
                  </div>
                @endif
              </td>
              <td>
                <strong style="color:var(--text-dark); font-size:14px;">{{ $city->name }}</strong>
                <span style="font-size:12px; color:var(--text-muted);">({{ $city->state }})</span>
                <div style="font-size:11px; color:var(--text-muted); margin-top:2px;">/{{ $city->slug }}</div>
                @if($city->is_flagship)
                  <span class="badge" style="background:#fef2f2; color:var(--primary); margin-top:4px;">Flagship</span>
                @endif
                @if(session('admin_city_id') == $city->id)
                  <span class="badge badge-success" style="margin-top:4px;"><i class="fa-solid fa-check"></i> Active Workspace</span>
                @endif
              </td>
              <td style="color:var(--text-muted); font-size:13px; font-style:italic;">
                {{ $city->tagline ? '"' . $city->tagline . '"' : '—' }}
              </td>
              <td>
                @if($totalItems === 0)
                  <span class="badge badge-info">Clean / Ready</span>
                  <div class="form-text" style="margin-top:3px;">0 shared items · Empty city</div>
                @else
                  <div style="font-size:12px; font-weight:700; color:var(--text-dark);">
                    {{ $city->people_count }} Icons
                  </div>
                  <div style="font-size:11px; color:var(--text-muted);">
                    {{ $city->magazine_editions_count ?? 0 }} Magazine · {{ $city->brands_count ?? 0 }} Partners
                  </div>
                @endif
                @if($city->logo_image)
                  <span class="badge badge-success" style="margin-top:4px;"><i class="fa-solid fa-image"></i> Custom Logo</span>
                @endif
              </td>
              <td>
                @if($city->is_active)
                  <span class="badge badge-success">Active</span>
                @else
                  <span class="badge badge-warning">Inactive</span>
                @endif
              </td>
              <td style="text-align:right; white-space:nowrap;">
                @if(session('admin_city_id') != $city->id)
                  <a href="{{ route('admin.switch-city', $city->id) }}" class="btn btn-sm" style="background:#e0f2fe; color:#0369a1;" title="Switch admin workspace to {{ $city->name }}">
                    <i class="fa-solid fa-arrow-right-arrow-left"></i> Workspace
                  </a>
                @endif
                <a href="{{ route('admin.cities.edit', $city->id) }}" class="btn btn-secondary btn-sm" title="Edit Edition">
                  <i class="fa-solid fa-pen-to-square"></i> Edit
                </a>
                <a href="{{ url('/' . $city->slug) }}" target="_blank" class="btn btn-secondary btn-sm" title="View Public City Page">
                  <i class="fa-solid fa-arrow-up-right-from-square"></i>
                </a>
                <form action="{{ route('admin.cities.destroy', $city->id) }}" method="POST" style="display:inline;" data-confirm="Delete {{ $city->name }} edition? All content isolated to {{ $city->name }} will also be removed/trashed cleanly.">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-danger btn-sm" title="Delete City Edition" aria-label="Delete {{ $city->name }}">
                    <i class="fa-solid fa-trash"></i>
                  </button>
                </form>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" style="text-align:center; padding:40px; color:var(--text-muted);">
                No city editions configured yet. <a href="{{ route('admin.cities.create') }}">Add your first city edition</a>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

@endsection
