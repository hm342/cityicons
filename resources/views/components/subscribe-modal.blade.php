@props(['city' => null])

@php
  $hasCity = !empty($city);
  $cId = $hasCity && is_object($city) ? $city->id : null;
  $cName = $hasCity ? (is_object($city) ? $city->name : ucfirst((string) $city)) : null;
@endphp

<!-- ══ SIMPLE SUBSCRIBE MODAL BOX ═════════════════════════════════ -->
<div class="ci-subscribe-modal" id="ci-subscribe-modal" role="dialog" aria-modal="true" aria-labelledby="ci-subscribe-title" aria-hidden="true">
  <div class="ci-subscribe-card">
    <button type="button" class="ci-subscribe-close" id="btn-close-subscribe" aria-label="Close subscribe dialog">&times;</button>

    <h2 class="ci-subscribe-title" id="ci-subscribe-title">
      {{ $hasCity ? 'Subscribe to ' . $cName . ' Stories' : 'Subscribe for New Stories' }}
    </h2>
    <p class="ci-subscribe-desc">
      Enter your email to receive instant notifications whenever a new post or editorial story is published.
    </p>

    <form action="{{ route('newsletter.submit') }}" method="POST" id="ci-subscribe-form" class="ci-subscribe-form">
      @csrf
      @if($cId)
        <input type="hidden" name="city_id" value="{{ $cId }}">
      @endif
      <input type="hidden" name="source" id="ci-subscribe-source" value="footer">

      <div class="ci-subscribe-input-row">
        <label for="ci-subscribe-email" class="sr-only">Email address</label>
        <input
          type="email"
          name="email"
          id="ci-subscribe-email"
          class="ci-subscribe-input"
          placeholder="Enter your email address..."
          autocomplete="email"
          required
        >
        <button type="submit" class="ci-subscribe-submit" id="ci-subscribe-submit">
          Subscribe
        </button>
      </div>

      <label class="ci-subscribe-consent">
        <input type="checkbox" name="privacy_consent" value="1" required>
        <span>
          I consent to receive story alerts from CityIcons under the <a href="{{ url('/policies/privacy') }}" target="_blank" rel="noopener">Privacy Policy</a> (unsubscribe anytime).
        </span>
      </label>

      <div id="ci-subscribe-feedback" class="ci-subscribe-feedback" role="status" aria-live="polite"></div>
    </form>
  </div>
</div>
