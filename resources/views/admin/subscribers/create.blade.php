@extends('layouts.admin')

@section('header_title', 'Add Newsletter Subscriber')

@section('content')

  <div class="card" style="max-width:680px;">
    <div class="card-header">
      <div>
        <h2 class="card-title">Add Subscriber</h2>
        <div class="form-text">Add a verified reader or contributor to CityIcons dispatch updates.</div>
      </div>
      <a href="{{ route('admin.subscribers.index') }}" class="btn btn-secondary btn-sm">Back to List</a>
    </div>

    <form action="{{ route('admin.subscribers.store') }}" method="POST">
      @csrf

      <div class="form-group">
        <label class="form-label" for="email">Email Address *</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" required class="form-control" placeholder="reader@example.com">
      </div>

      <div class="form-group">
        <label class="form-label" for="name">Subscriber Name</label>
        <input type="text" id="name" name="name" value="{{ old('name') }}" class="form-control" placeholder="Optional full name">
      </div>

      <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
        <div class="form-group">
          <label class="form-label" for="city_id">City Edition</label>
          <select id="city_id" name="city_id" class="form-control">
            @if($userHasAllCities ?? true)
              <option value="">All-India / National</option>
            @endif
            @foreach($cities as $city)
              <option value="{{ $city->id }}" {{ old('city_id', $selectedCityId) == $city->id ? 'selected' : '' }}>
                {{ $city->name }} ({{ $city->state }})
              </option>
            @endforeach
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="source">Acquisition Source *</label>
          <select id="source" name="source" class="form-control">
            @foreach($sources as $key => $label)
              <option value="{{ $key }}" {{ old('source', 'other') === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="form-group">
        <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
          <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} style="accent-color:var(--primary); width:18px; height:18px;">
          <span style="font-size:13px; font-weight:600;">Active Subscriber (receives story dispatches)</span>
        </label>
      </div>

      <div style="display:flex; gap:10px; margin-top:20px;">
        <button type="submit" class="btn btn-primary" style="padding:10px 24px;">
          <i class="fa-solid fa-plus"></i> Add Subscriber
        </button>
        <a href="{{ route('admin.subscribers.index') }}" class="btn btn-secondary">Cancel</a>
      </div>
    </form>
  </div>

@endsection
