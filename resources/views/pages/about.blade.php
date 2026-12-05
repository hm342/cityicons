@php
  $siteName = $siteSettings['site_name'] ?? 'CityIcons';
  $contactEmail = !empty($siteSettings['contact_email']) ? $siteSettings['contact_email'] : 'editorial@cityicons.in';
  $pageTitle = "About {$siteName} — All-India Editorial Publishing Network · {$siteName}";
@endphp

<x-layouts.app :title="$pageTitle">

  <main style="padding: 40px 0 80px;">
    <div class="vogue-container">

      <div class="editorial-page-header">
        <div class="editorial-page-header__top" style="justify-content:flex-end;">
          <a href="{{ url('/') }}" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; text-decoration:underline;">
            &larr; Back to All-India Home
          </a>
        </div>
        <h1 class="editorial-page-header__title">About CityIcons</h1>
        <p class="editorial-page-header__dek">
          An independent city-focused editorial publishing network documenting credible people, meaningful journeys and cultural milestones across India.
        </p>
      </div>

      <div class="editorial-split-2col">
        <div class="editorial-policy-prose">
          <p>
            <strong>CityIcons</strong> is an independent editorial platform dedicated to documenting credible people, meaningful journeys and lasting contributions connected to cities across India.
          </p>
          <p>
            We believe recognition should be supported by work, evidence and impact. Our purpose is not to create promotional titles, but to build a responsible editorial record of each city and its people.
          </p>

          <div class="editorial-light-panel" style="margin-top:24px;">
            <h3 style="font-family:var(--font-didot); font-size:1.15rem; font-weight:700; margin-bottom:8px;">Core Editorial Principles</h3>
            <ul style="padding-left:20px; margin:8px 0 0;">
              <li><strong>Evidence Over Popularity:</strong> Every profile is verified against demonstrable work and credible contribution.</li>
              <li><strong>Zero Commercial Influence:</strong> Editorial selection cannot be bought. Commercial collaborations are clearly isolated and labeled.</li>
              <li><strong>Permanence:</strong> Curated to outlast transient social feeds and preserve civic cultural continuity.</li>
            </ul>
          </div>
        </div>

        <aside style="display:flex; flex-direction:column; gap:24px;">
          <div class="editorial-light-card">
            <h3 style="font-family:var(--font-didot); font-size:1.35rem; font-weight:500; margin-bottom:8px;">
              Editorial Desk
            </h3>
            <p style="font-size:0.9375rem; color:var(--vogue-muted); line-height:1.6; margin-bottom:16px;">
              For submissions, feedback, or factual inquiries:
            </p>
            <a href="mailto:{{ $contactEmail }}" style="font-weight:700; text-decoration:underline;">
              {{ $contactEmail }}
            </a>
          </div>

          <div class="editorial-light-card">
            <h4 style="font-family:var(--font-didot); font-size:1.25rem; font-weight:500; margin-bottom:8px;">
              Nominate a Story
            </h4>
            <p style="font-size:0.9375rem; color:var(--vogue-muted); line-height:1.6; margin-bottom:16px;">
              Know an individual or achievement worth documenting?
            </p>
            <a href="{{ url('/nominate') }}" class="vogue-btn-red">
              Submit Nomination
            </a>
          </div>
        </aside>
      </div>

    </div>
  </main>

</x-layouts.app>
