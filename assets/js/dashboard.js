/* FixFlow dashboard shell: sidebar, secure confirmations, toasts and shared fetch helper */
(function () {
  'use strict';

  const baseMeta = document.querySelector('meta[name="app-base"]');
  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const base = (baseMeta ? baseMeta.content : '').replace(/\/$/, '');
  const csrf = csrfMeta ? csrfMeta.content : '';

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
  }

  async function api(path, options) {
    const opts = Object.assign({ method: 'GET', headers: {} }, options || {});
    opts.headers = Object.assign({ 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': csrf }, opts.headers || {});
    if (opts.body && typeof opts.body !== 'string') {
      opts.body = JSON.stringify(opts.body);
      opts.headers['Content-Type'] = 'application/json';
    }
    let response;
    try {
      response = await fetch(base + '/' + String(path).replace(/^\//, ''), opts);
    } catch (err) {
      throw new Error('Network error. Check your connection and try again.');
    }
    let data = null;
    try { data = await response.json(); } catch (err) { /* non-JSON response */ }
    if (!response.ok || !data || data.ok === false) {
      let message = data && data.message ? data.message : 'Something went wrong. Please try again.';
      if (response.status === 401) message = 'Your session has ended. Please sign in again.';
      throw new Error(message);
    }
    return data;
  }

  function toast(message, type) {
    let stack = document.querySelector('.ff-toast-stack');
    if (!stack) {
      stack = document.createElement('div');
      stack.className = 'ff-toast-stack';
      stack.setAttribute('aria-live', 'polite');
      document.body.appendChild(stack);
    }
    const el = document.createElement('div');
    el.className = 'ff-toast ' + (type || '');
    el.innerHTML = '<i class="bi ' + (type === 'error' ? 'bi-exclamation-circle' : 'bi-check-circle') + '"></i><span>' + escapeHtml(message) + '</span>';
    stack.appendChild(el);
    setTimeout(() => { el.style.opacity = '0'; el.style.transition = 'opacity .25s'; setTimeout(() => el.remove(), 260); }, 4200);
  }

  window.FF = { base: base, csrf: csrf, api: api, toast: toast, escapeHtml: escapeHtml };

  // Sidebar (off-canvas on tablet / mobile)
  const sidebar = document.getElementById('appSidebar');
  const overlay = document.getElementById('sidebarOverlay');
  function setSidebar(open) {
    if (!sidebar) return;
    sidebar.classList.toggle('open', open);
    if (overlay) overlay.classList.toggle('show', open);
    document.body.style.overflow = open && window.innerWidth < 992 ? 'hidden' : '';
  }
  document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) => btn.addEventListener('click', () => setSidebar(!sidebar.classList.contains('open'))));
  if (overlay) overlay.addEventListener('click', () => setSidebar(false));
  if (sidebar) sidebar.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => { if (window.innerWidth < 992) setSidebar(false); }));
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setSidebar(false); });
  window.addEventListener('resize', () => { if (window.innerWidth >= 992) setSidebar(false); });

  // Confirm dialog for forms and links with data-confirm
  let pendingAction = null;
  const modalEl = document.getElementById('confirmModal');
  const modal = modalEl && window.bootstrap ? new bootstrap.Modal(modalEl) : null;
  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-confirm]');
    if (!trigger) return;
    e.preventDefault();
    const message = trigger.dataset.confirm || 'Are you sure you want to continue?';
    if (!modal) {
      if (window.confirm(message)) trigger.tagName === 'A' ? (window.location = trigger.href) : trigger.closest('form')?.submit();
      return;
    }
    document.getElementById('confirmModalText').textContent = message;
    document.getElementById('confirmModalTitle').textContent = trigger.dataset.confirmTitle || 'Please confirm';
    const confirmBtn = document.getElementById('confirmModalBtn');
    confirmBtn.textContent = trigger.dataset.confirmLabel || 'Yes, continue';
    confirmBtn.className = 'btn ' + (trigger.dataset.confirmStyle === 'brand' ? 'btn-brand' : 'btn-danger-soft');
    pendingAction = () => {
      if (trigger.tagName === 'A') {
        window.location.href = trigger.href;
      } else if (trigger.tagName === 'BUTTON' && trigger.type === 'submit' && trigger.form) {
        trigger.form.submit();
      } else if (trigger.form) {
        trigger.form.submit();
      }
    };
    modal.show();
  });
  const confirmBtn = document.getElementById('confirmModalBtn');
  if (confirmBtn) {
    confirmBtn.addEventListener('click', () => {
      const action = pendingAction;
      pendingAction = null;
      if (modal) modal.hide();
      if (typeof action === 'function') action();
    });
  }

  // Password toggles inside dashboard
  document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = document.getElementById(btn.dataset.togglePassword);
      if (!target) return;
      const showing = target.type === 'text';
      target.type = showing ? 'password' : 'text';
      btn.innerHTML = showing ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
    });
  });

  // Image upload previews
  document.querySelectorAll('input[type="file"][data-preview]').forEach((input) => {
    const preview = document.getElementById(input.dataset.preview);
    if (!preview) return;
    const zone = input.closest('.upload-zone');
    input.addEventListener('change', () => {
      const file = input.files && input.files[0];
      if (!file) { preview.classList.remove('show'); return; }
      if (!file.type.startsWith('image/')) { toast('Please pick an image file (JPG, PNG, WebP or GIF).', 'error'); input.value = ''; return; }
      if (file.size > 5 * 1024 * 1024) { toast('That image is larger than 5 MB. Pick a smaller file.', 'error'); input.value = ''; return; }
      const img = preview.querySelector('img');
      img.src = URL.createObjectURL(file);
      preview.querySelector('strong').textContent = file.name;
      preview.querySelector('small').textContent = (file.size / 1024 / 1024).toFixed(2) + ' MB';
      preview.classList.add('show');
    });
    const clearBtn = preview.querySelector('button');
    if (clearBtn) clearBtn.addEventListener('click', () => { input.value = ''; preview.classList.remove('show'); });
    if (zone) {
      ['dragenter', 'dragover'].forEach((ev) => zone.addEventListener(ev, (e) => { e.preventDefault(); zone.classList.add('dragover'); }));
      ['dragleave', 'drop'].forEach((ev) => zone.addEventListener(ev, (e) => { e.preventDefault(); zone.classList.remove('dragover'); }));
    }
  });

  // Auto-submit filter selects
  document.querySelectorAll('[data-auto-submit]').forEach((el) => el.addEventListener('change', () => el.form?.submit()));

  // Enable tooltips
  if (window.bootstrap) document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));
})();
