@props([
  'cities' => collect(),
  'selectedCityId' => null,
  'allowNational' => true,
  'nationalLabel' => 'National / All Cities',
  'required' => false,
  'id' => 'city_id',
])

@php
  $canAllCities = $userHasAllCities ?? (Auth::user()?->hasAllCitiesAccess() ?? true);
  $pinnedCity = $activeAdminCity ?? null;
  $currentVal = old('city_id', $selectedCityId);
@endphp

<div class="form-group">
  <label class="form-label" for="{{ $id }}">
    City Edition {{ $required ? '*' : '' }}
  </label>

  @if($pinnedCity && ($canAllCities || $cities->count() <= 1))
    <div style="background:#fef2f2; border:1px solid #fecaca; border-radius:8px; padding:10px 12px; display:flex; align-items:center; justify-content:space-between; gap:8px;">
      <div style="display:flex; align-items:center; gap:8px;">
        <i class="fas fa-city" style="color:var(--primary);"></i>
        <div>
          <div style="font-size:13px; font-weight:700; color:#1a1a1e;">{{ $pinnedCity->name }}</div>
          <div style="font-size:11px; color:#7f1d1d;">{{ $canAllCities ? 'Pinned by workspace' : 'Assigned city' }}</div>
        </div>
      </div>
      <input type="hidden" id="{{ $id }}" name="city_id" value="{{ $pinnedCity->id }}">
      @if($canAllCities)
        <a href="{{ route('admin.switch-city', 'all') }}" style="font-size:11px; color:#2563eb; font-weight:600; text-decoration:underline; white-space:nowrap;">Change</a>
      @endif
    </div>
  @elseif(!$canAllCities && $cities->count() <= 1)
    @php $singleCity = $cities->first(); @endphp
    <div style="background:#f8fafc; border:1px solid var(--border-color); border-radius:8px; padding:10px 12px; display:flex; align-items:center; gap:8px;">
      <i class="fa-solid fa-lock" style="color:var(--primary);"></i>
      <span style="font-size:13px; font-weight:700; color:var(--text-dark);">{{ $singleCity?->name ?? 'Assigned City' }}</span>
      <input type="hidden" id="{{ $id }}" name="city_id" value="{{ $singleCity?->id }}">
    </div>
  @else
    <select id="{{ $id }}" name="city_id" class="form-control" {{ $required ? 'required' : '' }}>
      @if($canAllCities && $allowNational)
        <option value="" {{ ($currentVal === null || $currentVal === '') ? 'selected' : '' }}>{{ $nationalLabel }}</option>
      @elseif($required)
        <option value="">Select City</option>
      @endif
      @foreach($cities as $c)
        <option value="{{ $c->id }}" {{ (string) $currentVal === (string) $c->id ? 'selected' : '' }}>
          {{ $c->name }} ({{ $c->state }})
        </option>
      @endforeach
    </select>
  @endif
</div>
