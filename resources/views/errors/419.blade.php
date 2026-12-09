<x-layouts.app title="419 — Session Expired · CITYICONS" robots="noindex, nofollow">

  <section style="padding:80px 0; text-align:center;">
    <div class="vogue-container">
      <h1 style="font-family:var(--font-didot); font-size:clamp(2.25rem, 4.8vw, 3.5rem); font-weight:500; line-height:1.15; margin-bottom:16px; color:var(--vogue-black);">
        Session Expired
      </h1>
      <p style="font-family:var(--font-garamond); font-size:1.25rem; color:var(--vogue-muted); max-width:560px; margin:0 auto 32px;">
        Your security token expired due to inactivity. Please reload the previous page and submit again.
      </p>
      <div style="display:flex; justify-content:center; gap:16px; flex-wrap:wrap;">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" class="vogue-btn-solid">Go Back &amp; Retry</a>
        <a href="{{ url('/') }}" class="vogue-btn-outline">Return Home</a>
      </div>
    </div>
  </section>

</x-layouts.app>
