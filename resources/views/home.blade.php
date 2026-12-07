@php
  $siteTitle = ($siteSettings['site_name'] ?? 'CITYICONS')
    . (!empty($siteSettings['tagline']) ? ' — ' . $siteSettings['tagline'] : " — India's City Magazine");

  $adsPool = ($adBanners ?? collect())->values();
  $adsCount = $adsPool->count();
  $sectionsTotal = count($homepageSections ?? []);
@endphp
<x-layouts.app :title="$siteTitle" activeCity="home">
  @foreach($homepageSections ?? [] as $entry)
    <x-cms.section-renderer :section="$entry['section']" :data="$entry['data']" :isCity="false" />

    @if($adsCount > 0)
      @if($loop->index === 0)
        <x-ad-banner :ad="$adsPool->get(0)" />
      @elseif($loop->index === 2 && $sectionsTotal > 3)
        <x-ad-banner :ad="$adsPool->get(1 % $adsCount)" />
      @elseif($loop->last && $sectionsTotal >= 2 && $adsCount >= 2)
        <x-ad-banner :ad="$adsPool->get(2 % $adsCount)" />
      @endif
    @endif
  @endforeach
</x-layouts.app>
