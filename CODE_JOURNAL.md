# CE 209 Web Programming — Personal Code Progression Journal

**Project:** ResolveAI – AI-Powered IT Helpdesk & Support Ticketing System  
**Course:** CE 209 Web Programming (Semester IV · Second Year B.Tech Computer Engineering)  
**Repository Tags:** `exp-01` → `exp-12` (every practical committed and tagged in Git)  
**Environment:** Windows + XAMPP (Apache + PHP 8.2 + MySQL) + Python 3 (Flask + DeepSeek API)

---

## 1. File Evolution Matrix (Practical 1 → Practical 12)

| File | Exp 01 | Exp 02 | Exp 03 | Exp 04 | Exp 05 | Exp 06 | Exp 07 | Exp 08 | Exp 09 | Exp 10 | Exp 11 | Exp 12 |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| `index.html` | Created | Ext+Inline CSS | Grid cards & badges | Theme btn + JS | — | `<canvas>` slot | — | Geolocation demo | AJAX JSON board | `.php` links | — | `data-remote` |
| `about.html` | Created | Ext+Internal `<style>` | Table cleanups | Theme btn + JS | — | — | — | — | — | `.php` links | — | Verified |
| `help.html` | Created | External CSS | — | Theme btn + JS | `<video>` + `<audio>` | — | — | — | — | `.php` links | — | Verified |
| `login.html` → `login.php` | Created | External CSS | Styled card | `#loginErrors` + JS | — | — | — | — | — | Renamed `.php`, Session + CSRF | — | E2E tested |
| `register.html` → `register.php` | Created | External CSS | Styled card | `#registerErrors` + JS | — | — | — | — | — | Renamed `.php`, Hash + Validation | — | E2E tested |
| `css/style.css` | — | Created (base) | Tokens, Flex, Grid, `@keyframes` | `body.dark`, `.alert` | `.media-player` | — | `@media` rules | — | `.ticket-*` styles | — | `.ai-box` | Verified |
| `js/validate.js` | — | — | — | Created (Regex + Cookie) | — | — | — | — | — | Synced w/ PHP | — | Verified |
| `js/chart.js` | — | — | — | — | — | Created (Canvas 2D) | — | — | — | Live DB stats | — | Verified |
| `js/app.js` | — | — | — | — | — | — | — | Created (Geo) | AJAX `fetch` + JSON | Calls `api_tickets.php` | AI Assistant UI | Verified |
| `data/tickets.json`, `sample_ticket.xml` | — | — | — | — | — | — | — | — | Created | Superseded by PHP/MySQL | — | Reference |
| `resolveai.sql`, `php/*`, `dashboard.php`, `ticket_view.php` | — | — | — | — | — | — | — | — | — | Created (CRUD + XML) | `php/ai_proxy.php` + AI card | Verified |
| `flask_ai/hello.py`, `app.py` | — | — | — | — | — | — | — | — | — | — | Created | `.env.example` |

---

## Practical 01: HTML5 Foundations (`exp-01`)
- **CO Mapped:** CO1 | **Owner:** Member 2 (Frontend) | **Commit:** `982e0c3` (`tag: exp-01`)
- **Aim:** Write five HTML programs showing use of links, images, tables, lists, and forms.
- **Files Created:** `index.html`, `about.html`, `help.html`, `login.html`, `register.html`, `assets/logo.png`, `assets/video-poster.png`, `assets/password-tip.wav`

### Key Code Added (`exp-01`)
```html
<!-- index.html: semantic navigation, logo image, ordered & unordered lists -->
<nav aria-label="Main Navigation">
  <a href="index.html" class="brand">
    <img src="assets/logo.png" alt="ResolveAI logo" width="40" height="40">
    <span>ResolveAI</span>
  </a>
  <div class="nav-links">
    <a href="index.html">Home</a>
    <a href="about.html">About</a>
    <a href="help.html">Help Centre</a>
    <a href="login.html">Login</a>
    <a href="register.html">Register</a>
  </div>
</nav>
```
```html
<!-- about.html: team table + iframe campus IT desk widget -->
<table class="team-table" border="1">
  <thead><tr><th>Member</th><th>Role</th><th>Modules &amp; Ownership</th></tr></thead>
  <tbody>
    <tr><td>Member 1 (Leader)</td><td>Backend &amp; Database Architect</td><td>MySQL schema, PHP sessions, Ticket CRUD &amp; security</td></tr>
  </tbody>
</table>
<iframe title="Campus IT Support Desk Hours" width="100%" height="130" srcdoc="..."></iframe>
```
- **How It Works:** Five standalone HTML5 documents establish the semantic page skeleton (`<header>`, `<nav>`, `<main>`, `<section>`, `<footer>`) before any CSS or JavaScript is introduced, demonstrating anchors, images, tables, nested lists, forms, and `<iframe>`.
- **Output / Verification:** Opened all 5 `.html` pages in Chrome/Edge; verified links, logo rendering, table headers, and form inputs.
- **Problem Hit & Fix:** Legacy `<frameset>` fails HTML5 validation, so an HTML5 `<iframe>` with `srcdoc` was used on `about.html` to satisfy Module 1 frames cleanly.
- **Viva Q&A:**
  1. *Q: Why use `<nav>`, `<main>`, and `<section>` instead of `<div>` everywhere?*  
     A: Semantic tags convey document structure to screen readers, search engines, and browsers.
  2. *Q: Difference between `GET` and `POST` in HTML forms?*  
     A: `GET` appends parameters to the URL (bookmarkable, for searches); `POST` sends data in the HTTP request body (used for login/register/create).

---

## Practical 02: Three Ways of Applying CSS & Inheritance (`exp-02`)
- **CO Mapped:** CO1 | **Owner:** Member 2 (Frontend) | **Commit:** `016d98f` (`tag: exp-02`)
- **Aim:** Create an HTML document and style it using external, internal, and inline CSS.
- **Diff Summary (`git diff --stat exp-01 exp-02`):** `6 files changed, 57 insertions(+)` — created `css/style.css`; updated all 5 HTML files.

### Changed Project Code (`exp-01` → `exp-02`)
```css
/* css/style.css (new file — external stylesheet & inheritance) */
body {
  margin: 0;
  font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
  line-height: 1.6;
  color: #1e293b;
  background-color: #f5f7fb;
}
.container { max-width: 1080px; margin: 0 auto; padding: 24px 20px; }
```
```diff
--- a/about.html
+++ b/about.html
+  <link rel="stylesheet" href="css/style.css">
+  <style>
+    /* Internal CSS (Exp 02): Overrides/extends external table alignment */
+    .team-table th {
+      text-align: left;
+      background-color: #eef2ff;
+      color: #312e81;
+    }
+  </style>
```
```diff
--- a/index.html
+++ b/index.html
+      <p style="color: #b91c1c; font-weight: 600;">Urgent classroom or lab outage? Sign in and mark priority High for 15-minute triage.</p>
```
- **How It Works:** All 5 pages link `css/style.css` (external CSS) so `font-family` and `color` inherit down the DOM. `about.html` demonstrates an internal `<style>` block styling `.team-table`, and `index.html` applies an inline `style` attribute for urgent notice emphasis.
- **Problem Hit & Fix:** Initially internal `<style>` came before `<link rel="stylesheet">`, so the external rule could override equal-specificity rules; placing `<style>` after `<link>` made the cascade predictable.
- **Viva Q&A:**
  1. *Q: Which wins between inline, internal, and external CSS?*  
     A: Inline style beats internal/external rules; between internal and external of equal specificity, whichever appears later in `<head>` wins.
  2. *Q: Name two CSS properties that inherit and two that do not.*  
     A: `color` and `font-family` inherit; `margin` and `border` do not.

---

## Practical 03: CSS3 Box Model, Flexbox, Grid & Effects (`exp-03`)
- **CO Mapped:** CO1, CO2 | **Owner:** Member 2 (Frontend) | **Commit:** `d0fedc9` (`tag: exp-03`)
- **Aim:** Apply CSS styles (color, background, border, margins, padding, text alignment, font) and CSS3 Flexbox, Grid, transitions, transforms, and animations.
- **Diff Summary (`git diff --stat exp-02 exp-03`):** `3 files changed, 331 insertions(+), 24 deletions(-)`

### Changed Project Code (`exp-02` → `exp-03`)
```css
/* css/style.css: design tokens, Flexbox navbar, Grid cards, badges, hover transform & keyframe pulse */
:root {
  --bg: #f5f7fb;
  --surface: #ffffff;
  --text: #0f172a;
  --primary: #4f46e5;
  --primary-soft: rgba(79, 70, 229, 0.1);
}
nav {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
}
.cards {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 16px;
}
.card {
  background-color: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 20px;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.card:hover { transform: translateY(-3px); }
@keyframes pulseDot {
  0%, 100% { transform: scale(1); opacity: 1; }
  50% { transform: scale(1.35); opacity: 0.55; }
}
```
```diff
--- a/about.html
+++ b/about.html
-        <table class="team-table" border="1">
+        <table class="team-table">
```
- **How It Works:** `:root` defines reusable CSS custom properties (`hex` + `rgba()` color modes). The top navbar uses Flexbox for horizontal alignment, feature cards use responsive CSS Grid (`auto-fit` + `minmax`), and `.card:hover` + `.live-dot` demonstrate CSS3 transitions, transforms, and `@keyframes`.
- **Problem Hit & Fix:** Deprecated `border="1"` on `about.html` tables clashed with rounded `.table-wrap` borders and triggered W3C warnings; removed `border="1"` and styled borders purely in CSS.
- **Viva Q&A:**
  1. *Q: When do you choose Flexbox over CSS Grid?*  
     A: Flexbox for 1-dimensional rows/columns (navbar, button bars); Grid for 2-dimensional card/dashboard layouts.
  2. *Q: What are the four layers of the CSS Box Model?*  
     A: Content → Padding → Border → Margin (with `box-sizing: border-box` keeping width predictable).

---

## Practical 04: JavaScript Form Validation & Theme Cookie (`exp-04`)
- **CO Mapped:** CO1 | **Owner:** Member 3 (Client JS) | **Commit:** `86abd89` (`tag: exp-04`)
- **Aim:** Write a JavaScript program for client-side form validation and cookie-based preferences.
- **Diff Summary (`git diff --stat exp-03 exp-04`):** `7 files changed, 182 insertions(+)` — created `js/validate.js`; added `#themeToggle`, `#loginErrors`, `#registerErrors`, and `body.dark` tokens.

### Changed Project Code (`exp-03` → `exp-04`)
```javascript
// js/validate.js: Cookie theme persistence + DOM error list + regex validation
function setThemeCookie(mode) {
  document.cookie = `resolveai_theme=${encodeURIComponent(mode)}; max-age=2592000; path=/; SameSite=Lax`;
}

form.addEventListener('submit', (e) => {
  const errors = [];
  if (!/^[A-Za-z0-9-]{3,24}$/.test(form.roll_emp_id.value.trim())) {
    errors.push('Roll / Employee ID must be 3–24 letters, numbers, or hyphens.');
  }
  if (!/^\d{10}$/.test(form.phone.value.trim())) errors.push('Phone number must be exactly 10 digits.');
  if (!/^(?=.*[A-Za-z])(?=.*\d).{8,}$/.test(form.password.value)) {
    errors.push('Password must be 8+ characters and include at least one letter and one number.');
  }
  if (form.password.value !== form.confirm_password.value) {
    errors.push('Password and Confirm Password do not match.');
  }
  showFormErrors(box, errors);
  if (errors.length) e.preventDefault();
});
```
- **How It Works:** On `DOMContentLoaded`, `validate.js` reads the `resolveai_theme` cookie to apply `body.dark` immediately across all pages and attaches submit listeners to `#registerForm`, `#loginForm`, and `#ticketForm`. Invalid inputs prevent form submission via `e.preventDefault()` and render safe `textContent` `<li>` items inside `.alert-error`.
- **Problem Hit & Fix:** Using `innerHTML` for error lists risks XSS if user text were echoed; replaced with `document.createElement('li')` + `li.textContent` + `box.replaceChildren(ul)`.
- **Viva Q&A:**
  1. *Q: Why use `textContent` instead of `innerHTML`?*  
     A: `textContent` treats strings strictly as plain text and blocks injected `<script>` tags.
  2. *Q: Why do we still validate on the server (PHP) if JS already validates?*  
     A: Client JS improves UX, but attackers can disable JS or send direct HTTP requests, so server validation is mandatory.

---

## Practical 05: Native HTML5 Audio & Video (`exp-05`)
- **CO Mapped:** CO2 | **Owner:** Member 2 (Frontend) | **Commit:** `3b5a3fa` (`tag: exp-05`)
- **Aim:** Create an HTML5 document displaying native audio and video media guides.
- **Diff Summary (`git diff --stat exp-04 exp-05`):** `2 files changed, 35 insertions(+), 2 deletions(-)`

### Changed Project Code (`exp-04` → `exp-05`)
```diff
--- a/help.html
+++ b/help.html
+    <section class="section cards">
+      <article class="card">
+        <h2>Video Guide: Fixing Campus Wi-Fi</h2>
+        <video class="media-player" controls preload="metadata" poster="assets/video-poster.png">
+          <source src="assets/wifi-fix.mp4" type="video/mp4">
+          Your browser does not support HTML5 video. Follow the Wi-Fi checklist below.
+        </video>
+      </article>
+      <article class="card">
+        <h2>Audio Tip: Strong Password &amp; Portal Login</h2>
+        <audio class="media-player" controls preload="metadata">
+          <source src="assets/password-tip.wav" type="audio/wav">
+          <source src="assets/password-tip.mp3" type="audio/mpeg">
+        </audio>
+      </article>
+    </section>
```
- **How It Works:** `help.html` embeds `<video>` with `poster` and `controls`, plus `<audio>` offering multiple `<source>` codecs (`audio/wav` playable chime sample + `audio/mpeg` slot for recorded MP3) styled responsively via `.media-player { width: 100%; }`.
- **Problem Hit & Fix:** Browsers show an unplayable control if only a missing `.mp3` is referenced; generated a valid PCM `.wav` chime as primary `<source>` alongside `.mp3` so audio playback works out of the box.
- **Viva Q&A:**
  1. *Q: What is the purpose of multiple `<source>` elements inside `<audio>` or `<video>`?*  
     A: The browser picks the first media format/MIME type it supports.
  2. *Q: What does `preload="metadata"` do?*  
     A: Loads only duration/dimensions initially instead of downloading the full media file before the user clicks Play.

---

## Practical 06: Hand-Drawn HTML5 Canvas Chart (`exp-06`)
- **CO Mapped:** CO2 | **Owner:** Member 3 (Client JS) | **Commit:** `3a2be14` (`tag: exp-06`)
- **Aim:** Create an HTML5 page rendering a bar chart using the `<canvas>` 2D API.
- **Diff Summary (`git diff --stat exp-05 exp-06`):** `2 files changed, 94 insertions(+)` — created `js/chart.js`; added `<canvas id="statusChart">` to `index.html`.

### Changed Project Code (`exp-05` → `exp-06`)
```javascript
// js/chart.js: dynamic Canvas 2D bar chart with gridlines and theme awareness
function drawStatusChart(canvas, counts) {
  const ctx = canvas.getContext('2d');
  const isDark = document.body.classList.contains('dark');
  const entries = [
    { label: 'Open', value: Number(lastCounts.Open || 0), color: '#ef4444' },
    { label: 'In Progress', value: Number(lastCounts['In Progress'] || 0), color: '#f59e0b' },
    { label: 'Resolved', value: Number(lastCounts.Resolved || 0), color: '#10b981' },
  ];
  // Scale bar heights against maxVal, draw bars with fillRect() and labels with fillText()
}
window.addEventListener('resolveai:themechange', () => {
  const canvas = document.querySelector('#statusChart');
  if (canvas) drawStatusChart(canvas, lastCounts);
});
```
- **How It Works:** `js/chart.js` acquires the 2D drawing context (`getContext('2d')`), clears the bitmap, draws horizontal reference lines, scales bar heights proportionally to the highest count, and paints bars (`fillRect`) plus counts/labels (`fillText`). Switching light/dark mode triggers `resolveai:themechange` to repaint text colors cleanly.
- **Problem Hit & Fix:** Dark-mode toggles left dark axis text invisible on dark backgrounds; solved by dispatching a custom `resolveai:themechange` event in `validate.js` that triggers a canvas redraw.
- **Viva Q&A:**
  1. *Q: How does `<canvas>` differ from `<svg>`?*  
     A: `<canvas>` is pixel-based immediate-mode rendering (fast for dynamic frames/charts); `<svg>` is vector-based retained DOM nodes.
  2. *Q: Why call `ctx.clearRect()` before redrawing?*  
     A: Without clearing, new bars and labels paint directly on top of old pixels.

---

## Practical 07: Responsive Media Queries (`exp-07`)
- **CO Mapped:** CO2 | **Owner:** Member 2 (Frontend) | **Commit:** `c516e15` (`tag: exp-07`)
- **Aim:** Implement responsive web design using CSS3 `@media` queries for mobile viewports.
- **Diff Summary (`git diff --stat exp-06 exp-07`):** `1 file changed, 64 insertions(+), 1 deletion(-)` (`css/style.css`).

### Changed Project Code (`exp-06` → `exp-07`)
```css
/* css/style.css: responsive grid, scrollable table wrapper & mobile breakpoints */
.table-wrap { overflow-x: auto; }
.two-col { display: grid; grid-template-columns: 1.15fr 0.85fr; gap: 20px; }
canvas { max-width: 100%; height: auto; display: block; }

@media (max-width: 768px) {
  .two-col { grid-template-columns: 1fr; }
  .hero h1 { font-size: 1.55rem; }
}
@media (max-width: 600px) {
  nav { flex-direction: column; align-items: flex-start; }
  .nav-links { width: 100%; gap: 8px; }
}
```
- **How It Works:** On tablet/mobile widths (`<= 768px` and `<= 600px`), `.two-col` collapses from 2 columns to 1, `<nav>` stacks vertically, `.table-wrap` scrolls horizontally instead of breaking the page width, and `<canvas>` scales proportionally.
- **Problem Hit & Fix:** Wide tables overflowed `375px` mobile viewports; changing `.table-wrap { overflow: hidden; }` to `overflow-x: auto;` contained the scroll cleanly inside the card.
- **Viva Q&A:**
  1. *Q: Why is `<meta name="viewport" content="width=device-width, initial-scale=1.0">` required for `@media` queries?*  
     A: Without it, mobile browsers zoom out a desktop `980px` virtual viewport and mobile breakpoints never trigger.

---

## Practical 08: HTML5 Geolocation API (`exp-08`)
- **CO Mapped:** CO2 | **Owner:** Member 3 (Client JS) | **Commit:** `e0f26fd` (`tag: exp-08`)
- **Aim:** Build an optional campus location attachment feature using `navigator.geolocation`.
- **Diff Summary (`git diff --stat exp-07 exp-08`):** `2 files changed, 56 insertions(+), 3 deletions(-)` — created `js/app.js`; added location input + `#locateBtn` to `index.html`.

### Changed Project Code (`exp-07` → `exp-08`)
```javascript
// js/app.js: Geolocation API with permission-denied & timeout fallback
navigator.geolocation.getCurrentPosition(
  ({ coords }) => {
    input.value = `${coords.latitude.toFixed(5)}, ${coords.longitude.toFixed(5)}`;
    if (status) status.textContent = 'Location attached successfully.';
    btn.disabled = false;
  },
  (err) => {
    status.textContent = err.code === 1
      ? 'Location permission denied. You can still type your room (e.g. Lab 302).'
      : 'Unable to fetch location right now. Type your room manually.';
    btn.disabled = false;
  },
  { enableHighAccuracy: false, timeout: 8000, maximumAge: 60000 }
);
```
- **How It Works:** Clicking `#locateBtn` requests asynchronous coordinates from the browser. On approval, latitude/longitude (5 decimal places) populates `#locationInput`; on denial or timeout, the button re-enables and users can still enter a room number manually.
- **Problem Hit & Fix:** Setting `enableHighAccuracy: true` caused timeouts on desktop PCs without GPS; switching to `false` with an `8000ms` timeout uses fast Wi-Fi/IP positioning.
- **Viva Q&A:**
  1. *Q: Why does Geolocation fail on plain `http://192.168.x.x` but work on `http://localhost`?*  
     A: Browsers restrict Geolocation to secure contexts (`https://` or `localhost`).

---

## Practical 09: AJAX, JSON & XML Data Exchange (`exp-09`)
- **CO Mapped:** CO3 | **Owner:** Member 3 (Client JS) | **Commit:** `3e7eddc` (`tag: exp-09`)
- **Aim:** Implement AJAX live search and status filtering using `fetch()` and JSON, plus XML data representation.
- **Diff Summary (`git diff --stat exp-08 exp-09`):** `5 files changed, 271 insertions(+)` — created `data/tickets.json`, `data/sample_ticket.xml`, and `initTicketBoard()` in `js/app.js`.

### Changed Project Code (`exp-08` → `exp-09`)
```javascript
// js/app.js: Fetch API + debounced search + safe DOM rendering + Canvas sync
const res = await fetch(url, { headers: { Accept: 'application/json' } });
if (!res.ok) throw new Error(`HTTP ${res.status}`);
const payload = await res.json();
let tickets = Array.isArray(payload) ? payload : payload.tickets || [];
renderTicketRows(listEl, tickets, clickable);
if (canvas && window.ResolveChart) {
  window.ResolveChart.drawStatusChart(canvas, stats || computeStatusCounts(tickets));
}
```
- **How It Works:** Typing in `#ticketSearch` (debounced 200ms) or changing `#statusFilter` runs an asynchronous `fetch()` call to `data/tickets.json` (later switched seamlessly to `php/api_tickets.php` via `data-source`), updates `#ticketList` without reloading the page, and repaints the Canvas chart. `data/sample_ticket.xml` defines the companion XML ticket structure.
- **Problem Hit & Fix:** Opening `index.html` via `file://` blocks `fetch()` with CORS errors; serving via XAMPP (`http://localhost/ResolveAI/`) resolves it cleanly.
- **Viva Q&A:**
  1. *Q: How does AJAX improve UX over traditional form submission?*  
     A: Only small JSON payloads are exchanged asynchronously and specific DOM nodes update, avoiding full-page flashes.
  2. *Q: Compare JSON and XML.*  
     A: JSON is lightweight and maps natively to JS objects; XML is verbose, strict, and suited to formal document/audit interchange.

---

## Practical 10: PHP 8, Sessions, MySQL CRUD & XML Export (`exp-10`)
- **CO Mapped:** CO4, CO5 | **Owner:** Member 1 (Backend & DB) | **Commit:** `4d36e87` (`tag: exp-10`)
- **Aim:** Build five PHP programs demonstrating PDO MySQL connectivity, server-side validation, session tracking, full CRUD with reply threads, and XML export.
- **Diff Summary (`git diff --stat exp-09 exp-10`):** `15 files changed, 1063 insertions(+), 139 deletions(-)` — renamed `login.html`→`login.php` and `register.html`→`register.php`; created `resolveai.sql`, `php/db.php`, `php/csrf.php`, `logout.php`, `dashboard.php`, `ticket_view.php`, `php/api_tickets.php`, `php/export_xml.php`.

### Changed Project Code (`exp-09` → `exp-10`)
```php
// php/db.php (Program 1): PDO prepared-statement configuration
$pdo = new PDO($dsn, $dbUser, $dbPass, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
]);
```
```php
// login.php (Program 3): password_verify + session fixation protection
$stmt = $pdo->prepare('SELECT id, full_name, password_hash, role FROM users WHERE email = ?');
$stmt->execute([$emailValue]);
$user = $stmt->fetch();
if ($user && password_verify($password, (string) $user['password_hash'])) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['role'] = (string) $user['role'];
    header('Location: dashboard.php');
    exit;
}
```
```php
// ticket_view.php (Program 5): strict server-side ownership/role check + CSRF
if (!$isAdmin && (int) $ticket['user_id'] !== $userId) {
    http_response_code(403);
    exit('Access denied. You can only view your own tickets.');
}
```
- **How It Works:** `resolveai.sql` sets up 3 InnoDB tables (`users`, `tickets`, `ticket_replies`) with foreign keys. `register.php` hashes passwords with bcrypt and forces `role = 'user'`. `login.php`/`logout.php` manage `HttpOnly` sessions. `dashboard.php` handles ticket creation and wires `#ticketBoard` to `php/api_tickets.php`. `ticket_view.php` handles reply threads, admin-only status updates, authorized deletion, and `php/export_xml.php` (`DOMDocument` XML download).
- **Problem Hit & Fix:** Without `session_regenerate_id(true)`, a pre-login session ID persists after authentication; regenerating the ID on login prevents session fixation.
- **Viva Q&A:**
  1. *Q: How do PDO prepared statements stop SQL injection?*  
     A: SQL structure and parameter values are sent separately to MySQL (`EMULATE_PREPARES => false`), so user input is never parsed as SQL syntax.
  2. *Q: Why use `password_hash()` instead of `md5()` or `sha256()`?*  
     A: `password_hash()` uses bcrypt with an automatic random salt and configurable cost, resisting rainbow-table and brute-force attacks.

---

## Practical 11: Python Flask AI Microservice & Triage (`exp-11`)
- **CO Mapped:** CO6 | **Owner:** Member 4 (Flask AI & QA) | **Commit:** `bc0cf02` (`tag: exp-11`)
- **Aim:** Create two Flask applications (`hello.py` and `app.py`) providing AI Level-1 troubleshooting (`/chat`), auto-triage, and ticket analytics (`/stats`).
- **Diff Summary (`git diff --stat exp-10 exp-11`):** `8 files changed, 367 insertions(+), 1 deletion(-)` — created `flask_ai/hello.py`, `flask_ai/app.py`, `flask_ai/requirements.txt`, `php/ai_proxy.php`; updated `dashboard.php`, `js/app.js`, `css/style.css`, `about.html`.

### Changed Project Code (`exp-10` → `exp-11`)
```python
# flask_ai/app.py: /chat (DeepSeek API + keyword triage + offline fallback) and /stats
@app.post("/chat")
def chat():
    msg = str((request.get_json(silent=True) or {}).get("message", "")).strip()
    if not msg:
        return jsonify(error="Message is required"), 400
    category, priority = triage_issue(msg)
    source, reply = "fallback", FALLBACK_TIPS[category]
    if os.getenv("DEEPSEEK_API_KEY"):
        try:
            ai_text = call_deepseek(msg)  # POST https://api.deepseek.com/chat/completions (deepseek-chat)
            if ai_text:
                reply, source = ai_text, "deepseek"
        except Exception:
            source = "fallback"
    return jsonify(reply=reply, suggested_category=category, suggested_priority=priority, source=source)
```
- **How It Works:** Browser JS posts the user's issue to `php/ai_proxy.php`, which checks authentication and forwards the JSON payload via `cURL` to Flask `127.0.0.1:5000/chat`. Flask runs `triage_issue()`, calls DeepSeek's OpenAI-compatible API via `urllib.request` if `DEEPSEEK_API_KEY` is configured (or falls back deterministically), and returns troubleshooting steps + suggested Category & Priority. Clicking **Apply Suggestion to Ticket Form** pre-fills the ticket dropdowns while keeping user control.
- **Problem Hit & Fix:** Calling Flask (`:5000`) directly from browser JS (`:80`) causes CORS errors and would leak API credentials; routing through `php/ai_proxy.php` keeps everything same-origin and server-side.
- **Viva Q&A:**
  1. *Q: Explain the 3-tier request path for an AI query.*  
     A: Browser (`js/app.js`) → Apache/PHP (`php/ai_proxy.php`) → Python Flask (`flask_ai/app.py`) → DeepSeek API.

---

## Practical 12: Integration, Validation & Submission (`exp-12`)
- **CO Mapped:** CO1–CO6 | **Owner:** All Members | **Commit:** `6f45014` (`tag: exp-12`)
- **Aim:** Integrate all modules, validate HTML/CSS/PHP/JS/Python, configure `.gitignore` and environment templates, and rehearse end-to-end demo.
- **Diff Summary (`git diff --stat exp-11 exp-12`):** `4 files changed, 36 insertions(+), 1 deletion(-)` (plus `CODE_JOURNAL.md`) — added `.gitignore`, `README.md`, `flask_ai/.env.example`; set `data-remote="true"` on `index.html` `#statusChart`.
- **Checks Executed:**
  - `node --check` passed on `js/validate.js`, `js/chart.js`, `js/app.js`.
  - `php -l` passed with zero syntax errors across all 9 `.php` files.
  - `py -m py_compile` passed on `flask_ai/hello.py` and `flask_ai/app.py`.
- **Demo Flow Rehearsed:** Register → Dark Mode Cookie → Help Centre Video/Audio → Login → Ask AI & Apply Triage → Attach Geolocation → Submit Ticket → Live AJAX Search/Filter → Canvas Chart Redraw → Admin Reply & Status Update (`Resolved`) → Export XML → Delete Test Ticket.

---

## 2. Programming Assignments (Multi-Module Integration)

### Assignment 1: Dual-Validated Ticket Intake & User Onboarding Pipeline *(Modules 1 & 4)*
- **Files Involved:** `register.php`, `dashboard.php`, `js/validate.js`, `php/db.php`, `php/csrf.php`, `css/style.css`
- **Architecture:** Enforces identical validation rules across two layers:
  1. **Client Layer (`js/validate.js`):** Instant DOM error feedback on email regex, 10-digit phone, Roll/Emp ID format, strong password (`8+ chars`, letter + number), confirm match, and ticket description length (`>= 15 chars`).
  2. **Server Layer (`register.php`, `dashboard.php`):** Verifies CSRF token, re-validates every field in PHP (`filter_var`, `preg_match`, `mb_strlen`), checks duplicate email, hashes passwords with bcrypt, and inserts using PDO prepared statements.

### Assignment 2: Rich Internet Ticket Board & Data Exchange *(Modules 2, 3 & 4)*
- **Files Involved:** `dashboard.php`, `js/app.js`, `js/chart.js`, `php/api_tickets.php`, `php/export_xml.php`, `css/style.css`
- **Architecture:** Demonstrates modern RIA patterns without page reloads:
  - **AJAX + JSON:** `js/app.js` queries `php/api_tickets.php?q=...&status=...`, receives `{ tickets, stats }` JSON, builds DOM cards safely with `textContent`, and updates the HTML5 `<canvas>` chart dynamically.
  - **XML Export:** `php/export_xml.php` serializes any authorized ticket and its reply thread via `DOMDocument` into downloadable `<ticket>...</ticket>` XML.

---

## 3. Self-Learning Activity Logbook (NEP 2020 / NCrF — 8 Hours)

| Hours | Activity | Outcome |
| :---: | :--- | :--- |
| **2 hrs** | Studied REST vs AJAX/JSON, PDO prepared statements, and OWASP basics (XSS, CSRF, SQLi) | Hardened all ResolveAI forms, queries, and DOM updates |
| **2 hrs** | Built Python Flask microservice pattern and prompt design for Level-1 IT triage | Implemented `flask_ai/app.py` with keyword triage + offline fallback |
| **2 hrs** | Practiced Git branching, tagging (`exp-01`–`exp-12`), and incremental `git diff` journaling | Produced verifiable code-by-code progression across all 4 team members |
| **2 hrs** | Prepared group presentation slides & live 5-minute XAMPP + Flask demo script | Ready for CE 209 practical/oral evaluation |
