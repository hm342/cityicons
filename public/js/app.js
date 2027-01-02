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

  const subscribeModal = document.getElementById('ci-subscribe-modal');
  const btnCloseSubscribe = document.getElementById('btn-close-subscribe');
  const subscribeForm = document.getElementById('ci-subscribe-form');
  const subscribeEmail = document.getElementById('ci-subscribe-email');
  const subscribeSource = document.getElementById('ci-subscribe-source');
  const subscribeFeedback = document.getElementById('ci-subscribe-feedback');
  const btnToggleNavCities = document.getElementById('btn-toggle-nav-cities');
  const navCitiesPanel = document.getElementById('ci-fs-cities-panel');
  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const scrollBehavior = prefersReducedMotion ? 'auto' : 'smooth';
  let lastSubscribeTrigger = null;

  function trapFocusInContainer(container, e) {
    if (e.key !== 'Tab' || !container) return;
    const focusables = Array.from(container.querySelectorAll(
      'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
    )).filter((el) => el.offsetParent !== null && !el.hasAttribute('hidden'));
    if (focusables.length === 0) return;
    const first = focusables[0];
    const last = focusables[focusables.length - 1];
    if (e.shiftKey && (document.activeElement === first || !container.contains(document.activeElement))) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && (document.activeElement === last || !container.contains(document.activeElement))) {
      e.preventDefault();
      first.focus();
    }
  }

  function syncBodyScrollLock() {
    const drawerOpen = drawer?.classList.contains('open');
    const searchOpen = searchModal?.classList.contains('open');
    const subscribeOpen = subscribeModal?.classList.contains('open');
    document.body.style.overflow = (drawerOpen || searchOpen || subscribeOpen) ? 'hidden' : '';
  }

  // ── 1. FULL-SCREEN NAVIGATION SLIDEBAR & CITIES BOX ───────────
  function openDrawer() {
    if (!drawer || !overlay) return;
    drawer.classList.add('open');
    overlay.classList.add('open');
    drawer.removeAttribute('inert');
    drawer.setAttribute('aria-hidden', 'false');
    btnOpenDrawer?.setAttribute('aria-expanded', 'true');
    syncBodyScrollLock();
    setTimeout(() => btnCloseDrawer?.focus(), 100);
  }

  function closeDrawer(restoreFocus = true) {
    if (!drawer || !overlay || !drawer.classList.contains('open')) return;
    drawer.classList.remove('open');
    overlay.classList.remove('open');
    drawer.setAttribute('inert', '');
    drawer.setAttribute('aria-hidden', 'true');
    btnOpenDrawer?.setAttribute('aria-expanded', 'false');
    syncBodyScrollLock();
    if (restoreFocus) btnOpenDrawer?.focus();
  }

  btnOpenDrawer?.addEventListener('click', openDrawer);
  btnCloseDrawer?.addEventListener('click', () => closeDrawer(true));
  overlay?.addEventListener('click', () => closeDrawer(true));

  drawer?.querySelectorAll('a[href]').forEach((link) => {
    link.addEventListener('click', (e) => {
      const href = link.getAttribute('href') || '';
      const hashIndex = href.indexOf('#');
      if (hashIndex !== -1) {
        try {
          const parsed = new URL(link.href, window.location.href);
          if (parsed.pathname.replace(/\/+$/, '') === window.location.pathname.replace(/\/+$/, '') && parsed.hash) {
            const target = document.getElementById(parsed.hash.slice(1));
            if (target) {
              e.preventDefault();
              closeDrawer(false);
              setTimeout(() => {
                target.scrollIntoView({ behavior: scrollBehavior, block: 'start' });
                history.replaceState(null, '', parsed.hash);
              }, prefersReducedMotion ? 0 : 160);
              return;
            }
          }
        } catch (_) {}
      }
      closeDrawer(false);
    });
  });

  btnToggleNavCities?.addEventListener('click', () => {
    if (!navCitiesPanel) return;
    const isExpanded = btnToggleNavCities.getAttribute('aria-expanded') === 'true';
    btnToggleNavCities.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
    navCitiesPanel.classList.toggle('is-open', !isExpanded);
  });

  // ── 1B. SIMPLE SUBSCRIBE BOX MODAL ────────────────────────────
  function openSubscribeModal(source = 'footer', triggerEl = null) {
    if (!subscribeModal) return;
    lastSubscribeTrigger = triggerEl || document.activeElement;
    if (drawer?.classList.contains('open')) closeDrawer(false);
    if (searchModal?.classList.contains('open')) closeSearch(false);
    if (subscribeSource) subscribeSource.value = source;
    if (subscribeFeedback) {
      subscribeFeedback.textContent = '';
      subscribeFeedback.className = 'ci-subscribe-feedback';
    }
    subscribeModal.classList.add('open');
    subscribeModal.setAttribute('aria-hidden', 'false');
    syncBodyScrollLock();
    setTimeout(() => subscribeEmail?.focus(), prefersReducedMotion ? 0 : 100);
  }

  function closeSubscribeModal(restoreFocus = true) {
    if (!subscribeModal || !subscribeModal.classList.contains('open')) return;
    subscribeModal.classList.remove('open');
    subscribeModal.setAttribute('aria-hidden', 'true');
    syncBodyScrollLock();
    if (restoreFocus && lastSubscribeTrigger && typeof lastSubscribeTrigger.focus === 'function') {
      lastSubscribeTrigger.focus();
    }
    lastSubscribeTrigger = null;
  }

  document.querySelectorAll('[data-open-subscribe]').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      openSubscribeModal(btn.getAttribute('data-subscribe-source') || 'footer', btn);
    });
  });

  btnCloseSubscribe?.addEventListener('click', () => closeSubscribeModal(true));
  subscribeModal?.addEventListener('click', (e) => {
    if (e.target === subscribeModal) closeSubscribeModal(true);
  });

  subscribeForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!subscribeEmail || !subscribeFeedback) return;
    const submitBtn = document.getElementById('ci-subscribe-submit');
    if (submitBtn) submitBtn.disabled = true;
    subscribeFeedback.textContent = 'Subscribing...';
    subscribeFeedback.className = 'ci-subscribe-feedback';

    try {
      const formData = new FormData(subscribeForm);
      const res = await fetch(subscribeForm.action, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        body: formData,
      });
      const data = await res.json().catch(() => ({}));
      if (res.ok && data.success) {
        const okMsg = data.message || 'Subscribed! You will receive notifications when new stories are published.';
        subscribeFeedback.textContent = okMsg;
        subscribeFeedback.className = 'ci-subscribe-feedback is-success';
        subscribeForm.reset();
        window.ciToast?.(okMsg, 'success');
      } else {
        const errMsg = data?.errors?.email?.[0] || data?.errors?.privacy_consent?.[0] || data?.message || 'Please enter a valid email address and confirm consent.';
        subscribeFeedback.textContent = errMsg;
        subscribeFeedback.className = 'ci-subscribe-feedback is-error';
        window.ciToast?.(errMsg, 'error');
      }
    } catch (_) {
      const errMsg = 'Network error while subscribing. Please check your connection and try again.';
      subscribeFeedback.textContent = errMsg;
      subscribeFeedback.className = 'ci-subscribe-feedback is-error';
      window.ciToast?.(errMsg, 'error');
    } finally {
      if (submitBtn) submitBtn.disabled = false;
    }
  });

  // ── 2. SEARCH MODAL & LIVE INSTANT SEARCH ─────────────────────
  const searchForm = document.getElementById('vogue-search-form');
  let searchAbortController = null;

  function openSearch() {
    if (!searchModal) return;
    if (drawer?.classList.contains('open')) closeDrawer(false);
    if (subscribeModal?.classList.contains('open')) closeSubscribeModal(false);
    searchModal.classList.add('open');
    searchModal.removeAttribute('inert');
    searchModal.setAttribute('aria-hidden', 'false');
    btnOpenSearch?.setAttribute('aria-expanded', 'true');
    syncBodyScrollLock();
    setTimeout(() => searchInput?.focus(), 120);
  }

  function closeSearch(restoreFocus = true) {
    if (!searchModal || !searchModal.classList.contains('open')) return;
    searchAbortController?.abort();
    searchModal.classList.remove('open');
    searchModal.setAttribute('inert', '');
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

    if (query.length < 1) {
      searchAbortController?.abort();
      searchResults.innerHTML = '';
      return;
    }

    searchDebounce = setTimeout(async () => {
      searchAbortController?.abort();
      searchAbortController = new AbortController();
      const baseAction = searchForm?.getAttribute('action') || '/search';
      const separator = baseAction.includes('?') ? '&' : '?';

      try {
        const res = await fetch(`${baseAction}${separator}json=1&q=${encodeURIComponent(query)}`, {
          headers: { 'Accept': 'application/json' },
          signal: searchAbortController.signal,
        });
        if (!res.ok) {
          searchResults.innerHTML = `<div style="padding:16px 0; opacity:0.8; font-size:0.9rem;">Search is temporarily busy (HTTP ${res.status}). Press Enter to open the search page.</div>`;
          return;
        }
        const data = await res.json();
        const cities = Array.isArray(data.cities) ? data.cities : [];
        const categories = Array.isArray(data.categories) ? data.categories : [];
        const people = Array.isArray(data.people) ? data.people.slice(0, 6) : [];
        const totalPeople = Number(data.total_people ?? people.length);

        if (people.length === 0 && cities.length === 0 && categories.length === 0) {
          searchResults.innerHTML = `<div style="padding:16px 0; opacity:0.75; font-size:0.9rem;">No instant matches for "${escapeHtml(query)}". Press Enter to view full search.</div>`;
          return;
        }

        const pillRows = [
          ...cities.map((c) => `<a href="${escapeHtml(c.url)}" class="vogue-search-result-item" style="padding:8px 10px;"><div style="font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:var(--vogue-red);">City Edition</div><div style="font-size:0.95rem; font-weight:600;">${escapeHtml(c.name)}${c.state ? ' · ' + escapeHtml(c.state) : ''}</div></a>`),
          ...categories.map((cat) => `<a href="${escapeHtml(cat.url)}" class="vogue-search-result-item" style="padding:8px 10px;"><div style="font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:var(--vogue-red);">Category</div><div style="font-size:0.95rem; font-weight:600;">${escapeHtml(cat.name)}${cat.city ? ' (' + escapeHtml(cat.city) + ')' : ''}</div></a>`),
        ];

        const personRows = people.map((item) => {
          const title = escapeHtml(item.name);
          const metaParts = [item.category, item.profession, item.city].filter(Boolean);
          const meta = escapeHtml(metaParts.join(' · '));
          const thumb = item.image
            ? `<img src="${escapeHtml(item.image)}" alt="" class="vogue-search-result-thumb">`
            : `<div class="vogue-search-result-thumb ci-img-fallback" aria-hidden="true"></div>`;
          return `
            <a href="${escapeHtml(item.url)}" class="vogue-search-result-item">
              ${thumb}
              <div>
                <div style="font-size:0.7rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:var(--vogue-red);">Icon Profile</div>
                <div style="font-size:1rem; font-weight:600;">${title}</div>
                <div style="font-size:0.8rem; opacity:0.75;">${meta}</div>
              </div>
            </a>
          `;
        });

        const viewAllUrl = `${baseAction}${separator}q=${encodeURIComponent(query)}`;
        const viewAllHtml = `<div style="padding:12px 0 4px;"><a href="${escapeHtml(viewAllUrl)}" style="font-size:0.82rem; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; text-decoration:underline;">View all results${totalPeople > people.length ? ` (${totalPeople} Icons)` : ''} &rarr;</a></div>`;

        searchResults.innerHTML = [...pillRows, ...personRows, viewAllHtml].join('');
      } catch (err) {
        if (err && err.name === 'AbortError') return;
        searchResults.innerHTML = `<div style="padding:16px 0; opacity:0.8; font-size:0.9rem;">Connection interrupted. Press Enter to submit search.</div>`;
      }
    }, 200);
  });

  // ── 3. GLOBAL KEYBOARD SHORTCUTS & FOCUS TRAP ─────────────────
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Tab') {
      const publicAlert = document.getElementById('ci-public-alert-modal');
      if (publicAlert?.classList.contains('is-open')) {
        trapFocusInContainer(publicAlert, e);
        return;
      }
      if (subscribeModal?.classList.contains('open')) {
        trapFocusInContainer(subscribeModal, e);
        return;
      }
      if (searchModal?.classList.contains('open')) {
        trapFocusInContainer(searchModal, e);
        return;
      }
      if (drawer?.classList.contains('open')) {
        trapFocusInContainer(drawer, e);
        return;
      }
    }

    if (e.key === 'Escape') {
      if (document.getElementById('ci-dialog-modal')?.classList.contains('is-open')) return;
      if (subscribeModal?.classList.contains('open')) { closeSubscribeModal(true); return; }
      if (searchModal?.classList.contains('open')) { closeSearch(true); return; }
      if (drawer?.classList.contains('open')) { closeDrawer(true); }
    }
  });

  // ── 4. EDITORIAL HORIZONTAL TRACK CAROUSELS ───────────────────
  function bindTrack(trackId, prevId, nextId) {
    const track = document.getElementById(trackId);
    if (!track) return;
    document.getElementById(prevId)?.addEventListener('click', () => {
      track.scrollBy({ left: -320, behavior: scrollBehavior });
    });
    document.getElementById(nextId)?.addEventListener('click', () => {
      track.scrollBy({ left: 320, behavior: scrollBehavior });
    });
  }
  bindTrack('city-news-track', 'btn-strip-prev', 'btn-strip-next');
  document.querySelectorAll('[data-track-prev]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById(btn.getAttribute('data-track-prev'))?.scrollBy({ left: -320, behavior: scrollBehavior });
    });
  });
  document.querySelectorAll('[data-track-next]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById(btn.getAttribute('data-track-next'))?.scrollBy({ left: 320, behavior: scrollBehavior });
    });
  });

  // ── 5. CITY EDITION LUXURY HERO SLIDER ────────────────────────
  const rmHero = document.getElementById('rm-hero-wrap') || document.querySelector('.rm-hero-wrap');
  if (rmHero) {
    const slides = rmHero.querySelectorAll('.rm-hero-slide');
    const dots = rmHero.querySelectorAll('.rm-hero-dot');
    const btnPrev = rmHero.querySelector('.rm-hero-arrow.prev');
    const btnNext = rmHero.querySelector('.rm-hero-arrow.next');
    const curCounter = rmHero.querySelector('[data-hero-current]');
    const progressFill = rmHero.querySelector('[data-hero-progress]');

    const total = slides.length;
    let current = 0;
    let timer = null;
    let userPaused = false;
    let isLocked = false;

    const formatNum = (n) => String(n).padStart(2, '0');

    const preloadSlideMedia = (idx) => {
      if (total <= 0) return;
      const targetSlide = slides[(idx + total) % total];
      const img = targetSlide?.querySelector('img.rm-hero-bg');
      if (img && img.getAttribute('loading') === 'lazy') {
        img.setAttribute('loading', 'eager');
      }
      if (img && img.src) {
        const pre = new Image();
        pre.decoding = 'async';
        pre.src = img.src;
      }
    };

    function activateSlide(idx, fromUser = false) {
      if (total === 0) return;
      if (fromUser && isLocked) return;

      const nextIdx = (idx + total) % total;
      if (fromUser && nextIdx === current) return;

      if (fromUser) {
        isLocked = true;
        window.setTimeout(() => { isLocked = false; }, 420);
      }

      slides[current]?.classList.remove('active', 'is-active');
      slides[current]?.setAttribute('aria-hidden', 'true');
      dots[current]?.classList.remove('active', 'is-active');
      dots[current]?.removeAttribute('aria-current');

      current = nextIdx;

      slides[current]?.classList.add('active', 'is-active');
      slides[current]?.removeAttribute('aria-hidden');
      dots[current]?.classList.add('active', 'is-active');
      dots[current]?.setAttribute('aria-current', 'true');

      if (curCounter) {
        curCounter.textContent = formatNum(current + 1);
      }
      if (progressFill && total > 0) {
        progressFill.style.width = `${(((current + 1) / total) * 100).toFixed(2)}%`;
      }

      preloadSlideMedia(current + 1);
    }

    // Ensure Slide 0 is explicitly active and next slide preloaded on initial paint
    activateSlide(0, false);

    function startTimer() {
      if (timer) {
        clearInterval(timer);
        timer = null;
      }
      if (total > 1 && !prefersReducedMotion && !userPaused && !document.hidden) {
        timer = setInterval(() => activateSlide(current + 1, false), 6500);
      }
    }

    function stopTimer() {
      if (timer) {
        clearInterval(timer);
        timer = null;
      }
    }

    function pauseOnInteract() {
      userPaused = true;
      stopTimer();
    }

    if (btnNext) {
      btnNext.addEventListener('click', (e) => {
        e.preventDefault();
        pauseOnInteract();
        activateSlide(current + 1, true);
      });
    }

    if (btnPrev) {
      btnPrev.addEventListener('click', (e) => {
        e.preventDefault();
        pauseOnInteract();
        activateSlide(current - 1, true);
      });
    }

    dots.forEach((dot, idx) => {
      dot.addEventListener('click', (e) => {
        e.preventDefault();
        pauseOnInteract();
        activateSlide(idx, true);
      });
    });

    // Touch / swipe support on mobile
    if (total > 1) {
      let touchStartX = 0;
      let touchStartY = 0;
      rmHero.addEventListener('touchstart', (e) => {
        const touch = e.changedTouches?.[0];
        if (!touch) return;
        touchStartX = touch.clientX;
        touchStartY = touch.clientY;
      }, { passive: true });

      rmHero.addEventListener('touchend', (e) => {
        const touch = e.changedTouches?.[0];
        if (!touch) return;
        const dx = touch.clientX - touchStartX;
        const dy = touch.clientY - touchStartY;
        if (Math.abs(dx) > 42 && Math.abs(dx) > Math.abs(dy)) {
          pauseOnInteract();
          activateSlide(dx < 0 ? current + 1 : current - 1, true);
        }
      }, { passive: true });
    }

    rmHero.addEventListener('mouseenter', stopTimer);
    rmHero.addEventListener('mouseleave', () => {
      if (!userPaused) startTimer();
    });
    document.addEventListener('visibilitychange', () => {
      if (document.hidden) {
        stopTimer();
      } else if (!userPaused) {
        startTimer();
      }
    });
    startTimer();
  }

  // Main Homepage Hero Icon Spotlight Carousel
  document.querySelectorAll('[data-hero-spotlight]').forEach((spotlight) => {
    const slides = spotlight.querySelectorAll('[data-hero-slide]');
    const dots = spotlight.querySelectorAll('[data-hero-dot]');
    const btnPrev = spotlight.querySelector('[data-hero-prev]');
    const btnNext = spotlight.querySelector('[data-hero-next]');
    const total = slides.length;
    if (total <= 1) return;

    let current = 0;
    let timer = null;

    const activate = (idx) => {
      slides[current]?.classList.remove('is-active');
      slides[current]?.setAttribute('aria-hidden', 'true');
      dots[current]?.classList.remove('is-active');
      dots[current]?.removeAttribute('aria-current');

      current = (idx + total) % total;

      slides[current]?.classList.add('is-active');
      slides[current]?.removeAttribute('aria-hidden');
      dots[current]?.classList.add('is-active');
      dots[current]?.setAttribute('aria-current', 'true');
    };

    const start = () => {
      if (!prefersReducedMotion) {
        timer = setInterval(() => activate(current + 1), 6000);
      }
    };

    const stop = () => {
      if (timer) {
        clearInterval(timer);
        timer = null;
      }
    };

    const reset = () => {
      stop();
      start();
    };

    btnNext?.addEventListener('click', (e) => {
      e.preventDefault();
      activate(current + 1);
      reset();
    });

    btnPrev?.addEventListener('click', (e) => {
      e.preventDefault();
      activate(current - 1);
      reset();
    });

    document.addEventListener('visibilitychange', () => {
      if (document.hidden) {
        stop();
      } else {
        reset();
      }
    });

    dots.forEach((dot, idx) => {
      dot.addEventListener('click', (e) => {
        e.preventDefault();
        activate(idx);
        reset();
      });
    });

    spotlight.addEventListener('mouseenter', stop);
    spotlight.addEventListener('mouseleave', start);
    start();
  });

  // ── 6. ALWAYS-VISIBLE SHRINKING STICKY HEADER ─────────────────
  const masterHeaders = document.querySelectorAll('.site-master-header');
  const rmHeaders = document.querySelectorAll('.rm-header-overlay, .rm-subpage-header');
  if (masterHeaders.length > 0 || rmHeaders.length > 0) {
    let isCompact = false;
    let headerTicking = false;

    const applyStickyHeaderState = () => {
      headerTicking = false;
      const currentScrollY = Math.max(0, window.pageYOffset || document.documentElement.scrollTop);

      // Hysteresis (56px enter / 16px exit) prevents threshold flicker when sticky header height compacts
      if (!isCompact && currentScrollY > 56) {
        isCompact = true;
      } else if (isCompact && currentScrollY < 16) {
        isCompact = false;
      }

      masterHeaders.forEach((header) => {
        header.classList.toggle('is-scrolled', isCompact);
      });

      rmHeaders.forEach((header) => {
        header.classList.toggle('is-sticky', isCompact);
        header.classList.remove('sticky-nav-hidden');
        header.classList.add('sticky-nav-visible');
      });
    };

    window.addEventListener('scroll', () => {
      if (!headerTicking) {
        headerTicking = true;
        window.requestAnimationFrame(applyStickyHeaderState);
      }
    }, { passive: true });

    applyStickyHeaderState();
  }

  // ── 7. FLOATING BACK-TO-TOP BUTTON ────────────────────────────
  const btnBackToTop = document.getElementById('rm-back-to-top');
  if (btnBackToTop) {
    window.addEventListener('scroll', () => {
      btnBackToTop.classList.toggle('is-visible', window.scrollY > 360);
    }, { passive: true });

    btnBackToTop.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: scrollBehavior });
    });
  }

  // ── 8. CONTENT PHOTO ERROR RESILIENCE (EXCLUDES BRAND LOGOS) ──
  const photoFallback = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 800 500' width='800' height='500'%3E%3Crect width='800' height='500' fill='%231a1a1a'/%3E%3Ctext x='50%25' y='50%25' dominant-baseline='middle' text-anchor='middle' fill='%23666666' font-family='sans-serif' font-size='15' letter-spacing='3'%3ECITYICONS ARCHIVE%3C/text%3E%3C/svg%3E";

  function applyPhotoFallback(img) {
    if (!img || img.dataset.fallbackApplied) return;
    if (img.classList.contains('cityicon-logo-img') ||
        img.classList.contains('rm-city-brand-logo__img') ||
        img.classList.contains('vogue-footer-logo-img') ||
        img.classList.contains('ci-fs-nav__logo-img') ||
        img.closest('.cityicon-main-logo, .rm-city-brand-logo, .ci-footer-logo-wrap, .ci-footer-logo-link, .hero-big-banner__brand-stamp')) {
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

  // ── 9. REAL MOMENTS SCROLL PARALLAX & AMBIENT REVEAL ENGINE ───
  const isDarkEditorial = document.body.classList.contains('rm-dark-theme');

  if (!prefersReducedMotion && isDarkEditorial) {
    // 9A. Staggered Scroll Entrance Observer
    const revealTargets = Array.from(document.querySelectorAll(
      '.rm-dark-theme .section-head, .rm-dark-theme #sec-manifesto > div, .rm-dark-theme .tile-card, .rm-dark-theme .rm-grid-card, .rm-dark-theme .rm-blog-card'
    ));

    if (revealTargets.length > 0 && 'IntersectionObserver' in window) {
      const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          const el = entry.target;
          const siblings = el.parentElement ? Array.from(el.parentElement.children) : [];
          const idx = siblings.indexOf(el);
          el.style.transitionDelay = `${Math.min(Math.max(idx, 0), 5) * 65}ms`;
          el.classList.add('is-revealed');
          observer.unobserve(el);
        });
      }, { threshold: 0.08, rootMargin: '0px 0px -24px 0px' });

      revealTargets.forEach((el) => {
        const rect = el.getBoundingClientRect();
        el.classList.add('ci-reveal');
        if (rect.top < window.innerHeight * 0.92) {
          el.classList.add('is-revealed');
        } else {
          revealObserver.observe(el);
        }
      });
    }

  }

  // ── 10. EDITORIAL AD BANNER REVEAL & AUTO-HIDE (3–5s WINDOW) ────
  const adBands = document.querySelectorAll('.ci-ad-band');
  if (adBands.length > 0) {
    const initAdLifecycles = () => {
      adBands.forEach((band) => {
        if (band.hasAttribute('data-ad-delay')) {
          const delayMs = Math.max(0, parseInt(band.getAttribute('data-ad-delay') || '1500', 10));
          window.setTimeout(() => {
            band.classList.add('is-revealed');
            band.setAttribute('aria-hidden', 'false');
          }, delayMs);
        }

        const autoHideAttr = band.getAttribute('data-ad-autohide');
        if (!autoHideAttr) return;
        const hideAfterMs = Math.max(1000, parseInt(autoHideAttr, 10) || 4000);

        let hideTimer = null;
        let isInteracting = false;

        const dismissAd = () => {
          if (isInteracting) return;
          band.classList.add('is-ad-hidden');
          band.setAttribute('aria-hidden', 'true');
          window.setTimeout(() => {
            if (band.classList.contains('is-ad-hidden')) {
              band.hidden = true;
            }
          }, prefersReducedMotion ? 260 : 440);
        };

        const startHideTimer = (waitMs = hideAfterMs) => {
          if (hideTimer) window.clearTimeout(hideTimer);
          hideTimer = window.setTimeout(dismissAd, waitMs);
        };

        band.addEventListener('mouseenter', () => {
          isInteracting = true;
          if (hideTimer) window.clearTimeout(hideTimer);
        });
        band.addEventListener('mouseleave', () => {
          isInteracting = false;
          startHideTimer(2000);
        });
        band.addEventListener('focusin', () => {
          isInteracting = true;
          if (hideTimer) window.clearTimeout(hideTimer);
        });
        band.addEventListener('focusout', () => {
          isInteracting = false;
          startHideTimer(2000);
        });

        startHideTimer(hideAfterMs);
      });
    };

    if (document.readyState === 'complete' || document.readyState === 'interactive') {
      initAdLifecycles();
    } else {
      window.addEventListener('DOMContentLoaded', initAdLifecycles, { once: true });
    }
  }

  // ── 9. CUSTOM EDITORIAL ALERT / CONFIRM DIALOG & TOASTS ───────
  function showPublicToast(message, type = 'success', duration = 4500) {
    const stack = document.getElementById('ci-public-toast-stack');
    if (!stack || !message) return;

    const iconMap = {
      success: 'fa-circle-check',
      error: 'fa-circle-exclamation',
      info: 'fa-circle-info',
    };

    const toast = document.createElement('div');
    toast.className = `ci-pub-toast ci-pub-toast--${type}`;

    const iconEl = document.createElement('i');
    iconEl.className = `fas ${iconMap[type] || iconMap.info}`;
    const msgSpan = document.createElement('span');
    msgSpan.textContent = message;
    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'ci-pub-toast__close';
    closeBtn.setAttribute('aria-label', 'Dismiss');
    closeBtn.textContent = '×';

    const dismiss = () => {
      toast.classList.remove('is-visible');
      setTimeout(() => toast.remove(), 240);
    };

    closeBtn.addEventListener('click', dismiss);
    toast.append(iconEl, msgSpan, closeBtn);
    stack.appendChild(toast);

    requestAnimationFrame(() => toast.classList.add('is-visible'));
    if (duration > 0) setTimeout(dismiss, duration);
  }

  window.ciToast = showPublicToast;

  function openPublicDialog({
    title = 'Notice',
    message = '',
    confirmText = 'OK',
    cancelText = 'Cancel',
    variant = 'info',
    showCancel = false,
  }) {
    const modal = document.getElementById('ci-public-alert-modal');
    const titleEl = document.getElementById('ci-pub-alert-title');
    const msgEl = document.getElementById('ci-pub-alert-message');
    const iconWrap = document.getElementById('ci-pub-alert-icon');
    const cancelBtn = document.getElementById('ci-pub-alert-cancel');
    const confirmBtn = document.getElementById('ci-pub-alert-confirm');

    if (!modal || !titleEl || !msgEl || !confirmBtn || !cancelBtn) {
      return Promise.resolve(!showCancel);
    }

    titleEl.textContent = title;
    msgEl.textContent = message;
    confirmBtn.textContent = confirmText;
    cancelBtn.textContent = cancelText;
    cancelBtn.style.display = showCancel ? '' : 'none';
    confirmBtn.className = `ci-pub-btn ${variant === 'danger' ? 'ci-pub-btn--danger' : 'ci-pub-btn--primary'}`;

    if (iconWrap) {
      const iconClass = variant === 'danger'
        ? 'fa-triangle-exclamation'
        : variant === 'success'
          ? 'fa-circle-check'
          : 'fa-circle-info';
      iconWrap.className = `ci-pub-alert-icon is-${variant}`;
      iconWrap.innerHTML = `<i class="fas ${iconClass}"></i>`;
    }

    const previousFocusEl = document.activeElement;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    confirmBtn.focus();

    return new Promise((resolve) => {
      const cleanup = (result) => {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        confirmBtn.removeEventListener('click', onConfirm);
        cancelBtn.removeEventListener('click', onCancel);
        modal.removeEventListener('click', onBackdrop);
        document.removeEventListener('keydown', onKeyDown);
        if (previousFocusEl && typeof previousFocusEl.focus === 'function') {
          previousFocusEl.focus();
        }
        resolve(result);
      };

      const onConfirm = () => cleanup(true);
      const onCancel = () => cleanup(false);
      const onBackdrop = (e) => {
        if (e.target === modal) cleanup(false);
      };
      const onKeyDown = (e) => {
        if (e.key === 'Escape') cleanup(false);
      };

      confirmBtn.addEventListener('click', onConfirm);
      cancelBtn.addEventListener('click', onCancel);
      modal.addEventListener('click', onBackdrop);
      document.addEventListener('keydown', onKeyDown);
    });
  }

  window.ciConfirm = (message, options = {}) => openPublicDialog({
    title: options.title || 'Confirm Action',
    message,
    confirmText: options.confirmText || 'Continue',
    cancelText: options.cancelText || 'Cancel',
    variant: options.variant || 'danger',
    showCancel: true,
  });

  window.ciAlert = (message, options = {}) => openPublicDialog({
    title: options.title || 'Notice',
    message,
    confirmText: options.confirmText || 'OK',
    variant: options.variant || 'info',
    showCancel: false,
  });

  document.addEventListener('submit', async (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    const confirmMsg = form.dataset.confirm;
    if (confirmMsg && form.dataset.confirmed !== 'true') {
      e.preventDefault();
      const accepted = await window.ciConfirm(confirmMsg, {
        title: form.dataset.confirmTitle || 'Confirm Action',
        confirmText: form.dataset.confirmBtn || 'Continue',
        variant: form.dataset.confirmVariant || 'danger',
      });

      if (accepted) {
        form.dataset.confirmed = 'true';
        if (typeof form.requestSubmit === 'function') {
          form.requestSubmit();
        } else {
          form.submit();
        }
      }
      return;
    }

    const method = (form.getAttribute('method') || 'GET').toUpperCase();
    if (method === 'POST' && form.id !== 'ci-subscribe-form') {
      if (form.dataset.submitting === 'true') {
        e.preventDefault();
        return;
      }
      form.dataset.submitting = 'true';
      form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
        btn.disabled = true;
        btn.setAttribute('aria-busy', 'true');
      });
    }
  });

  window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-submitting="true"]').forEach((form) => {
      delete form.dataset.submitting;
      form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
        btn.disabled = false;
        btn.removeAttribute('aria-busy');
      });
    });
  });

  const flashBridge = document.getElementById('ci-flash-bridge');
  if (flashBridge) {
    const successMsg = flashBridge.dataset.success;
    const errorMsg = flashBridge.dataset.error || flashBridge.dataset.validationError;
    if (successMsg) showPublicToast(successMsg, 'success', 5500);
    if (errorMsg) showPublicToast(errorMsg, 'error', 6500);
  }

  // ── DPDPA Cookie Consent Manager ──
  const cookieBanner = document.getElementById('ci-cookie-banner');
  const cookieAcceptBtn = document.getElementById('ci-cookie-accept');
  const cookieRejectBtn = document.getElementById('ci-cookie-reject');
  const cookiePrefsBtn = document.getElementById('btn-cookie-preferences');

  if (cookieBanner) {
    const CONSENT_KEY = 'ci_cookie_consent_v1';
    const saveConsent = (mode) => {
      try {
        window.localStorage.setItem(CONSENT_KEY, mode);
      } catch (_) {}
      const secureFlag = window.location.protocol === 'https:' ? '; Secure' : '';
      document.cookie = `ci_cookie_consent=${encodeURIComponent(mode)}; Max-Age=15552000; Path=/; SameSite=Lax${secureFlag}`;
      cookieBanner.hidden = true;
      if (mode === 'all') {
        window.ciEnableAnalytics?.();
      } else if (typeof window.gtag === 'function') {
        window.gtag('consent', 'update', {
          analytics_storage: 'denied',
          ad_storage: 'denied',
          ad_user_data: 'denied',
          ad_personalization: 'denied',
        });
      }
      if (cookiePrefsBtn && document.activeElement && cookieBanner.contains(document.activeElement)) {
        cookiePrefsBtn.focus();
      }
    };

    let storedChoice = null;
    try {
      storedChoice = window.localStorage.getItem(CONSENT_KEY);
    } catch (_) {}

    if (!storedChoice) {
      cookieBanner.hidden = false;
    }

    cookieAcceptBtn?.addEventListener('click', () => saveConsent('all'));
    cookieRejectBtn?.addEventListener('click', () => saveConsent('essential'));
    cookiePrefsBtn?.addEventListener('click', () => {
      cookieBanner.hidden = false;
      cookieRejectBtn?.focus();
    });
  }

  // ── City Showcase Live Icon Rotator (Street Views + Most Recent, ~5.5s cycle) ──
  const rotatorRoot = document.querySelector('[data-city-rotator-root]');
  const poolScript = rotatorRoot?.querySelector('script[data-city-icons-pool]');
  if (rotatorRoot && poolScript) {
    let iconPool = [];
    try {
      iconPool = JSON.parse(poolScript.textContent || '[]');
    } catch (_) {
      iconPool = [];
    }

    const slots = Array.from(rotatorRoot.querySelectorAll('[data-rotator-slot]'));
    if (Array.isArray(iconPool) && iconPool.length > 1 && slots.length > 0 && !prefersReducedMotion) {
      let offset = 0;
      let rotTimer = null;
      let isPaused = false;
      const visibleCount = slots.length;
      const rotateStep = iconPool.length >= visibleCount * 2
        ? visibleCount
        : (iconPool.length > visibleCount ? Math.max(1, iconPool.length - visibleCount) : 1);

      const preloadImage = (src) => {
        if (!src) return;
        const preloader = new Image();
        preloader.decoding = 'async';
        preloader.src = src;
      };

      const renderSlot = (slotEl, item) => {
        if (!slotEl || !item) return;
        slotEl.setAttribute('href', item.url || '#');

        const isStreetCard = slotEl.classList.contains('rm-street-card');
        const mediaClass = isStreetCard ? 'rm-street-card__img' : 'rm-grid-card-img';
        const existingMedia = slotEl.querySelector(`.${mediaClass}`);

        if (item.image) {
          if (existingMedia && existingMedia.tagName === 'IMG') {
            if (existingMedia.getAttribute('src') !== item.image) {
              existingMedia.setAttribute('src', item.image);
            }
            existingMedia.setAttribute('alt', item.name || '');
          } else {
            const img = document.createElement('img');
            img.src = item.image;
            img.alt = item.name || '';
            img.className = mediaClass;
            img.decoding = 'async';
            if (existingMedia) {
              existingMedia.replaceWith(img);
            } else {
              slotEl.prepend(img);
            }
          }
        } else {
          const fallback = document.createElement('div');
          fallback.className = `${mediaClass} ci-img-fallback`;
          fallback.setAttribute('aria-hidden', 'true');
          if (existingMedia) {
            existingMedia.replaceWith(fallback);
          } else {
            slotEl.prepend(fallback);
          }
        }

        const catEl = slotEl.querySelector('[data-rotator-category]');
        if (catEl) {
          catEl.textContent = item.category || 'Icon';
        }
        const titleEl = slotEl.querySelector('[data-rotator-title]');
        if (titleEl) {
          titleEl.textContent = item.name || '';
        }
      };

      const rotateOnce = () => {
        if (isPaused || document.hidden) return;
        offset = (offset + rotateStep) % iconPool.length;

        const nextItems = slots.map((_, idx) => iconPool[(offset + idx) % iconPool.length]);
        nextItems.forEach((item) => preloadImage(item?.image));

        slots.forEach((slotEl) => slotEl.classList.add('is-swapping'));

        window.setTimeout(() => {
          slots.forEach((slotEl, idx) => renderSlot(slotEl, nextItems[idx]));
          window.requestAnimationFrame(() => {
            slots.forEach((slotEl) => slotEl.classList.remove('is-swapping'));
          });
        }, 220);
      };

      const startRotator = () => {
        if (rotTimer) window.clearInterval(rotTimer);
        rotTimer = window.setInterval(rotateOnce, 5500);
      };

      const stopRotator = () => {
        if (rotTimer) {
          window.clearInterval(rotTimer);
          rotTimer = null;
        }
      };

      rotatorRoot.addEventListener('mouseenter', () => { isPaused = true; });
      rotatorRoot.addEventListener('mouseleave', () => { isPaused = false; });
      document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
          stopRotator();
        } else {
          startRotator();
        }
      });

      startRotator();
    }
  }
});
