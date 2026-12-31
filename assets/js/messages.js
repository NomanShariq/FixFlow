/* FixFlow request-linked messenger */
(function () {
  'use strict';
  if (!window.FF) return;
  const app = document.getElementById('messenger');
  if (!app) return;
  const requestId = Number(app.dataset.request || 0);
  const me = Number(app.dataset.me || 0);
  const messagesEl = document.getElementById('chatMessages');
  const form = document.getElementById('chatForm');
  const textarea = document.getElementById('chatBody');
  const recipient = document.getElementById('chatRecipient');
  const sendBtn = document.getElementById('chatSend');
  const errorEl = document.getElementById('chatError');
  if (!requestId || !messagesEl || !form) return;

  let lastSignature = '';
  let sending = false;

  function render(messages) {
    const esc = window.FF.escapeHtml;
    if (!messages.length) {
      messagesEl.innerHTML = '<div class="chat-empty"><div><i class="bi bi-chat-heart"></i><strong>No messages yet</strong><span>Start the conversation about this maintenance request.</span></div></div>';
      return;
    }
    let lastDay = '';
    messagesEl.innerHTML = messages.map((m) => {
      const day = new Date(m.created_at.replace(' ', 'T')).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
      let html = '';
      if (day !== lastDay) { html += '<div class="chat-day">' + esc(day) + '</div>'; lastDay = day; }
      const label = m.mine ? 'You' : m.sender_name + ' · ' + (m.sender_role.charAt(0).toUpperCase() + m.sender_role.slice(1));
      html += '<div class="chat-bubble-wrap ' + (m.mine ? 'mine' : '') + '">' +
        '<span class="chat-sender">' + esc(label) + '</span>' +
        '<div class="chat-bubble">' + esc(m.body) + '</div>' +
        '<span class="chat-time">' + esc(m.time) + (m.mine ? ' · <i class="bi ' + (m.read ? 'bi-check2-all' : 'bi-check2') + '"></i> ' + (m.read ? 'Read' : 'Sent') : '') + '</span>' +
        '</div>';
      return html;
    }).join('');
    messagesEl.scrollTop = messagesEl.scrollHeight;
  }

  async function loadThread(forceScroll) {
    try {
      if (errorEl) errorEl.textContent = '';
      const data = await window.FF.api('api/messages.php?action=thread&request_id=' + requestId);
      const messages = data.messages || [];
      const signature = messages.map((m) => m.id + ':' + (m.read ? '1' : '0')).join('|');
      if (signature !== lastSignature || forceScroll) {
        const nearBottom = messagesEl.scrollHeight - messagesEl.scrollTop - messagesEl.clientHeight < 120;
        render(messages);
        if (!nearBottom && !forceScroll && lastSignature) messagesEl.scrollTop = messagesEl.scrollTop;
        lastSignature = signature;
      }
    } catch (err) {
      if (errorEl) errorEl.textContent = err.message;
    }
  }

  async function send() {
    if (sending) return;
    const body = textarea.value.trim();
    if (!body) { textarea.focus(); return; }
    if (!recipient || !recipient.value) { window.FF.toast('Choose who you want to message.', 'error'); return; }
    sending = true;
    sendBtn.disabled = true;
    try {
      const data = await window.FF.api('api/messages.php', { method: 'POST', body: { action: 'send', request_id: requestId, receiver_id: Number(recipient.value), body: body } });
      textarea.value = '';
      textarea.style.height = 'auto';
      lastSignature = '';
      render(data.messages || []);
      lastSignature = (data.messages || []).map((m) => m.id + ':' + (m.read ? '1' : '0')).join('|');
      if (errorEl) errorEl.textContent = '';
    } catch (err) {
      if (errorEl) errorEl.textContent = err.message;
      window.FF.toast(err.message, 'error');
    } finally {
      sending = false;
      sendBtn.disabled = false;
      textarea.focus();
    }
  }

  form.addEventListener('submit', (e) => { e.preventDefault(); send(); });
  textarea.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(); }
  });
  textarea.addEventListener('input', () => {
    textarea.style.height = 'auto';
    textarea.style.height = Math.min(textarea.scrollHeight, 130) + 'px';
  });

  loadThread(true);
  setInterval(() => { if (!sending && !document.hidden) loadThread(false); }, 8000);
})();
