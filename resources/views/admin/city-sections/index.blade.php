@extends('layouts.admin')

@section('header_title', ($city ? $city->name . ' — ' : '') . 'City Page Sections & Nav Control')

@section('content')

  @if(!$city)
    <div class="card">
      <p style="margin:0; color:var(--text-muted);">No city edition available to configure.</p>
    </div>
  @else
    <div class="card">
      <div class="card-header">
        <div>
          <h2 class="card-title"><i class="fa-solid fa-layer-group" style="color:var(--primary); margin-right:8px;"></i> {{ $city->name }} Page Sections &amp; Section Navigation</h2>
          <div class="form-text">
            Choose which sections appear on <strong>/{{ $city->slug }}</strong>, rename their titles &amp; drawer navigation labels, and control their exact order. Disabled sections are hidden from both the page and its Section Navigation menu.
          </div>
        </div>

        <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
          @if($cities->count() > 1)
            <select class="form-control" style="width:auto;" onchange="if(window.switchAdminCity) { window.location.href = '{{ route('admin.city-sections.index') }}?city_id=' + this.value; }">
              @foreach($cities as $cOpt)
                <option value="{{ $cOpt->id }}" {{ $cOpt->id === $city->id ? 'selected' : '' }}>
                  Editing: {{ $cOpt->name }}
                </option>
              @endforeach
            </select>
          @endif
          <a href="{{ url('/' . $city->slug) }}" target="_blank" class="btn btn-secondary btn-sm">
            <i class="fa-solid fa-arrow-up-right-from-square"></i> View {{ $city->name }}
          </a>
        </div>
      </div>

      <form action="{{ route('admin.city-sections.update', $city->id) }}" method="POST">
        @csrf

        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th style="width:80px;">Show</th>
                <th style="width:80px;">In Nav</th>
                <th style="width:90px;">Order</th>
                <th>Section &amp; Nav Label</th>
                <th>Section Heading &amp; Description</th>
              </tr>
            </thead>
            <tbody>
              @foreach($sections as $key => $sec)
                <tr>
                  <td>
                    <input type="checkbox" name="sections[{{ $key }}][enabled]" value="1" {{ $sec['enabled'] ? 'checked' : '' }} style="accent-color:var(--primary); width:18px; height:18px;">
                  </td>
                  <td>
                    <input type="checkbox" name="sections[{{ $key }}][show_in_nav]" value="1" {{ $sec['show_in_nav'] ? 'checked' : '' }} style="accent-color:var(--primary); width:18px; height:18px;">
                  </td>
                  <td>
                    <input type="number" name="sections[{{ $key }}][order]" value="{{ $sec['order'] }}" min="1" max="50" class="form-control" style="padding:6px 10px;">
                  </td>
                  <td style="min-width:210px;">
                    <div style="font-size:11px; font-weight:700; text-transform:uppercase; color:var(--text-muted); margin-bottom:4px;">
                      {{ $sec['admin_label'] }} (<code>{{ $sec['anchor'] }}</code>)
                    </div>
                    <input type="text" name="sections[{{ $key }}][nav_label]" value="{{ $sec['nav_label'] }}" required class="form-control" style="padding:6px 10px; font-weight:700;">
                  </td>
                  <td style="min-width:300px;">
                    <input type="text" name="sections[{{ $key }}][title]" value="{{ $sec['title'] }}" required class="form-control" style="padding:6px 10px; font-weight:700; margin-bottom:6px;" placeholder="Section Heading">
                    <input type="text" name="sections[{{ $key }}][subtitle]" value="{{ $sec['subtitle'] }}" class="form-control" style="padding:6px 10px; font-size:12px;" placeholder="Subtitle / Description">
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <div style="margin-top:24px; display:flex; gap:12px;">
          <button type="submit" class="btn btn-primary" style="padding:11px 26px;">
            <i class="fa-solid fa-check"></i> Save {{ $city->name }} Section Layout
          </button>
        </div>
      </form>
    </div>
  @endif

@endsection
