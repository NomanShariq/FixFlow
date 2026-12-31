/* FixFlow AI maintenance assistant (calls PHP backend; API key stays on the server) */
(function () {
  'use strict';
  if (!window.FF) return;

  const analyzeBtn = document.getElementById('aiAnalyzeBtn');
  const improveBtn = document.getElementById('aiImproveBtn');
  const description = document.getElementById('description');
  const title = document.getElementById('title');
  const category = document.getElementById('category');
  const priority = document.getElementById('priority');
  const result = document.getElementById('aiResult');
  if (!analyzeBtn || !description) return;

  const resultBody = document.getElementById('aiResultBody');
  const resultMeta = document.getElementById('aiResultMeta');
  const noticeEl = document.getElementById('aiNotice');
  const applyBtn = document.getElementById('aiApplyBtn');
  let lastAnalysis = null;

  function setBusy(btn, busy) {
    btn.disabled = busy;
    const icon = btn.querySelector('i');
    if (!icon) return;
    if (busy) { btn.dataset.icon = icon.className; icon.className = 'ai-spinner'; }
    else if (btn.dataset.icon) { icon.className = btn.dataset.icon; }
  }

  function showError(message) {
    result.classList.add('show');
    resultBody.innerHTML = '<div class="ai-safety"><i class="bi bi-exclamation-triangle"></i><span>' + window.FF.escapeHtml(message) + '</span></div>';
    resultMeta.textContent = '';
    noticeEl.textContent = '';
  }

  function renderAnalysis(data) {
    lastAnalysis = data;
    const esc = window.FF.escapeHtml;
    const priorityClass = { low: 'low', medium: 'medium', high: 'high', urgent: 'urgent' }[data.priority] || 'medium';
    let html = '<div class="ai-result-row">' +
      '<span class="status-pill submitted"><i class="bi bi-tag"></i> ' + esc(data.category) + '</span>' +
      '<span class="priority-pill ' + priorityClass + '">' + esc(data.priority.charAt(0).toUpperCase() + data.priority.slice(1)) + ' priority</span>' +
      '</div>';
    if (data.safety_warning) {
      html += '<div class="ai-safety"><i class="bi bi-exclamation-triangle-fill"></i><span><strong>Safety warning:</strong> ' + esc(data.safety_warning) + '</span></div>';
    }
    html += '<div class="ai-summary-text"><strong>Suggested summary</strong><br>' + esc(data.summary) + '</div>';
    if (data.improved_description) {
      html += '<div class="ai-summary-text"><strong>Clearer description</strong><br>' + esc(data.improved_description) + '</div>';
    }
    resultBody.innerHTML = html;
    resultMeta.innerHTML = '<span class="ai-mode-badge ' + (data.mode === 'ai' ? 'ai' : '') + '"><i class="bi ' + (data.mode === 'ai' ? 'bi-stars' : 'bi-cpu') + '"></i>' + esc(data.mode_label) + '</span>';
    noticeEl.innerHTML = '<i class="bi bi-info-circle"></i><span>' + esc(data.notice || '') + '</span>';
    result.classList.add('show');
    if (applyBtn) applyBtn.style.display = 'inline-flex';
  }

  analyzeBtn.addEventListener('click', async () => {
    const text = description.value.trim();
    if (text.length < 8) {
      window.FF.toast('Describe the issue in a little more detail first.', 'error');
      description.focus();
      return;
    }
    setBusy(analyzeBtn, true);
    try {
      const data = await window.FF.api('api/ai.php', { method: 'POST', body: { action: 'analyze', description: text, title: title ? title.value.trim() : '' } });
      renderAnalysis(data);
    } catch (err) {
      showError(err.message);
    } finally {
      setBusy(analyzeBtn, false);
    }
  });

  if (improveBtn) {
    improveBtn.addEventListener('click', async () => {
      const text = description.value.trim();
      if (text.length < 5) {
        window.FF.toast('Write a short description first, then let the assistant improve it.', 'error');
        description.focus();
        return;
      }
      setBusy(improveBtn, true);
      try {
        const data = await window.FF.api('api/ai.php', { method: 'POST', body: { action: 'improve', description: text, title: title ? title.value.trim() : '' } });
        if (data.improved_description) {
          description.value = data.improved_description;
          description.dispatchEvent(new Event('input'));
          renderAnalysis(Object.assign({ summary: data.improved_description, safety_warning: null, mode_label: data.mode_label, notice: data.notice }, data));
          window.FF.toast('Description improved. Review it before you submit.', 'success');
        }
      } catch (err) {
        showError(err.message);
      } finally {
        setBusy(improveBtn, false);
      }
    });
  }

  if (applyBtn) {
    applyBtn.addEventListener('click', () => {
      if (!lastAnalysis) return;
      if (category) {
        const match = Array.from(category.options).find((opt) => opt.textContent.trim().toLowerCase() === String(lastAnalysis.category).toLowerCase());
        if (match) category.value = match.value;
      }
      if (priority) priority.value = lastAnalysis.priority;
      window.FF.toast('Category and priority applied. You can still change them.', 'success');
    });
  }
})();
