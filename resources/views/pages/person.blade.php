@php
  $hasCity = !empty($person->city);
  $cSlug = $hasCity ? $person->city->slug : null;
  $cName = $hasCity ? $person->city->name : 'National';
  $tierSlug = $person->type === 'rising' ? 'rising' : 'icons';
  $tierName = $person->type === 'rising' ? 'Rising' : 'Icons';
  $safeWebsite = \App\Support\HtmlSanitizer::safeUrl($person->website);
  $safeLinkedIn = \App\Support\HtmlSanitizer::safeUrl($person->social_linkedin);
  $rawInsta = trim((string) $person->social_instagram);
  $safeInstagram = $rawInsta !== ''
    ? (\App\Support\HtmlSanitizer::safeUrl($rawInsta) ?? 'https://instagram.com/' . ltrim($rawInsta, '@/'))
    : null;
  $personTitle = "{$person->name} — " . ($person->category ? $person->category->name : 'Icon') . " · " . ($hasCity ? $cName . ' Icons' : 'CityIcons');
  $personDesc = $person->tagline
    ?: \Illuminate\Support\Str::limit(trim(($person->profession ? $person->profession . ' — ' : '') . strip_tags((string) ($person->bio ?? ''))), 155)
    ?: "{$person->name} documented in " . ($hasCity ? "{$cName} Icons" : 'CityIcons India') . '.';
  $personUrl = url('/person/' . ($person->slug ?: $person->id));
  $portraitRaw = $person->portrait_image ?: $person->cover_image;
  $personImage = $portraitRaw
    ? (str_starts_with($portraitRaw, 'http') ? $portraitRaw : asset(ltrim($portraitRaw, '/')))
    : null;
  $personSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Person',
    'name' => $person->name,
    'description' => \Illuminate\Support\Str::limit(strip_tags((string) $personDesc), 160),
    'url' => $personUrl,
  ];
  if ($person->profession) {
    $personSchema['jobTitle'] = $person->profession;
  }
  if ($person->organization) {
    $personSchema['worksFor'] = ['@type' => 'Organization', 'name' => $person->organization];
  }
  if ($personImage) {
    $personSchema['image'] = $personImage;
  }
  $sameAs = array_values(array_filter([$safeWebsite, $safeLinkedIn, $safeInstagram]));
  if (!empty($sameAs)) {
    $personSchema['sameAs'] = $sameAs;
  }
  $breadcrumbs = [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
  ];
  if ($hasCity) {
    $breadcrumbs[] = ['@type' => 'ListItem', 'position' => 2, 'name' => $cName, 'item' => url('/' . $cSlug)];
    $breadcrumbs[] = ['@type' => 'ListItem', 'position' => 3, 'name' => $tierName, 'item' => url('/' . $cSlug . '/' . $tierSlug)];
    $breadcrumbs[] = ['@type' => 'ListItem', 'position' => 4, 'name' => $person->name, 'item' => $personUrl];
  } else {
    $breadcrumbs[] = ['@type' => 'ListItem', 'position' => 2, 'name' => $tierName, 'item' => url('/' . $tierSlug)];
    $breadcrumbs[] = ['@type' => 'ListItem', 'position' => 3, 'name' => $person->name, 'item' => $personUrl];
  }
@endphp

<x-layouts.app
  :title="$personTitle"
  :description="$personDesc"
  :canonical="$personUrl"
  ogType="profile"
  :ogImage="$personImage"
  :ogImageAlt="$person->name"
  :city="$person->city"
  :darkTheme="true"
  :transparentHeader="true"
>
  @push('schema')
    <script type="application/ld+json">{!! json_encode($personSchema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $breadcrumbs], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
  @endpush

  <x-slot:header>
    <!-- Real Moments Subpage Navigation Header -->
    <x-city-header :city="$person->city" :active="$tierSlug" />
  </x-slot:header>

  <article style="padding: 40px 0 80px;">
    <div class="rm-container">

      <!-- Breadcrumbs -->
      <nav aria-label="Breadcrumb" style="font-size:0.75rem; font-weight:700; letter-spacing:1.5px; text-transform:uppercase; color:var(--text-dim); margin-bottom:28px;">
        <a href="{{ url('/') }}" style="color:var(--text-dim);">Home</a>
        <span style="margin:0 8px;">/</span>
        @if($hasCity)
          <a href="{{ url('/' . $cSlug) }}" style="color:var(--text-dim);">{{ $cName }}</a>
          <span style="margin:0 8px;">/</span>
          <a href="{{ url('/' . $cSlug . '/' . $tierSlug) }}" style="color:var(--text-dim);">{{ $tierName }}</a>
        @else
          <a href="{{ url('/' . $tierSlug) }}" style="color:var(--text-dim);">{{ $tierName }}</a>
        @endif
        <span style="margin:0 8px;">/</span>
        <span style="color:#ffffff;">{{ $person->name }}</span>
      </nav>

      <!-- Profile Header Block -->
      <header style="border-bottom:1px solid rgba(255,255,255,0.08); padding-bottom:28px; margin-bottom:36px;">
        <div style="display:flex; align-items:center; gap:10px; margin-bottom:12px; flex-wrap:wrap;">
          <span class="cat-italic" style="color:#ff7b82; font-size:1.15rem; margin-bottom:0;">
            {{ $person->category ? $person->category->name : 'Featured' }}
          </span>
          <span style="color:var(--text-dim);">·</span>
          <span style="font-size:0.6875rem; font-weight:800; letter-spacing:2px; text-transform:uppercase; background:rgba(255,255,255,0.1); color:#fff; padding:3px 10px; border-radius:2px;">
            {{ strtoupper($person->type === 'rising' ? 'Rising Star' : ($person->type === 'voice' ? 'Cultural Voice' : 'Flagship Icon')) }}
          </span>
          <span style="color:var(--text-dim);">·</span>
          <span style="font-size:0.75rem; font-weight:700; letter-spacing:1.5px; text-transform:uppercase; color:var(--text-muted);">
            {{ $cName }}
          </span>
        </div>

        <h1 style="font-family:var(--font-main); font-size:clamp(2.3rem, 4.8vw, 3.8rem); font-weight:700; line-height:1.1; color:#ffffff; margin-bottom:14px; letter-spacing:-0.025em;">
          {{ $person->name }}
        </h1>

        <p style="font-family:var(--font-quote); font-size:clamp(1.25rem, 2vw, 1.65rem); font-style:italic; line-height:1.45; color:var(--text-white); max-width:920px; margin-bottom:16px;">
          {{ $person->tagline ?: ($person->profession . ($person->organization ? ' with ' . $person->organization : '')) }}
        </p>

        @php
          $metaLine = array_values(array_filter([
              $person->profession ?: null,
              $person->organization ?: null,
              'Permanent Archive Record',
          ]));
        @endphp
        <div style="font-size:0.75rem; font-weight:700; letter-spacing:1.4px; text-transform:uppercase; color:var(--text-muted); line-height:1.7;">
          {{ implode('  ·  ', $metaLine) }}
        </div>
      </header>

      <!-- Main Profile Layout Grid -->
      <div style="display:grid; grid-template-columns:1.8fr 1fr; gap:48px; align-items:start;" class="person-layout-grid">
        
        <!-- Left Column: Media & Editorial Biography -->
        <div>
          <!-- Master Portrait Photo -->
          @php
            $portraitUrl = $person->portrait_image ?: $person->cover_image;
            $initials = collect(explode(' ', trim((string) $person->name)))
                ->filter()
                ->take(2)
                ->map(fn ($w) => strtoupper(mb_substr($w, 0, 1)))
                ->implode('');
          @endphp
          <div style="width:100%; max-width:540px; aspect-ratio:4 / 5; overflow:hidden; background-color:#181818; margin-bottom:32px; position:relative; border:1px solid rgba(255,255,255,0.08); border-radius:4px; box-shadow:0 16px 36px rgba(0,0,0,0.5);">
            @if($portraitUrl)
              <img src="{{ $portraitUrl }}"
                   alt="{{ $person->name }}"
                   loading="eager"
                   fetchpriority="high"
                   decoding="async"
                   style="width:100%; height:100%; object-fit:cover; object-position:center 15%; display:block;">
            @else
              <div style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; background:linear-gradient(145deg, #1b1b20 0%, #26262c 100%); color:rgba(255,255,255,0.35); font-family:var(--font-main); font-size:4.5rem; font-weight:700; letter-spacing:0.06em;">
                {{ $initials ?: 'CI' }}
              </div>
            @endif
            <div style="position:absolute; bottom:0; left:0; right:0; background:linear-gradient(180deg, transparent 0%, rgba(0,0,0,0.85) 100%); padding:20px 24px; color:#ffffff;">
              <div style="font-size:0.6875rem; font-weight:800; letter-spacing:2px; text-transform:uppercase; color:var(--vogue-red-text, #ff7b82);">
                Documented Record · {{ $cName }} Icons
              </div>
              <div style="font-family:var(--font-sans); font-size:1.15rem; font-weight:700; margin-top:4px;">
                {{ $person->name }}
              </div>
            </div>
          </div>

          <!-- Editorial Signature Quote -->
          <blockquote style="border-left:3px solid var(--vogue-red); padding-left:22px; margin:32px 0; font-family:var(--font-italic-cat); font-size:1.45rem; font-style:italic; line-height:1.5; color:#ffffff;">
            “Selected with purpose. Documented with responsibility.”
          </blockquote>

          <!-- Long-Form Biography / Profile Story -->
          <div style="font-family:var(--font-sans); font-size:1.1rem; line-height:1.8; color:#d8d8d8; margin-bottom:40px;">
            @if($person->bio)
              @if(strip_tags($person->bio) !== $person->bio)
                {!! \App\Support\HtmlSanitizer::clean($person->bio) !!}
              @else
                @foreach(explode("\n", $person->bio) as $para)
                  @if(trim($para))
                    <p style="margin-bottom:20px;">{{ trim($para) }}</p>
                  @endif
                @endforeach
              @endif
            @else
              <p style="margin-bottom:20px;">
                {{ $person->name }} is recognized within {{ $cName }} Icons for exemplary work, enduring dedication, and demonstrable impact in {{ $person->category ? strtolower($person->category->name) : 'their field' }}. 
                Serving as {{ $person->profession }}{{ $person->organization ? ' at ' . $person->organization : '' }}, their contribution forms part of the city's living intellectual and cultural heritage.
              </p>
              <p style="margin-bottom:20px;">
                Through disciplined practice and principled leadership, their journey exemplifies the standards of verifiable achievement and lasting relevance prioritized by this platform.
              </p>
            @endif
          </div>

          <!-- Official Standards Notice -->
          <div style="background:#242424; border:1px solid rgba(255,255,255,0.08); padding:24px 28px; border-radius:4px; margin-top:36px;">
            <h3 style="font-family:var(--font-main); font-size:1.05rem; font-weight:700; color:#ffffff; margin:0 0 8px;">
              Editorial Independence Notice
            </h3>
            <p style="font-size:0.95rem; line-height:1.6; color:var(--text-muted); margin:0;">
              Icons documents individuals with a credible connection to {{ $cName }} and an established body of work in their field. Selection is based on verifiable achievement, contribution, influence and long-term editorial relevance. <strong>Recognition cannot be purchased.</strong>
            </p>
          </div>
        </div>

        <!-- Right Column: Wikipedia-Style Infobox Factsheet & Context -->
        <div>
          @php
            $customFacts = is_array($person->factsheet)
                ? array_values(array_filter($person->factsheet, fn ($r) => !empty($r['label']) && isset($r['value']) && $r['value'] !== ''))
                : [];
          @endphp
          <!-- Wikipedia-Style Infobox Factsheet -->
          <div style="background:#202024; border:1px solid rgba(255,255,255,0.12); border-radius:4px; overflow:hidden; margin-bottom:32px;">
            <div style="background:#17171a; padding:16px 20px; border-bottom:1px solid rgba(255,255,255,0.1); text-align:center;">
              <div style="font-family:var(--font-main); font-size:1.15rem; font-weight:700; color:#ffffff;">
                {{ $person->name }}
              </div>
              <div style="font-size:0.78rem; color:var(--text-dim); margin-top:3px;">
                Profile Factsheet{{ $person->profession ? ' · ' . $person->profession : '' }}
              </div>
            </div>

            <div style="padding:6px 20px 18px;">
              <table style="width:100%; border-collapse:collapse; font-size:0.86rem; line-height:1.55;">
                <tbody>
                  @if(!empty($customFacts))
                    @foreach($customFacts as $fact)
                      @php
                        $fVal = (string) ($fact['value'] ?? '');
                        $safeFactUrl = str_starts_with(strtolower($fVal), 'http') ? \App\Support\HtmlSanitizer::safeUrl($fVal) : null;
                      @endphp
                      <tr style="border-bottom:1px solid rgba(255,255,255,0.07);">
                        <th scope="row" style="text-align:left; vertical-align:top; padding:11px 12px 11px 0; width:38%; font-size:0.74rem; font-weight:700; letter-spacing:0.04em; color:var(--text-dim);">
                          {{ $fact['label'] }}
                        </th>
                        <td style="vertical-align:top; padding:11px 0; color:#ffffff; font-weight:500; word-break:break-word;">
                          @if($safeFactUrl)
                            <a href="{{ $safeFactUrl }}" target="_blank" rel="noopener noreferrer" style="color:#ff8a90; text-decoration:underline;">
                              {{ $fVal }}
                            </a>
                          @else
                            {{ $fVal }}
                          @endif
                        </td>
                      </tr>
                    @endforeach
                  @else
                    <tr style="border-bottom:1px solid rgba(255,255,255,0.07);">
                      <th scope="row" style="text-align:left; vertical-align:top; padding:11px 12px 11px 0; width:38%; font-size:0.74rem; font-weight:700; color:var(--text-dim);">Field of Practice</th>
                      <td style="vertical-align:top; padding:11px 0; color:#ffffff; font-weight:600;">{{ $person->category ? $person->category->name : 'General' }}</td>
                    </tr>
                    @if($person->profession)
                      <tr style="border-bottom:1px solid rgba(255,255,255,0.07);">
                        <th scope="row" style="text-align:left; vertical-align:top; padding:11px 12px 11px 0; width:38%; font-size:0.74rem; font-weight:700; color:var(--text-dim);">Role / Work</th>
                        <td style="vertical-align:top; padding:11px 0; color:#ffffff;">{{ $person->profession }}</td>
                      </tr>
                    @endif
                    @if($person->organization)
                      <tr style="border-bottom:1px solid rgba(255,255,255,0.07);">
                        <th scope="row" style="text-align:left; vertical-align:top; padding:11px 12px 11px 0; width:38%; font-size:0.74rem; font-weight:700; color:var(--text-dim);">Affiliation</th>
                        <td style="vertical-align:top; padding:11px 0; color:#ffffff;">{{ $person->organization }}</td>
                      </tr>
                    @endif
                    <tr style="border-bottom:1px solid rgba(255,255,255,0.07);">
                      <th scope="row" style="text-align:left; vertical-align:top; padding:11px 12px 11px 0; width:38%; font-size:0.74rem; font-weight:700; color:var(--text-dim);">Edition</th>
                      <td style="vertical-align:top; padding:11px 0; color:#ffffff;">{{ $cName }}</td>
                    </tr>
                    <tr>
                      <th scope="row" style="text-align:left; vertical-align:top; padding:11px 12px 11px 0; width:38%; font-size:0.74rem; font-weight:700; color:var(--text-dim);">Tier</th>
                      <td style="vertical-align:top; padding:11px 0; color:#ff7b82; font-weight:700; text-transform:uppercase; font-size:0.78rem;">
                        {{ $person->type === 'rising' ? 'Rising Stars' : ($person->type === 'voice' ? 'Cultural Voice' : 'Flagship Icon') }}
                      </td>
                    </tr>
                  @endif
                </tbody>
              </table>

              <!-- Social Links -->
              @if($safeWebsite || $safeLinkedIn || $safeInstagram)
                <div style="border-top:1px solid rgba(255,255,255,0.1); padding-top:14px; margin-top:10px;">
                  <div style="font-size:0.6875rem; font-weight:700; letter-spacing:1px; text-transform:uppercase; color:var(--text-dim); margin-bottom:10px;">
                    Official References
                  </div>
                  <div style="display:flex; flex-direction:column; gap:8px; font-size:0.85rem; font-weight:600;">
                    @if($safeWebsite)
                      <a href="{{ $safeWebsite }}" target="_blank" rel="noopener noreferrer" style="color:#ffffff; text-decoration:underline;">
                        <i class="fas fa-globe" style="margin-right:6px; color:#ff7b82;"></i> Official Website
                      </a>
                    @endif
                    @if($safeLinkedIn)
                      <a href="{{ $safeLinkedIn }}" target="_blank" rel="noopener noreferrer" style="color:#ffffff; text-decoration:underline;">
                        <i class="fab fa-linkedin" style="margin-right:6px; color:#ff7b82;"></i> LinkedIn Verification
                      </a>
                    @endif
                    @if($safeInstagram)
                      <a href="{{ $safeInstagram }}" target="_blank" rel="noopener noreferrer" style="color:#ffffff; text-decoration:underline;">
                        <i class="fab fa-instagram" style="margin-right:6px; color:#ff7b82;"></i> Instagram Portfolio
                      </a>
                    @endif
                  </div>
                </div>
              @endif
            </div>
          </div>

          <!-- Nomination Box -->
          <div style="background:#242424; border:1px solid rgba(255,255,255,0.08); padding:28px; border-radius:4px; margin-bottom:32px;">
            <h3 style="font-family:var(--font-main); font-size:1.05rem; font-weight:700; color:#ffffff; margin:0 0 8px;">
              Know a Story Worth Documenting?
            </h3>
            <p style="font-size:0.95rem; line-height:1.55; color:var(--text-muted); margin-bottom:18px;">
              Nominate yourself or someone whose work, journey or contribution deserves editorial consideration.
            </p>
            <a href="{{ $hasCity ? url('/' . $cSlug . '/nominate') : url('/nominate') }}" class="btn-pill" style="background:var(--vogue-red); padding:10px 24px; margin-top:0;">
              Submit a Nomination
            </a>
          </div>

          <!-- Related Stories -->
          @if($relatedArticles && $relatedArticles->count() > 0)
            <div style="background:#242424; border:1px solid rgba(255,255,255,0.08); padding:24px; border-radius:4px;">
              <h3 style="font-family:var(--font-main); font-size:1rem; font-weight:700; color:#ffffff; border-bottom:1px solid rgba(255,255,255,0.08); padding-bottom:10px; margin:0 0 16px;">
                Related Editorial Stories
              </h3>
              <div style="display:flex; flex-direction:column; gap:16px;">
                @foreach($relatedArticles as $art)
                  <a href="{{ $art->publicUrl() }}" style="display:flex; gap:12px; align-items:center; text-decoration:none;">
                    <div style="width:72px; height:54px; flex-shrink:0; overflow:hidden; background:#181818; border-radius:2px;">
                      <img src="{{ $art->cover_image }}" alt="{{ $art->title }}" style="width:100%; height:100%; object-fit:cover;">
                    </div>
                    <div>
                      <span style="font-size:0.625rem; font-weight:700; color:var(--vogue-red-text, #ff7b82); text-transform:uppercase; letter-spacing:1px;">
                        {{ $art->category ? $art->category->name : 'Story' }}
                      </span>
                      <h4 style="font-family:var(--font-sans); font-size:0.95rem; font-weight:600; line-height:1.25; margin:2px 0 0; color:#fff;">
                        {{ Str::limit($art->title, 55) }}
                      </h4>
                    </div>
                  </a>
                @endforeach
              </div>
            </div>
          @endif

        </div>

      </div>

      <!-- More Documented Profiles -->
      @if($morePeople && $morePeople->count() > 0)
        <section style="margin-top:64px; border-top:1px solid rgba(255,255,255,0.08); padding-top:40px;">
          <div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:28px;">
            <div>
              <h2 style="font-family:var(--font-sans); font-size:clamp(1.6rem, 2.5vw, 2.2rem); font-weight:700; color:#fff; margin:0;">
                More {{ $person->type === 'rising' ? 'Rising Stars' : 'Documented Icons' }}
              </h2>
            </div>
            <a href="{{ $hasCity ? url('/' . $cSlug . '/' . $tierSlug) : url('/' . $tierSlug) }}" class="btn-pill" style="margin-top:0;">
              View All {{ $person->type === 'rising' ? 'Rising' : 'Icons' }} &rarr;
            </a>
          </div>

          <div class="rm-grid-cards">
            @foreach($morePeople as $other)
              <a href="{{ url('/person/' . ($other->slug ?: $other->id)) }}" class="rm-grid-card">
                <img src="{{ $other->portrait_image ?: $other->cover_image }}" alt="{{ $other->name }}" class="rm-grid-card-img" loading="lazy">
                <div class="rm-grid-card-overlay"></div>
                <div class="rm-grid-card-body">
                  <span class="cat-italic">{{ $other->category ? $other->category->name : 'Archive' }}</span>
                  <h3 class="rm-grid-card-title">{{ $other->name }}</h3>
                  <p style="font-size:0.8rem; color:var(--text-muted); margin-bottom:8px;">{{ $other->profession }}</p>
                </div>
              </a>
            @endforeach
          </div>
        </section>
      @endif

    </div>
  </article>

  <style>
    @media (max-width: 900px) {
      .person-layout-grid {
        grid-template-columns: 1fr !important;
        gap: 32px !important;
      }
    }
  </style>

</x-layouts.app>
