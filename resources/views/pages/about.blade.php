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
      : "CityIcons India serves as the nation's multi-city portal, uniting regional editions into one cultural chronicle of thinkers, creators, civic patrons, and institution builders.\n\nWe prioritize research, human context, and verifiable contribution over speed or volume. Every feature, interview, and archival listing is authored to preserve a city's living memory.\n\nFrom design studios and architectural restorationists to emerging entrepreneurs and community custodians, our editors work directly within each regional chapter to document achievements that endure beyond news cycles.";
  $principlesHeading = !empty($siteSettings['about_principles_heading']) ? $siteSettings['about_principles_heading'] : 'What Guides Every Story';
  $principlesBody = !empty($siteSettings['about_principles_body'])
      ? $siteSettings['about_principles_body']
      : 'Editorial independence is non-negotiable. Recognition on CityIcons cannot be bought, and commercial collaborations are clearly separated from editorial curation.';

  $pillarsHeading = !empty($siteSettings['about_pillars_heading']) ? $siteSettings['about_pillars_heading'] : 'Three Editorial Pillars';
  $pillars = [
      [
          'num' => '01',
          'title' => !empty($siteSettings['about_pillar_1_title']) ? $siteSettings['about_pillar_1_title'] : 'Independent Research',
          'body' => !empty($siteSettings['about_pillar_1_body']) ? $siteSettings['about_pillar_1_body'] : 'Every story begins with primary research, interviews, and regional verification.',
      ],
      [
          'num' => '02',
          'title' => !empty($siteSettings['about_pillar_2_title']) ? $siteSettings['about_pillar_2_title'] : 'City-First Craft',
          'body' => !empty($siteSettings['about_pillar_2_body']) ? $siteSettings['about_pillar_2_body'] : 'Each city edition chronicles local architecture, living culture, entrepreneurship, and leadership.',
      ],
      [
          'num' => '03',
          'title' => !empty($siteSettings['about_pillar_3_title']) ? $siteSettings['about_pillar_3_title'] : 'Built For Permanence',
          'body' => !empty($siteSettings['about_pillar_3_body']) ? $siteSettings['about_pillar_3_body'] : 'Profiles and quarterly editions belong to an enduring archive rather than a fleeting feed.',
      ],
  ];

  $processHeading = !empty($siteSettings['about_process_heading']) ? $siteSettings['about_process_heading'] : 'How Stories Are Documented';
  $processBody = !empty($siteSettings['about_process_body'])
      ? $siteSettings['about_process_body']
      : 'Every profile moves from community or desk nomination through verification, editorial writing, and archival indexing in monthly editions and print volumes.';

  $contactEmail = !empty($siteSettings['contact_email']) ? $siteSettings['contact_email'] : 'editorial@cityicons.in';
  $nominateUrl = $isCity ? url('/' . $cSlug . '/nominate') : url('/nominate');
  $advertiseUrl = $isCity ? url('/' . $cSlug . '/advertise') : url('/advertise');
  $contactUrl = $isCity ? url('/' . $cSlug . '/contact') : url('/contact');
  $editorialPolicyUrl = $isCity ? url('/' . $cSlug . '/policies/editorial') : url('/policies/editorial');

  $paragraphs = array_values(array_filter(array_map('trim', preg_split('/\R+/', (string) $missionBody) ?: [])));
  $activeCitiesList = ($navBoxCities ?? \App\Models\City::where('is_active', true)->orderBy('name')->get());

  $inkColor = $isCity ? '#ffffff' : 'var(--vogue-ink)';
  $mutedColor = $isCity ? 'var(--text-muted)' : 'var(--vogue-muted)';
  $borderColor = $isCity ? 'var(--border-dark)' : 'var(--vogue-border)';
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

      <!-- 1. Editorial Manifesto & Submissions -->
      <div class="editorial-split-2col" style="margin-top: 12px; margin-bottom: 56px;">
        <article style="border-top:1px solid {{ $inkColor }}; padding-top:28px;">
          <h2 style="font-family:var(--font-main); font-size:clamp(1.5rem, 2.5vw, 1.95rem); font-weight:700; letter-spacing:-0.02em; margin:0 0 20px; color:{{ $inkColor }};">
            {{ $missionHeading }}
          </h2>

          <div style="font-size:1.02rem; line-height:1.82; color:{{ $inkColor }}; display:flex; flex-direction:column; gap:18px;">
            @foreach($paragraphs as $para)
              <p style="margin:0;">{{ $para }}</p>
            @endforeach
          </div>

          <div style="margin-top:36px; padding-top:28px; border-top:1px solid {{ $borderColor }};">
            <h3 style="font-family:var(--font-main); font-size:1.25rem; font-weight:700; letter-spacing:-0.015em; margin:0 0 14px; color:{{ $inkColor }};">
              {{ $principlesHeading }}
            </h3>
            <blockquote style="font-family:var(--font-quote); font-style:italic; font-size:clamp(1.1rem, 1.5vw, 1.28rem); line-height:1.72; color:{{ $inkColor }}; border-left:2px solid var(--vogue-red); padding-left:18px; margin:0;">
              “{{ $principlesBody }}”
            </blockquote>
          </div>
        </article>

        <aside style="display:flex; flex-direction:column; gap:24px;">
          <div style="border-top:1px solid {{ $borderColor }}; padding-top:22px;">
            <span style="display:block; font-size:0.72rem; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--vogue-red); margin-bottom:8px;">
              Editorial Submissions
            </span>
            <h3 style="font-family:var(--font-main); font-size:1.22rem; font-weight:700; letter-spacing:-0.015em; margin:0 0 10px; color:{{ $inkColor }};">
              Recommend a Story
            </h3>
            <p style="font-size:0.94rem; line-height:1.68; color:{{ $mutedColor }}; margin:0 0 16px;">
              Know a creator, entrepreneur, artisan, or civic leader worth documenting? Submit a nomination directly for editorial verification.
            </p>
            <a href="{{ $nominateUrl }}" class="vogue-btn-red" style="display:inline-flex;">
              Submit a Nomination &rarr;
            </a>
          </div>

          <div style="border-top:1px solid {{ $borderColor }}; padding-top:22px;">
            <span style="display:block; font-size:0.72rem; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:{{ $mutedColor }}; margin-bottom:8px;">
              Partnerships &amp; Standards
            </span>
            <p style="font-size:0.94rem; line-height:1.68; color:{{ $mutedColor }}; margin:0 0 14px;">
              General &amp; story correspondence: <a href="mailto:{{ $contactEmail }}" style="font-weight:700; text-decoration:underline;">{{ $contactEmail }}</a>
            </p>
            <div style="display:flex; flex-direction:column; gap:8px; font-size:0.78rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase;">
              <a href="{{ $contactUrl }}" style="text-decoration:underline;">Contact Editorial Desk &rarr;</a>
              <a href="{{ $advertiseUrl }}" style="text-decoration:underline;">Advertise With Us &rarr;</a>
              <a href="{{ $editorialPolicyUrl }}" style="text-decoration:underline;">Read Editorial Policy &rarr;</a>
            </div>
          </div>
        </aside>
      </div>

      <!-- 2. Three Editorial Pillars -->
      <section style="padding:48px 0; border-top:1px solid {{ $borderColor }}; border-bottom:1px solid {{ $borderColor }}; margin-bottom:56px;">
        <h2 style="font-family:var(--font-main); font-size:clamp(1.5rem, 2.5vw, 1.95rem); font-weight:700; letter-spacing:-0.02em; margin:0 0 28px; color:{{ $inkColor }};">
          {{ $pillarsHeading }}
        </h2>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:32px;">
          @foreach($pillars as $pillar)
            <div style="border-top:1px solid {{ $borderColor }}; padding-top:18px;">
              <span style="display:block; font-size:0.72rem; font-weight:700; letter-spacing:0.14em; color:var(--vogue-red); margin-bottom:8px;">
                {{ $pillar['num'] }}
              </span>
              <h3 style="font-family:var(--font-main); font-size:1.18rem; font-weight:700; letter-spacing:-0.015em; margin:0 0 8px; color:{{ $inkColor }};">
                {{ $pillar['title'] }}
              </h3>
              <p style="font-size:0.94rem; line-height:1.68; color:{{ $mutedColor }}; margin:0;">
                {{ $pillar['body'] }}
              </p>
            </div>
          @endforeach
        </div>
      </section>

      <!-- 3. How We Document + Active City Editions -->
      <section style="display:grid; grid-template-columns:repeat(auto-fit, minmax(290px, 1fr)); gap:48px; align-items:start;">
        <div>
          <h2 style="font-family:var(--font-main); font-size:clamp(1.45rem, 2.4vw, 1.85rem); font-weight:700; letter-spacing:-0.02em; margin:0 0 12px; color:{{ $inkColor }};">
            {{ $processHeading }}
          </h2>
          <p style="font-size:0.98rem; line-height:1.72; color:{{ $mutedColor }}; margin:0 0 24px;">
            {{ $processBody }}
          </p>

          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:16px; border-top:1px solid {{ $borderColor }}; padding-top:18px;">
            <div>
              <strong style="display:block; font-size:0.86rem; color:{{ $inkColor }}; margin-bottom:4px;">1. Nomination</strong>
              <span style="font-size:0.84rem; color:{{ $mutedColor }}; line-height:1.5;">Community or editorial desk recommendation.</span>
            </div>
            <div>
              <strong style="display:block; font-size:0.86rem; color:{{ $inkColor }}; margin-bottom:4px;">2. Verification</strong>
              <span style="font-size:0.84rem; color:{{ $mutedColor }}; line-height:1.5;">Fact-checking achievements and regional roots.</span>
            </div>
            <div>
              <strong style="display:block; font-size:0.86rem; color:{{ $inkColor }}; margin-bottom:4px;">3. Publication</strong>
              <span style="font-size:0.84rem; color:{{ $mutedColor }}; line-height:1.5;">Archived across Profiles, Stories &amp; Print Volumes.</span>
            </div>
          </div>
        </div>

        @if($activeCitiesList->isNotEmpty())
          <div style="border-top:1px solid {{ $inkColor }}; padding-top:22px;">
            <span style="display:block; font-size:0.72rem; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--vogue-red); margin-bottom:8px;">
              Regional Network
            </span>
            <h3 style="font-family:var(--font-main); font-size:1.3rem; font-weight:700; letter-spacing:-0.015em; margin:0 0 14px; color:{{ $inkColor }};">
              Active City Editions
            </h3>
            <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(135px, 1fr)); gap:10px 18px;">
              @foreach($activeCitiesList as $cItem)
                <a href="{{ url('/' . $cItem->slug) }}" style="font-size:0.92rem; font-weight:600; color:{{ $inkColor }}; padding:8px 0; border-bottom:1px solid {{ $borderColor }}; display:flex; justify-content:space-between; align-items:center;">
                  <span>{{ $cItem->name }}</span>
                  <span style="font-size:0.78rem; color:var(--vogue-red);">&rarr;</span>
                </a>
              @endforeach
            </div>
          </div>
        @endif
      </section>

    </div>
  </div>

</x-layouts.app>
