@extends('layouts.admin')

@section('header_title', 'Edit Subscriber: ' . $subscriber->email)

@section('content')

  <div class="card" style="max-width:680px;">
    <div class="card-header">
      <div>
        <h2 class="card-title">Edit Subscriber</h2>
        <div class="form-text">Update subscriber email, city assignment, source, or subscription status.</div>
      </div>
      <a href="{{ route('admin.subscribers.index') }}" class="btn btn-secondary btn-sm">Back to List</a>
    </div>

    <form action="{{ route('admin.subscribers.update', $subscriber->id) }}" method="POST">
      @csrf
      @method('PUT')

      <div class="form-group">
        <label class="form-label" for="email">Email Address *</label>
        <input type="email" id="email" name="email" value="{{ old('email', $subscriber->email) }}" required class="form-control">
      </div>

      <div class="form-group">
        <label class="form-label" for="name">Subscriber Name</label>
        <input type="text" id="name" name="name" value="{{ old('name', $subscriber->name) }}" class="form-control">
      </div>

      <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
        <div class="form-group">
          <label class="form-label" for="city_id">City Edition</label>
          <select id="city_id" name="city_id" class="form-control">
            @if($userHasAllCities ?? true)
              <option value="">All-India / National</option>
            @endif
            @foreach($cities as $city)
              <option value="{{ $city->id }}" {{ old('city_id', $subscriber->city_id) == $city->id ? 'selected' : '' }}>
                {{ $city->name }} ({{ $city->state }})
              </option>
            @endforeach
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="source">Acquisition Source *</label>
          <select id="source" name="source" class="form-control">
            @foreach($sources as $key => $label)
              <option value="{{ $key }}" {{ old('source', $subscriber->source) === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="form-group">
        <label style="display:flex; align-items:center; gap:10px; cursor:pointer;">
          <input type="checkbox" name="is_active" value="1" {{ old('is_active', $subscriber->is_active) ? 'checked' : '' }} style="accent-color:var(--primary); width:18px; height:18px;">
          <span style="font-size:13px; font-weight:600;">Active Subscriber (receives story dispatches)</span>
        </label>
      </div>

      <div style="display:flex; gap:10px; margin-top:20px;">
        <button type="submit" class="btn btn-primary" style="padding:10px 24px;">
          <i class="fa-solid fa-check"></i> Update Subscriber
        </button>
        <a href="{{ route('admin.subscribers.index') }}" class="btn btn-secondary">Cancel</a>
      </div>
    </form>
  </div>

@endsection
