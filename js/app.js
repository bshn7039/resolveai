/* ResolveAI — Geolocation, AJAX Ticket Board & AI Assistant (Exp 08–11) */
(function () {
  function badgeClassForStatus(status) {
    if (status === 'Open') return 'badge badge-open';
    if (status === 'In Progress') return 'badge badge-progress';
    return 'badge badge-resolved';
  }

  function badgeClassForPriority(priority) {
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
        if (status) status.textContent = 'Geolocation is not supported by your browser. Enter room/lab manually.';
        return;
      }
      btn.disabled = true;
      if (status) status.textContent = 'Detecting campus coordinates...';

      navigator.geolocation.getCurrentPosition(
        ({ coords }) => {
          input.value = `${coords.latitude.toFixed(5)}, ${coords.longitude.toFixed(5)}`;
          if (status) status.textContent = 'Location attached successfully.';
          btn.disabled = false;
        },
        (err) => {
          if (status) {
            status.textContent =
              err.code === 1
                ? 'Location permission denied. You can still type your room (e.g. Lab 302).'
                : 'Unable to fetch location right now. Type your room manually.';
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
      empty.textContent = 'No matching tickets found.';
      container.replaceChildren(empty);
      return;
    }

    const fragment = document.createDocumentFragment();
    tickets.forEach((t) => {
      const card = document.createElement('article');
      card.className = 'card ticket-item';

      const header = document.createElement('div');
      header.className = 'ticket-header';

      const codeEl = document.createElement('strong');
      codeEl.textContent = t.ticket_code;

      const statusBadge = document.createElement('span');
      statusBadge.className = badgeClassForStatus(t.status);
      statusBadge.textContent = t.status;

      const prioBadge = document.createElement('span');
      prioBadge.className = badgeClassForPriority(t.priority);
      prioBadge.textContent = t.priority;

      const badgeGroup = document.createElement('div');
      badgeGroup.className = 'badge-group';
      badgeGroup.append(prioBadge, statusBadge);

      header.append(codeEl, badgeGroup);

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
      const locText = t.location ? ` · Location: ${t.location}` : '';
      meta.textContent = `${t.category}${locText} · ${t.created_at}`;

      card.append(header, titleEl, meta);
      fragment.appendChild(card);
    });

    container.replaceChildren(fragment);
  }

  function computeStatusCounts(tickets) {
    const counts = { Open: 0, 'In Progress': 0, Resolved: 0 };
    tickets.forEach((t) => {
      if (Object.prototype.hasOwnProperty.call(counts, t.status)) {
        counts[t.status] += 1;
      }
    });
    return counts;
  }

  function initTicketBoard() {
    const board = document.querySelector('#ticketBoard');
    if (!board) return;

    const listEl = document.querySelector('#ticketList');
    const searchEl = document.querySelector('#ticketSearch');
    const statusEl = document.querySelector('#statusFilter');
    const countEl = document.querySelector('#ticketCount');
    const source = board.dataset.source || 'data/tickets.json';
    const isApi = source.endsWith('.php');
    const clickable = board.dataset.clickable === 'true';

    let debounceTimer = null;

    async function loadTickets() {
      const q = (searchEl?.value || '').trim();
      const status = statusEl?.value || '';

      try {
        let url = source;
        if (isApi) {
          const params = new URLSearchParams();
          if (q) params.set('q', q);
          if (status) params.set('status', status);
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
            const hay = `${t.ticket_code} ${t.title} ${t.category} ${t.location || ''}`.toLowerCase();
            const matchesQ = !q || hay.includes(q.toLowerCase());
            return matchesStatus && matchesQ;
          });
        }

        if (countEl) {
          countEl.textContent = `${tickets.length} ticket${tickets.length === 1 ? '' : 's'} shown`;
        }
        renderTicketRows(listEl, tickets, clickable);

        const canvas = document.querySelector('#statusChart');
        if (canvas && window.ResolveChart) {
          window.ResolveChart.drawStatusChart(canvas, stats || computeStatusCounts(tickets));
        }
      } catch (err) {
        if (listEl) {
          const msg = document.createElement('p');
          msg.className = 'muted-text';
          msg.textContent = 'Could not load tickets. Make sure the page is served via XAMPP (http://localhost/ResolveAI/).';
          listEl.replaceChildren(msg);
        }
      }
    }

    searchEl?.addEventListener('input', () => {
      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(loadTickets, 200);
    });
    statusEl?.addEventListener('change', loadTickets);

    loadTickets();
  }

  function initAiAssistant() {
    const askBtn = document.querySelector('#aiAskBtn');
    const promptEl = document.querySelector('#aiPrompt');
    const box = document.querySelector('#aiResponseBox');
    const replyEl = document.querySelector('#aiReplyText');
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
          body: JSON.stringify({ message }),
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'AI request failed');

        lastSuggestion = {
          category: data.suggested_category || 'Other',
          priority: data.suggested_priority || 'Medium',
          message,
        };

        if (box) box.hidden = false;
        if (replyEl) replyEl.textContent = data.reply || 'No response received.';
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
        askBtn.textContent = 'Ask AI Assistant';
      }
    });

    applyBtn?.addEventListener('click', () => {
      if (!lastSuggestion) return;
      const catSelect = document.querySelector('#ticketCategory');
      const prioSelect = document.querySelector('#ticketPriority');
      const descEl = document.querySelector('#ticketDesc');
      const titleEl = document.querySelector('#ticketTitle');

      if (catSelect) catSelect.value = lastSuggestion.category;
      if (prioSelect) prioSelect.value = lastSuggestion.priority;
      if (descEl && !descEl.value.trim()) descEl.value = lastSuggestion.message;
      if (titleEl && !titleEl.value.trim()) {
        titleEl.value = lastSuggestion.message.slice(0, 72);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initGeolocation();
    initTicketBoard();
    initAiAssistant();
  });
})();
