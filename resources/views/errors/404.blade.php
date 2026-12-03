<x-layouts.app title="404 — Page Not Found · CITYICONS">

  <section style="padding:80px 0; text-align:center;">
    <div class="vogue-container">
      <span class="vogue-rubric vogue-rubric--red" style="margin-bottom:12px;">ERROR 404</span>
      <h1 style="font-family:var(--font-didot); font-size:clamp(2.25rem, 4.8vw, 3.75rem); font-weight:500; line-height:1.15; margin-bottom:16px; color:var(--vogue-black);">
        This Page Could Not Be Found
      </h1>
      <p style="font-family:var(--font-garamond); font-size:1.3rem; color:var(--vogue-muted); max-width:560px; margin:0 auto 32px;">
        The story or edition may have moved, or the address may be incorrect.
      </p>

      <div style="display:flex; justify-content:center; gap:16px; flex-wrap:wrap;">
        <a href="{{ url('/') }}" class="vogue-btn-solid">
          Return Home
        </a>
        <a href="{{ url('/stories') }}" class="vogue-btn-outline">
          Explore Stories
        </a>
      </div>
    </div>
  </section>

</x-layouts.app>
