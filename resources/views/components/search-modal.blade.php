<!-- ══ SEARCH MODAL OVERLAY (ADAPTIVE LIGHT / DARK) ═════════════ -->
<div class="vogue-search-modal" id="vogue-search-modal" role="dialog" aria-modal="true" aria-label="Search CityIcons" aria-hidden="true" inert>
  <div class="vogue-search-wrap">
    <button class="vogue-search-close" id="btn-close-search" aria-label="Close search">&times;</button>
    <form action="{{ url('/search') }}" method="GET" class="vogue-search-form" id="vogue-search-form">
      <label for="vogue-search-input" class="sr-only">Search icons, categories, or cities</label>
      <input type="text" name="q" class="vogue-search-input" id="vogue-search-input" placeholder="Search icons, categories, or cities">
      <button type="submit" class="vogue-search-submit" aria-label="Submit search">
        <i class="fas fa-search" aria-hidden="true"></i>
      </button>
    </form>
    <div id="vogue-search-results" class="vogue-search-results" aria-live="polite" aria-atomic="false"></div>
  </div>
</div>
