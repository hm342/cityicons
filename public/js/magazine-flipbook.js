(function () {
  'use strict';

  const PDFJS_SRC = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
  const PDFJS_WORKER = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
  const PAGEFLIP_SRC = 'https://cdn.jsdelivr.net/npm/page-flip@2.0.7/dist/js/page-flip.browser.min.js';

  let libsPromise = null;
  let warmPumpTimer = null;
  let activePageFlip = null;
  let activePdfDoc = null;
  let openToken = 0;
  let audioCtx = null;
  let decodedFlipBuffer = null;
  let flipAudioPromise = null;
  let fallbackAudioEl = null;
  let lastFlipSoundAt = 0;
  let lastWheelFlipAt = 0;
  let lastModalTrigger = null;
  let soundEnabled = (() => {
    try {
      return window.localStorage.getItem('ci_mag_sound') !== '0';
    } catch (_) {
      return true;
    }
  })();

  function getFlipSoundUrl() {
    const modal = document.getElementById('ciBookReaderModal');
    return (modal && modal.dataset.flipSoundUrl) ? modal.dataset.flipSoundUrl : '/audio/page-flip.mp3';
  }

  function getAudioContext() {
    const Ctx = window.AudioContext || window.webkitAudioContext;
    if (!Ctx) return null;
    if (!audioCtx) {
      audioCtx = new Ctx();
    }
    if (audioCtx.state === 'suspended') {
      audioCtx.resume().catch(() => {});
    }
    return audioCtx;
  }

  function preloadFlipAudio() {
    const soundUrl = getFlipSoundUrl();
    if (!fallbackAudioEl) {
      try {
        fallbackAudioEl = new Audio(soundUrl);
        fallbackAudioEl.preload = 'auto';
        fallbackAudioEl.volume = 0.85;
      } catch (_) {}
    }

    if (decodedFlipBuffer || flipAudioPromise) {
      return flipAudioPromise || Promise.resolve(decodedFlipBuffer);
    }

    const ctx = getAudioContext();
    if (!ctx || typeof window.fetch !== 'function') {
      return Promise.resolve(null);
    }

    flipAudioPromise = window.fetch(soundUrl, { cache: 'force-cache' })
      .then((res) => {
        if (!res.ok) throw new Error('Audio fetch failed');
        return res.arrayBuffer();
      })
      .then((arrBuf) => ctx.decodeAudioData(arrBuf))
      .then((audioBuf) => {
        decodedFlipBuffer = audioBuf;
        return audioBuf;
      })
      .catch(() => null);

    return flipAudioPromise;
  }

  function playPageTurnSound(force = false) {
    if (!soundEnabled && !force) return;
    const nowMs = Date.now();
    if (!force && nowMs - lastFlipSoundAt < 180) return;
    lastFlipSoundAt = nowMs;

    const ctx = getAudioContext();
    if (ctx && decodedFlipBuffer) {
      try {
        const src = ctx.createBufferSource();
        src.buffer = decodedFlipBuffer;
        const gain = ctx.createGain();
        gain.gain.setValueAtTime(0.88, ctx.currentTime);
        src.connect(gain);
        gain.connect(ctx.destination);
        src.start(0);
        return;
      } catch (_) {}
    }

    preloadFlipAudio();
    if (fallbackAudioEl) {
      try {
        const clip = fallbackAudioEl.cloneNode(true);
        clip.volume = 0.85;
        clip.currentTime = 0;
        const playPromise = clip.play();
        if (playPromise && typeof playPromise.catch === 'function') {
          playPromise.catch(() => {});
        }
      } catch (_) {}
    }
  }

  function syncSoundButtons() {
    document.querySelectorAll('[data-modal-sound]').forEach((btn) => {
      btn.classList.toggle('is-muted', !soundEnabled);
      btn.setAttribute('aria-pressed', soundEnabled ? 'true' : 'false');
      btn.setAttribute('aria-label', soundEnabled ? 'Page turn sound on (click to mute)' : 'Page turn sound off (click to unmute)');
      const icon = btn.querySelector('i');
      if (icon) {
        icon.className = soundEnabled ? 'fas fa-volume-high' : 'fas fa-volume-xmark';
      }
    });
  }

  window.ciPlayPageTurnSound = playPageTurnSound;

  function loadScript(src) {
    return new Promise((resolve, reject) => {
      const existing = document.querySelector(`script[src="${src}"]`);
      if (existing) {
        if (existing.dataset.loaded === '1') return resolve();
        existing.addEventListener('load', () => resolve(), { once: true });
        existing.addEventListener('error', () => reject(new Error('Failed to load ' + src)), { once: true });
        return;
      }
      const script = document.createElement('script');
      script.src = src;
      script.async = true;
      script.onload = () => {
        script.dataset.loaded = '1';
        resolve();
      };
      script.onerror = () => reject(new Error('Failed to load ' + src));
      document.head.appendChild(script);
    });
  }

  function ensureFlipbookLibs() {
    if (libsPromise) return libsPromise;

    libsPromise = Promise.all([
      window.St && window.St.PageFlip ? Promise.resolve() : loadScript(PAGEFLIP_SRC),
      window.pdfjsLib ? Promise.resolve() : loadScript(PDFJS_SRC),
    ]).then(() => {
      if (window.pdfjsLib && window.pdfjsLib.GlobalWorkerOptions) {
        window.pdfjsLib.GlobalWorkerOptions.workerSrc = PDFJS_WORKER;
      }
    }).catch((err) => {
      libsPromise = null;
      throw err;
    });

    return libsPromise;
  }

  function escapeHtml(val) {
    return String(val ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function createHardCoverPage(meta) {
    const page = document.createElement('div');
    page.className = 'ci-book-page ci-book-page--hard ci-book-page--cover';
    page.setAttribute('data-density', 'hard');

    const inner = document.createElement('div');
    inner.className = 'ci-book-cover-inner';

    if (meta.coverUrl) {
      const img = document.createElement('img');
      img.src = meta.coverUrl;
      img.alt = meta.title || 'Magazine Cover';
      img.className = 'ci-book-cover-img';
      img.draggable = false;
      inner.appendChild(img);
    } else {
      const fallback = document.createElement('div');
      fallback.className = 'ci-book-cover-fallback';
      fallback.innerHTML =
        `<span class="ci-book-cover-sub">${escapeHtml(meta.city || 'CITYICONS')}</span>` +
        `<h3 class="ci-book-cover-heading">${escapeHtml(meta.title || 'CityIcons Edition')}</h3>` +
        `<span class="ci-book-cover-sub">${escapeHtml(meta.date || '')}</span>`;
      inner.appendChild(fallback);
    }

    const spineSheen = document.createElement('div');
    spineSheen.className = 'ci-book-cover-spine';
    inner.appendChild(spineSheen);

    page.appendChild(inner);
    return page;
  }

  function createBackCoverPage(meta) {
    const page = document.createElement('div');
    page.className = 'ci-book-page ci-book-page--hard ci-book-page--back';
    page.setAttribute('data-density', 'hard');

    page.innerHTML = `
      <div class="ci-book-back-inner">
        <div class="ci-book-back-brand">CITYICONS</div>
        <h4 class="ci-book-back-title">${escapeHtml(meta.title || 'Curated Print & Digital Edition')}</h4>
        <p class="ci-book-back-copy">Selected with purpose. Documented with responsibility.</p>
        <div class="ci-book-back-foot">${escapeHtml(meta.city || '')}${meta.date ? ' · ' + escapeHtml(meta.date) : ''}</div>
      </div>
    `;
    return page;
  }

  function createFallbackSpreadPages(meta) {
    return [
      {
        head: `${meta.city || 'CityIcons'} · ${meta.date || ''}`,
        title: "Editor's Foreword",
        body:
          meta.description ||
          'Each volume documents people, craft legacies, and civic landmarks selected solely for demonstrable achievement.',
        foot: '02',
      },
      {
        head: 'Inside This Volume',
        title: meta.title || 'Permanent City Archive',
        body:
          'Turn through curated features, verified profiles, heritage photography, and field interviews recorded across the edition.',
        foot: '03',
      },
      {
        head: 'Editorial Independence',
        title: 'Selected With Purpose',
        body:
          'Editorial recognition on CityIcons cannot be purchased. Commercial features are clearly separated from independent selections.',
        foot: '04',
      },
      {
        head: meta.date || 'Archival Edition',
        title: 'Archival Print Volume',
        body:
          'Curated print spreads, photographic plates, and city documentation prepared for the permanent digital archive.',
        foot: '05',
      },
    ].map((item) => {
      const page = document.createElement('div');
      page.className = 'ci-book-page ci-book-page--editorial';
      page.setAttribute('data-density', 'soft');
      page.innerHTML = `
        <div class="ci-book-sheet">
          <div class="ci-book-sheet-top">
            <span>${escapeHtml(item.head)}</span>
            <span>CITYICONS</span>
          </div>
          <div class="ci-book-sheet-body">
            <h3>${escapeHtml(item.title)}</h3>
            <p>${escapeHtml(item.body)}</p>
          </div>
          <div class="ci-book-sheet-foot">
            <span>${escapeHtml(meta.city || 'All-India')}</span>
            <span>${escapeHtml(item.foot)}</span>
          </div>
        </div>
      `;
      return page;
    });
  }

  function createPdfPageSlot(pageNumber) {
    const page = document.createElement('div');
    page.className = 'ci-book-page ci-book-page--pdf';
    page.setAttribute('data-density', 'soft');
    page.dataset.pdfPage = String(pageNumber);

    const wrap = document.createElement('div');
    wrap.className = 'ci-book-pdf-wrap';
    wrap.innerHTML = `
      <div class="ci-book-pdf-loading">
        <span>Page ${pageNumber}</span>
      </div>
      <canvas class="ci-book-pdf-canvas"></canvas>
    `;
    page.appendChild(wrap);
    return page;
  }

  function cleanupActiveBook(modal) {
    if (warmPumpTimer) {
      clearTimeout(warmPumpTimer);
      warmPumpTimer = null;
    }
    if (activePageFlip) {
      try {
        activePageFlip.destroy();
      } catch (e) {}
      activePageFlip = null;
    }
    if (activePdfDoc) {
      try {
        activePdfDoc.destroy();
      } catch (e) {}
      activePdfDoc = null;
    }
    const spineWrap = modal ? modal.querySelector('[data-modal-spine-wrap]') : null;
    if (spineWrap) {
      spineWrap.innerHTML =
        '<div class="ci-flipbook-edges-left" aria-hidden="true"></div>' +
        '<div class="ci-flipbook-book" data-modal-book-target></div>' +
        '<div class="ci-flipbook-edges-right" aria-hidden="true"></div>' +
        '<div class="ci-flipbook-center-gutter" aria-hidden="true"></div>';
    }
  }

  function closeModal() {
    const modal = document.getElementById('ciBookReaderModal');
    if (!modal || modal.hidden) return;
    openToken++;
    modal.hidden = true;
    modal.classList.remove('is-open');
    const anyOtherModalOpen = Boolean(
      document.querySelector('#vogue-drawer.open, #vogue-search-modal.open, #ci-subscribe-modal.open, #ci-dialog-modal.is-open')
    );
    if (!anyOtherModalOpen) {
      document.body.style.overflow = '';
    }
    cleanupActiveBook(modal);
    if (lastModalTrigger && typeof lastModalTrigger.focus === 'function') {
      lastModalTrigger.focus();
    }
    lastModalTrigger = null;
  }

  async function openBookInModal(triggerEl) {
    lastModalTrigger = document.activeElement instanceof HTMLElement ? document.activeElement : triggerEl;
    getAudioContext();
    preloadFlipAudio();
    const modal = document.getElementById('ciBookReaderModal');
    if (!modal || !triggerEl) return;

    if (modal.parentNode !== document.body) {
      document.body.appendChild(modal);
    }

    const myToken = ++openToken;
    cleanupActiveBook(modal);

    const meta = {
      pdfUrl: triggerEl.dataset.pdfUrl || '',
      coverUrl: triggerEl.dataset.coverUrl || '',
      title: triggerEl.dataset.title || 'CityIcons Magazine',
      city: triggerEl.dataset.city || 'CityIcons',
      issue: triggerEl.dataset.issue || '01',
      date: triggerEl.dataset.date || '',
      description: triggerEl.dataset.description || '',
    };

    const titleEl = modal.querySelector('[data-modal-title]');
    const statusEl = modal.querySelector('[data-modal-status]');
    const downloadEl = modal.querySelector('[data-modal-download]');
    const stageEl = modal.querySelector('[data-modal-stage]');
    const loaderEl = modal.querySelector('[data-modal-loader]');
    const prevBtn = modal.querySelector('[data-modal-prev]');
    const nextBtn = modal.querySelector('[data-modal-next]');

    if (titleEl) titleEl.textContent = meta.title;
    if (statusEl) statusEl.textContent = '';
    if (downloadEl) {
      if (meta.pdfUrl) {
        downloadEl.href = meta.pdfUrl;
        downloadEl.hidden = false;
      } else {
        downloadEl.hidden = true;
      }
    }
    if (loaderEl) loaderEl.style.display = 'flex';
    if (prevBtn) prevBtn.disabled = true;
    if (nextBtn) nextBtn.disabled = true;

    modal.hidden = false;
    document.body.style.overflow = 'hidden';
    requestAnimationFrame(() => {
      modal.classList.add('is-open');
      modal.querySelector('[data-book-modal-close]:not(.ci-book-modal__backdrop)')?.focus();
    });

    try {
      await ensureFlipbookLibs();
    } catch (err) {
      if (loaderEl && myToken === openToken) {
        loaderEl.innerHTML = '<span>Interactive reader unavailable offline.</span>';
      }
      return;
    }

    if (myToken !== openToken) return;

    let pdfDoc = null;
    const renderedPdfPages = new Set();
    const renderingPdfPages = new Set();
    const pages = [createHardCoverPage(meta)];

    if (meta.pdfUrl && window.pdfjsLib) {
      try {
        pdfDoc = await window.pdfjsLib.getDocument(meta.pdfUrl).promise;
        if (myToken !== openToken) {
          pdfDoc.destroy();
          return;
        }
        activePdfDoc = pdfDoc;
        const totalPdfPages = pdfDoc.numPages;
        const startPdfPage = (meta.coverUrl && totalPdfPages >= 4) ? 2 : 1;

        for (let p = startPdfPage; p <= totalPdfPages; p++) {
          pages.push(createPdfPageSlot(p));
        }

        if (pages.length % 2 === 0) {
          const endpaper = document.createElement('div');
          endpaper.className = 'ci-book-page ci-book-page--editorial';
          endpaper.setAttribute('data-density', 'soft');
          endpaper.innerHTML = '<div class="ci-book-sheet"><div class="ci-book-sheet-top"><span>COLOPHON</span><span>CITYICONS</span></div><div class="ci-book-sheet-body"><h3>' + escapeHtml(meta.title || 'Editorial Archive') + '</h3><p>Selected with purpose. Documented with responsibility.</p></div><div class="ci-book-sheet-foot"><span>' + escapeHtml(meta.city || 'All-India') + '</span><span>&mdash;</span></div></div>';
          pages.push(endpaper);
        }
        pages.push(createBackCoverPage(meta));
      } catch (e) {
        pdfDoc = null;
        if (statusEl && myToken === openToken) {
          statusEl.textContent = 'Full PDF unavailable — showing preview';
        }
      }
    }

    if (myToken !== openToken) return;

    if (!pdfDoc) {
      createFallbackSpreadPages(meta).forEach((el) => pages.push(el));
      pages.push(createBackCoverPage(meta));
    }

    const bookEl = modal.querySelector('[data-modal-book-target]');
    if (!bookEl) return;
    pages.forEach((p) => bookEl.appendChild(p));

    const totalBookPages = pages.length;
    const viewportW = Math.min(window.innerWidth, document.documentElement.clientWidth || window.innerWidth);
    const isNarrow = viewportW < 768 || (window.matchMedia && window.matchMedia('(max-width: 767px)').matches);
    const startIdx = totalBookPages > 2 ? 1 : 0;

    // Fit spread cleanly inside viewport height while maintaining ~3:4 editorial page proportion
    const availH = Math.max(360, window.innerHeight - 140);
    const pageH = Math.min(720, availH);
    const pageW = Math.round(pageH * 0.745);

    const pageFlip = new window.St.PageFlip(bookEl, {
      width: Math.max(240, pageW),
      height: Math.max(320, pageH),
      size: 'stretch',
      minWidth: 210,
      maxWidth: 660,
      minHeight: 280,
      maxHeight: 880,
      maxShadowOpacity: 0.5,
      showCover: true,
      usePortrait: isNarrow,
      mobileScrollSupport: false,
      drawShadow: true,
      flippingTime: 680,
      startPage: startIdx,
    });

    activePageFlip = pageFlip;
    pageFlip.loadFromHTML(bookEl.querySelectorAll('.ci-book-page'));

    async function renderPdfPageIndex(bookIdx) {
      if (!pdfDoc || myToken !== openToken) return;
      const slot = pages[bookIdx];
      if (!slot || !slot.dataset.pdfPage) return;
      const pdfPageNum = parseInt(slot.dataset.pdfPage, 10);
      if (renderedPdfPages.has(pdfPageNum) || renderingPdfPages.has(pdfPageNum)) return;
      renderingPdfPages.add(pdfPageNum);

      try {
        const pdfPage = await pdfDoc.getPage(pdfPageNum);
        if (myToken !== openToken) return;
        const viewport = pdfPage.getViewport({ scale: 1.75 });
        const canvas = slot.querySelector('.ci-book-pdf-canvas');
        const loadingBadge = slot.querySelector('.ci-book-pdf-loading');
        if (!canvas) return;
        canvas.width = viewport.width;
        canvas.height = viewport.height;
        const ctx = canvas.getContext('2d');
        await pdfPage.render({ canvasContext: ctx, viewport }).promise;
        renderedPdfPages.add(pdfPageNum);
        if (loadingBadge) loadingBadge.style.display = 'none';
      } catch (err) {
        const loadingBadge = slot.querySelector('.ci-book-pdf-loading');
        if (loadingBadge) {
          loadingBadge.textContent = 'Page unavailable';
        }
      } finally {
        renderingPdfPages.delete(pdfPageNum);
      }
    }

    let pumpStarted = false;
    function warmNearbyPages(centerIdx) {
      if (!pdfDoc || myToken !== openToken) return;
      [centerIdx, centerIdx + 1, centerIdx + 2, centerIdx + 3, centerIdx - 1, centerIdx - 2].forEach((idx) => {
        if (idx >= 0 && idx < totalBookPages) renderPdfPageIndex(idx);
      });

      if (pumpStarted) return;
      pumpStarted = true;
      let cursor = 0;
      const pump = () => {
        if (myToken !== openToken || cursor >= totalBookPages) {
          warmPumpTimer = null;
          return;
        }
        renderPdfPageIndex(cursor++);
        warmPumpTimer = setTimeout(pump, 140);
      };
      warmPumpTimer = setTimeout(pump, 260);
    }

    function syncModalUi(idx) {
      if (myToken !== openToken) return;
      const current = typeof idx === 'number' ? idx : pageFlip.getCurrentPageIndex();
      const isCover = current === 0;
      const isEnd = current >= totalBookPages - 1;

      if (stageEl) {
        stageEl.classList.toggle('is-closed-cover', isCover);
        stageEl.classList.toggle('is-open-spread', !isCover);
        const rightProgress = Math.max(0, Math.min(1, 1 - current / Math.max(1, totalBookPages - 1)));
        const leftProgress = isCover ? 0 : Math.max(0.15, Math.min(1, current / Math.max(1, totalBookPages - 1)));
        stageEl.style.setProperty('--ci-edge-right', Math.round(rightProgress * 12) + 'px');
        stageEl.style.setProperty('--ci-edge-left', Math.round(leftProgress * 10) + 'px');
      }

      if (statusEl) {
        if (isCover) {
          statusEl.textContent = `Cover · 1 / ${totalBookPages}`;
        } else if (window.innerWidth < 768 || isEnd) {
          statusEl.textContent = `${current + 1} / ${totalBookPages}`;
        } else {
          const rightNum = Math.min(totalBookPages, current + 2);
          statusEl.textContent = `${current + 1}–${rightNum} / ${totalBookPages}`;
        }
      }

      if (prevBtn) prevBtn.disabled = isCover;
      if (nextBtn) nextBtn.disabled = isEnd;
      warmNearbyPages(current);
    }

    let lastSettledPage = startIdx;
    pageFlip.on('changeState', (e) => {
      if (e && e.data === 'flipping') {
        playPageTurnSound();
      }
    });
    pageFlip.on('flip', (e) => {
      if (typeof e.data === 'number' && e.data !== lastSettledPage) {
        lastSettledPage = e.data;
        playPageTurnSound();
      }
      syncModalUi(e.data);
    });

    if (prevBtn) prevBtn.onclick = () => {
      getAudioContext();
      pageFlip.flipPrev();
    };
    if (nextBtn) nextBtn.onclick = () => {
      getAudioContext();
      pageFlip.flipNext();
    };

    if (stageEl && !stageEl.dataset.wheelBound) {
      stageEl.dataset.wheelBound = 'true';
      stageEl.addEventListener('wheel', (e) => {
        if (!activePageFlip) return;
        const delta = Math.abs(e.deltaY) >= Math.abs(e.deltaX) ? e.deltaY : e.deltaX;
        if (Math.abs(delta) < 12) return;
        e.preventDefault();
        const now = Date.now();
        if (now - lastWheelFlipAt < 380) return;
        lastWheelFlipAt = now;
        getAudioContext();
        if (delta > 0) {
          activePageFlip.flipNext();
        } else {
          activePageFlip.flipPrev();
        }
      }, { passive: false });
    }

    syncSoundButtons();
    if (loaderEl) loaderEl.style.display = 'none';
    syncModalUi(startIdx);
  }

  function bindGlobalReader() {
    syncSoundButtons();
    document.addEventListener('click', (e) => {
      const soundBtn = e.target.closest('[data-modal-sound]');
      if (soundBtn) {
        e.preventDefault();
        soundEnabled = !soundEnabled;
        try {
          window.localStorage.setItem('ci_mag_sound', soundEnabled ? '1' : '0');
        } catch (_) {}
        syncSoundButtons();
        if (soundEnabled) {
          playPageTurnSound(true);
        }
        return;
      }
      const bookBtn = e.target.closest('[data-open-book]');
      if (bookBtn) {
        e.preventDefault();
        openBookInModal(bookBtn);
        return;
      }

      const customTrigger = e.target.closest('[data-open-book-trigger]');
      if (customTrigger) {
        const selector = customTrigger.getAttribute('data-open-book-trigger') || '';
        let target = null;
        try {
          if (selector) target = document.querySelector(selector);
        } catch (_) {
          target = null;
        }
        if (target) {
          e.preventDefault();
          openBookInModal(target);
        }
        return;
      }

      const siblingTrigger = e.target.closest('[data-open-book-sibling]');
      if (siblingTrigger) {
        const card = siblingTrigger.closest('[data-bookshelf-item]');
        const target = card ? card.querySelector('[data-open-book]') : null;
        if (target) {
          e.preventDefault();
          openBookInModal(target);
        }
        return;
      }

      if (e.target.closest('[data-book-modal-close]')) {
        e.preventDefault();
        closeModal();
      }
    });

    window.addEventListener('keydown', (e) => {
      const modal = document.getElementById('ciBookReaderModal');
      if (!modal || modal.hidden) return;
      if (e.key === 'Tab') {
        const focusables = Array.from(modal.querySelectorAll(
          'a[href]:not([hidden]), button:not([disabled]):not([hidden]), [tabindex]:not([tabindex="-1"])'
        )).filter((el) => el.offsetParent !== null);
        if (focusables.length > 0) {
          const first = focusables[0];
          const last = focusables[focusables.length - 1];
          if (e.shiftKey && (document.activeElement === first || !modal.contains(document.activeElement))) {
            e.preventDefault();
            last.focus();
          } else if (!e.shiftKey && (document.activeElement === last || !modal.contains(document.activeElement))) {
            e.preventDefault();
            first.focus();
          }
        }
        return;
      }
      if (e.key === 'Escape') {
        e.preventDefault();
        closeModal();
      } else if (e.key === 'ArrowRight' && activePageFlip) {
        getAudioContext();
        activePageFlip.flipNext();
      } else if (e.key === 'ArrowLeft' && activePageFlip) {
        getAudioContext();
        activePageFlip.flipPrev();
      }
    }, { capture: true });

    let resizeTimer = null;
    window.addEventListener('resize', () => {
      clearTimeout(resizeTimer);
      resizeTimer = setTimeout(() => {
        if (activePageFlip) {
          try {
            activePageFlip.update();
          } catch (e) {}
        }
      }, 180);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindGlobalReader);
  } else {
    bindGlobalReader();
  }
})();
