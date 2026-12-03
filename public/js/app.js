/**
 * CITYICONS — Unified Client-Side Interactive Engine
 * Accessible, zero-dependency controller for:
 * 1. Offcanvas Drawer & Search Modal (with ARIA, focus management, & live search)
 * 2. Editorial Track Carousels (City Dispatch & Cinema tracks)
 * 3. City Hero Slider (with keyboard support & reduced-motion respect)
 * 4. Smart Sticky Header & Back-to-Top
 * 5. Photo Error Fallback (excludes brand logos)
 */
document.addEventListener('DOMContentLoaded', () => {
  const drawer = document.getElementById('vogue-drawer');
  const overlay = document.getElementById('vogue-overlay');
  const btnOpenDrawer = document.getElementById('btn-open-drawer');
  const btnCloseDrawer = document.getElementById('btn-close-drawer');

  const searchModal = document.getElementById('vogue-search-modal');
  const btnOpenSearch = document.getElementById('btn-open-search');
  const btnCloseSearch = document.getElementById('btn-close-search');
  const searchInput = document.getElementById('vogue-search-input');
  const searchResults = document.getElementById('vogue-search-results');

  function syncBodyScrollLock() {
    const drawerOpen = drawer?.classList.contains('open');
    const searchOpen = searchModal?.classList.contains('open');
    document.body.style.overflow = (drawerOpen || searchOpen) ? 'hidden' : '';
  }

  // ── 1. OFFCANVAS SLIDEOUT DRAWER ──────────────────────────────
  function openDrawer() {
    if (!drawer || !overlay) return;
    drawer.classList.add('open');
    overlay.classList.add('open');
    drawer.setAttribute('aria-hidden', 'false');
    btnOpenDrawer?.setAttribute('aria-expanded', 'true');
    syncBodyScrollLock();
    setTimeout(() => btnCloseDrawer?.focus(), 100);
  }

  function closeDrawer(restoreFocus = true) {
    if (!drawer || !overlay || !drawer.classList.contains('open')) return;
    drawer.classList.remove('open');
    overlay.classList.remove('open');
    drawer.setAttribute('aria-hidden', 'true');
    btnOpenDrawer?.setAttribute('aria-expanded', 'false');
    syncBodyScrollLock();
    if (restoreFocus) btnOpenDrawer?.focus();
  }

  btnOpenDrawer?.addEventListener('click', openDrawer);
  btnCloseDrawer?.addEventListener('click', () => closeDrawer(true));
  overlay?.addEventListener('click', () => closeDrawer(true));

  drawer?.querySelectorAll('a[href]').forEach((link) => {
    link.addEventListener('click', () => closeDrawer(false));
  });

  // ── 2. SEARCH MODAL & LIVE INSTANT SEARCH ─────────────────────
  function openSearch() {
    if (!searchModal) return;
    if (drawer?.classList.contains('open')) closeDrawer(false);
    searchModal.classList.add('open');
    searchModal.setAttribute('aria-hidden', 'false');
    btnOpenSearch?.setAttribute('aria-expanded', 'true');
    syncBodyScrollLock();
    setTimeout(() => searchInput?.focus(), 120);
  }

  function closeSearch(restoreFocus = true) {
    if (!searchModal || !searchModal.classList.contains('open')) return;
    searchModal.classList.remove('open');
    searchModal.setAttribute('aria-hidden', 'true');
    btnOpenSearch?.setAttribute('aria-expanded', 'false');
    syncBodyScrollLock();
    if (restoreFocus) btnOpenSearch?.focus();
  }

  btnOpenSearch?.addEventListener('click', openSearch);
  btnCloseSearch?.addEventListener('click', () => closeSearch(true));
  searchModal?.addEventListener('click', (e) => {
    if (e.target === searchModal) closeSearch(true);
  });

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
  }

  let searchDebounce = null;
  searchInput?.addEventListener('input', () => {
    const query = searchInput.value.trim();
    clearTimeout(searchDebounce);
    if (!searchResults) return;

    if (query.length < 2) {
      searchResults.innerHTML = '';
      return;
    }

    searchDebounce = setTimeout(async () => {
      try {
        const res = await fetch(`/search?json=1&q=${encodeURIComponent(query)}`, {
          headers: { 'Accept': 'application/json' }
        });
        if (!res.ok) return;
        const data = await res.json();
        const people = Array.isArray(data.people) ? data.people.slice(0, 4) : [];
        const articles = Array.isArray(data.articles) ? data.articles.slice(0, 5) : [];

        if (people.length === 0 && articles.length === 0) {
          searchResults.innerHTML = `<div style="padding:16px 0; opacity:0.75; font-size:0.9rem;">No instant matches for "${escapeHtml(query)}". Press Enter to view full search.</div>`;
          return;
        }

        const renderItem = (item, isPerson) => {
          const title = escapeHtml(isPerson ? item.name : item.title);
          const meta = escapeHtml(isPerson ? `${item.profession || item.category}${item.city ? ' · ' + item.city : ''}` : `${item.category}${item.city ? ' · ' + item.city : ''}`);
          const thumb = item.image ? `<img src="${escapeHtml(item.image)}" alt="" class="vogue-search-result-thumb">` : '';
          return `
            <a href="${escapeHtml(item.url)}" class="vogue-search-result-item">
              ${thumb}
              <div>
                <div style="font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:var(--vogue-red);">${isPerson ? 'Icon / Profile' : 'Editorial Story'}</div>
                <div style="font-size:1rem; font-weight:600;">${title}</div>
                <div style="font-size:0.8rem; opacity:0.75;">${meta}</div>
              </div>
            </a>
          `;
        };

        searchResults.innerHTML = [
          ...people.map((p) => renderItem(p, true)),
          ...articles.map((a) => renderItem(a, false))
        ].join('');
      } catch (_) {
        // Silent network fallback: pressing Enter submits normal GET /search
      }
    }, 220);
  });

  // ── 3. GLOBAL KEYBOARD SHORTCUTS ──────────────────────────────
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      if (searchModal?.classList.contains('open')) closeSearch(true);
      if (drawer?.classList.contains('open')) closeDrawer(true);
    }
  });

  // ── 4. EDITORIAL HORIZONTAL TRACK CAROUSELS ───────────────────
  function bindTrack(trackId, prevId, nextId) {
    const track = document.getElementById(trackId);
    if (!track) return;
    document.getElementById(prevId)?.addEventListener('click', () => {
      track.scrollBy({ left: -320, behavior: 'smooth' });
    });
    document.getElementById(nextId)?.addEventListener('click', () => {
      track.scrollBy({ left: 320, behavior: 'smooth' });
    });
  }
  bindTrack('city-news-track', 'btn-strip-prev', 'btn-strip-next');
  bindTrack('ahmedabad-cinema-track', 'btn-ahmd-prev', 'btn-ahmd-next');

  // ── 5. CITY EDITION HERO SLIDER ───────────────────────────────
  const rmHero = document.getElementById('rm-hero-wrap') || document.querySelector('.rm-hero-wrap');
  if (rmHero) {
    const slides = rmHero.querySelectorAll('.rm-hero-slide');
    const dots = rmHero.querySelectorAll('.rm-hero-dot');
    const btnPrev = rmHero.querySelector('.rm-hero-arrow.prev');
    const btnNext = rmHero.querySelector('.rm-hero-arrow.next');

    const total = slides.length;
    let current = 0;
    let timer = null;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function activateSlide(idx) {
      if (total === 0) return;
      slides[current]?.classList.remove('active', 'is-active');
      dots[current]?.classList.remove('active', 'is-active');

      current = (idx + total) % total;

      slides[current]?.classList.add('active', 'is-active');
      dots[current]?.classList.add('active', 'is-active');
    }

    // Ensure Slide 0 is explicitly active on load
    activateSlide(0);

    function startTimer() {
      if (total > 1 && !reducedMotion) {
        timer = setInterval(() => activateSlide(current + 1), 7000);
      }
    }

    function stopTimer() {
      if (timer) {
        clearInterval(timer);
        timer = null;
      }
    }

    function resetTimer() {
      stopTimer();
      startTimer();
    }

    if (btnNext) {
      btnNext.addEventListener('click', (e) => {
        e.preventDefault();
        activateSlide(current + 1);
        resetTimer();
      });
      btnNext.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          activateSlide(current + 1);
          resetTimer();
        }
      });
    }

    if (btnPrev) {
      btnPrev.addEventListener('click', (e) => {
        e.preventDefault();
        activateSlide(current - 1);
        resetTimer();
      });
      btnPrev.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          activateSlide(current - 1);
          resetTimer();
        }
      });
    }

    dots.forEach((dot, idx) => {
      dot.addEventListener('click', (e) => {
        e.preventDefault();
        activateSlide(idx);
        resetTimer();
      });
      dot.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          activateSlide(idx);
          resetTimer();
        }
      });
    });

    rmHero.addEventListener('mouseenter', stopTimer);
    rmHero.addEventListener('mouseleave', startTimer);
    startTimer();
  }

  // ── 6. SMART STICKY CITY HEADER ───────────────────────────────
  const rmHeaders = document.querySelectorAll('.rm-header-overlay, .rm-subpage-header');
  if (rmHeaders.length > 0) {
    let lastScrollY = window.pageYOffset || document.documentElement.scrollTop;
    let scrollDelta = 0;
    const scrollThreshold = 64;

    window.addEventListener('scroll', () => {
      const currentScrollY = Math.max(0, window.pageYOffset || document.documentElement.scrollTop);
      const isDown = currentScrollY > lastScrollY;

      rmHeaders.forEach((header) => {
        if (currentScrollY > 48) {
          header.classList.add('is-sticky');
        } else {
          header.classList.remove('is-sticky', 'sticky-nav-hidden', 'sticky-nav-visible');
        }

        if (currentScrollY > 180) {
          if (isDown) {
            scrollDelta = 0;
            header.classList.add('sticky-nav-hidden');
            header.classList.remove('sticky-nav-visible');
          } else {
            scrollDelta += (lastScrollY - currentScrollY);
            if (scrollDelta > scrollThreshold) {
              header.classList.remove('sticky-nav-hidden');
              header.classList.add('sticky-nav-visible');
            }
          }
        } else {
          scrollDelta = 0;
          header.classList.remove('sticky-nav-hidden', 'sticky-nav-visible');
        }
      });

      lastScrollY = currentScrollY;
    }, { passive: true });
  }

  // ── 7. FLOATING BACK-TO-TOP BUTTON ────────────────────────────
  const btnBackToTop = document.getElementById('rm-back-to-top');
  if (btnBackToTop) {
    window.addEventListener('scroll', () => {
      btnBackToTop.classList.toggle('is-visible', window.scrollY > 360);
    }, { passive: true });

    btnBackToTop.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  // ── 8. CONTENT PHOTO ERROR RESILIENCE (EXCLUDES BRAND LOGOS) ──
  const photoFallback = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 800 500' width='800' height='500'%3E%3Crect width='800' height='500' fill='%231a1a1a'/%3E%3Ctext x='50%25' y='50%25' dominant-baseline='middle' text-anchor='middle' fill='%23666666' font-family='sans-serif' font-size='15' letter-spacing='3'%3ECITYICONS ARCHIVE%3C/text%3E%3C/svg%3E";

  function applyPhotoFallback(img) {
    if (!img || img.dataset.fallbackApplied) return;
    if (img.classList.contains('cityicon-logo-img') ||
        img.classList.contains('rm-city-brand-logo__img') ||
        img.classList.contains('vogue-footer-logo-img') ||
        img.closest('.cityicon-main-logo, .rm-city-brand-logo, .vogue-footer__logo-wrap, .hero-big-banner__brand-stamp')) {
      return;
    }
    img.dataset.fallbackApplied = 'true';
    img.src = photoFallback;
    img.style.objectFit = 'cover';
  }

  document.addEventListener('error', (e) => {
    if (e.target && e.target.tagName === 'IMG') {
      applyPhotoFallback(e.target);
    }
  }, true);

  document.querySelectorAll('img').forEach((img) => {
    if (img.complete && img.naturalWidth === 0 && img.getAttribute('src')) {
      applyPhotoFallback(img);
    }
  });
});
