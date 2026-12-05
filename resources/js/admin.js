const progressBar = document.getElementById('admin-progress-bar');
let progressTimer = null;
let currentAbortController = null;

function startProgress() {
  if (!progressBar) return;
  clearTimeout(progressTimer);
  progressBar.style.opacity = '1';
  progressBar.style.width = '25%';
  progressTimer = setTimeout(() => {
    progressBar.style.width = '70%';
  }, 150);
}

function finishProgress() {
  if (!progressBar) return;
  clearTimeout(progressTimer);
  progressBar.style.width = '100%';
  setTimeout(() => {
    progressBar.style.opacity = '0';
    setTimeout(() => {
      progressBar.style.width = '0%';
    }, 200);
  }, 200);
}

window.switchAdminCity = function (url) {
  startProgress();
  window.location.href = url;
};

window.initAdminQuill = function () {
  const editorEl = document.querySelector('#quill-editor');
  if (!editorEl) return;
  if (editorEl.classList.contains('ql-container') || editorEl.dataset.fallbackBound === 'true') return;

  const targetInput = document.getElementById('body-input') || document.getElementById('bio-input');
  const form = editorEl.closest('form');

  if (typeof window.Quill === 'undefined') {
    editorEl.dataset.fallbackBound = 'true';
    editorEl.setAttribute('contenteditable', 'true');
    editorEl.style.padding = '14px';
    editorEl.style.border = '1px solid var(--border-color, #e2e8f0)';
    editorEl.style.borderRadius = '8px';
    editorEl.style.overflowY = 'auto';

    if (form && targetInput && !form.dataset.quillBound) {
      form.dataset.quillBound = 'true';
      form.addEventListener('submit', () => {
        targetInput.value = editorEl.innerHTML;
      });
    }
    return;
  }

  const prevToolbar = editorEl.previousElementSibling;
  if (prevToolbar && prevToolbar.classList.contains('ql-toolbar')) {
    prevToolbar.remove();
  }

  const placeholder = editorEl.getAttribute('data-placeholder') || 'Write editorial content here...';

  try {
    const quill = new window.Quill(editorEl, {
      theme: 'snow',
      placeholder,
      modules: {
        toolbar: [
          [{ header: [1, 2, 3, false] }],
          ['bold', 'italic', 'underline', 'blockquote'],
          [{ list: 'ordered' }, { list: 'bullet' }],
          ['link', 'clean'],
        ],
      },
    });

    editorEl.__quill = quill;

    if (form && targetInput && !form.dataset.quillBound) {
      form.dataset.quillBound = 'true';
      form.addEventListener('submit', () => {
        targetInput.value = quill.root.innerHTML;
      });
    }
  } catch (err) {
    console.error('Quill initialization error:', err);
  }
};

function initAdminTabs() {
  document.querySelectorAll('[data-admin-tabs]').forEach((container) => {
    const buttons = container.querySelectorAll('[data-tab-target]');
    const panels = container.querySelectorAll('[data-tab-panel]');
    buttons.forEach((btn) => {
      if (btn.dataset.bound) return;
      btn.dataset.bound = 'true';
      btn.addEventListener('click', () => {
        const target = btn.getAttribute('data-tab-target');
        buttons.forEach((b) => b.classList.toggle('is-active', b === btn));
        panels.forEach((p) => p.classList.toggle('is-active', p.getAttribute('data-tab-panel') === target));
      });
    });
  });
}

function initBulkSelect() {
  const master = document.querySelector('[data-bulk-master]');
  if (!master || master.dataset.bound) return;
  master.dataset.bound = 'true';
  master.addEventListener('change', () => {
    document.querySelectorAll('[data-bulk-item]').forEach((cb) => {
      cb.checked = master.checked;
    });
  });
}

function initMobileSidebar() {
  const sidebar = document.querySelector('.admin-sidebar');
  const backdrop = document.getElementById('admin-sidebar-backdrop');
  const toggleBtn = document.getElementById('admin-mobile-toggle');
  if (!sidebar || !toggleBtn || toggleBtn.dataset.bound) return;
  toggleBtn.dataset.bound = 'true';

  const closeSidebar = () => {
    sidebar.classList.remove('is-open');
    backdrop?.classList.remove('is-open');
  };

  toggleBtn.addEventListener('click', () => {
    const isOpen = sidebar.classList.toggle('is-open');
    backdrop?.classList.toggle('is-open', isOpen);
  });

  backdrop?.addEventListener('click', closeSidebar);
}

function initLocalImageUploads() {
  document.querySelectorAll('[data-local-upload]').forEach((input) => {
    if (input.dataset.bound) return;
    input.dataset.bound = 'true';
    input.addEventListener('change', () => {
      const wrapper = input.closest('[data-upload-wrapper]');
      if (!wrapper) return;
      const file = input.files?.[0];
      const nameLabel = wrapper.querySelector('[data-upload-filename]');
      const previewWrap = wrapper.querySelector('[data-upload-preview-wrap]');
      const previewImg = wrapper.querySelector('[data-upload-preview-img]');

      if (!file) return;
      if (nameLabel) nameLabel.textContent = file.name;

      if (previewWrap && previewImg && file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = (ev) => {
          previewImg.src = ev.target?.result || '';
          previewWrap.style.display = 'block';
        };
        reader.readAsDataURL(file);
      }
    });
  });
}

function initAdminPage() {
  window.initAdminQuill();
  initAdminTabs();
  initBulkSelect();
  initMobileSidebar();
  initLocalImageUploads();

  document.querySelectorAll('.alert').forEach((alert) => {
    if (!alert.querySelector('.alert-close')) {
      const closeBtn = document.createElement('button');
      closeBtn.type = 'button';
      closeBtn.className = 'alert-close';
      closeBtn.innerHTML = '&times;';
      closeBtn.title = 'Dismiss alert';
      closeBtn.onclick = () => alert.remove();
      alert.appendChild(closeBtn);
    }
  });

  document.dispatchEvent(new CustomEvent('admin:page-loaded', { detail: { url: window.location.href } }));
}

function executeScripts(container) {
  container.querySelectorAll('script').forEach((oldScript) => {
    if (oldScript.type && oldScript.type !== 'text/javascript' && oldScript.type !== 'module') {
      return;
    }
    const newScript = document.createElement('script');
    Array.from(oldScript.attributes).forEach((attr) => {
      newScript.setAttribute(attr.name, attr.value);
    });
    newScript.textContent = oldScript.textContent;
    oldScript.parentNode.replaceChild(newScript, oldScript);
  });
}

async function loadAdminPage(url, pushState = true, options = {}) {
  if (currentAbortController) {
    currentAbortController.abort();
  }
  currentAbortController = new AbortController();

  const contentEl = document.querySelector('.admin-content');
  const headerTitleEl = document.querySelector('.header-title');
  const navEl = document.querySelector('.admin-nav');

  startProgress();
  if (contentEl) contentEl.classList.add('is-loading');

  try {
    const fetchOptions = {
      method: options.method || 'GET',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'X-Admin-PJAX': 'true',
        Accept: 'text/html, application/xhtml+xml, */*',
      },
      signal: currentAbortController.signal,
      redirect: 'follow',
    };

    if (options.body) {
      fetchOptions.body = options.body;
    }

    const response = await fetch(url, fetchOptions);

    if (response.url.includes('/login')) {
      window.location.href = response.url;
      return;
    }

    const contentType = response.headers.get('content-type') || '';
    if (!contentType.includes('text/html')) {
      window.location.href = url;
      finishProgress();
      if (contentEl) contentEl.classList.remove('is-loading');
      return;
    }

    if (!response.ok && response.status !== 422) {
      window.location.href = url;
      return;
    }

    const html = await response.text();
    const parser = new DOMParser();
    const doc = parser.parseFromString(html, 'text/html');

    const newContent = doc.querySelector('.admin-content');
    const newHeaderTitle = doc.querySelector('.header-title');
    const newHeaderActions = doc.querySelector('.header-actions');
    const newNav = doc.querySelector('.admin-nav');
    const newSidebarFooter = doc.querySelector('.admin-sidebar-footer');

    const headerActionsEl = document.querySelector('.header-actions');
    const sidebarFooterEl = document.querySelector('.admin-sidebar-footer');

    if (!newContent) {
      window.location.href = url;
      return;
    }

    if (doc.title) document.title = doc.title;
    const newCsrfMeta = doc.querySelector('meta[name="csrf-token"]');
    const currentCsrfMeta = document.querySelector('meta[name="csrf-token"]');
    if (newCsrfMeta && currentCsrfMeta) {
      currentCsrfMeta.setAttribute('content', newCsrfMeta.getAttribute('content') || '');
    }
    if (headerTitleEl && newHeaderTitle) headerTitleEl.innerHTML = newHeaderTitle.innerHTML;
    if (headerActionsEl && newHeaderActions) headerActionsEl.innerHTML = newHeaderActions.innerHTML;
    if (sidebarFooterEl && newSidebarFooter) sidebarFooterEl.innerHTML = newSidebarFooter.innerHTML;

    if (contentEl) {
      contentEl.innerHTML = newContent.innerHTML;
      executeScripts(contentEl);
    }

    if (navEl && newNav) {
      navEl.innerHTML = newNav.innerHTML;
    }

    const finalUrl = response.url || url;
    if (pushState) {
      window.history.pushState({ pjax: true, url: finalUrl }, '', finalUrl);
    }

    document.querySelector('.admin-sidebar')?.classList.remove('is-open');
    document.getElementById('admin-sidebar-backdrop')?.classList.remove('is-open');

    window.scrollTo({ top: 0, behavior: 'instant' });
    initAdminPage();
  } catch (err) {
    if (err.name === 'AbortError') return;
    console.error('PJAX navigation error, falling back to full page load:', err);
    window.location.href = url;
  } finally {
    if (contentEl) contentEl.classList.remove('is-loading');
    finishProgress();
  }
}

document.addEventListener('click', (e) => {
  const link = e.target.closest('a');
  if (!link) return;
  if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
  if (link.target && link.target !== '_self') return;
  if (link.hasAttribute('download')) return;
  if (link.closest('[data-no-pjax]') || link.hasAttribute('data-no-pjax')) return;

  const href = link.getAttribute('href');
  if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;

  let targetUrl;
  try {
    targetUrl = new URL(link.href, window.location.href);
  } catch (_) {
    return;
  }

  if (targetUrl.origin !== window.location.origin) return;
  if (!targetUrl.pathname.startsWith('/admin')) return;
  if (targetUrl.pathname.endsWith('/export')) return;

  e.preventDefault();
  loadAdminPage(targetUrl.href, true);
});

document.addEventListener('submit', (e) => {
  if (e.defaultPrevented) return;
  const form = e.target.closest('form');
  if (!form) return;
  if (form.hasAttribute('data-no-pjax') || form.closest('[data-no-pjax]')) return;
  if (form.action.includes('logout')) return;

  let targetUrl;
  try {
    targetUrl = new URL(form.action, window.location.href);
  } catch (_) {
    return;
  }

  if (targetUrl.origin !== window.location.origin || !targetUrl.pathname.startsWith('/admin')) {
    return;
  }

  const method = (form.getAttribute('method') || 'GET').toUpperCase();

  if (method === 'GET') {
    e.preventDefault();
    const formData = new FormData(form);
    const params = new URLSearchParams();
    for (const [key, value] of formData.entries()) {
      if (value !== '') params.append(key, value);
    }
    const cleanUrl = targetUrl.pathname + (params.toString() ? '?' + params.toString() : '');
    loadAdminPage(cleanUrl, true);
  } else if (method === 'POST') {
    const editorEl = form.querySelector('#quill-editor');
    if (editorEl) {
      const targetInput = form.querySelector('#body-input') || form.querySelector('#bio-input');
      if (targetInput) {
        targetInput.value = editorEl.__quill ? editorEl.__quill.root.innerHTML : editorEl.innerHTML;
      }
    }

    e.preventDefault();
    const formData = new FormData(form);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    if (csrfToken && !formData.has('_token')) {
      formData.append('_token', csrfToken);
    }
    loadAdminPage(form.action, true, {
      method: 'POST',
      body: formData,
    });
  }
});

window.addEventListener('popstate', () => {
  loadAdminPage(window.location.href, false);
});

document.addEventListener('DOMContentLoaded', () => {
  initAdminPage();
});
