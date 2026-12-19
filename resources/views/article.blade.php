@php
  $hasCity = !empty($article->city);
  $cSlug = $hasCity ? $article->city->slug : null;
  $cName = $hasCity ? $article->city->name : 'CityIcons';
  $articleTitle = ($article->meta_title ?: $article->title) . ($hasCity ? " — {$cName} · CITYICONS" : " — CITYICONS");
  $articleDesc = $article->meta_description
    ?: ($article->excerpt ?: \Illuminate\Support\Str::limit(strip_tags((string) $article->body), 155));
  $articleUrl = url('/article/' . ($article->slug ?: $article->id));
  $articleImage = $article->cover_image
    ? (str_starts_with($article->cover_image, 'http') ? $article->cover_image : asset(ltrim($article->cover_image, '/')))
    : null;
  $articleSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'NewsArticle',
    'headline' => $article->title,
    'description' => \Illuminate\Support\Str::limit(strip_tags((string) $articleDesc), 160),
    'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $articleUrl],
    'url' => $articleUrl,
    'datePublished' => optional($article->published_at ?? $article->created_at)->toAtomString(),
    'dateModified' => optional($article->updated_at ?? $article->published_at)->toAtomString(),
    'author' => ['@type' => 'Person', 'name' => $article->author_name ?: 'CityIcons Editorial Desk'],
    'publisher' => [
      '@type' => 'NewsMediaOrganization',
      'name' => $siteSettings['site_name'] ?? 'CITYICONS',
    ],
  ];
  if ($articleImage) {
    $articleSchema['image'] = [$articleImage];
  }
  $breadcrumbs = [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
  ];
  if ($hasCity) {
    $breadcrumbs[] = ['@type' => 'ListItem', 'position' => 2, 'name' => $cName, 'item' => url('/' . $cSlug)];
    $breadcrumbs[] = ['@type' => 'ListItem', 'position' => 3, 'name' => 'Icons', 'item' => url('/' . $cSlug . '/icons')];
    $breadcrumbs[] = ['@type' => 'ListItem', 'position' => 4, 'name' => $article->title, 'item' => $articleUrl];
  } else {
    $breadcrumbs[] = ['@type' => 'ListItem', 'position' => 2, 'name' => 'Icons', 'item' => url('/icons')];
    $breadcrumbs[] = ['@type' => 'ListItem', 'position' => 3, 'name' => $article->title, 'item' => $articleUrl];
  }
  $breadcrumbSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => $breadcrumbs,
  ];
@endphp

<x-layouts.app
  :title="$articleTitle"
  :description="$articleDesc"
  :canonical="$articleUrl"
  ogType="article"
  :ogImage="$articleImage"
  :ogImageAlt="$article->title"
  :articleMeta="[
    'published_time' => optional($article->published_at)->toAtomString(),
    'modified_time' => optional($article->updated_at)->toAtomString(),
    'author' => $article->author_name ?: 'Editorial Desk',
    'section' => $article->category?->name,
  ]"
  :city="$article->city"
  :darkTheme="true"
  :transparentHeader="true"
>
  @push('schema')
    <script type="application/ld+json">{!! json_encode($articleSchema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
  @endpush

  <x-slot:header>
    <x-city-header :city="$article->city" active="icons" />
  </x-slot:header>

  <article style="padding: 24px 0 64px;">
    <div class="rm-container">

      <!-- Breadcrumbs -->
      <nav aria-label="Breadcrumb" style="font-size:0.72rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:var(--text-dim); margin-bottom:14px;">
        <a href="{{ url('/') }}" style="color:var(--text-dim);">Home</a>
        <span style="margin:0 8px;">/</span>
        @if($hasCity)
          <a href="{{ url('/' . $cSlug) }}" style="color:var(--text-dim);">{{ $cName }}</a>
          <span style="margin:0 8px;">/</span>
          <a href="{{ url('/' . $cSlug . '/icons') }}" style="color:var(--text-dim);">Icons</a>
        @else
          <a href="{{ url('/icons') }}" style="color:var(--text-dim);">Icons</a>
        @endif
        <span style="margin:0 8px;">/</span>
        <span style="color:var(--vogue-red-text, #ff7b82);">{{ Str::limit($article->title, 40) }}</span>
      </nav>

      <!-- Header Meta -->
      <header style="border-bottom:1px solid rgba(255,255,255,0.08); padding-bottom:16px; margin-bottom:24px;">
        <span class="cat-italic" style="color:var(--vogue-red-text, #ff7b82); font-size:1.05rem; margin-bottom:4px;">
          {{ $article->category ? $article->category->name : 'Editorial Story' }}
        </span>
        <h1 style="font-family:var(--font-sans); font-size:clamp(1.9rem, 3.6vw, 2.85rem); font-weight:700; line-height:1.12; margin:6px 0 10px; color:#ffffff; letter-spacing:-0.025em; max-width:22ch;">
          {{ $article->title }}
        </h1>
        @if($article->excerpt)
          <p style="font-family:var(--font-italic-cat); font-style:italic; font-size:clamp(1.08rem, 1.45vw, 1.25rem); line-height:1.38; color:var(--text-white); margin:0 0 14px; max-width:68ch;">
            {{ $article->excerpt }}
          </p>
        @endif
        
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px; font-size:0.78rem; letter-spacing:0.9px; text-transform:uppercase; font-weight:700; color:var(--text-muted); border-top:1px solid rgba(255,255,255,0.08); padding-top:12px;">
          <div style="display:flex; align-items:center; gap:8px;">
            <span>By {{ $article->author_name ?? 'Editorial Desk' }}</span>
            <span>·</span>
            <span>{{ $article->published_at ? $article->published_at->format('j F Y') : 'Recent' }}</span>
            @if($article->city)
              <span>·</span>
              <span style="color:var(--vogue-red-text, #ff7b82);">{{ $article->city->name }}</span>
            @endif
          </div>
          @if($article->pdf_path)
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
              <a href="{{ asset(ltrim($article->pdf_path, '/')) }}" target="_blank" rel="noopener" class="btn-pill" style="background:var(--vogue-red); margin-top:0; padding:8px 16px; font-size:0.72rem;">
                <i class="fa-solid fa-file-pdf"></i> Open PDF
              </a>
              <a href="{{ asset(ltrim($article->pdf_path, '/')) }}" download class="btn-pill" style="background:#333; margin-top:0; padding:8px 16px; font-size:0.72rem;">
                Download PDF
              </a>
            </div>
          @endif
        </div>
      </header>

      <!-- Lead Image -->
      @if($article->cover_image)
        <div style="margin-bottom:28px; border-radius:4px; overflow:hidden; border:1px solid rgba(255,255,255,0.08);">
          <img src="{{ $article->cover_image }}" alt="{{ $article->title }}" loading="eager" fetchpriority="high" decoding="async" style="width:100%; height:clamp(320px, 52vh, 540px); object-fit:cover; display:block;">
        </div>
      @endif

      <!-- Article Prose & Sidebar Layout -->
      <div class="editorial-split-2col">

        <!-- Story Body -->
        <div class="ci-editorial-prose ci-editorial-prose--dark">
          @php $rawBody = $article->body ?? ''; @endphp
          @if(strip_tags($rawBody) !== $rawBody)
            {!! \App\Support\HtmlSanitizer::clean($rawBody, true) !!}
          @else
            @foreach(explode("\n", $rawBody) as $para)
              @if(trim($para))
                <p>{{ trim($para) }}</p>
              @endif
            @endforeach
          @endif

          @if($article->tags && $article->tags->count() > 0)
            <div style="margin-top:28px; padding-top:18px; border-top:1px solid rgba(255,255,255,0.08); display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
              <span style="font-size:0.75rem; font-weight:700; letter-spacing:0.06em; text-transform:uppercase; color:var(--text-dim); margin-right:8px;">Topics:</span>
              @foreach($article->tags as $t)
                <span class="rm-filter-pill" style="font-size:0.72rem; padding:4px 12px;">{{ $t->name }}</span>
              @endforeach
            </div>
          @endif
        </div>

        <!-- Sidebar -->
        <aside style="display:flex; flex-direction:column; gap:20px;">
          @if($article->pdf_path)
            <div style="background:#242424; border:1px solid rgba(255,255,255,0.08); padding:22px; border-radius:4px;">
              <h3 style="font-family:var(--font-sans); font-size:1.15rem; font-weight:700; color:#fff; margin-bottom:8px;">
                Attached PDF Feature
              </h3>
              <p style="font-size:0.88rem; line-height:1.5; color:var(--text-muted); margin-bottom:14px;">
                Read or download the full archival PDF document for this {{ $article->category ? strtolower($article->category->name) . ' ' : '' }}feature.
              </p>
              <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <a href="{{ asset(ltrim($article->pdf_path, '/')) }}" target="_blank" rel="noopener" class="btn-pill" style="background:var(--vogue-red); margin-top:0;">
                  Open PDF &rarr;
                </a>
                <a href="{{ asset(ltrim($article->pdf_path, '/')) }}" download class="btn-pill" style="background:#333; margin-top:0;">
                  Download
                </a>
              </div>
            </div>
          @endif
          <div style="background:#242424; border:1px solid rgba(255,255,255,0.08); padding:22px; border-radius:4px;">
            <h3 style="font-family:var(--font-sans); font-size:1.2rem; font-weight:700; color:#fff; margin-bottom:8px;">
              {{ $hasCity ? $cName . ' Icons Edition' : 'CityIcons Network' }}
            </h3>
            <p style="font-size:0.9rem; line-height:1.52; color:var(--text-muted); margin-bottom:14px;">
              Documenting credible people, meaningful journeys and lasting contributions{{ $hasCity ? ' connected to ' . $cName : ' across India' }}.
            </p>
            <a href="{{ $hasCity ? url('/' . $cSlug) : url('/') }}" class="btn-pill" style="background:#333; margin-top:0;">
              {{ $hasCity ? 'Explore ' . $cName . ' Edition' : 'Explore All-India Home' }}
            </a>
          </div>

          <div style="background:#242424; border:1px solid rgba(255,255,255,0.08); padding:22px; border-radius:4px;">
            <h3 style="font-family:var(--font-sans); font-size:1.08rem; font-weight:700; color:#fff; margin:0 0 8px;">
              Know a Story Worth Documenting?
            </h3>
            <p style="font-size:0.9rem; line-height:1.52; color:var(--text-muted); margin-bottom:14px;">
              Nominate yourself or someone whose work, journey or contribution deserves editorial consideration.
            </p>
            <a href="{{ $hasCity ? url('/' . $cSlug . '/nominate') : url('/nominate') }}" class="btn-pill" style="background:var(--vogue-red); margin-top:0;">
              Submit a Nomination
            </a>
          </div>
        </aside>

      </div>

      @if(isset($related) && $related->count() > 0)
        <section style="margin-top:44px; border-top:1px solid rgba(255,255,255,0.08); padding-top:32px;">
          <div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
            <div>
              <h2 style="font-family:var(--font-sans); font-size:clamp(1.5rem, 2.4vw, 2rem); font-weight:700; color:#fff; margin:0;">
                More {{ $hasCity ? 'From ' . $cName : 'Editorial Stories' }}
              </h2>
            </div>
            <a href="{{ $hasCity ? url('/' . $cSlug . '/icons') : url('/icons') }}" class="btn-pill" style="margin-top:0;">
              View All Icons &rarr;
            </a>
          </div>

          <div class="rm-grid-cards">
            @foreach($related as $rel)
              <a href="{{ $rel->publicUrl() }}" class="rm-grid-card">
                @if($rel->cover_image)
                  <img src="{{ $rel->cover_image }}" alt="{{ $rel->title }}" class="rm-grid-card-img" loading="lazy">
                @else
                  <div class="rm-grid-card-img ci-img-fallback"></div>
                @endif
                <div class="rm-grid-card-overlay"></div>
                <div class="rm-grid-card-body">
                  <span class="cat-italic">{{ $rel->category ? $rel->category->name : 'Story' }}</span>
                  <h3 class="rm-grid-card-title">{{ $rel->title }}</h3>
                </div>
              </a>
            @endforeach
          </div>
        </section>
      @endif

    </div>
  </article>

</x-layouts.app>
