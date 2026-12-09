@php
  $rawGaId = $siteSettings['google_analytics_id']
      ?? config('services.google.analytics_id')
      ?? env('GOOGLE_ANALYTICS_ID');

  $gaId = is_string($rawGaId) && preg_match('/^(G|UA|AW|DC)-[A-Za-z0-9-]+$/', trim($rawGaId))
      ? trim($rawGaId)
      : null;
@endphp

@if(!empty($gaId))
  <!-- Google Consent Mode v2 (defaults denied; loads tag only on explicit visitor consent) -->
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('consent', 'default', {
      analytics_storage: 'denied',
      ad_storage: 'denied',
      ad_user_data: 'denied',
      ad_personalization: 'denied',
      wait_for_update: 500
    });
    window.ciEnableAnalytics = function () {
      if (window.__ciGaLoaded) {
        gtag('consent', 'update', { analytics_storage: 'granted' });
        return;
      }
      window.__ciGaLoaded = true;
      gtag('consent', 'update', { analytics_storage: 'granted' });
      var s = document.createElement('script');
      s.async = true;
      s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(@js($gaId));
      document.head.appendChild(s);
      gtag('js', new Date());
      gtag('config', @js($gaId), { anonymize_ip: true });
    };
    try {
      if (window.localStorage.getItem('ci_cookie_consent_v1') === 'all') {
        window.ciEnableAnalytics();
      }
    } catch (_) {}
  </script>
@endif
