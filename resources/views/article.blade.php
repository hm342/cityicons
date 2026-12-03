@php
  $hasCity = !empty($article->city);
  $cSlug = $hasCity ? $article->city->slug : null;
  $cName = $hasCity ? $article->city->name : 'CityIcons';
@endphp

<x-layouts.app title="{{ $article->title }} — CITYICONS" :city="$article->city" :darkTheme="true" :transparentHeader="true">

  <x-city-header :city="$article->city" active="stories" />

  <article style="padding: 40px 0 80px;">
    <div class="rm-container">

      <!-- Breadcrumbs -->
      <nav aria-label="Breadcrumb" style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:var(--text-dim); margin-bottom:24px;">
        <a href="{{ url('/') }}" style="color:var(--text-dim);">Home</a>
        <span style="margin:0 8px;">/</span>
        @if($hasCity)
          <a href="{{ url('/' . $cSlug) }}" style="color:var(--text-dim);">{{ $cName }}</a>
          <span style="margin:0 8px;">/</span>
          <a href="{{ url('/' . $cSlug . '/stories') }}" style="color:var(--text-dim);">Stories</a>
        @else
          <a href="{{ url('/stories') }}" style="color:var(--text-dim);">Stories</a>
        @endif
        <span style="margin:0 8px;">/</span>
        <span style="color:var(--vogue-red);">{{ Str::limit($article->title, 40) }}</span>
      </nav>

      <!-- Header Meta -->
      <header style="border-bottom:1px solid rgba(255,255,255,0.08); padding-bottom:24px; margin-bottom:32px;">
        <span class="cat-italic" style="color:var(--vogue-red); font-size:1.15rem; margin-bottom:6px;">
          {{ $article->category ? $article->category->name : 'Editorial Story' }}
        </span>
        <h1 style="font-family:var(--font-sans); font-size:clamp(2.2rem, 4.5vw, 3.6rem); font-weight:700; line-height:1.15; margin:10px 0 16px; color:#ffffff; letter-spacing:-0.5px;">
          {{ $article->title }}
        </h1>
        @if($article->excerpt)
          <p style="font-family:var(--font-italic-cat); font-style:italic; font-size:clamp(1.25rem, 2vw, 1.6rem); line-height:1.45; color:var(--text-white); margin-bottom:20px;">
            {{ $article->excerpt }}
          </p>
        @endif
        
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; font-size:0.8rem; letter-spacing:1px; text-transform:uppercase; font-weight:700; color:var(--text-muted); border-top:1px solid rgba(255,255,255,0.08); padding-top:16px;">
          <div style="display:flex; align-items:center; gap:8px;">
            <span>By {{ $article->author_name ?? 'Editorial Desk' }}</span>
            <span>·</span>
            <span>{{ $article->published_at ? $article->published_at->format('j F Y') : 'Recent' }}</span>
            @if($article->city)
              <span>·</span>
              <span style="color:var(--vogue-red);">{{ $article->city->name }}</span>
            @endif
          </div>
          <div class="post-share-inline" style="margin-top:0;">
            <span class="share-txt">Share:</span>
            <a href="https://api.whatsapp.com/send?text={{ urlencode($article->title . ' — ' . url()->current()) }}" target="_blank" rel="noopener" aria-label="Share on WhatsApp" style="color:#25d366;"><i class="fab fa-whatsapp"></i></a>
            <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode(url()->current()) }}" target="_blank" rel="noopener" aria-label="Share on LinkedIn"><i class="fab fa-linkedin-in"></i></a>
            <a href="https://facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}" target="_blank" rel="noopener" aria-label="Share on Facebook"><i class="fab fa-facebook-f"></i></a>
            <a href="https://twitter.com/intent/tweet?url={{ urlencode(url()->current()) }}&text={{ urlencode($article->title) }}" target="_blank" rel="noopener" aria-label="Share on X"><i class="fab fa-x-twitter"></i></a>
            <a href="https://pinterest.com/pin/create/button/?url={{ urlencode(url()->current()) }}" target="_blank" rel="noopener" aria-label="Share on Pinterest"><i class="fab fa-pinterest-p"></i></a>
          </div>
        </div>
      </header>

      <!-- Lead Image -->
      @if($article->cover_image)
        <div style="margin-bottom:48px; border-radius:4px; overflow:hidden; border:1px solid rgba(255,255,255,0.08);">
          <img src="{{ $article->cover_image }}" alt="{{ $article->title }}" style="width:100%; height:clamp(360px, 58vh, 620px); object-fit:cover; display:block;">
        </div>
      @endif

      <!-- Article Prose & Sidebar Layout -->
      <div class="editorial-split-2col">

        <!-- Story Body -->
        <div style="font-family:var(--font-sans); font-size:1.125rem; line-height:1.85; color:#d6d6d6;">
          @if(strip_tags($article->content) !== $article->content)
            {!! $article->content !!}
          @else
            @foreach(explode("\n", $article->content) as $para)
              @if(trim($para))
                <p style="margin-bottom:24px;">{{ trim($para) }}</p>
              @endif
            @endforeach
          @endif

          @if($article->tags && $article->tags->count() > 0)
            <div style="margin-top:40px; padding-top:24px; border-top:1px solid rgba(255,255,255,0.08); display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
              <span style="font-size:0.75rem; font-weight:700; letter-spacing:0.06em; text-transform:uppercase; color:var(--text-dim); margin-right:8px;">Topics:</span>
              @foreach($article->tags as $t)
                <span class="rm-filter-pill" style="font-size:0.72rem; padding:4px 12px;">{{ $t->name }}</span>
              @endforeach
            </div>
          @endif
        </div>

        <!-- Sidebar -->
        <aside style="display:flex; flex-direction:column; gap:24px;">
          <div style="background:#242424; border:1px solid rgba(255,255,255,0.08); padding:28px; border-radius:4px;">
            <span class="cat-italic" style="color:var(--vogue-red); font-size:1.1rem; margin-bottom:8px;">Editorial Dispatch</span>
            <h3 style="font-family:var(--font-sans); font-size:1.35rem; font-weight:700; color:#fff; margin-bottom:10px;">
              {{ $hasCity ? $cName . ' Icons Edition' : 'CityIcons Network' }}
            </h3>
            <p style="font-size:0.9rem; line-height:1.6; color:var(--text-muted); margin-bottom:16px;">
              Documenting credible people, meaningful journeys and lasting contributions{{ $hasCity ? ' connected to ' . $cName : ' across India' }}.
            </p>
            <a href="{{ $hasCity ? url('/' . $cSlug) : url('/') }}" class="btn-pill" style="background:#333; margin-top:0;">
              {{ $hasCity ? 'Explore ' . $cName . ' Edition' : 'Explore All-India Home' }}
            </a>
          </div>

          <div style="background:#242424; border:1px solid rgba(255,255,255,0.08); padding:28px; border-radius:4px;">
            <div style="font-size:0.75rem; font-weight:700; letter-spacing:0.08em; text-transform:uppercase; color:var(--vogue-red); margin-bottom:8px;">
              Know a Story Worth Documenting?
            </div>
            <p style="font-size:0.9rem; line-height:1.6; color:var(--text-muted); margin-bottom:18px;">
              Nominate yourself or someone whose work, journey or contribution deserves editorial consideration.
            </p>
            <a href="{{ $hasCity ? url('/' . $cSlug . '/nominate') : url('/nominate') }}" class="btn-pill" style="background:var(--vogue-red); margin-top:0;">
              Submit a Nomination
            </a>
          </div>
        </aside>

      </div>

      @if(isset($related) && $related->count() > 0)
        <section style="margin-top:64px; border-top:1px solid rgba(255,255,255,0.08); padding-top:40px;">
          <div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
            <div>
              <span class="cat-italic" style="color:var(--vogue-red); font-size:1.1rem; margin-bottom:4px;">Continue Reading</span>
              <h2 style="font-family:var(--font-sans); font-size:clamp(1.5rem, 2.4vw, 2rem); font-weight:700; color:#fff; margin:0;">
                More {{ $hasCity ? 'From ' . $cName : 'Editorial Stories' }}
              </h2>
            </div>
            <a href="{{ $hasCity ? url('/' . $cSlug . '/stories') : url('/stories') }}" class="btn-pill" style="margin-top:0;">
              View All Stories &rarr;
            </a>
          </div>

          <div class="rm-grid-cards">
            @foreach($related as $rel)
              <a href="{{ url('/article/' . $rel->id) }}" class="rm-grid-card">
                <img src="{{ $rel->cover_image }}" alt="{{ $rel->title }}" class="rm-grid-card-img" loading="lazy">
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
