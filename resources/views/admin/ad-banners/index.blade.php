@extends('layouts.admin')

@section('header_title', 'Advertisement Banners')

@section('content')

  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title"><i class="fa-solid fa-rectangle-ad" style="color:var(--primary); margin-right:8px;"></i> Editorial Advertisement Banners</h2>
        <div class="form-text">
          Create Vogue-style 2-photo horizontal advertisement strips that rotate randomly across landing page placements. Clicking any banner tracks clicks and opens its advertisement page.
        </div>
      </div>
      @if(Auth::user() && Auth::user()->hasPermission('brands.manage'))
        <a href="{{ route('admin.ad-banners.create') }}" class="btn btn-primary btn-sm">
          <i class="fa-solid fa-plus"></i> Add Ad Banner
        </a>
      @endif
    </div>

    <div class="table-responsive">
      <table class="admin-table">
        <thead>
          <tr>
            <th style="width:120px;">Visuals</th>
            <th>Advertiser / Brand &amp; Copy</th>
            <th>Placement &amp; City</th>
            <th>Clicks</th>
            <th>Status</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($banners as $ad)
            <tr>
              <td>
                <div style="display:flex; gap:6px;">
                  @if($ad->image_one)
                    <img src="{{ $ad->image_one }}" alt="" style="width:50px; height:42px; object-fit:cover; border-radius:4px;">
                  @endif
                  @if($ad->image_two)
                    <img src="{{ $ad->image_two }}" alt="" style="width:50px; height:42px; object-fit:cover; border-radius:4px;">
                  @endif
                  @if(!$ad->image_one && !$ad->image_two)
                    <div style="width:50px; height:42px; background:#f1f2f6; border-radius:4px; display:flex; align-items:center; justify-content:center; color:#999;">
                      <i class="fa-solid fa-image"></i>
                    </div>
                  @endif
                </div>
              </td>
              <td>
                <strong style="font-size:14px; color:var(--text-dark);">{{ $ad->brand_name }}</strong>
                @if($ad->caption)
                  <div style="font-size:12px; color:var(--text-muted);">{{ $ad->caption }}</div>
                @endif
                <div style="font-size:11px; color:var(--primary); margin-top:2px;">
                  &rarr; {{ $ad->target_url ?: '/advertise (Default)' }}
                </div>
              </td>
              <td style="font-size:12px; color:var(--text-muted);">
                <div><strong>{{ $ad->city?->name ?? 'All Cities (National)' }}</strong></div>
                <div>{{ \App\Models\AdBanner::PLACEMENTS[$ad->placement] ?? ucfirst($ad->placement) }}</div>
              </td>
              <td>
                <span class="badge" style="background:#f1f5f9; color:#334155;">{{ number_format($ad->clicks_count) }}</span>
              </td>
              <td>
                @if($ad->is_active)
                  <span class="badge badge-success">Active</span>
                @else
                  <span class="badge" style="background:#f1f2f6; color:#666;">Paused</span>
                @endif
              </td>
              <td style="text-align:right; white-space:nowrap;">
                @if(Auth::user() && Auth::user()->hasPermission('brands.manage'))
                  <form action="{{ route('admin.ad-banners.toggle', $ad->id) }}" method="POST" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm">
                      {{ $ad->is_active ? 'Pause' : 'Activate' }}
                    </button>
                  </form>
                  <a href="{{ route('admin.ad-banners.edit', $ad->id) }}" class="btn btn-secondary btn-sm">
                    <i class="fa-solid fa-pen"></i> Edit
                  </a>
                  <form action="{{ route('admin.ad-banners.destroy', $ad->id) }}" method="POST" style="display:inline;" onsubmit="return confirm('Delete this ad banner?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
                  </form>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" style="text-align:center; padding:36px; color:var(--text-muted);">
                No advertisement banners created yet. Click <strong>Add Ad Banner</strong> to create your first Vogue-style horizontal ad strip.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

@endsection
