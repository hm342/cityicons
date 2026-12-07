@props([
  'ad' => null,
  'dark' => false,
  'delayed' => false,
  'delayMs' => 1500,
])

@if($ad)
  @php
    $hasOne = !empty($ad->image_one);
    $hasTwo = !empty($ad->image_two);
    $layoutMod = ($hasOne && $hasTwo)
        ? 'ci-ad-card--diptych'
        : (($hasOne || $hasTwo) ? 'ci-ad-card--single' : 'ci-ad-card--textonly');
    $adHref = route('ad.redirect', $ad->id);
  @endphp

  <aside
    class="ci-ad-band {{ $dark ? 'ci-ad-band--dark' : '' }} {{ $delayed ? 'ci-ad-band--delayed' : '' }}"
    @if($delayed) data-ad-delay="{{ (int) $delayMs }}" aria-hidden="true" @endif
    aria-label="Advertisement"
  >
    <div class="ci-ad-band__inner">
      <div class="vogue-container">
        <div class="ci-ad-kicker">Advertisement</div>

        <a
          href="{{ $adHref }}"
          class="ci-ad-card {{ $layoutMod }}"
          @if($ad->open_in_new_tab) target="_blank" rel="noopener sponsored" @else rel="sponsored" @endif
        >
          @if($hasOne)
            <div class="ci-ad-media">
              <img src="{{ $ad->image_one }}" alt="{{ $ad->brand_name }} Campaign" decoding="async">
            </div>
          @endif

          @if($hasTwo)
            <div class="ci-ad-media">
              <img src="{{ $ad->image_two }}" alt="{{ $ad->brand_name }} Showcase" decoding="async">
            </div>
          @endif

          <div class="ci-ad-brand-panel">
            @if(!empty($ad->logo_image))
              <img src="{{ $ad->logo_image }}" alt="{{ $ad->brand_name }}" class="ci-ad-logo">
            @else
              <div class="ci-ad-wordmark">{{ $ad->brand_name }}</div>
            @endif

            @if(!empty($ad->caption))
              <div class="ci-ad-caption">{{ $ad->caption }}</div>
            @endif

            <span class="ci-ad-cta">
              {{ $ad->cta_label ?: 'Explore' }} &rarr;
            </span>
          </div>
        </a>
      </div>
    </div>
  </aside>
@endif
