@php
  $siteName = $siteSettings['site_name'] ?? 'CITYICONS';
  $siteTagline = !empty($siteSettings['tagline']) ? $siteSettings['tagline'] : "India's City Magazine";
  $siteTitle = $siteName . ' — ' . $siteTagline;
  $siteDescription = !empty($siteSettings['meta_description'])
    ? $siteSettings['meta_description']
    : "Independent city-focused editorial magazine documenting defining people, founders, architects, living culture, and rising voices across India.";
  $siteLogoUrl = !empty($siteSettings['site_logo_light']) ? asset(ltrim($siteSettings['site_logo_light'], '/')) : asset('images/logo-cityicons.png');

  $adsPool = ($adBanners ?? collect())->values();
  $adsCount = $adsPool->count();
  $sectionsTotal = count($homepageSections ?? []);
@endphp
<x-layouts.app :title="$siteTitle" :description="$siteDescription" :canonical="url('/')" :ogImage="$siteLogoUrl" activeCity="home">
  @if(empty($homepageSections) || collect($homepageSections)->every(fn ($e) => ($e['section']->section_type ?? '') !== 'hero_banner'))
    <h1 class="sr-only">{{ $siteTitle }}</h1>
  @endif

  @if($adsCount > 0)
    <x-ad-banner :ad="$adsPool->get(0)" :delayed="true" :delayMs="1500" />
  @endif

  @foreach($homepageSections ?? [] as $entry)
    <x-cms.section-renderer :section="$entry['section']" :data="$entry['data']" :isCity="false" :isFirstHero="$loop->first && ($entry['section']->section_type ?? '') === 'hero_banner'" />

    @if($adsCount > 0)
      @if($loop->index === 2 && $sectionsTotal > 3)
        <x-ad-banner :ad="$adsPool->get(1 % $adsCount)" />
      @elseif($loop->last && $sectionsTotal >= 2 && $adsCount >= 2)
        <x-ad-banner :ad="$adsPool->get(($sectionsTotal > 3 ? 2 : 1) % $adsCount)" />
      @endif
    @endif
  @endforeach
</x-layouts.app>
