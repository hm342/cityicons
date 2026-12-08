@php
  $rawGaId = $siteSettings['google_analytics_id']
      ?? config('services.google.analytics_id')
      ?? env('GOOGLE_ANALYTICS_ID');

  $gaId = is_string($rawGaId) && preg_match('/^(G|UA|AW|DC)-[A-Za-z0-9-]+$/', trim($rawGaId))
      ? trim($rawGaId)
      : null;
@endphp

@if(!empty($gaId))
  <!-- Google tag (gtag.js) -->
  <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($gaId) }}"></script>
  <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', @js($gaId));
  </script>
@endif
