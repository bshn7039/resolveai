# ResolveAI — Practical-by-Practical Build Journal (Snapshot-Synced)

**Course:** CE 209 Web Programming (Semester IV · Second Year B.Tech Computer Engineering)  
**Project:** ResolveAI — AI-Powered Multi-Tenant Support Desk & Embeddable Widget  
**Stack:** HTML5, CSS3, ES6 JavaScript, Canvas 2D, Geolocation, AJAX/JSON, XML, PHP 8, MySQL, Python Flask, DeepSeek API  
**Snapshots Folder:** `d:\wpproject\ResolveAI_Snapshots\` (`exp-01` → `exp-12`, each ZIP extracts to a runnable `ResolveAI/` folder containing **full files**, not diffs)

> **How to use this journal:** Every practical below maps **1-to-1** to its corresponding ZIP archive in `ResolveAI_Snapshots/`. Each entry lists the exact archive name, file delta from the previous snapshot, verbatim code **from that snapshot**, how it works, how to run and screenshot it, and viva Q&A. Practicals **01–09** are static HTML/CSS/JS snapshots; **10–12** transition to PHP 8, MySQL, and Python Flask + DeepSeek AI.

---

## Snapshot Progression Overview

| Exp | Snapshot ZIP | Files | Size | Core Milestone |
| :---: | :--- | :---: | :---: | :--- |
| 01 | `exp-01-html5-structure.zip` | 8 | 69.2 KB | Semantic HTML5 pages (`index`, `about`, `login`, `register`, `portal`) + `assets/` |
| 02 | `exp-02-three-css-methods.zip` | 9 | 70.0 KB | External `css/style.css` (60 lines), internal `<style>`, and inline `style=""` |
| 03 | `exp-03-css3-signal-desk.zip` | 9 | 75.9 KB | Signal Desk CSS3 design system (`1,392` lines, no auth-UX JS CSS or `@media` yet) |
| 04 | `exp-04-js-validation-cookie-ux.zip` | 10 | 81.0 KB | `js/validate.js` (`361` lines) + cookie dark mode + auth UX CSS (`1,559` lines) |
| 05 | `exp-05-html5-audio-video.zip` | 11 | 82.1 KB | `media-guide.html` with native HTML5 `<video>` and `<audio>` players |
| 06 | `exp-06-html5-canvas-chart.zip` | 13 | 84.5 KB | `dashboard.html` + hand-drawn 4-status Canvas 2D chart (`js/chart.js`) |
| 07 | `exp-07-responsive-media-queries.zip` | 13 | 84.8 KB | Full responsive `css/style.css` (`1,656` lines, 4 `@media` blocks) |
| 08 | `exp-08-geolocation-api.zip` | 14 | 85.6 KB | Geolocation-only `js/app.js` (`40` lines) with Attach Location button |
| 09 | `exp-09-ajax-json-xml-widget.zip` | 17 | 93.6 KB | Full `js/app.js` (`345` lines), `widget.js`, `sample_tickets.json`, `sample_ticket.xml` |
| 10 | `exp-10-php-mysql-auth-crud.zip` | 30 | 128.1 KB | Transition to PHP 8 (`17` `.php` files) + MySQL (`7` tables), auth, CRUD, CSV/XML |
| 11 | `exp-11-flask-deepseek-ai-context.zip` | 36 | 137.2 KB | Flask (`hello.py`, `app.py`), DeepSeek AI, `php/ai_proxy.php`, `php/portal_chat.php` |
| 12 | `exp-12-final-resolveai.zip` | 37 | 153.2 KB | Complete final project + `README.md` + `CODE_JOURNAL.md` (safe `.env.example`, no secret) |

```text
Exp 01 ──► Pure HTML5 structure (5 pages + assets/)
Exp 02 ──► 3 ways of applying CSS (60-line external + internal <style> + inline style)
Exp 03 ──► Signal Desk CSS3 (1,392 lines: tokens, Syne/Figtree, Flex/Grid, keyframes)
Exp 04 ──► ES6 JS validation, password UX, live slug preview & cookie dark mode
Exp 05 ──► HTML5 native <video> & <audio> page (media-guide.html)
Exp 06 ──► Hand-drawn Canvas 2D bar chart (dashboard.html + js/chart.js)
Exp 07 ──► Responsive @media queries (920px, 600px, 520px, prefers-reduced-motion)
Exp 08 ──► HTML5 Geolocation API (js/app.js, 40 lines)
Exp 09 ──► AJAX/JSON queue, XML sample & Shadow-DOM widget.js (still static)
Exp 10 ──► PHP 8 + MySQL (7 tables), auth hardening, 3-role CRUD, CSV/XML exports
Exp 11 ──► Python Flask (hello.py + app.py) + DeepSeek 2-layer context & form auto-fill
Exp 12 ──► Final integrated build + docs (matches live ResolveAI/, minus .git & .env)
```

---

## Practical 01 — HTML5 Structure & Core Elements (`CO1`)
- **Syllabus Aim:** Write five HTML documents demonstrating links, images, tables, lists, and forms.
- **Snapshot:** `exp-01-html5-structure.zip` (`8` files, `69.2 KB`)
- **Files in Snapshot:** `index.html`, `about.html`, `login.html`, `register.html`, `portal.html`, `assets/logo.png`, `assets/video-poster.png`, `assets/password-tip.wav` (no CSS and no JS yet).

### Verbatim Code (`index.html` & `about.html` in `exp-01`)
```html
<!-- index.html -->
<header class="site-header">
  <nav aria-label="Main Navigation">
    <a href="index.html" class="brand brand-nav">
      <img src="assets/logo.png" alt="ResolveAI" width="28" height="28">
      <span>ResolveAI</span>
    </a>
    <div class="nav-links">
      <a href="about.html">About</a>
      <a href="portal.html">Help Page</a>
      <a href="login.html">Sign In</a>
      <a href="register.html" class="btn btn-primary btn-sm">Get Started</a>
    </div>
  </nav>
</header>

<section class="hero-simple" aria-label="ResolveAI">
  <p class="hero-brand">ResolveAI</p>
  <h1 class="hero-title">
    Customer support that <em class="accent-word">resolves itself.</em>
  </h1>
  <p class="hero-sub">
    Add a chat to your website. Customers get answers right away. Anything that still needs a person becomes a ticket your team can handle.
  </p>
  <div class="hero-actions">
    <a href="register.html" class="btn btn-primary">Create Workspace Free</a>
    <a href="portal.html" class="btn btn-outline">Try the Help Page</a>
  </div>
</section>
```
```html
<!-- about.html: semantic data table of support categories -->
<table>
  <thead>
    <tr>
      <th>Category</th>
      <th>Typical Question</th>
      <th>Response Target</th>
    </tr>
  </thead>
  <tbody>
    <tr><td>Billing</td><td>Invoices, refunds, duplicate charges</td><td>4 hours</td></tr>
    <tr><td>Account</td><td>Sign-in errors, password resets, access</td><td>4 hours</td></tr>
    <tr><td>Product</td><td>Bug reports, blank pages, feature questions</td><td>1 business day</td></tr>
    <tr><td>Other</td><td>General inquiries &amp; setup requests</td><td>2 business days</td></tr>
  </tbody>
</table>
```

- **How It Works:** Builds all five core pages using semantic HTML5 landmarks (`<header>`, `<nav>`, `<main>`, `<section>`, `<article>`, `<footer>`), links (`<a>`), image (`<img>`), structured `<table>` in `about.html`, and `<form>` inputs (`login.html`, `register.html`, `portal.html`) with explicit `<label for="...">` bindings. No `themeToggle` button or `.php` links exist yet.
- **Run & Screenshot:** Extract and open `index.html`, `about.html`, and `portal.html` directly in a browser (or run the W3C HTML Validator).
- **Viva Q&A:**
  1. *Q: Why keep all five pages as `.html` in Practical 01?*  
     A: HTML defines document structure independently of styling, client scripts, or server logic; PHP replaces only the dynamic pages in Practical 10.
  2. *Q: Why use `<thead/>`/`<tbody/>` and `<label for="...">`?*  
     A: They give browsers, screen readers, and validators explicit structural meaning and clickable form labels.

---

## Practical 02 — Three Ways of Applying CSS & Inheritance (`CO1`)
- **Syllabus Aim:** Create an HTML document and style it using three ways of applying CSS (external, internal, inline).
- **Snapshot:** `exp-02-three-css-methods.zip` (`9` files, `70.0 KB`)
- **Delta vs Exp 01:**
  - **Added:** `css/style.css` (`60` lines)
  - **Changed:** `index.html`, `about.html`, `login.html`, `portal.html`, `register.html` (linked `css/style.css`; `portal.html` also adds internal `<style>` and inline `style=""`).

### Verbatim Code (`css/style.css` & `portal.html` in `exp-02`)
```css
/* css/style.css — external stylesheet (base variables & inheritance) */
:root {
  --bg: #efece5;
  --surface: #faf9f6;
  --text: #0c0e12;
  --muted: #5a5f6b;
  --border: #d8d2c6;
  --primary: #c91845;
  --accent: #0f766e;
  --portal-accent: #c91845;
}

body {
  margin: 0;
  font-family: "Figtree", system-ui, -apple-system, "Segoe UI", sans-serif;
  line-height: 1.65;
  color: var(--text);
  background-color: var(--bg);
}

a {
  color: var(--accent);
  text-decoration: none;
}

.container {
  max-width: 1120px;
  margin: 0 auto;
  padding: 24px 20px;
}

table {
  width: 100%;
  border-collapse: collapse;
  background-color: var(--surface);
}

th, td {
  padding: 10px 14px;
  border: 1px solid var(--border);
  text-align: left;
}
```
```html
<!-- portal.html: all three CSS methods working together -->
<link rel="stylesheet" href="css/style.css">              <!-- 1. External -->
<style>
  :root { --portal-accent: #c91845; }                     <!-- 2. Internal -->
</style>
...
<section class="portal-banner" style="border-left: 4px solid var(--portal-accent);"> <!-- 3. Inline -->
...
<button type="submit" id="portalChatSend" class="btn btn-primary btn-sm" style="background-color: var(--portal-accent);">Send</button>
```

- **How It Works:** External `css/style.css` sets base colors, typography, `.container`, table borders, form input borders, and footer spacing (inherited down the DOM). `portal.html` layers an internal `<style>` rule for `--portal-accent` and inline `style="..."` rules for the left border and crimson buttons. Layout classes like `.site-header`, `.hero-simple`, `.cards`, and `.btn` remain intentionally unstyled until Exp 03 introduces the full CSS3 design system.
- **Run & Screenshot:** Open `portal.html` and inspect the `.portal-banner` and `Send` button in DevTools Styles panel to show external, internal, and inline rules side by side.
- **Viva Q&A:**
  1. *Q: Which CSS insertion method wins if all three target the same element with equal selectors?*  
     A: Inline `style` beats internal and external rules; between internal `<style>` and external `<link>`, whichever is declared later wins.
  2. *Q: Why define `--bg`, `--text`, and `--accent` in `:root`?*  
     A: CSS custom properties let every rule share one palette, so changing a single variable updates the whole page (used later for company branding and Dark Mode).

---

## Practical 03 — CSS3 Design System: Properties, Flexbox, Grid & Animations (`CO1, CO2`)
- **Syllabus Aim:** Apply CSS styles including color, background, border, margins, padding, text alignment, font, Flexbox, Grid, transitions, transforms, and animations.
- **Snapshot:** `exp-03-css3-signal-desk.zip` (`9` files, `75.9 KB`)
- **Delta vs Exp 02:**
  - **Changed:** `css/style.css` (`60` → `1,392` lines, `0` `@media` blocks), `index.html` (adds `class="page-home"` on `<body>`), `login.html` & `register.html` (adds `class="page-auth"` on `<body>`).

### Verbatim Code (`css/style.css` in `exp-03`)
```css
@import url("https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&family=Syne:wght@600;700;800&display=swap");

:root {
  --bg: #efece5;
  --bg-deep: #e4e0d6;
  --surface: #faf9f6;
  --surface-alt: #f2efe8;
  --text: #0c0e12;
  --muted: #5a5f6b;
  --border: #d8d2c6;
  --primary: #c91845;
  --primary-hover: #a31238;
  --primary-soft: rgba(201, 24, 69, 0.12);
  --accent: #0f766e;
  --accent-soft: rgba(15, 118, 110, 0.12);
  --font-display: "Syne", "Avenir Next", "Segoe UI", sans-serif;
  --font-body: "Figtree", "Avenir Next", "Segoe UI", sans-serif;
  --font-mono: "IBM Plex Mono", ui-monospace, "Cascadia Code", Consolas, monospace;
  --ease-out: cubic-bezier(0.22, 1, 0.36, 1);
}

body.dark {
  --bg: #08090c;
  --surface: #12141a;
  --text: #f2f0ea;
  --border: #2a2f3c;
  --primary: #f4728a;
  --accent: #2dd4bf;
  --warning: #fbbf24;
  --success: #34d399;
  --danger: #f87171;
}

/* Flexbox header navigation */
nav {
  max-width: 1200px;
  margin: 0 auto;
  padding: 14px 28px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
}

/* Grid steps strip */
.steps-row {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 40px;
  max-width: 1040px;
  margin: 72px auto 80px;
  padding-top: 40px;
  border-top: 1px solid var(--border);
}

.auth-card::before {
  content: "";
  position: absolute;
  inset: 0 0 auto 0;
  height: 3px;
  background: linear-gradient(90deg, var(--primary), var(--accent));
}

@keyframes pulseDot {
  0%, 100% { transform: scale(1); opacity: 1; box-shadow: 0 0 0 0 rgba(5, 150, 105, 0.45); }
  50% { transform: scale(1.2); opacity: 0.75; box-shadow: 0 0 0 6px rgba(5, 150, 105, 0); }
}

@keyframes aiFillPulse {
  0%   { border-color: var(--accent); box-shadow: 0 0 0 4px var(--accent-soft); }
  100% { border-color: var(--border); box-shadow: none; }
}
```

- **How It Works:** Activates the full **Signal Desk** design system: warm chalk `#efece5` paper surfaces, `Syne` display headings, `Figtree` body text, `IBM Plex Mono` code blocks, Flexbox navbar, CSS Grid `.steps-row` / `.two-col` / `.cards`, card shadows, status badges, `.auth-card::before` gradient hairline, and `@keyframes` animations (`pulseDot`, `aiFillPulse`). Responsive `@media` rules arrive in Exp 07, and interactive dark-mode cookie toggling + auth UX CSS (`.pw-toggle`, `.strength-meter`, `.slug-preview`) arrive in Exp 04.
- **Run & Screenshot:** Open `index.html`, `login.html`, and `portal.html` to show the jump from minimal Exp 02 to full Signal Desk styling.
- **Viva Q&A:**
  1. *Q: Flexbox vs CSS Grid?*  
     A: Flexbox is 1-dimensional (aligning items along one axis like `<nav>`); Grid is 2-dimensional (rows and columns like `.steps-row`, `.cards`, and `.two-col`).
  2. *Q: Why redefine `--warning`, `--success`, and `--danger` inside `body.dark`?*  
     A: Dark cards (`#12141a`) need brighter hues (`#fbbf24`, `#34d399`, `#f87171`) to maintain readable contrast.

---

## Practical 04 — JavaScript Validation, DOM UX & Theme Cookie (`CO1`)
- **Syllabus Aim:** Write a JavaScript program for form validation, DOM/event handling, and cookie persistence.
- **Snapshot:** `exp-04-js-validation-cookie-ux.zip` (`10` files, `81.0 KB`)
- **Delta vs Exp 03:**
  - **Added:** `js/validate.js` (`361` lines)
  - **Changed:** `css/style.css` (`1,392` → `1,559` lines: adds `.pw-wrap`, `.pw-toggle`, `.caps-hint`, `.field-error`, `input.is-invalid`, `.slug-preview`, `.strength-meter`, `.match-hint`, `.recovery-box`) + all 5 HTML pages (`index.html`, `about.html`, `login.html`, `register.html`, `portal.html` add `js/validate.js` and `#themeToggle`; `login.html`/`register.html`/`portal.html` add error boxes, SVG eye toggles, Caps Lock hints, strength meter, and slug preview).

### Verbatim Code (`js/validate.js` in `exp-04`)
```javascript
const THEME_COOKIE = 'resolveai_theme';

function getCookie(name) {
  const match = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
  return match ? decodeURIComponent(match[1]) : null;
}

function setThemeCookie(mode) {
  document.cookie = `${THEME_COOKIE}=${encodeURIComponent(mode)}; max-age=2592000; path=/; SameSite=Lax`;
}

function applyTheme(mode) {
  const isDark = mode === 'dark';
  document.body.classList.toggle('dark', isDark);
  const btn = document.querySelector('#themeToggle');
  if (btn) {
    btn.textContent = isDark ? 'Light' : 'Dark';
    btn.setAttribute('aria-pressed', String(isDark));
  }
  window.dispatchEvent(new CustomEvent('resolveai:themechange', { detail: { mode } }));
}

function initPasswordToggles() {
  document.querySelectorAll('[data-toggle-pw]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const input = document.getElementById(btn.dataset.togglePw);
      if (!input) return;
      const willShow = input.type === 'password';
      input.type = willShow ? 'text' : 'password';
      btn.classList.toggle('is-showing', willShow);
      btn.setAttribute('aria-pressed', String(willShow));
      btn.setAttribute('aria-label', willShow ? 'Hide password' : 'Show password');
      const showIcon = btn.querySelector('.icon-eye');
      const hideIcon = btn.querySelector('.icon-eye-off');
      if (showIcon && hideIcon) {
        showIcon.toggleAttribute('hidden', willShow);
        hideIcon.toggleAttribute('hidden', !willShow);
      }
      input.focus();
    });
  });
}
```
Full initializers inside `js/validate.js`:
- `initThemeToggle()` — reads/writes `resolveai_theme` cookie (`max-age=2592000; SameSite=Lax`) and emits `resolveai:themechange`.
- `initPasswordToggles()`, `initCapsLockHints()`, `initStrengthMeters()`, `initPasswordMatchHints()`, `initSlugPreview()`.
- `initRegisterValidation()`, `initLoginValidation()`, `initForgotValidation()`, `initResetValidation()`, `initTicketValidation()` — blocks invalid submit via `e.preventDefault()`, highlights invalid inputs, renders errors via `textContent` (XSS-safe).
- `initScrollReveals()` — reveals `[data-reveal]` blocks with `IntersectionObserver`.

- **Real Bug Fixed (Great Viva Point):** Setting `svgEl.hidden = true` does not reliably toggle the `hidden` attribute on `SVGElement`; switching to `toggleAttribute('hidden', ...)` plus `.pw-toggle.is-showing` CSS fixed the open/slashed eye swap.
- **Run & Screenshot:** Open `register.html`, type a company name (watch `#slugPreview`), toggle password visibility, test weak vs strong passwords + mismatch, and toggle Dark mode (refresh to verify cookie persistence).
- **Viva Q&A:**
  1. *Q: Why use `textContent` instead of `innerHTML` for validation error messages?*  
     A: `textContent` inserts plain text without parsing HTML, preventing Cross-Site Scripting (XSS).
  2. *Q: Why is client-side validation not enough on its own?*  
     A: Users can disable JS or send requests directly with `curl`, so server-side validation is mandatory (added in Practical 10).

---

## Practical 05 — Native HTML5 Audio & Video (`CO2`)
- **Syllabus Aim:** Create an HTML document to display native audio and video files.
- **Snapshot:** `exp-05-html5-audio-video.zip` (`11` files, `82.1 KB`)
- **Delta vs Exp 04:**
  - **Added:** `media-guide.html`
  - **Changed:** `index.html`, `about.html`, `login.html`, `register.html`, `portal.html` (adds **Media** nav link pointing to `media-guide.html`).

### Verbatim Code (`media-guide.html` in `exp-05`)
```html
<section class="section cards">
  <article class="card">
    <h2>Video Guide</h2>
    <video class="media-player" controls preload="metadata" poster="assets/video-poster.png">
      <source src="assets/guide.mp4" type="video/mp4">
      Your browser does not support HTML5 video.
    </video>
    <p class="muted-text">Drop any screen recording at <code>assets/guide.mp4</code>.</p>
  </article>

  <article class="card">
    <h2>Audio Quick Tip</h2>
    <audio class="media-player" controls preload="metadata">
      <source src="assets/password-tip.wav" type="audio/wav">
      <source src="assets/password-tip.mp3" type="audio/mpeg">
      Your browser does not support HTML5 audio.
    </audio>
    <p class="muted-text">Includes playable chime sample at <code>assets/password-tip.wav</code>.</p>
  </article>
</section>
```

- **How It Works:** Reuses Signal Desk `.card` and `.media-player` CSS rules to render native `<video>` (with `poster="assets/video-poster.png"`) and `<audio>` (with playable `assets/password-tip.wav` and optional `.mp3` fallback) without third-party plugins. Note: `media-guide.html` is kept for Exp 05–09 and retired in Exp 10 when the site simplifies to the production PHP pages.
- **Run & Screenshot:** Open `media-guide.html` and click Play on the audio player (and optionally place a screen recording at `assets/guide.mp4`).
- **Viva Q&A:**
  1. *Q: Why place multiple `<source>` tags inside `<audio>`?*  
     A: The browser plays the first format/codec it supports and falls back cleanly if a codec isn't available.
  2. *Q: What does `preload="metadata"` do?*  
     A: Downloads only duration/dimensions upfront rather than buffering the entire media file before the user hits Play.

---

## Practical 06 — Hand-Drawn HTML5 Canvas Bar Chart (`CO2`)
- **Syllabus Aim:** Create an HTML page showing the use of `<canvas>`.
- **Snapshot:** `exp-06-html5-canvas-chart.zip` (`13` files, `84.5 KB`)
- **Delta vs Exp 05:**
  - **Added:** `dashboard.html`, `js/chart.js` (`82` lines)
  - **Changed:** `index.html`, `about.html`, `login.html`, `register.html`, `portal.html`, `media-guide.html` (adds **Dashboard** nav link pointing to `dashboard.html`).

### Verbatim Code (`js/chart.js` in `exp-06`)
```javascript
const entries = [
  { label: 'Open', value: Number(lastCounts.Open || 0), color: '#ef4444' },
  { label: 'In Progress', value: Number(lastCounts['In Progress'] || 0), color: '#f59e0b' },
  { label: 'Waiting', value: Number(lastCounts['Waiting on Customer'] || 0), color: '#8b5cf6' },
  { label: 'Resolved', value: Number(lastCounts.Resolved || 0), color: '#10b981' },
];

const maxVal = Math.max(4, ...entries.map((e) => e.value));

for (let step = 0; step <= 4; step++) {
  const y = padTop + (plotH * step) / 4;
  const tickVal = Math.round(maxVal * (1 - step / 4));
  ctx.beginPath();
  ctx.moveTo(padLeft, y);
  ctx.lineTo(w - padRight, y);
  ctx.stroke();
  ctx.fillText(String(tickVal), padLeft - 8, y + 4);
}

entries.forEach((item, i) => {
  const barH = (item.value / maxVal) * plotH;
  const x = padLeft + i * slotW + (slotW - barW) / 2;
  const y = padTop + plotH - barH;
  ctx.fillStyle = item.color;
  ctx.fillRect(x, y, barW, barH);
});
```

- **How It Works:** `dashboard.html` passes static preview counts (`{ Open: 2, 'In Progress': 1, 'Waiting on Customer': 1, Resolved: 3 }`) to `window.ResolveChart.drawStatusChart(...)`. Using Canvas 2D primitives (`clearRect`, `moveTo`/`lineTo`, `fillRect`, `fillText`), it draws 4 guide lines and 4 colored bars, and listens to `resolveai:themechange` to redraw colors automatically in Dark Mode. Zero chart libraries used.
- **Run & Screenshot:** Open `dashboard.html` in both Light and Dark modes to show the Canvas chart re-rendering cleanly.
- **Viva Q&A:**
  1. *Q: How does `<canvas>` differ from `<svg>`?*  
     A: `<canvas>` is a raster bitmap drawn imperatively via JS (`2d` context); `<svg>` is vector DOM nodes scalable without pixelation.
  2. *Q: Why call `ctx.clearRect(0, 0, w, h)` before drawing?*  
     A: Otherwise old bars and text stay painted underneath new frames when data or theme updates.

---

## Practical 07 — Responsive Media Queries (`CO2`)
- **Syllabus Aim:** Create an HTML document showing the use of CSS `@media` queries.
- **Snapshot:** `exp-07-responsive-media-queries.zip` (`13` files, `84.8 KB`)
- **Delta vs Exp 06:**
  - **Changed:** `css/style.css` (`1,559` → `1,656` lines: adds all **4** `@media` blocks — previously `0`!).

### Verbatim Code (`css/style.css` in `exp-07`)
```css
@media (max-width: 920px) {
  .hero-stage,
  .view-panel.is-active,
  .steps-row,
  .two-col {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 600px) {
  nav { flex-direction: column; align-items: flex-start; padding: 12px 20px; }
  .nav-links { width: 100%; gap: 4px; }
  .container { padding: 24px 18px; }
  .auth-card { padding: 24px 18px; margin: 20px auto; }
  .filter-bar select { flex: 1 1 100%; }
}

@media (max-width: 520px) {
  .page-auth .auth-card .cards { grid-template-columns: 1fr; }
}

@media (prefers-reduced-motion: reduce) {
  .iso-cube, .marquee-track, .live-dot, .floating-cube-bg, .hero-copy { animation: none; }
  [data-reveal] { opacity: 1; transform: none; transition: none; }
}
```

- **How It Works:** Stacks multi-column grids to `1fr` on tablet/phone screens, switches `<nav>` to a vertical column at `≤ 600px`, makes register name/company inputs single-column at `≤ 520px`, and disables animations for users with OS `prefers-reduced-motion: reduce`. Also includes `.form-group label.check-row` specificity alignment and unbroken `.slug-preview code` pills on narrow screens.
- **Run & Screenshot:** Open `index.html`, `register.html`, `portal.html`, and `dashboard.html` in Chrome DevTools responsive view (`375px` and `768px` widths).
- **Viva Q&A:**
  1. *Q: Why is `<meta name="viewport" content="width=device-width, initial-scale=1.0">` required for media queries?*  
     A: Without it, mobile browsers zoom out to a virtual ~980px desktop viewport, so `max-width: 600px` rules never trigger.
  2. *Q: What is the purpose of `prefers-reduced-motion`?*  
     A: Respects accessibility preferences for users sensitive to motion by disabling non-essential CSS animations.

---

## Practical 08 — HTML5 Geolocation API (`CO2`)
- **Syllabus Aim:** Write a program using the browser Geolocation API.
- **Snapshot:** `exp-08-geolocation-api.zip` (`14` files, `85.6 KB`)
- **Delta vs Exp 07:**
  - **Added:** `js/app.js` (`40` lines — Geolocation module only)
  - **Changed:** `dashboard.html`, `portal.html` (adds `#locateBtn`, `#locationInput`, `#geoStatus` and loads `js/app.js`).

### Verbatim Code (`js/app.js` in `exp-08`)
```javascript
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
```

- **How It Works:** Clicking **Attach Location** disables the button to prevent double clicks, requests browser coordinates via `navigator.geolocation.getCurrentPosition`, fills `#locationInput` to 5 decimal places on approval, or reports a clear fallback message if denied (`err.code === 1`) or unavailable.
- **Run & Screenshot:** Serve via `http://localhost/...` (Geolocation requires `localhost` or `https://`), open `portal.html` or `dashboard.html`, and click **Attach Location**.
- **Viva Q&A:**
  1. *Q: Why might Geolocation fail on `file://` or plain `http://`?*  
     A: Browsers restrict Geolocation to secure contexts (`https://` or `http://localhost`).
  2. *Q: What does `maximumAge: 60000` do?*  
     A: Lets the browser reuse a cached position up to 60 seconds old for faster response and lower battery usage.

---

## Practical 09 — AJAX, JSON, XML & Embeddable Shadow-DOM Widget (`CO3`)
- **Syllabus Aim:** Demonstrate Rich Internet Application features using AJAX, JSON, and XML.
- **Snapshot:** `exp-09-ajax-json-xml-widget.zip` (`17` files, `93.6 KB`)
- **Delta vs Exp 08:**
  - **Added:** `sample_tickets.json` (`7` items), `sample_ticket.xml`, `widget.js` (`297` lines)
  - **Changed:** `js/app.js` (`40` → `345` lines: adds `initTicketBoard`, `initAiAssistant`, `initAiReplyDraft`), `dashboard.html` (adds `#ticketBoard` with `data-source="sample_tickets.json"` + live search/status/priority/category filters), `index.html` (embeds `<script src="widget.js"></script>`).

### Verbatim Code (`js/app.js`, `sample_tickets.json`, `sample_ticket.xml`, `widget.js` in `exp-09`)
```javascript
// js/app.js: dual-mode AJAX loader (JSON file in Exp 09, PHP API in Exp 10+)
const source = board.dataset.source || 'data/tickets.json';
const isApi = source.endsWith('.php');
...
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
```
```json
// sample_tickets.json (excerpt — 7 valid items total)
[
  {"id": 1, "ticket_code": "INC-1001", "product_area": "Core App", "title": "Cannot sign in after password reset", "category": "Account", "priority": "High", "status": "Open", "location": "Remote"},
  {"id": 2, "ticket_code": "INC-1002", "product_area": "Reports", "title": "Monthly export page stays blank", "category": "Product", "priority": "Medium", "status": "In Progress", "location": "Main Office"}
]
```
```xml
<!-- sample_ticket.xml -->
<?xml version="1.0" encoding="UTF-8"?>
<ticket>
  <ticket_code>INC-1001</ticket_code>
  <product_area>Core App</product_area>
  <title>Cannot sign in after password reset</title>
  <category>Account</category>
  <priority>High</priority>
  <status>Open</status>
  <location>Remote</location>
  <replies>
    <reply visibility="public">
      <sender_name>Support Team</sender_name>
      <sender_role>business_manager</sender_role>
      <message>We sent a fresh sign-in link. Please test in a private window.</message>
    </reply>
  </replies>
</ticket>
```
```javascript
// widget.js: style-isolated Shadow DOM floating launcher
const host = document.createElement('div');
host.id = 'resolveai-widget-host';
document.body.appendChild(host);
const shadow = host.attachShadow({ mode: 'open' });
```

- **How It Works:** `dashboard.html` fetches `sample_tickets.json` asynchronously via `fetch()`, filters rows live with debounced search/dropdowns without page reloads, rebuilds DOM safely via `createElement` + `textContent`, and updates KPI cards and the Canvas chart. `index.html` mounts the Shadow-DOM floating chat widget (`widget.js`), ready to talk to the PHP/CORS APIs added in Exp 10–11.
- **Run & Screenshot:** Serve via XAMPP (`http://localhost/...` so `fetch()` works — not `file://`), open `dashboard.html`, type in the search box, and capture the DevTools Network tab showing `sample_tickets.json`.
- **Viva Q&A:**
  1. *Q: Why does `fetch('sample_tickets.json')` fail if opened as `file://`?*  
     A: Browsers block `fetch()` across `file://` origins for security; running over `http://localhost` (XAMPP) resolves it.
  2. *Q: Why does `widget.js` use Shadow DOM?*  
     A: Shadow DOM isolates widget styles from the host website's CSS (and vice versa) so pasting it on any website won't break layouts.

---

## Practical 10 — PHP 8, MySQL (7 Tables), Auth Hardening & Multi-Tenant CRUD (`CO4, CO5`)
- **Syllabus Aim:** Write five+ PHP programs demonstrating server-side validation, session tracking, and MySQL connectivity.
- **Snapshot:** `exp-10-php-mysql-auth-crud.zip` (`30` files, `128.1 KB`, **`17` `.php` files**)
- **Delta vs Exp 09:**
  - **Added:** `.gitignore`, `README.txt`, `resolveai.sql` (`7` tables), `admin.php`, `dashboard.php`, `forgot_password.php`, `login.php`, `logout.php`, `portal.php`, `register.php`, `reset_password.php`, `ticket_view.php`, `php/ai_context.php`, `php/api_tickets.php`, `php/auth_helpers.php`, `php/csrf.php`, `php/db.php`, `php/export_csv.php`, `php/export_xml.php`, `php/widget_ticket.php`
  - **Removed:** static `login.html`, `register.html`, `portal.html`, `dashboard.html`, `media-guide.html`, `sample_tickets.json`, `sample_ticket.xml`
  - **Changed:** `index.html`, `about.html` (links updated to `portal.php`, `login.php`, `register.php`).

- **Database Tables (`resolveai.sql` — zero fake demo companies/tickets):**
  1. `workspaces` (`ai_context`, `deflections_count`, `is_active`)
  2. `users` (`platform_admin`, `business_manager`, `customer`)
  3. `tickets` (`Billing`, `Account`, `Product`, `Other`; `Low`/`Medium`/`High`/`Critical`; `sla_due_at`, `resolved_at`)
  4. `ticket_replies` (`is_internal` hidden from customers & customer XML exports)
  5. `platform_settings` (`global_ai_context`)
  6. `password_resets` (SHA-256 single-use expiring tokens)
  7. `login_attempts` (5 failed attempts / 15 min per email or IP)

### Verbatim Code (`php/db.php`, `php/auth_helpers.php`, `php/export_xml.php` in `exp-10`)
```php
// php/db.php: Hardened PDO connection
$dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];
$pdo = new PDO($dsn, $dbUser, $dbPass, $options);
```
```php
// php/auth_helpers.php: Single-use SHA-256 reset token (30-min expiry)
$rawToken = bin2hex(random_bytes(32));
$tokenHash = hash('sha256', $rawToken);
$expiresAt = (new DateTimeImmutable())->modify('+30 minutes')->format('Y-m-d H:i:s');
$ins = $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)');
$ins->execute([$userId, $tokenHash, $expiresAt]);
```
```php
// php/export_xml.php: Live MySQL DOMDocument export
$dom = new DOMDocument('1.0', 'UTF-8');
$dom->formatOutput = true;
$root = $dom->createElement('ticket');
$dom->appendChild($root);
...
$replyEl = $dom->createElement('reply');
$replyEl->setAttribute('visibility', ((int) $reply['is_internal'] === 1) ? 'internal' : 'public');
```

- **How It Works:** Replaces static mock data with full server-side MySQL persistence, prepared statements, CSRF tokens, bcrypt hashing, brute-force rate limiting, password recovery (`forgot_password.php` → `reset_password.php` with localhost preview link when no SMTP is configured), atomic workspace + manager onboarding (`register.php` → `dashboard.php?welcome=1`), passwordless customer Help Page (`portal.php`), role-scoped `admin.php` / `dashboard.php`, ticket routing/internal notes (`ticket_view.php`), CSV/XML exports, and `php/ai_context.php` (so `admin.php`/`dashboard.php` AI Context editors run cleanly right away). *Note:* `portal.php` calls `php/portal_chat.php`, which is intentionally added alongside Flask in **Exp 11**.
- **Run & Screenshot:** Import `resolveai.sql` into phpMyAdmin (`resolveai` DB), copy into `C:\xampp\htdocs\ResolveAI\`, and screenshot phpMyAdmin (7 tables), `login.php`, `register.php`, `admin.php`, `dashboard.php`, and `ticket_view.php`.
- **Viva Q&A:**
  1. *Q: Why store `hash('sha256', $rawToken)` in `password_resets` instead of the raw token?*  
     A: If the database is leaked, attackers cannot turn stored hashes into usable password-reset links.
  2. *Q: Why set `PDO::ATTR_EMULATE_PREPARES => false`?*  
     A: Forces real database-side prepared statements, keeping SQL structure strictly separate from user input to block SQL injection.

---

## Practical 11 — Python Flask Microservice, DeepSeek AI & 2-Layer Context (`CO6`)
- **Syllabus Aim:** Create two basic Flask web applications (`hello.py` and `app.py`).
- **Snapshot:** `exp-11-flask-deepseek-ai-context.zip` (`36` files, `137.2 KB`, **`19` `.php` files**)
- **Delta vs Exp 10:**
  - **Added:** `flask_ai/hello.py` (`19` lines), `flask_ai/app.py` (`297` lines), `flask_ai/requirements.txt`, `flask_ai/.env.example` (safe placeholder — **no real key**), `php/ai_proxy.php`, `php/portal_chat.php`
  - **Changed:** `README.txt` (updated for Exp 11).

### Verbatim Code (`flask_ai/hello.py` & `flask_ai/app.py` in `exp-11`)
```python
# flask_ai/hello.py — Program 1: Basic Flask Hello World
from flask import Flask, jsonify

app = Flask(__name__)

@app.get("/")
def hello_world():
    return "Hello World from ResolveAI Flask Microservice!"

@app.get("/health")
def health():
    return jsonify(service="ResolveAI Hello", status="ok")
```
```python
# flask_ai/app.py — Program 2: Layered system prompt + DeepSeek urllib call
load_dotenv(Path(__file__).resolve().parent / ".env", override=True)

def build_system_prompt(base_role: str, global_context: str = "", company_context: str = "") -> str:
    parts = [base_role.strip()]
    if global_context.strip():
        parts.append(f"GLOBAL PLATFORM GUIDELINES (apply everywhere):\n{global_context.strip()}")
    if company_context.strip():
        parts.append(f"COMPANY-SPECIFIC CONTEXT & COMMON ISSUES:\n{company_context.strip()}")
    return "\n\n".join(parts)

payload = {"model": model_name, "messages": messages, "stream": False}
if json_mode:
    payload["response_format"] = {"type": "json_object"}
req = urllib.request.Request(
    DEEPSEEK_API_URL,
    data=json.dumps(payload).encode("utf-8"),
    headers={
        "Content-Type": "application/json",
        "Authorization": f"Bearer {api_key}",
        "User-Agent": "ResolveAI/1.0",
    },
    method="POST",
)
```

- **How It Works:** `php/ai_proxy.php` (for signed-in managers/admins) and `php/portal_chat.php` (CORS-enabled for `portal.php` and `widget.js`) load **Layer 1** (`platform_settings.global_ai_context`) and **Layer 2** (`workspaces.ai_context`) from MySQL and forward them to Flask (`http://127.0.0.1:5000`). The browser never sees `DEEPSEEK_API_KEY`. On `/portal-chat`, DeepSeek returns structured JSON (`reply`, `fill_form`, `ticket_draft`) to auto-fill the customer ticket form with `.ai-autofilled` glow (plus a regex fallback if offline).
- **Run & Screenshot:** Copy `flask_ai/.env.example` → `flask_ai/.env`, set your real `DEEPSEEK_API_KEY`, run `py flask_ai/app.py`, and screenshot `http://127.0.0.1:5000/health`, `admin.php` Global AI Context, `dashboard.php` Company AI Context, and `portal.php` AI form auto-fill.
- **Viva Q&A:**
  1. *Q: Why route browser AI requests through PHP → Flask instead of calling DeepSeek directly from JavaScript?*  
     A: Calling DeepSeek from JS would expose the secret API key to every visitor and trigger CORS issues.
  2. *Q: Why pass `override=True` to `load_dotenv(...)`?*  
     A: Ensures the local `flask_ai/.env` file takes precedence over any older `DEEPSEEK_API_KEY` environment variable cached in Windows.

---

## Practical 12 — Final Integrated Build, Documentation & Verification (`CO1–CO6`)
- **Snapshot:** `exp-12-final-resolveai.zip` (`37` files, `153.2 KB`, **`19` `.php` files**)
- **Delta vs Exp 11:**
  - **Added:** `README.md`, `CODE_JOURNAL.md`
  - **Removed:** `README.txt`
  - **Note:** Exact byte-for-byte mirror of live `d:\wpproject\ResolveAI\` excluding `.git/` and secret `flask_ai/.env`, adding only safe `flask_ai/.env.example`.

### Verification Checklist (Passed Across All 12 Snapshots)
- Zero `.git/`, zero `flask_ai/.env`, and zero `sk-...` API keys in any ZIP.
- Zero PHP tags inside `.html` files (`exp-01`–`exp-09`) and zero broken local `<link>`/`<script>`/`<img>`/`<a>` references.
- Balanced CSS braces/comments (`exp-02`: `60` lines → `exp-03`: `1,392` lines → `exp-04`: `1,559` lines → `exp-07`–`exp-12`: `1,656` lines with `4` `@media` blocks).
- Valid `sample_tickets.json` (`7` items) and `sample_ticket.xml` in `exp-09`.
- `node --check` passed on all `.js` files; `php -l` and `require`/`include` checks passed on all `.php` files; `py -m py_compile` passed on `flask_ai/hello.py` and `flask_ai/app.py`.
- Zero fake/demo companies or tickets in `resolveai.sql` (only `admin@resolveai.io` + default `global_ai_context`).

### 5-Minute Final Demo Flow
1. **`index.html`** — Signal Desk landing page, Dark/Light cookie toggle, and floating Shadow-DOM `widget.js`.
2. **`register.php`** — live Help Page URL slug preview, eye-off toggle, strength meter, match hint, atomic workspace onboarding → `dashboard.php?welcome=1`.
3. **`dashboard.php`** — **Company AI Context**, full absolute embed snippet (`<script src="http://localhost/ResolveAI/widget.js" data-workspace="..."></script>`), Canvas chart, live AJAX filters.
4. **`portal.php`** — passwordless AI chat using that company's context, auto-fill the ticket form, submit, and track by **Ticket Code + Email**.
5. **`login.php` → `admin.php`** — show `Forgot password?` → `reset_password.php`, sign in as `admin@resolveai.io`, inspect real `Active Businesses` count, **Global AI Context**, cross-tenant queue, and CSV/XML export.

---

## Programming Assignments & Self-Learning Log

### Assignment 1 — Secure Auth, Recovery & Onboarding *(Modules 1 & 4)*
Combines ES6 UX (`js/validate.js`: cookie theme, SVG eye toggle, Caps Lock, strength meter, match hint, live slug preview) with PHP/MySQL security (`register.php`, `login.php`, `forgot_password.php`, `reset_password.php`, `php/auth_helpers.php`, `php/csrf.php`: CSRF, bcrypt, brute-force lockout, SHA-256 single-use expiring tokens, atomic workspace creation).

### Assignment 2 — Cross-Origin AI Widget, AJAX Queue & Audit Exports *(Modules 2, 3, 4 & 5)*
Combines Shadow-DOM `widget.js`, CORS-enabled JSON endpoints (`php/widget_ticket.php`, `php/portal_chat.php`), AJAX + Canvas analytics (`js/app.js`, `js/chart.js`, `php/api_tickets.php`), CSV/XML exports (`php/export_csv.php`, `php/export_xml.php`), and the 2-layer Flask + DeepSeek AI service (`flask_ai/app.py`).

### Self-Learning Activity Logbook (NEP 2020 / NCrF — 8 Hours)
| Hours | Activity | Outcome |
| :---: | :--- | :--- |
| **2 hrs** | Hardened multi-tenant auth (rate limiting, SHA-256 reset tokens, CSRF, `HttpOnly` cookies) | `php/auth_helpers.php`, `forgot_password.php`, `reset_password.php` |
| **2 hrs** | Built Shadow-DOM third-party widget & CORS JSON APIs | `widget.js`, `php/widget_ticket.php`, `php/portal_chat.php` |
| **2 hrs** | Designed 2-layer LLM prompt system & structured JSON form auto-fill | `php/ai_context.php`, `flask_ai/app.py`, `portal.php` auto-fill |
| **2 hrs** | Packaged 12 standalone progressive snapshots, verified syntax/security & scrubbed Git history | `d:\wpproject\ResolveAI_Snapshots\exp-01..exp-12.zip`, clean journal |
