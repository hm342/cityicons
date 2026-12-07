@php
  $isCity = !empty($city);
  $cName = $isCity ? (is_object($city) ? $city->name : ucfirst($city)) : 'CityIcons';
  $cSlug = $isCity ? (is_object($city) ? $city->slug : strtolower($city)) : null;

  $aboutTitle = !empty($siteSettings['about_page_title']) ? $siteSettings['about_page_title'] : 'About CityIcons';
  $aboutDek = !empty($siteSettings['about_page_dek'])
      ? $siteSettings['about_page_dek']
      : 'An independent city-first editorial platform across India documenting credible people, meaningful work, and stories worth remembering.';
  $missionHeading = !empty($siteSettings['about_mission_heading']) ? $siteSettings['about_mission_heading'] : 'Our Editorial Purpose';
  $missionBody = !empty($siteSettings['about_mission_body'])
      ? $siteSettings['about_mission_body']
      : "CityIcons India serves as the nation's multi-city portal, uniting regional editions into one cultural chronicle of thinkers, creators, civic patrons, and institution builders.\n\nWe prioritize research, human context, and verifiable contribution over speed or volume. Every feature, interview, and archival listing is authored to preserve a city's living memory.";
  $principlesHeading = !empty($siteSettings['about_principles_heading']) ? $siteSettings['about_principles_heading'] : 'What Guides Every Story';
  $principlesBody = !empty($siteSettings['about_principles_body'])
      ? $siteSettings['about_principles_body']
      : 'Editorial independence is non-negotiable. Recognition on CityIcons cannot be bought, and commercial collaborations are clearly separated from editorial curation.';

  $contactEmail = !empty($siteSettings['contact_email']) ? $siteSettings['contact_email'] : 'editorial@cityicons.in';
  $nominateUrl = $isCity ? url('/' . $cSlug . '/nominate') : url('/nominate');
  $advertiseUrl = $isCity ? url('/' . $cSlug . '/advertise') : url('/advertise');
  $contactUrl = $isCity ? url('/' . $cSlug . '/contact') : url('/contact');

  $paragraphs = array_values(array_filter(array_map('trim', preg_split('/\R+/', (string) $missionBody) ?: [])));
@endphp

<x-layouts.app :title="$aboutTitle . ' — Editorial Platform · CITYICONS'" active="about" :city="$city ?? null" :darkTheme="$isCity" :transparentHeader="$isCity">

  @if($isCity)
    <x-city-header :city="$city" active="about" />
  @endif

  <div style="padding: 40px 0 88px;">
    <div class="{{ $isCity ? 'rm-container' : 'vogue-container' }}">

      <div class="{{ $isCity ? 'rm-page-header' : 'editorial-page-header' }}">
        @if(!$isCity)
          <div class="editorial-page-header__top" style="justify-content:flex-end;">
            <a href="{{ url('/') }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:underline;">
              &larr; Back to All-India Home
            </a>
          </div>
        @endif
        <h1 class="{{ $isCity ? 'rm-page-header-title' : 'editorial-page-header__title' }}">{{ $aboutTitle }}</h1>
        <p class="{{ $isCity ? 'rm-page-header-desc' : 'editorial-page-header__dek' }}">{{ $aboutDek }}</p>
      </div>

      <div class="editorial-split-2col" style="margin-top: 12px;">
        <!-- Main Narrative Column (Unboxed Editorial Prose) -->
        <article style="border-top:1px solid {{ $isCity ? 'var(--border-dark)' : 'var(--vogue-ink)' }}; padding-top:28px;">
          <h2 style="font-family:var(--font-main); font-size:clamp(1.5rem, 2.5vw, 1.95rem); font-weight:700; letter-spacing:-0.02em; margin:0 0 20px; color:{{ $isCity ? '#fff' : 'var(--vogue-ink)' }};">
            {{ $missionHeading }}
          </h2>

          <div style="font-size:1.02rem; line-height:1.82; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-ink)' }}; display:flex; flex-direction:column; gap:18px;">
            @foreach($paragraphs as $para)
              <p style="margin:0;">{{ $para }}</p>
            @endforeach
          </div>

          <div style="margin-top:36px; padding-top:28px; border-top:1px solid {{ $isCity ? 'var(--border-dark)' : 'var(--vogue-border)' }};">
            <h3 style="font-family:var(--font-main); font-size:1.25rem; font-weight:700; letter-spacing:-0.015em; margin:0 0 14px; color:{{ $isCity ? '#fff' : 'var(--vogue-ink)' }};">
              {{ $principlesHeading }}
            </h3>
            <blockquote style="font-family:var(--font-quote); font-style:italic; font-size:clamp(1.1rem, 1.5vw, 1.28rem); line-height:1.72; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-ink)' }}; border-left:2px solid var(--vogue-red); padding-left:18px; margin:0;">
              “{{ $principlesBody }}”
            </blockquote>
          </div>
        </article>

        <!-- Sidebar Editorial Desks -->
        <aside style="display:flex; flex-direction:column; gap:24px;">
          <div style="border-top:1px solid {{ $isCity ? 'var(--border-dark)' : 'var(--vogue-border)' }}; padding-top:22px;">
            <span style="display:block; font-size:0.72rem; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--vogue-red); margin-bottom:8px;">
              Editorial Submissions
            </span>
            <h3 style="font-family:var(--font-main); font-size:1.22rem; font-weight:700; letter-spacing:-0.015em; margin:0 0 10px; color:{{ $isCity ? '#fff' : 'var(--vogue-ink)' }};">
              Recommend a Story
            </h3>
            <p style="font-size:0.94rem; line-height:1.68; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; margin:0 0 16px;">
              Know a creator, entrepreneur, artisan, or civic leader worth documenting? Submit a nomination directly for editorial verification.
            </p>
            <a href="{{ $nominateUrl }}" class="vogue-btn-red" style="display:inline-flex;">
              Submit a Nomination &rarr;
            </a>
          </div>

          <div style="border-top:1px solid {{ $isCity ? 'var(--border-dark)' : 'var(--vogue-border)' }}; padding-top:22px;">
            <span style="display:block; font-size:0.72rem; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:{{ $isCity ? 'var(--text-dim)' : 'var(--vogue-muted)' }}; margin-bottom:8px;">
              Partnerships &amp; Editorial Desk
            </span>
            <p style="font-size:0.94rem; line-height:1.68; color:{{ $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)' }}; margin:0 0 12px;">
              General &amp; story correspondence: <a href="mailto:{{ $contactEmail }}" style="font-weight:700; text-decoration:underline;">{{ $contactEmail }}</a>
            </p>
            <div style="display:flex; gap:18px; flex-wrap:wrap; font-size:0.8rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase;">
              <a href="{{ $contactUrl }}" style="text-decoration:underline;">Contact Us &rarr;</a>
              <a href="{{ $advertiseUrl }}" style="text-decoration:underline;">Advertise With Us &rarr;</a>
            </div>
          </div>
        </aside>
      </div>

    </div>
  </div>

</x-layouts.app>
