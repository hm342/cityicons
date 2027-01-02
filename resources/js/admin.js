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
        const html = editorEl.innerHTML.trim();
        targetInput.value = html === '<p><br></p>' ? '' : editorEl.innerHTML;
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
        const html = quill.root.innerHTML.trim();
        const hasMedia = Boolean(quill.root.querySelector('img, iframe, video'));
        targetInput.value = (!hasMedia && (html === '<p><br></p>' || quill.getText().trim() === ''))
          ? ''
          : quill.root.innerHTML;
      });
    }
  } catch (err) {
    console.error('Quill initialization error:', err);
  }
};

function initAdminTabs() {
  const urlTab = new URLSearchParams(window.location.search).get('tab');
  document.querySelectorAll('[data-admin-tabs]').forEach((container) => {
    const buttons = container.querySelectorAll('[data-tab-target]');
    const panels = container.querySelectorAll('[data-tab-panel]');
    const activeTabInput = container.querySelector('input[name="active_tab"]')
      || container.closest('form')?.querySelector('input[name="active_tab"]');
    const activateTab = (target) => {
      if (!target) return;
      const hasMatch = Array.from(buttons).some((b) => b.getAttribute('data-tab-target') === target);
      if (!hasMatch) return;
      buttons.forEach((b) => {
        const isActive = b.getAttribute('data-tab-target') === target;
        b.classList.toggle('is-active', isActive);
        b.setAttribute('aria-selected', isActive ? 'true' : 'false');
      });
      panels.forEach((p) => {
        const isActive = p.getAttribute('data-tab-panel') === target;
        p.classList.toggle('is-active', isActive);
        p.hidden = !isActive;
      });
      if (activeTabInput) {
        activeTabInput.value = target;
      }
    };
    const fallbackActive = Array.from(buttons).find((b) => b.classList.contains('is-active'))?.getAttribute('data-tab-target');
    const initialTab = urlTab || activeTabInput?.value || fallbackActive;
    if (initialTab) {
      activateTab(initialTab);
    }
    buttons.forEach((btn) => {
      if (btn.dataset.bound) return;
      btn.dataset.bound = 'true';
      btn.addEventListener('click', () => activateTab(btn.getAttribute('data-tab-target')));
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
  const imageExts = /\.(png|jpe?g|webp|gif|avif)$/i;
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

      if (!file) {
        if (nameLabel) {
          nameLabel.textContent = nameLabel.dataset.defaultText || 'Choose Image File from Device';
        }
        return;
      }

      if (nameLabel) {
        if (!nameLabel.dataset.defaultText) {
          nameLabel.dataset.defaultText = nameLabel.textContent;
        }
        nameLabel.textContent = file.name;
      }

      const isImage = (file.type && file.type.startsWith('image/')) || imageExts.test(file.name);
      if (previewWrap && previewImg && isImage) {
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

function showToast(message, type = 'success') {
  const stack = document.getElementById('ci-toast-stack');
  if (!stack || !message) return;

  const toast = document.createElement('div');
  toast.className = `ci-toast ci-toast--${type}`;
  const iconClass = type === 'error'
    ? 'fa-solid fa-triangle-exclamation'
    : (type === 'info' ? 'fa-solid fa-circle-info' : 'fa-solid fa-circle-check');

  toast.innerHTML = `<i class="${iconClass}"></i><span></span><button type="button" class="ci-toast__close" aria-label="Close">&times;</button>`;
  toast.querySelector('span').textContent = message;

  const dismiss = () => {
    toast.classList.remove('is-visible');
    window.setTimeout(() => toast.remove(), 220);
  };
  toast.querySelector('.ci-toast__close').addEventListener('click', dismiss);

  stack.appendChild(toast);
  window.requestAnimationFrame(() => toast.classList.add('is-visible'));
  window.setTimeout(dismiss, 4500);
}

window.ciToast = showToast;

function openCustomDialog(options = {}) {
  return new Promise((resolve) => {
    const modal = document.getElementById('ci-alert-modal');
    if (!modal) {
      resolve(true);
      return;
    }

    const iconEl = document.getElementById('ci-alert-icon');
    const titleEl = document.getElementById('ci-alert-title');
    const msgEl = document.getElementById('ci-alert-message');
    const cancelBtn = document.getElementById('ci-alert-cancel');
    const confirmBtn = document.getElementById('ci-alert-confirm');

    const mode = options.mode || 'confirm';
    const variant = options.variant || 'danger';
    titleEl.textContent = options.title || (mode === 'alert' ? 'Notice' : 'Confirm Action');
    msgEl.textContent = options.message || 'Are you sure you want to continue?';

    iconEl.className = `ci-alert-icon is-${variant}`;
    iconEl.innerHTML = variant === 'success'
      ? '<i class="fa-solid fa-circle-check"></i>'
      : (variant === 'info' ? '<i class="fa-solid fa-circle-info"></i>' : '<i class="fa-solid fa-triangle-exclamation"></i>');

    confirmBtn.textContent = options.confirmLabel || (mode === 'alert' ? 'OK' : 'Confirm');
    confirmBtn.className = variant === 'danger' ? 'btn btn-danger' : 'btn btn-primary';
    cancelBtn.style.display = mode === 'alert' ? 'none' : 'inline-flex';
    cancelBtn.textContent = options.cancelLabel || 'Cancel';

    const previousFocusEl = document.activeElement;
    const close = (result) => {
      modal.classList.remove('is-open');
      modal.setAttribute('aria-hidden', 'true');
      cancelBtn.removeEventListener('click', onCancel);
      confirmBtn.removeEventListener('click', onConfirm);
      modal.removeEventListener('click', onBackdrop);
      document.removeEventListener('keydown', onKey);
      if (previousFocusEl && typeof previousFocusEl.focus === 'function') {
        previousFocusEl.focus();
      }
      resolve(result);
    };

    const onCancel = () => close(false);
    const onConfirm = () => close(true);
    const onBackdrop = (ev) => {
      if (ev.target === modal) close(false);
    };
    const onKey = (ev) => {
      if (ev.key === 'Escape') {
        close(false);
        return;
      }
      if (ev.key === 'Tab') {
        const focusables = Array.from(modal.querySelectorAll('button:not([disabled])')).filter((el) => el.style.display !== 'none');
        if (focusables.length > 0) {
          const first = focusables[0];
          const last = focusables[focusables.length - 1];
          if (ev.shiftKey && document.activeElement === first) {
            ev.preventDefault();
            last.focus();
          } else if (!ev.shiftKey && document.activeElement === last) {
            ev.preventDefault();
            first.focus();
          }
        }
      }
    };

    cancelBtn.addEventListener('click', onCancel);
    confirmBtn.addEventListener('click', onConfirm);
    modal.addEventListener('click', onBackdrop);
    document.addEventListener('keydown', onKey);

    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    confirmBtn.focus();
  });
}

window.ciConfirm = (options) => {
  const opts = typeof options === 'string' ? { message: options } : (options || {});
  return openCustomDialog({ mode: 'confirm', variant: 'danger', confirmLabel: 'Yes, Continue', ...opts });
};

window.ciAlert = (options) => {
  const opts = typeof options === 'string' ? { message: options } : (options || {});
  return openCustomDialog({ mode: 'alert', variant: 'info', confirmLabel: 'OK', ...opts });
};

function initAdminPage() {
  window.initAdminQuill();
  initAdminTabs();
  initBulkSelect();
  initMobileSidebar();
  initLocalImageUploads();

  document.querySelectorAll('.admin-content > .alert-success, .admin-content > .alert-error').forEach((banner) => {
    if (!banner.dataset.toasted) {
      banner.dataset.toasted = 'true';
      const txt = banner.querySelector('span')?.textContent?.trim();
      if (txt) {
        showToast(txt, banner.classList.contains('alert-error') ? 'error' : 'success');
        banner.remove();
      }
    }
  });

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

    const requestMethod = (options.method || 'GET').toUpperCase();
    if (!response.ok && response.status !== 422) {
      if (requestMethod === 'GET') {
        window.location.href = url;
        return;
      }
      if (response.status === 419) {
        showToast('Session expired (419). Reloading page...', 'error');
        setTimeout(() => window.location.reload(), 900);
      } else {
        showToast('Request failed (HTTP ' + response.status + '). Please review and try again.', 'error');
      }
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
    console.error('PJAX navigation error:', err);
    if ((options.method || 'GET').toUpperCase() === 'GET') {
      window.location.href = url;
    } else {
      showToast('Network error submitting form. Please try again.', 'error');
    }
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

document.addEventListener('submit', async (e) => {
  if (e.defaultPrevented) return;
  const form = e.target.closest('form');
  if (!form) return;

  const confirmMsg = form.getAttribute('data-confirm');
  if (confirmMsg && form.dataset.ciConfirmed !== 'true') {
    e.preventDefault();
    const ok = await window.ciConfirm({
      title: form.getAttribute('data-confirm-title') || 'Confirm Delete',
      message: confirmMsg,
      confirmLabel: form.getAttribute('data-confirm-btn') || 'Yes, Delete',
      variant: 'danger',
    });
    if (ok) {
      form.dataset.ciConfirmed = 'true';
      if (typeof form.requestSubmit === 'function') {
        form.requestSubmit();
      } else {
        form.submit();
      }
    }
    return;
  }
  delete form.dataset.ciConfirmed;

  if (form.hasAttribute('data-no-pjax') || form.closest('[data-no-pjax]')) return;
  // Use getAttribute('action') because inputs named "action" (e.g. bulk forms) shadow form.action
  const formAction = form.getAttribute('action') || '';
  if (formAction.includes('logout')) return;

  let targetUrl;
  try {
    targetUrl = new URL(formAction, window.location.href);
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
    if (form.dataset.submitting === 'true') {
      e.preventDefault();
      return;
    }
    form.dataset.submitting = 'true';
    const submitButtons = Array.from(form.querySelectorAll('button[type="submit"], input[type="submit"]'));
    submitButtons.forEach((btn) => {
      btn.disabled = true;
      btn.setAttribute('aria-busy', 'true');
    });

    const editorEl = form.querySelector('#quill-editor');
    if (editorEl) {
      const targetInput = form.querySelector('#body-input') || form.querySelector('#bio-input');
      if (targetInput) {
        if (editorEl.__quill) {
          const html = editorEl.__quill.root.innerHTML.trim();
          const hasMedia = Boolean(editorEl.__quill.root.querySelector('img, iframe, video'));
          targetInput.value = (!hasMedia && (html === '<p><br></p>' || editorEl.__quill.getText().trim() === ''))
            ? ''
            : editorEl.__quill.root.innerHTML;
        } else {
          const html = editorEl.innerHTML.trim();
          targetInput.value = html === '<p><br></p>' ? '' : editorEl.innerHTML;
        }
      }
    }

    // Native browser submit for multipart/file forms ensures reliable file uploads & Laravel validation bags
    const isMultipart = (form.getAttribute('enctype') || '').toLowerCase() === 'multipart/form-data'
      || Boolean(form.querySelector('input[type="file"]'));
    if (isMultipart) {
      return;
    }

    e.preventDefault();
    const formData = new FormData(form);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    if (csrfToken && !formData.has('_token')) {
      formData.append('_token', csrfToken);
    }
    loadAdminPage(targetUrl.href, true, {
      method: 'POST',
      body: formData,
    }).finally(() => {
      delete form.dataset.submitting;
      submitButtons.forEach((btn) => {
        btn.disabled = false;
        btn.removeAttribute('aria-busy');
      });
    });
  }
});

document.addEventListener('invalid', (e) => {
  const hiddenPanel = e.target?.closest?.('.admin-tab-panel:not(.is-active)');
  if (!hiddenPanel) return;
  const tabName = hiddenPanel.getAttribute('data-tab-panel');
  const container = hiddenPanel.closest('[data-admin-tabs]');
  const btn = tabName && container
    ? container.querySelector(`[data-tab-target="${tabName}"]`)
    : null;
  if (btn) btn.click();
}, true);

window.addEventListener('pageshow', () => {
  document.querySelectorAll('form[data-submitting]').forEach((form) => {
    delete form.dataset.submitting;
    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
      btn.disabled = false;
      btn.removeAttribute('aria-busy');
    });
  });
});

window.addEventListener('popstate', () => {
  loadAdminPage(window.location.href, false);
});

document.addEventListener('DOMContentLoaded', () => {
  initAdminPage();
});
