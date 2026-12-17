/* ResolveAI — End-Customer Portal Chatbot & Auth Switcher */
(function () {
  function initCustomerAuthToggle() {
    const modeSelect = document.querySelector('#custMode');
    const nameGroup = document.querySelector('#custNameGroup');
    if (!modeSelect || !nameGroup) return;

    const sync = () => {
      nameGroup.hidden = modeSelect.value !== 'register';
    };
    modeSelect.addEventListener('change', sync);
    sync();
  }

  function appendChatMessage(win, senderLabel, text, isUser) {
    const bubble = document.createElement('div');
    bubble.className = `chat-msg ${isUser ? 'chat-user' : 'chat-bot'}`;
    const strong = document.createElement('strong');
    strong.textContent = `${senderLabel}: `;
    const span = document.createElement('span');
    span.textContent = text;
    bubble.append(strong, span);
    win.appendChild(bubble);
    win.scrollTop = win.scrollHeight;
  }

  function initPortalChatbot() {
    const chatWin = document.querySelector('#portalChatWindow');
    const form = document.querySelector('#portalChatForm');
    const input = document.querySelector('#portalChatInput');
    const sendBtn = document.querySelector('#portalChatSend');
    const actionsBox = document.querySelector('#portalChatActions');
    const deflectBtn = document.querySelector('#portalDeflectBtn');
    const escalateBtn = document.querySelector('#portalEscalateBtn');
    const feedbackEl = document.querySelector('#portalChatFeedback');
    if (!chatWin || !form || !input) return;

    const workspaceId = Number(chatWin.dataset.workspaceId || 0);
    const history = [];
    let lastUserMessage = '';
    let lastTriage = { category: 'Other', priority: 'Medium' };

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const message = input.value.trim();
      if (!message) return;

      lastUserMessage = message;
      appendChatMessage(chatWin, 'You', message, true);
      history.push({ role: 'user', content: message });
      input.value = '';
      if (sendBtn) sendBtn.disabled = true;
      if (feedbackEl) feedbackEl.textContent = 'Thinking...';

      try {
        const res = await fetch('php/portal_chat.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify({ action: 'chat', workspace_id: workspaceId, message, history }),
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Chat unavailable');

        const reply = data.reply || 'How else can I help?';
        appendChatMessage(chatWin, 'AI Assistant', reply, false);
        history.push({ role: 'assistant', content: reply });
        lastTriage = {
          category: data.suggested_category || 'Other',
          priority: data.suggested_priority || 'Medium',
        };
        if (actionsBox) actionsBox.hidden = false;
        if (feedbackEl) feedbackEl.textContent = `Auto-detected: ${lastTriage.category} · ${lastTriage.priority} (${data.source || 'ai'})`;
      } catch (err) {
        appendChatMessage(chatWin, 'AI Assistant', err.message || 'Unable to connect right now.', false);
        if (feedbackEl) feedbackEl.textContent = '';
      } finally {
        if (sendBtn) sendBtn.disabled = false;
        input.focus();
      }
    });

    deflectBtn?.addEventListener('click', async () => {
      deflectBtn.disabled = true;
      try {
        await fetch('php/portal_chat.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'deflect', workspace_id: workspaceId }),
        });
        if (feedbackEl) feedbackEl.textContent = 'Great! Issue marked resolved without needing a ticket.';
        if (actionsBox) actionsBox.hidden = true;
      } finally {
        deflectBtn.disabled = false;
      }
    });

    escalateBtn?.addEventListener('click', () => {
      const titleEl = document.querySelector('#ticketTitle');
      const catEl = document.querySelector('#ticketCategory');
      const prioEl = document.querySelector('#ticketPriority');
      const descEl = document.querySelector('#ticketDesc');

      if (!titleEl) {
        if (feedbackEl) feedbackEl.textContent = 'Sign in on the right to submit your escalated ticket.';
        document.querySelector('#custEmail')?.focus();
        return;
      }

      titleEl.value = lastUserMessage.slice(0, 72);
      if (catEl) catEl.value = lastTriage.category;
      if (prioEl) prioEl.value = lastTriage.priority;
      if (descEl) descEl.value = lastUserMessage;
      titleEl.focus();
      if (feedbackEl) feedbackEl.textContent = 'Pre-filled the ticket form with your chat details.';
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initCustomerAuthToggle();
    initPortalChatbot();
  });
})();
