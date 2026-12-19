/**
 * ResolveAI Embeddable Website Widget
 * Usage on any website:
 *   <script src="https://your-host/ResolveAI/widget.js" data-workspace="acme-cloud"></script>
 */
(function () {
  const scriptEl = document.currentScript;
  let workspaceSlug = (scriptEl && scriptEl.dataset.workspace) || '';
  const baseUrl = scriptEl && scriptEl.src
    ? new URL('.', scriptEl.src).href.replace(/\/$/, '')
    : '.';

  let brandColor = '#e11d48';
  let businessName = 'ResolveAI Support';
  let productName = 'Support';
  let welcomeMsg = 'Hi! Ask our AI assistant anything or open a ticket.';
  const history = [];
  let lastUserMessage = '';
  let lastTriage = { category: 'Other', priority: 'Medium' };

  const host = document.createElement('div');
  host.id = 'resolveai-widget-host';
  document.body.appendChild(host);
  const shadow = host.attachShadow({ mode: 'open' });

  shadow.innerHTML = `
    <style>
      :host { all: initial; font-family: Inter, system-ui, -apple-system, sans-serif; }
      .launcher {
        position: fixed; right: 22px; bottom: 22px; z-index: 99999;
        width: 56px; height: 56px; border-radius: 999px; border: 0;
        background: ${brandColor}; color: #fff; cursor: pointer;
        box-shadow: 0 12px 30px rgba(0,0,0,0.22);
        display: flex; align-items: center; justify-content: center;
        font-size: 22px; font-weight: 700;
        transition: transform .2s ease, box-shadow .2s ease;
      }
      .launcher:hover { transform: translateY(-2px) scale(1.04); }
      .panel {
        position: fixed; right: 22px; bottom: 90px; z-index: 99999;
        width: 365px; max-width: calc(100vw - 28px);
        background: #ffffff; color: #111318;
        border: 1px solid #e2ddd2; border-radius: 18px;
        box-shadow: 0 24px 60px rgba(17,19,24,0.22);
        overflow: hidden; display: none; flex-direction: column;
      }
      .panel.open { display: flex; animation: popIn .22s cubic-bezier(.22,1,.36,1); }
      @keyframes popIn { from { opacity: 0; transform: translateY(12px) scale(.97); } to { opacity: 1; transform: translateY(0) scale(1); } }
      .head {
        padding: 15px 18px; color: #fff; background: ${brandColor};
        display: flex; justify-content: space-between; align-items: center;
      }
      .head-title { font-weight: 700; font-size: 15px; }
      .head-sub { font-size: 12px; opacity: .88; }
      .close-btn { background: transparent; border: 0; color: #fff; font-size: 20px; cursor: pointer; line-height: 1; }
      .tabs { display: flex; border-bottom: 1px solid #ece8df; background: #faf8f4; }
      .tab {
        flex: 1; padding: 10px; border: 0; background: transparent;
        font: 600 12.5px/1 Inter, system-ui, sans-serif; color: #5c6270; cursor: pointer;
      }
      .tab.active { color: #111318; background: #fff; border-bottom: 2px solid ${brandColor}; }
      .body { padding: 14px; }
      .msgs {
        height: 230px; overflow-y: auto; display: flex; flex-direction: column;
        gap: 9px; margin-bottom: 10px; padding-right: 4px;
      }
      .msg {
        padding: 9px 12px; border-radius: 12px; font-size: 13px; line-height: 1.45;
        max-width: 86%; white-space: pre-line;
      }
      .bot { align-self: flex-start; background: #f4f2ec; color: #111318; }
      .user { align-self: flex-end; background: ${brandColor}; color: #fff; }
      .row { display: flex; gap: 8px; }
      input, textarea, select {
        width: 100%; box-sizing: border-box; padding: 9px 11px;
        border: 1px solid #ddd7ca; border-radius: 9px; font: 13px Inter, system-ui, sans-serif;
        margin-bottom: 8px; color: #111318; background: #fff;
      }
      .btn {
        border: 0; border-radius: 9px; padding: 9px 13px;
        font: 600 12.5px Inter, system-ui, sans-serif; cursor: pointer;
      }
      .btn-primary { background: ${brandColor}; color: #fff; }
      .btn-ghost { background: #f4f2ec; color: #111318; }
      .actions { display: flex; gap: 8px; margin-top: 8px; flex-wrap: wrap; }
      .note { font-size: 12px; color: #5c6270; margin-top: 6px; }
      .portal-link { display: inline-block; margin-top: 8px; font-size: 12.5px; font-weight: 600; color: ${brandColor}; text-decoration: none; }
      [hidden] { display: none !important; }
    </style>

    <button type="button" class="launcher" id="launcher" aria-label="Open support chat">?</button>

    <div class="panel" id="panel" role="dialog" aria-label="Support Widget">
      <div class="head" id="head">
        <div>
          <div class="head-title" id="headTitle">Support</div>
          <div class="head-sub" id="headSub">AI Assistant &amp; Helpdesk</div>
        </div>
        <button type="button" class="close-btn" id="closeBtn" aria-label="Close">&times;</button>
      </div>
      <div class="tabs">
        <button type="button" class="tab active" id="tabChat">AI Chat</button>
        <button type="button" class="tab" id="tabTicket">Open Ticket</button>
      </div>

      <div class="body" id="viewChat">
        <div class="msgs" id="msgs"></div>
        <form class="row" id="chatForm">
          <input type="text" id="chatInput" placeholder="Ask a question..." style="margin-bottom:0;" required>
          <button type="submit" class="btn btn-primary" id="chatSend">Send</button>
        </form>
        <div class="actions" id="chatActions" hidden>
          <button type="button" class="btn btn-ghost" id="deflectBtn">Solved my issue</button>
          <button type="button" class="btn btn-primary" id="escalateBtn">Open Support Ticket</button>
        </div>
        <div class="note" id="chatNote"></div>
      </div>

      <div class="body" id="viewTicket" hidden>
        <form id="ticketForm">
          <input type="text" id="tName" placeholder="Your name" required>
          <input type="email" id="tEmail" placeholder="Your email" required>
          <input type="text" id="tTitle" placeholder="Issue summary" required>
          <textarea id="tDesc" rows="3" placeholder="Describe your issue..." required></textarea>
          <button type="submit" class="btn btn-primary" id="tSubmit" style="width:100%;">Submit Ticket</button>
        </form>
        <div class="note" id="ticketNote"></div>
        <a class="portal-link" id="fullPortalLink" href="#" target="_blank" rel="noopener">Open full Help Page &rarr;</a>
      </div>
    </div>
  `;

  const launcher = shadow.getElementById('launcher');
  const panel = shadow.getElementById('panel');
  const closeBtn = shadow.getElementById('closeBtn');
  const head = shadow.getElementById('head');
  const headTitle = shadow.getElementById('headTitle');
  const headSub = shadow.getElementById('headSub');
  const tabChat = shadow.getElementById('tabChat');
  const tabTicket = shadow.getElementById('tabTicket');
  const viewChat = shadow.getElementById('viewChat');
  const viewTicket = shadow.getElementById('viewTicket');
  const msgsEl = shadow.getElementById('msgs');
  const chatForm = shadow.getElementById('chatForm');
  const chatInput = shadow.getElementById('chatInput');
  const chatActions = shadow.getElementById('chatActions');
  const deflectBtn = shadow.getElementById('deflectBtn');
  const escalateBtn = shadow.getElementById('escalateBtn');
  const chatNote = shadow.getElementById('chatNote');
  const ticketForm = shadow.getElementById('ticketForm');
  const ticketNote = shadow.getElementById('ticketNote');
  const fullPortalLink = shadow.getElementById('fullPortalLink');

  function addMsg(text, isUser) {
    const div = document.createElement('div');
    div.className = `msg ${isUser ? 'user' : 'bot'}`;
    if (isUser) div.style.background = brandColor;
    div.textContent = text;
    msgsEl.appendChild(div);
    msgsEl.scrollTop = msgsEl.scrollHeight;
  }

  function switchTab(mode) {
    const isChat = mode === 'chat';
    tabChat.classList.toggle('active', isChat);
    tabTicket.classList.toggle('active', !isChat);
    viewChat.hidden = !isChat;
    viewTicket.hidden = isChat;
  }

  async function loadWorkspace() {
    fullPortalLink.href = `${baseUrl}/portal.php?workspace=${encodeURIComponent(workspaceSlug)}`;
    try {
      const res = await fetch(`${baseUrl}/php/widget_ticket.php?workspace=${encodeURIComponent(workspaceSlug)}`);
      if (!res.ok) throw new Error();
      const data = await res.json();
      const ws = data.workspace;
      if (ws) {
        workspaceSlug = ws.slug || workspaceSlug;
        fullPortalLink.href = `${baseUrl}/portal.php?workspace=${encodeURIComponent(workspaceSlug)}`;
        businessName = ws.name;
        productName = ws.product_name;
        brandColor = ws.brand_color || brandColor;
        welcomeMsg = ws.welcome_message || welcomeMsg;
        launcher.style.background = brandColor;
        head.style.background = brandColor;
        shadow.getElementById('chatSend').style.background = brandColor;
        shadow.getElementById('tSubmit').style.background = brandColor;
        escalateBtn.style.background = brandColor;
        fullPortalLink.style.color = brandColor;
        headTitle.textContent = `${businessName} Support`;
        headSub.textContent = `${productName} · Powered by ResolveAI`;
      }
    } catch (_) {
      headTitle.textContent = 'ResolveAI Support';
    }
    addMsg(welcomeMsg, false);
  }

  launcher.addEventListener('click', () => panel.classList.toggle('open'));
  closeBtn.addEventListener('click', () => panel.classList.remove('open'));
  tabChat.addEventListener('click', () => switchTab('chat'));
  tabTicket.addEventListener('click', () => switchTab('ticket'));

  chatForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const message = chatInput.value.trim();
    if (!message) return;
    lastUserMessage = message;
    addMsg(message, true);
    history.push({ role: 'user', content: message });
    chatInput.value = '';
    chatNote.textContent = 'Thinking...';

    try {
      const res = await fetch(`${baseUrl}/php/portal_chat.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'chat', workspace: workspaceSlug, message, history }),
      });
      const data = await res.json();
      const reply = data.reply || 'Unable to reply right now.';
      addMsg(reply, false);
      history.push({ role: 'assistant', content: reply });
      lastTriage = {
        category: data.suggested_category || 'Other',
        priority: data.suggested_priority || 'Medium',
      };
      if (data.fill_form && data.ticket_draft) {
        const d = data.ticket_draft;
        if (d.full_name) shadow.getElementById('tName').value = d.full_name;
        if (d.email) shadow.getElementById('tEmail').value = d.email;
        if (d.title) shadow.getElementById('tTitle').value = d.title;
        if (d.description) shadow.getElementById('tDesc').value = d.description;
        ticketNote.textContent = 'AI filled this form from your chat — review and click Submit Ticket.';
        switchTab('ticket');
      }
      chatActions.hidden = false;
      chatNote.textContent = data.fill_form ? 'Form auto-filled from your chat.' : '';
    } catch (_) {
      addMsg('Support service unavailable. Switch to Open Ticket to reach our team.', false);
      chatNote.textContent = '';
    }
  });

  deflectBtn.addEventListener('click', async () => {
    await fetch(`${baseUrl}/php/portal_chat.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'deflect', workspace: workspaceSlug }),
    }).catch(() => {});
    chatActions.hidden = true;
    chatNote.textContent = 'Great! Marked resolved without needing a ticket.';
  });

  escalateBtn.addEventListener('click', () => {
    shadow.getElementById('tTitle').value = lastUserMessage.slice(0, 72);
    shadow.getElementById('tDesc').value = lastUserMessage;
    switchTab('ticket');
  });

  ticketForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = shadow.getElementById('tSubmit');
    btn.disabled = true;
    ticketNote.textContent = 'Submitting...';

    try {
      const res = await fetch(`${baseUrl}/php/widget_ticket.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          workspace: workspaceSlug,
          full_name: shadow.getElementById('tName').value.trim(),
          email: shadow.getElementById('tEmail').value.trim(),
          title: shadow.getElementById('tTitle').value.trim(),
          description: shadow.getElementById('tDesc').value.trim(),
          category: lastTriage.category,
          priority: lastTriage.priority,
        }),
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'Could not submit ticket');
      ticketForm.reset();
      ticketNote.textContent = `Ticket ${data.ticket_code} created! Open the Help Page below to track replies.`;
      if (data.track_url) {
        fullPortalLink.href = `${baseUrl}/${data.track_url}`;
      }
    } catch (err) {
      ticketNote.textContent = err.message;
    } finally {
      btn.disabled = false;
    }
  });

  loadWorkspace();
})();
