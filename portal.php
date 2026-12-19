<?php
/**
 * ResolveAI — Standalone Customer Help & Ticket Page (Zero Login Required)
 */

declare(strict_types=1);

require_once __DIR__ . '/php/csrf.php';
require_once __DIR__ . '/php/db.php';

start_secure_session();

$allWorkspaces = $pdo->query('SELECT id, name, slug, product_name, brand_color FROM workspaces WHERE is_active = 1 ORDER BY id ASC')->fetchAll();
$requestedSlug = trim((string) ($_GET['workspace'] ?? ''));

$wsStmt = $pdo->prepare('SELECT * FROM workspaces WHERE slug = ? AND is_active = 1 LIMIT 1');
$wsStmt->execute([$requestedSlug]);
$workspace = $wsStmt->fetch();

if (!$workspace && $allWorkspaces) {
    $wsStmt->execute([$allWorkspaces[0]['slug']]);
    $workspace = $wsStmt->fetch();
}

if (!$workspace) {
    http_response_code(404);
    exit('Support portal unavailable.');
}

$workspaceId = (int) $workspace['id'];
$workspaceSlug = (string) $workspace['slug'];
$brandColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $workspace['brand_color']) ? (string) $workspace['brand_color'] : '#e11d48';

$errors = [];
$createdCode = trim((string) ($_GET['created_code'] ?? ''));
$createdEmail = trim((string) ($_GET['email'] ?? ''));

$lookupCode = strtoupper(trim((string) ($_GET['code'] ?? $createdCode)));
$lookupEmail = strtolower(trim((string) ($_GET['email'] ?? $createdEmail)));
$trackedTicket = null;
$trackedReplies = [];

$allowedCategories = ['Billing', 'Account', 'Product', 'Other'];
$allowedPriorities = ['Low', 'Medium', 'High', 'Critical'];
$slaHoursMap = ['Critical' => 2, 'High' => 4, 'Medium' => 24, 'Low' => 48];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Security token expired. Refresh and try again.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'submit_ticket') {
            $fullName = trim((string) ($_POST['full_name'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $title = trim((string) ($_POST['title'] ?? ''));
            $category = trim((string) ($_POST['category'] ?? 'Other'));
            $priority = trim((string) ($_POST['priority'] ?? 'Medium'));
            $location = trim((string) ($_POST['location'] ?? ''));
            $desc = trim((string) ($_POST['description'] ?? ''));

            if (mb_strlen($fullName) < 2) {
                $errors[] = 'Please enter your name.';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Enter a valid email address so we can send updates.';
            }
            if (mb_strlen($title) < 4 || mb_strlen($title) > 150) {
                $errors[] = 'Subject must be 4–150 characters.';
            }
            if (!in_array($category, $allowedCategories, true)) {
                $category = 'Other';
            }
            if (!in_array($priority, $allowedPriorities, true)) {
                $priority = 'Medium';
            }
            if (mb_strlen($desc) < 10) {
                $errors[] = 'Please describe your issue in at least 10 characters.';
            }

            if (!$errors) {
                $uStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
                $uStmt->execute([$email]);
                $uRow = $uStmt->fetch();

                if ($uRow) {
                    $customerId = (int) $uRow['id'];
                } else {
                    $randHash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
                    $uIns = $pdo->prepare(
                        'INSERT INTO users (workspace_id, full_name, job_title, department, email, phone, password_hash, role)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $uIns->execute([$workspaceId, $fullName, 'Customer', 'External', $email, '', $randHash, 'customer']);
                    $customerId = (int) $pdo->lastInsertId();
                }

                $nextIdRow = $pdo->query('SELECT COALESCE(MAX(id), 0) + 1001 AS next_num FROM tickets')->fetch();
                $code = 'INC-' . (int) ($nextIdRow['next_num'] ?? random_int(1001, 9999));
                $slaHours = $slaHoursMap[$priority] ?? 24;
                $slaDueAt = (new DateTimeImmutable())->modify("+{$slaHours} hours")->format('Y-m-d H:i:s');

                $ins = $pdo->prepare(
                    'INSERT INTO tickets (workspace_id, ticket_code, customer_id, product_area, title, category, priority, description, location, status, sla_due_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([
                    $workspaceId,
                    $code,
                    $customerId,
                    (string) $workspace['product_name'],
                    $title,
                    $category,
                    $priority,
                    $desc,
                    $location !== '' ? $location : null,
                    'Open',
                    $slaDueAt,
                ]);
                header('Location: portal.php?workspace=' . urlencode($workspaceSlug) . '&created_code=' . urlencode($code) . '&email=' . urlencode($email));
                exit;
            }
        } elseif ($action === 'customer_reply') {
            $replyCode = strtoupper(trim((string) ($_POST['ticket_code'] ?? '')));
            $replyEmail = strtolower(trim((string) ($_POST['email'] ?? '')));
            $msg = trim((string) ($_POST['message'] ?? ''));

            if ($replyCode !== '' && filter_var($replyEmail, FILTER_VALIDATE_EMAIL) && mb_strlen($msg) >= 2) {
                $chk = $pdo->prepare(
                    'SELECT t.id, t.customer_id FROM tickets t
                     JOIN users u ON u.id = t.customer_id
                     WHERE t.workspace_id = ? AND t.ticket_code = ? AND u.email = ? LIMIT 1'
                );
                $chk->execute([$workspaceId, $replyCode, $replyEmail]);
                $found = $chk->fetch();
                if ($found) {
                    $ins = $pdo->prepare('INSERT INTO ticket_replies (ticket_id, sender_id, is_internal, message) VALUES (?, ?, 0, ?)');
                    $ins->execute([(int) $found['id'], (int) $found['customer_id'], $msg]);
                    header('Location: portal.php?workspace=' . urlencode($workspaceSlug) . '&code=' . urlencode($replyCode) . '&email=' . urlencode($replyEmail));
                    exit;
                }
            }
            $errors[] = 'Could not verify ticket code and email for reply.';
        }
    }
}

if ($lookupCode !== '' && filter_var($lookupEmail, FILTER_VALIDATE_EMAIL)) {
    $tStmt = $pdo->prepare(
        'SELECT t.*, u.full_name AS customer_name, u.email AS customer_email
         FROM tickets t
         JOIN users u ON u.id = t.customer_id
         WHERE t.workspace_id = ? AND t.ticket_code = ? AND u.email = ? LIMIT 1'
    );
    $tStmt->execute([$workspaceId, $lookupCode, $lookupEmail]);
    $trackedTicket = $tStmt->fetch() ?: null;

    if ($trackedTicket) {
        $rStmt = $pdo->prepare(
            'SELECT r.message, r.created_at, u.full_name AS sender_name, u.role AS sender_role
             FROM ticket_replies r
             JOIN users u ON u.id = r.sender_id
             WHERE r.ticket_id = ? AND r.is_internal = 0
             ORDER BY r.created_at ASC, r.id ASC'
        );
        $rStmt->execute([(int) $trackedTicket['id']]);
        $trackedReplies = $rStmt->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($workspace['name']) ?> Help Center — ResolveAI</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    :root { --portal-accent: <?= e($brandColor) ?>; }
  </style>
  <script src="js/validate.js" defer></script>
  <script src="js/app.js" defer></script>
</head>
<body>
  <header>
    <nav aria-label="Main Navigation">
      <a href="portal.php?workspace=<?= e(urlencode($workspaceSlug)) ?>" class="brand">
        <img src="assets/logo.png" alt="ResolveAI" width="32" height="32">
        <span><?= e($workspace['name']) ?> Support</span>
      </a>
      <div class="nav-links">
        <?php if (is_platform_admin()): ?>
          <a href="admin.php">&larr; Platform Admin</a>
        <?php elseif (is_business_manager()): ?>
          <a href="dashboard.php">&larr; Team Dashboard</a>
        <?php else: ?>
          <a href="index.html">Home</a>
          <a href="about.html">About</a>
          <a href="login.php">Team Sign In</a>
        <?php endif; ?>
        <button type="button" id="themeToggle" class="btn btn-ghost btn-sm" aria-label="Toggle color theme">Dark</button>
      </div>
    </nav>
  </header>

  <main class="container">
    <section class="portal-banner" style="border-left: 4px solid var(--portal-accent);">
      <div class="section-header">
        <div>
          <h1><?= e($workspace['product_name']) ?> Help Center</h1>
          <p class="muted-text"><?= e($workspace['welcome_message']) ?></p>
        </div>
        <?php if (count($allWorkspaces) > 1): ?>
          <form method="get" action="portal.php" class="badge-group">
            <label for="wsSwitch" class="muted-text">Company:</label>
            <select id="wsSwitch" name="workspace" onchange="this.form.submit()">
              <?php foreach ($allWorkspaces as $opt): ?>
                <option value="<?= e($opt['slug']) ?>" <?= $opt['slug'] === $workspaceSlug ? 'selected' : '' ?>>
                  <?= e($opt['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </form>
        <?php endif; ?>
      </div>
    </section>

    <?php if ($createdCode !== ''): ?>
      <div class="alert alert-success">
        Ticket <strong><?= e($createdCode) ?></strong> submitted! Bookmark this page or enter your code below to track replies.
      </div>
    <?php endif; ?>

    <?php if ($errors): ?>
      <div class="alert alert-error">
        <ul>
          <?php foreach ($errors as $err): ?>
            <li><?= e($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <section class="section two-col">
      <!-- AI Chatbot -->
      <div class="card">
        <h2>AI Assistant <span class="badge badge-resolved"><span class="live-dot"></span> Online</span></h2>
        <p class="muted-text">Ask anything about <?= e($workspace['product_name']) ?> — no login needed.</p>
        <div id="portalChatWindow" class="chat-window" data-workspace-id="<?= (int) $workspaceId ?>" aria-live="polite">
          <div class="chat-msg chat-bot">
            <strong><?= e($workspace['name']) ?> AI:</strong> <?= e($workspace['welcome_message']) ?>
          </div>
        </div>
        <form id="portalChatForm" class="filter-bar">
          <input type="text" id="portalChatInput" placeholder="Describe your problem..." required>
          <button type="submit" id="portalChatSend" class="btn btn-primary btn-sm" style="background-color: var(--portal-accent);">Send</button>
        </form>
        <div id="portalChatActions" class="hero-actions" hidden>
          <button type="button" id="portalDeflectBtn" class="btn btn-outline btn-sm">This solved my issue</button>
          <button type="button" id="portalEscalateBtn" class="btn btn-primary btn-sm" style="background-color: var(--portal-accent);">Open Support Ticket</button>
        </div>
        <p id="portalChatFeedback" class="muted-text"></p>
      </div>

      <!-- Passwordless Support Ticket Form -->
      <div class="card">
        <h2>Submit a Support Ticket</h2>
        <p class="muted-text">No account required. We send updates directly to your email.</p>
        <div id="ticketErrors" class="alert alert-error" hidden></div>
        <form id="ticketForm" action="portal.php?workspace=<?= e(urlencode($workspaceSlug)) ?>" method="post" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="submit_ticket">
          <div class="cards">
            <div class="form-group">
              <label for="custName">Your Name</label>
              <input type="text" id="custName" name="full_name" placeholder="Dana Brooks" required>
            </div>
            <div class="form-group">
              <label for="custEmail">Email</label>
              <input type="email" id="custEmail" name="email" placeholder="dana@company.com" required>
            </div>
          </div>
          <div class="form-group">
            <label for="ticketTitle">Subject</label>
            <input type="text" id="ticketTitle" name="title" placeholder="Short summary of your issue" required>
          </div>
          <div class="cards">
            <div class="form-group">
              <label for="ticketCategory">Category</label>
              <select id="ticketCategory" name="category">
                <?php foreach ($allowedCategories as $cat): ?>
                  <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="ticketPriority">Urgency</label>
              <select id="ticketPriority" name="priority">
                <?php foreach ($allowedPriorities as $prio): ?>
                  <option value="<?= e($prio) ?>"><?= e($prio) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label for="locationInput">Location (Optional)</label>
            <div class="filter-bar">
              <input type="text" id="locationInput" name="location" placeholder="City / Office or click Attach">
              <button type="button" id="locateBtn" class="btn btn-outline btn-sm">Attach Location</button>
            </div>
            <p id="geoStatus" class="muted-text" aria-live="polite"></p>
          </div>
          <div class="form-group">
            <label for="ticketDesc">Details</label>
            <textarea id="ticketDesc" name="description" rows="3" placeholder="What happened and what steps did you try?" required></textarea>
          </div>
          <button type="submit" class="btn btn-primary" style="background-color: var(--portal-accent); width:100%;">Submit Ticket</button>
        </form>
      </div>
    </section>

    <!-- Track Existing Ticket by Code + Email -->
    <section class="section card">
      <h2>Track an Existing Ticket</h2>
      <form method="get" action="portal.php" class="filter-bar">
        <input type="hidden" name="workspace" value="<?= e($workspaceSlug) ?>">
        <input type="text" name="code" value="<?= e($lookupCode) ?>" placeholder="Ticket Code (e.g. INC-1001)" required>
        <input type="email" name="email" value="<?= e($lookupEmail) ?>" placeholder="Your email (e.g. dana@client-acme.com)" required>
        <button type="submit" class="btn btn-outline btn-sm">Check Status</button>
      </form>

      <?php if ($lookupCode !== '' && !$trackedTicket): ?>
        <p class="muted-text">No matching ticket found for that code and email in <?= e($workspace['name']) ?>.</p>
      <?php elseif ($trackedTicket): ?>
        <hr>
        <div class="ticket-header">
          <div>
            <strong><?= e($trackedTicket['ticket_code']) ?></strong>
            <h3><?= e($trackedTicket['title']) ?></h3>
          </div>
          <div class="badge-group">
            <span class="badge badge-low"><?= e($trackedTicket['priority']) ?></span>
            <span class="badge badge-progress"><?= e($trackedTicket['status']) ?></span>
          </div>
        </div>
        <p><?= nl2br(e($trackedTicket['description'])) ?></p>

        <div class="ticket-list" style="margin-top:14px;">
          <?php foreach ($trackedReplies as $rep): ?>
            <article class="card">
              <div class="ticket-header">
                <strong><?= e($rep['sender_name']) ?></strong>
                <span class="muted-text"><?= e($rep['created_at']) ?></span>
              </div>
              <p><?= nl2br(e($rep['message'])) ?></p>
            </article>
          <?php endforeach; ?>
        </div>

        <form action="portal.php?workspace=<?= e(urlencode($workspaceSlug)) ?>" method="post" class="section" style="margin-top:16px; margin-bottom:0;">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="customer_reply">
          <input type="hidden" name="ticket_code" value="<?= e($trackedTicket['ticket_code']) ?>">
          <input type="hidden" name="email" value="<?= e($trackedTicket['customer_email']) ?>">
          <div class="form-group">
            <label for="custReplyMsg">Add a follow-up message</label>
            <textarea id="custReplyMsg" name="message" rows="2" placeholder="Reply to the support team..." required></textarea>
          </div>
          <button type="submit" class="btn btn-primary btn-sm" style="background-color: var(--portal-accent);">Send Reply</button>
        </form>
      <?php endif; ?>
    </section>
  </main>

  <!-- Inline portal chat handler -->
  <script>
    document.addEventListener('DOMContentLoaded', () => {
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
      let lastMsg = '';
      let lastTriage = { category: 'Other', priority: 'Medium' };

      function addBubble(label, text, isUser) {
        const div = document.createElement('div');
        div.className = `chat-msg ${isUser ? 'chat-user' : 'chat-bot'}`;
        const strong = document.createElement('strong');
        strong.textContent = `${label}: `;
        const span = document.createElement('span');
        span.textContent = text;
        div.append(strong, span);
        chatWin.appendChild(div);
        chatWin.scrollTop = chatWin.scrollHeight;
      }

      let lastDraft = null;

      function applyTicketDraft(draft, highlight) {
        if (!draft) return;
        const fields = [
          ['#custName', draft.full_name],
          ['#custEmail', draft.email],
          ['#ticketTitle', draft.title],
          ['#ticketCategory', draft.category],
          ['#ticketPriority', draft.priority],
          ['#ticketDesc', draft.description],
          ['#locationInput', draft.location],
        ];
        fields.forEach(([sel, val]) => {
          const el = document.querySelector(sel);
          if (!el || !val) return;
          el.value = String(val);
          if (highlight) {
            el.classList.remove('ai-autofilled');
            void el.offsetWidth;
            el.classList.add('ai-autofilled');
          }
        });
        if (highlight) {
          document.querySelector('#ticketForm')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
      }

      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const message = input.value.trim();
        if (!message) return;
        lastMsg = message;
        addBubble('You', message, true);
        history.push({ role: 'user', content: message });
        input.value = '';
        if (sendBtn) sendBtn.disabled = true;
        if (feedbackEl) feedbackEl.textContent = 'Thinking...';

        try {
          const res = await fetch('php/portal_chat.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'chat', workspace_id: workspaceId, message, history }),
          });
          const data = await res.json();
          if (!res.ok) throw new Error(data.error || 'Chat unavailable');
          addBubble('AI Assistant', data.reply, false);
          history.push({ role: 'assistant', content: data.reply });
          lastTriage = {
            category: data.suggested_category || 'Other',
            priority: data.suggested_priority || 'Medium',
          };
          lastDraft = data.ticket_draft || {
            title: lastMsg.slice(0, 72),
            category: lastTriage.category,
            priority: lastTriage.priority,
            description: lastMsg,
          };
          if (data.fill_form) {
            applyTicketDraft(lastDraft, true);
            if (feedbackEl) feedbackEl.textContent = 'AI filled the ticket form from your chat — review and click Submit Ticket.';
          } else {
            if (feedbackEl) feedbackEl.textContent = '';
          }
          if (actionsBox) actionsBox.hidden = false;
        } catch (err) {
          addBubble('AI Assistant', err.message || 'Unable to connect.', false);
          if (feedbackEl) feedbackEl.textContent = '';
        } finally {
          if (sendBtn) sendBtn.disabled = false;
        }
      });

      deflectBtn?.addEventListener('click', async () => {
        await fetch('php/portal_chat.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'deflect', workspace_id: workspaceId }),
        }).catch(() => {});
        if (actionsBox) actionsBox.hidden = true;
        if (feedbackEl) feedbackEl.textContent = 'Glad that helped! Marked resolved.';
      });

      escalateBtn?.addEventListener('click', () => {
        applyTicketDraft(lastDraft || {
          title: lastMsg.slice(0, 72),
          category: lastTriage.category,
          priority: lastTriage.priority,
          description: lastMsg,
        }, true);
        const nameEl = document.querySelector('#custName');
        if (nameEl && !nameEl.value.trim()) nameEl.focus();
      });
    });
  </script>
</body>
</html>
