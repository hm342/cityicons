@php
  $siteTitle = ($siteSettings['site_name'] ?? 'CITYICONS')
    . (!empty($siteSettings['tagline']) ? ' — ' . $siteSettings['tagline'] : " — India's City Magazine");
@endphp
<x-layouts.app :title="$siteTitle" activeCity="home">
  @foreach($homepageSections ?? [] as $entry)
    <x-cms.section-renderer :section="$entry['section']" :data="$entry['data']" :isCity="false" />
  @endforeach
</x-layouts.app>
