/* ResolveAI — Geolocation, Multi-Filter Queue, KPIs & DeepSeek AI Console */
(function () {
  function badgeClassForStatus(status) {
    if (status === 'Open') return 'badge badge-open';
    if (status === 'In Progress') return 'badge badge-progress';
    if (status === 'Waiting on Customer') return 'badge badge-waiting';
    return 'badge badge-resolved';
  }

  function badgeClassForPriority(priority) {
    if (priority === 'Critical') return 'badge badge-critical';
    if (priority === 'High') return 'badge badge-high';
    if (priority === 'Medium') return 'badge badge-medium';
    return 'badge badge-low';
  }

  function initGeolocation() {
    const btn = document.querySelector('#locateBtn');
    const input = document.querySelector('#locationInput');
    const status = document.querySelector('#geoStatus');
    if (!btn || !input) return;

    btn.addEventListener('click', () => {
      if (!navigator.geolocation) {
        if (status) status.textContent = 'Geolocation not supported. Enter office or site manually.';
        return;
      }
      btn.disabled = true;
      if (status) status.textContent = 'Detecting current coordinates...';

      navigator.geolocation.getCurrentPosition(
        ({ coords }) => {
          input.value = `${coords.latitude.toFixed(5)}, ${coords.longitude.toFixed(5)}`;
          if (status) status.textContent = 'Site coordinates attached.';
          btn.disabled = false;
        },
        (err) => {
          if (status) {
            status.textContent =
              err.code === 1
                ? 'Location permission denied. Enter your office or site manually.'
                : 'Unable to fetch coordinates right now. Enter site manually.';
          }
          btn.disabled = false;
        },
        { enableHighAccuracy: false, timeout: 8000, maximumAge: 60000 }
      );
    });
  }

  function renderTicketRows(container, tickets, clickable) {
    if (!tickets.length) {
      const empty = document.createElement('p');
      empty.className = 'muted-text';
      empty.textContent = 'No matching incidents found.';
      container.replaceChildren(empty);
      return;
    }

    const fragment = document.createDocumentFragment();
    tickets.forEach((t) => {
      const card = document.createElement('article');
      card.className = 'card ticket-item';

      const header = document.createElement('div');
      header.className = 'ticket-header';

      const leftMeta = document.createElement('span');
      leftMeta.className = 'muted-text';
      const bizLabel = t.workspace_name || t.company_name || '';
      leftMeta.textContent = `${t.ticket_code} · ${t.product_area || 'Core Product'}${bizLabel ? ` · ${bizLabel}` : ''}`;

      const badgeGroup = document.createElement('div');
      badgeGroup.className = 'badge-group';

      const prioBadge = document.createElement('span');
      prioBadge.className = badgeClassForPriority(t.priority);
      prioBadge.textContent = t.priority;

      const statusBadge = document.createElement('span');
      statusBadge.className = badgeClassForStatus(t.status);
      statusBadge.textContent = t.status;

      badgeGroup.append(prioBadge, statusBadge);

      if (Number(t.sla_breached) === 1) {
        const slaBadge = document.createElement('span');
        slaBadge.className = 'badge badge-critical';
        slaBadge.textContent = 'SLA Breached';
        badgeGroup.appendChild(slaBadge);
      }

      header.append(leftMeta, badgeGroup);

      const titleEl = document.createElement('h3');
      titleEl.className = 'ticket-title';
      if (clickable && t.id) {
        const link = document.createElement('a');
        link.href = `ticket_view.php?id=${encodeURIComponent(t.id)}`;
        link.textContent = t.title;
        titleEl.appendChild(link);
      } else {
        titleEl.textContent = t.title;
      }

      const meta = document.createElement('p');
      meta.className = 'muted-text';
      const parts = [t.category];
      if (t.customer_name) parts.push(`Customer: ${t.customer_name}`);
      if (t.assignee_name) parts.push(`Owner: ${t.assignee_name}`);
      if (t.location) parts.push(`Site: ${t.location}`);
      if (t.sla_due_at) parts.push(`SLA: ${t.sla_due_at}`);
      meta.textContent = parts.join(' · ');

      card.append(header, titleEl, meta);
      fragment.appendChild(card);
    });

    container.replaceChildren(fragment);
  }

  function computeStatusCounts(tickets) {
    const counts = { Open: 0, 'In Progress': 0, 'Waiting on Customer': 0, Resolved: 0, total: tickets.length };
    tickets.forEach((t) => {
      if (Object.prototype.hasOwnProperty.call(counts, t.status)) {
        counts[t.status] += 1;
      }
    });
    return counts;
  }

  function updateKpis(stats) {
    const totalEl = document.querySelector('#kpiTotal');
    const openEl = document.querySelector('#kpiOpen');
    const progEl = document.querySelector('#kpiProgress');
    const resEl = document.querySelector('#kpiResolved');
    if (totalEl) totalEl.textContent = String(stats.total ?? 0);
    if (openEl) openEl.textContent = String(stats.Open ?? 0);
    if (progEl) progEl.textContent = String((stats['In Progress'] ?? 0) + (stats['Waiting on Customer'] ?? 0));
    if (resEl) resEl.textContent = String(stats.Resolved ?? 0);
  }

  function initTicketBoard() {
    const board = document.querySelector('#ticketBoard');
    if (!board) return;

    const listEl = document.querySelector('#ticketList');
    const searchEl = document.querySelector('#ticketSearch');
    const workspaceEl = document.querySelector('#workspaceFilter');
    const statusEl = document.querySelector('#statusFilter');
    const priorityEl = document.querySelector('#priorityFilter');
    const categoryEl = document.querySelector('#categoryFilter');
    const countEl = document.querySelector('#ticketCount');
    const source = board.dataset.source || 'data/tickets.json';
    const isApi = source.endsWith('.php');
    const clickable = board.dataset.clickable === 'true';

    let debounceTimer = null;

    async function loadTickets() {
      const q = (searchEl?.value || '').trim();
      const workspaceId = workspaceEl?.value || '';
      const status = statusEl?.value || '';
      const priority = priorityEl?.value || '';
      const category = categoryEl?.value || '';

      try {
        let url = source;
        if (isApi) {
          const params = new URLSearchParams();
          if (q) params.set('q', q);
          if (workspaceId) params.set('workspace_id', workspaceId);
          if (status) params.set('status', status);
          if (priority) params.set('priority', priority);
          if (category) params.set('category', category);
          url = `${source}?${params.toString()}`;
        }

        const res = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const payload = await res.json();

        let tickets = Array.isArray(payload) ? payload : payload.tickets || [];
        const stats = !Array.isArray(payload) && payload.stats ? payload.stats : null;

        if (!isApi) {
          tickets = tickets.filter((t) => {
            const matchesStatus = !status || t.status === status;
            const matchesPrio = !priority || t.priority === priority;
            const matchesCat = !category || t.category === category;
            const hay = `${t.ticket_code} ${t.title} ${t.product_area || ''} ${t.company_name || ''} ${t.category} ${t.location || ''}`.toLowerCase();
            const matchesQ = !q || hay.includes(q.toLowerCase());
            return matchesStatus && matchesPrio && matchesCat && matchesQ;
          });
        }

        if (countEl) {
          countEl.textContent = `${tickets.length} incident${tickets.length === 1 ? '' : 's'} shown`;
        }
        renderTicketRows(listEl, tickets, clickable);

        const activeStats = stats || computeStatusCounts(tickets);
        updateKpis(activeStats);

        const canvas = document.querySelector('#statusChart');
        if (canvas && window.ResolveChart) {
          window.ResolveChart.drawStatusChart(canvas, activeStats);
        }
      } catch (err) {
        if (listEl) {
          const msg = document.createElement('p');
          msg.className = 'muted-text';
          msg.textContent = 'Unable to load ticket queue. Serve this workspace over HTTP/HTTPS (e.g. Apache/XAMPP).';
          listEl.replaceChildren(msg);
        }
      }
    }

    searchEl?.addEventListener('input', () => {
      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(loadTickets, 200);
    });
    workspaceEl?.addEventListener('change', loadTickets);
    statusEl?.addEventListener('change', loadTickets);
    priorityEl?.addEventListener('change', loadTickets);
    categoryEl?.addEventListener('change', loadTickets);

    loadTickets();
  }

  function initAiAssistant() {
    const askBtn = document.querySelector('#aiAskBtn');
    const promptEl = document.querySelector('#aiPrompt');
    const box = document.querySelector('#aiResponseBox');
    const replyEl = document.querySelector('#aiReplyText');
    const prodBadge = document.querySelector('#aiProdBadge');
    const catBadge = document.querySelector('#aiCatBadge');
    const prioBadge = document.querySelector('#aiPrioBadge');
    const sourceTag = document.querySelector('#aiSourceTag');
    const applyBtn = document.querySelector('#aiApplyBtn');
    if (!askBtn || !promptEl) return;

    let lastSuggestion = null;

    askBtn.addEventListener('click', async () => {
      const message = promptEl.value.trim();
      if (!message) {
        promptEl.focus();
        return;
      }

      askBtn.disabled = true;
      askBtn.textContent = 'Analyzing...';

      try {
        const res = await fetch('php/ai_proxy.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify({ action: 'chat', message }),
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'AI request failed');

        lastSuggestion = {
          productArea: data.suggested_product_area || 'Core Platform',
          category: data.suggested_category || 'Other',
          priority: data.suggested_priority || 'Medium',
          message,
        };

        if (box) box.hidden = false;
        if (replyEl) replyEl.textContent = data.reply || 'No response received.';
        if (prodBadge) prodBadge.textContent = `Product: ${lastSuggestion.productArea}`;
        if (catBadge) catBadge.textContent = `Category: ${lastSuggestion.category}`;
        if (prioBadge) {
          prioBadge.className = badgeClassForPriority(lastSuggestion.priority);
          prioBadge.textContent = `Priority: ${lastSuggestion.priority}`;
        }
        if (sourceTag) sourceTag.textContent = `(${data.source || 'ai'})`;
      } catch (err) {
        if (box) box.hidden = false;
        if (replyEl) replyEl.textContent = err.message || 'Unable to reach AI assistant.';
      } finally {
        askBtn.disabled = false;
        askBtn.textContent = 'Analyze with DeepSeek AI';
      }
    });

    applyBtn?.addEventListener('click', () => {
      if (!lastSuggestion) return;
      const prodSelect = document.querySelector('#productArea');
      const catSelect = document.querySelector('#ticketCategory');
      const prioSelect = document.querySelector('#ticketPriority');
      const descEl = document.querySelector('#ticketDesc');
      const titleEl = document.querySelector('#ticketTitle');

      if (prodSelect) prodSelect.value = lastSuggestion.productArea;
      if (catSelect) catSelect.value = lastSuggestion.category;
      if (prioSelect) prioSelect.value = lastSuggestion.priority;
      if (descEl && !descEl.value.trim()) descEl.value = lastSuggestion.message;
      if (titleEl && !titleEl.value.trim()) {
        titleEl.value = lastSuggestion.message.slice(0, 72);
      }
    });
  }

  function initAiReplyDraft() {
    const draftBtn = document.querySelector('#aiDraftBtn');
    const replyBox = document.querySelector('#replyMessage');
    if (!draftBtn || !replyBox) return;

    draftBtn.addEventListener('click', async () => {
      draftBtn.disabled = true;
      draftBtn.textContent = 'Drafting...';
      try {
        const res = await fetch('php/ai_proxy.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify({
            action: 'draft_reply',
            title: draftBtn.dataset.title || '',
            description: draftBtn.dataset.description || '',
            category: draftBtn.dataset.category || '',
          }),
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Failed to draft reply');
        replyBox.value = data.draft || '';
        replyBox.focus();
      } catch (err) {
        alert(err.message || 'Unable to generate AI draft right now.');
      } finally {
        draftBtn.disabled = false;
        draftBtn.textContent = 'Draft Reply with DeepSeek AI';
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initGeolocation();
    initTicketBoard();
    initAiAssistant();
    initAiReplyDraft();
  });
})();
