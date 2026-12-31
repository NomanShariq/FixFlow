/* FixFlow notification bell: live unread count, dropdown list, mark read / mark all */
(function () {
  'use strict';
  if (!window.FF) return;

  const bell = document.getElementById('notifBell');
  const countEl = document.getElementById('notifCount');
  const listEl = document.getElementById('notifList');
  const markAllBtn = document.getElementById('notifMarkAll');
  if (!bell || !listEl) return;

  const icons = {
    new_request: 'bi-inbox', request_update: 'bi-arrow-repeat', assignment: 'bi-person-check', repair_started: 'bi-tools',
    completed: 'bi-patch-check', message: 'bi-chat-dots', rejected: 'bi-x-circle', system: 'bi-bell'
  };

  function setCount(count) {
    if (!countEl) return;
    countEl.textContent = count > 99 ? '99+' : String(count);
    countEl.classList.toggle('hidden', !count);
  }

  function render(items) {
    if (!items.length) {
      listEl.innerHTML = '<div class="notif-empty"><i class="bi bi-bell-slash"></i>No notifications yet. We will let you know when something happens.</div>';
      return;
    }
    listEl.innerHTML = items.map((n) => {
      const icon = icons[n.type] || 'bi-bell';
      return '<a class="notif-item ' + (n.read ? '' : 'unread') + '" href="' + (n.link ? window.FF.escapeHtml(n.link) : '#') + '" data-notif-id="' + n.id + '">' +
        '<span class="notif-icon"><i class="bi ' + icon + '"></i></span>' +
        '<span><strong>' + window.FF.escapeHtml(n.title) + '</strong><p>' + window.FF.escapeHtml(n.body) + '</p><small>' + window.FF.escapeHtml(n.time_ago) + '</small></span></a>';
    }).join('');
  }

  async function load(showError) {
    try {
      const data = await window.FF.api('api/notifications.php?limit=8');
      setCount(data.unread || 0);
      render(data.items || []);
    } catch (err) {
      if (showError) window.FF.toast(err.message, 'error');
    }
  }

  if (markAllBtn) {
    markAllBtn.addEventListener('click', async (e) => {
      e.preventDefault();
      e.stopPropagation();
      try {
        const data = await window.FF.api('api/notifications.php', { method: 'POST', body: { action: 'mark_all' } });
        setCount(data.unread || 0);
        await load(false);
        window.FF.toast('All notifications marked as read.', 'success');
      } catch (err) { window.FF.toast(err.message, 'error'); }
    });
  }

  listEl.addEventListener('click', async (e) => {
    const item = e.target.closest('.notif-item');
    if (!item) return;
    if (item.classList.contains('unread')) {
      item.classList.remove('unread');
      try {
        const data = await window.FF.api('api/notifications.php', { method: 'POST', body: { action: 'mark_read', id: Number(item.dataset.notifId) } });
        setCount(data.unread || 0);
      } catch (err) { /* navigation still continues */ }
    }
  });

  // Notification history page buttons
  document.querySelectorAll('[data-mark-read]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      try {
        const data = await window.FF.api('api/notifications.php', { method: 'POST', body: { action: 'mark_read', id: Number(btn.dataset.markRead) } });
        btn.closest('.notif-page-item')?.classList.remove('unread');
        btn.remove();
        setCount(data.unread || 0);
      } catch (err) { window.FF.toast(err.message, 'error'); }
    });
  });

  load(false);
  setInterval(() => load(false), 30000);
})();
