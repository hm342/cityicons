@php
  $hasCity = !empty($person->city);
  $cSlug = $hasCity ? $person->city->slug : null;
  $cName = $hasCity ? $person->city->name : 'National';
  $tierSlug = 'icons';
  $tierName = 'Icons';
  $safeWebsite = \App\Support\HtmlSanitizer::safeUrl($person->website);
  $safeLinkedIn = \App\Support\HtmlSanitizer::safeUrl($person->social_linkedin);
  $rawInsta = trim((string) $person->social_instagram);
  if ($rawInsta === '') {
      $safeInstagram = null;
  } else {
      $normalizedInsta = preg_match('/^(?:https?:\/\/)?(?:www\.)?instagram\.com\//i', $rawInsta)
          ? ('https://' . preg_replace('/^https?:\/\//i', '', $rawInsta))
          : null;
      $safeInstagram = \App\Support\HtmlSanitizer::safeUrl($normalizedInsta ?: $rawInsta)
          ?? 'https://instagram.com/' . ltrim($rawInsta, '@/');
  }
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

  <article style="padding: 24px 0 64px;">
    <div class="rm-container">

      <!-- Breadcrumbs -->
      <nav aria-label="Breadcrumb" style="font-size:0.72rem; font-weight:700; letter-spacing:1.4px; text-transform:uppercase; color:var(--text-dim); margin-bottom:14px;">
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
      @php
        $displayCategories = $person->categories && $person->categories->isNotEmpty()
            ? $person->categories
            : ($person->category ? collect([$person->category]) : collect());
        $catLinkPrefix = $hasCity ? '/' . $cSlug : '';
      @endphp
      <header style="border-bottom:1px solid rgba(255,255,255,0.08); padding-bottom:18px; margin-bottom:24px;">
        <div style="display:flex; align-items:center; gap:10px; margin-bottom:8px; flex-wrap:wrap;">
          @if($displayCategories->isNotEmpty())
            @foreach($displayCategories as $pCat)
              <a href="{{ url($catLinkPrefix . '/category/' . $pCat->slug) }}" class="cat-italic" style="color:#ff7b82; font-size:1.08rem; margin-bottom:0; text-decoration:underline;">
                {{ $pCat->name }}
              </a>
              @if(!$loop->last)
                <span style="color:var(--text-dim);">/</span>
              @endif
            @endforeach
            <span style="color:var(--text-dim);">·</span>
          @endif
          <span style="font-size:0.6875rem; font-weight:800; letter-spacing:2px; text-transform:uppercase; background:rgba(255,255,255,0.1); color:#fff; padding:3px 10px; border-radius:2px;">
            Icon
          </span>
          <span style="color:var(--text-dim);">·</span>
          @if($hasCity)
            <a href="{{ url('/' . $cSlug) }}" style="font-size:0.75rem; font-weight:700; letter-spacing:1.5px; text-transform:uppercase; color:var(--text-muted); text-decoration:underline;">
              {{ $cName }}
            </a>
          @else
            <span style="font-size:0.75rem; font-weight:700; letter-spacing:1.5px; text-transform:uppercase; color:var(--text-muted);">
              {{ $cName }}
            </span>
          @endif
        </div>

        <h1 style="font-family:var(--font-main); font-size:clamp(1.9rem, 3.6vw, 2.85rem); font-weight:700; line-height:1.12; color:#ffffff; margin-bottom:10px; letter-spacing:-0.025em;">
          {{ $person->name }}
        </h1>

        <p style="font-family:var(--font-quote); font-size:clamp(1.08rem, 1.45vw, 1.25rem); font-style:italic; line-height:1.38; color:var(--text-white); max-width:68ch; margin-bottom:12px;">
          {{ $person->tagline ?: ($person->profession . ($person->organization ? ' with ' . $person->organization : '')) }}
        </p>

        @php
          $metaLine = array_values(array_filter([
              $person->profession ?: null,
              $person->organization ?: null,
              'Permanent Archive Record',
          ]));
        @endphp
        <div style="font-size:0.74rem; font-weight:700; letter-spacing:1.3px; text-transform:uppercase; color:var(--text-muted); line-height:1.5;">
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
          <blockquote style="border-left:3px solid var(--vogue-red); padding-left:20px; margin:22px 0; font-family:var(--font-italic-cat); font-size:1.22rem; font-style:italic; line-height:1.42; color:#ffffff;">
            “Selected with purpose. Documented with responsibility.”
          </blockquote>

          <!-- Long-Form Biography / Profile Story -->
          <div class="ci-editorial-prose ci-editorial-prose--dark" style="margin-bottom:28px;">
            @if($person->bio)
              @if(strip_tags($person->bio) !== $person->bio)
                {!! \App\Support\HtmlSanitizer::clean($person->bio) !!}
              @else
                @foreach(explode("\n", $person->bio) as $para)
                  @if(trim($para))
                    <p>{{ trim($para) }}</p>
                  @endif
                @endforeach
              @endif
            @else
              <p>
                {{ $person->name }} is recognized within {{ $cName }} Icons for exemplary work, enduring dedication, and demonstrable impact in {{ $person->category ? strtolower($person->category->name) : 'their field' }}. 
                Serving as {{ $person->profession }}{{ $person->organization ? ' at ' . $person->organization : '' }}, their contribution forms part of the city's living intellectual and cultural heritage.
              </p>
              <p>
                Through disciplined practice and principled leadership, their journey exemplifies the standards of verifiable achievement and lasting relevance prioritized by this platform.
              </p>
            @endif
          </div>

          @if(is_array($person->gallery_images) && count($person->gallery_images) > 0)
            <div style="margin: 24px 0 28px;">
              <h2 style="font-size:0.75rem; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--text-dim); margin:0 0 14px;">
                Editorial Gallery
              </h2>
              <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(170px, 1fr)); gap:12px;">
                @foreach($person->gallery_images as $gImg)
                  <div style="aspect-ratio:4/3; overflow:hidden; border-radius:4px; border:1px solid rgba(255,255,255,0.1); background:#18181c;">
                    <img src="{{ $gImg }}" alt="{{ $person->name }} gallery image" loading="lazy" style="width:100%; height:100%; object-fit:cover; display:block;">
                  </div>
                @endforeach
              </div>
            </div>
          @endif

          @if($person->tags && $person->tags->count() > 0)
            <div style="margin: 20px 0 24px; padding-top:16px; border-top:1px solid rgba(255,255,255,0.08); display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
              <span style="font-size:0.75rem; font-weight:700; letter-spacing:0.06em; text-transform:uppercase; color:var(--text-dim); margin-right:6px;">Topics:</span>
              @foreach($person->tags as $tag)
                <a href="{{ url('/search?q=' . urlencode($tag->name)) }}" class="rm-filter-pill" style="font-size:0.72rem; padding:4px 12px;">{{ $tag->name }}</a>
              @endforeach
            </div>
          @endif

          <!-- Official Standards Notice -->
          <div style="background:#242424; border:1px solid rgba(255,255,255,0.08); padding:20px 24px; border-radius:4px; margin-top:28px;">
            <h3 style="font-family:var(--font-main); font-size:1.05rem; font-weight:700; color:#ffffff; margin:0 0 6px;">
              Editorial Independence Notice
            </h3>
            <p style="font-size:0.94rem; line-height:1.54; color:var(--text-muted); margin:0;">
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
                    @if($person->category)
                      <tr style="border-bottom:1px solid rgba(255,255,255,0.07);">
                        <th scope="row" style="text-align:left; vertical-align:top; padding:11px 12px 11px 0; width:38%; font-size:0.74rem; font-weight:700; color:var(--text-dim);">Category</th>
                        <td style="vertical-align:top; padding:11px 0; color:#ffffff; font-weight:600;">{{ $person->category->name }}</td>
                      </tr>
                    @endif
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
                    <tr>
                      <th scope="row" style="text-align:left; vertical-align:top; padding:11px 12px 11px 0; width:38%; font-size:0.74rem; font-weight:700; color:var(--text-dim);">Edition</th>
                      <td style="vertical-align:top; padding:11px 0; color:#ffffff;">{{ $cName }}</td>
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
              Know an Icon Worth Documenting?
            </h3>
            <p style="font-size:0.95rem; line-height:1.55; color:var(--text-muted); margin-bottom:18px;">
              Nominate yourself or someone whose work, journey or contribution deserves editorial consideration.
            </p>
            <a href="{{ $hasCity ? url('/' . $cSlug . '/nominate') : url('/nominate') }}" class="btn-pill" style="background:var(--vogue-red); padding:10px 24px; margin-top:0;">
              Submit a Nomination
            </a>
          </div>

        </div>

      </div>

      <!-- More Documented Profiles -->
      @if($morePeople && $morePeople->count() > 0)
        <section style="margin-top:64px; border-top:1px solid rgba(255,255,255,0.08); padding-top:40px;">
          <div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:28px;">
            <div>
              <h2 style="font-family:var(--font-sans); font-size:clamp(1.6rem, 2.5vw, 2.2rem); font-weight:700; color:#fff; margin:0;">
                More Documented Icons
              </h2>
            </div>
            <a href="{{ $hasCity ? url('/' . $cSlug . '/icons') : url('/icons') }}" class="btn-pill" style="margin-top:0;">
              View All Icons &rarr;
            </a>
          </div>

          <div class="rm-grid-cards">
            @foreach($morePeople as $other)
              @php $oImg = $other->portrait_image ?: $other->cover_image; @endphp
              <a href="{{ url('/person/' . ($other->slug ?: $other->id)) }}" class="rm-grid-card">
                @if($oImg)
                  <img src="{{ $oImg }}" alt="{{ $other->name }}" class="rm-grid-card-img" loading="lazy">
                @else
                  <div class="rm-grid-card-img ci-img-fallback"></div>
                @endif
                <div class="rm-grid-card-overlay"></div>
                <div class="rm-grid-card-body">
                  @if($other->category)
                    <span class="cat-italic">{{ $other->category->name }}</span>
                  @endif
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
