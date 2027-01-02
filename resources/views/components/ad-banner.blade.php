@props([
  'ad' => null,
  'dark' => false,
  'delayed' => false,
  'delayMs' => 1500,
  'autoHideMs' => 4000,
])

@if($ad)
  @php
    $imgOne = $ad->displayImageOne();
    $imgTwo = $ad->image_two;
    $hasOne = !empty($imgOne);
    $hasTwo = !empty($imgTwo);
    $layoutMod = ($hasOne && $hasTwo)
        ? 'ci-ad-card--diptych'
        : (($hasOne || $hasTwo) ? 'ci-ad-card--single' : 'ci-ad-card--textonly');
    $adHref = route('ad.redirect', $ad->id);
    $adTitle = $ad->displayBrandName();
    $adCaption = $ad->displayCaption();
    $adCta = $ad->displayCtaLabel();
  @endphp

  <aside
    class="ci-ad-band {{ $dark ? 'ci-ad-band--dark' : '' }} {{ $delayed ? 'ci-ad-band--delayed' : '' }}"
    @if($delayed) data-ad-delay="{{ (int) $delayMs }}" @endif
    @if((int) $autoHideMs > 0) data-ad-autohide="{{ (int) $autoHideMs }}" @endif
    aria-label="Advertisement"
  >
    <div class="ci-ad-band__inner">
      <div class="vogue-container">
        <div class="ci-ad-kicker">{{ $ad->isPaidArticle() ? 'Sponsored Story' : 'Advertisement' }}</div>

        <a
          href="{{ $adHref }}"
          class="ci-ad-card {{ $layoutMod }}"
          @if($ad->open_in_new_tab) target="_blank" rel="noopener sponsored" @else rel="sponsored" @endif
        >
          @if($hasOne)
            <div class="ci-ad-media">
              <img src="{{ $imgOne }}" alt="{{ $adTitle }}" decoding="async">
            </div>
          @endif

          @if($hasTwo)
            <div class="ci-ad-media">
              <img src="{{ $imgTwo }}" alt="{{ $adTitle }}" decoding="async">
            </div>
          @endif

          <div class="ci-ad-brand-panel">
            @if(!empty($ad->logo_image))
              <img src="{{ $ad->logo_image }}" alt="{{ $adTitle }}" class="ci-ad-logo">
            @else
              <div class="ci-ad-wordmark">{{ $adTitle }}</div>
            @endif

            @if(!empty($adCaption))
              <div class="ci-ad-caption">{{ $adCaption }}</div>
            @endif

            <span class="ci-ad-cta">
              {{ $adCta }} &rarr;
            </span>
          </div>
        </a>
      </div>
    </div>
  </aside>
@endif
