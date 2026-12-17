/* ResolveAI — Client-Side Validation & Cookie Theme Manager */
(function () {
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
      btn.textContent = isDark ? 'Light Mode' : 'Dark Mode';
      btn.setAttribute('aria-pressed', String(isDark));
    }
    window.dispatchEvent(new CustomEvent('resolveai:themechange', { detail: { mode } }));
  }

  function initThemeToggle() {
    const saved = getCookie(THEME_COOKIE) || 'light';
    applyTheme(saved);
    const btn = document.querySelector('#themeToggle');
    if (btn) {
      btn.addEventListener('click', () => {
        const next = document.body.classList.contains('dark') ? 'light' : 'dark';
        setThemeCookie(next);
        applyTheme(next);
      });
    }
  }

  function showFormErrors(box, errors) {
    if (!box) return;
    if (!errors.length) {
      box.hidden = true;
      box.textContent = '';
      return;
    }
    box.hidden = false;
    const ul = document.createElement('ul');
    errors.forEach((msg) => {
      const li = document.createElement('li');
      li.textContent = msg;
      ul.appendChild(li);
    });
    box.replaceChildren(ul);
  }

  function validateEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
  }

  function initRegisterValidation() {
    const form = document.querySelector('#registerForm');
    if (!form) return;
    const box = document.querySelector('#registerErrors');

    form.addEventListener('submit', (e) => {
      const errors = [];
      const fullName = form.full_name.value.trim();
      const company = form.company_name.value.trim();
      const product = form.product_name ? form.product_name.value.trim() : 'ok';
      const dept = form.department ? form.department.value.trim() : 'ok';
      const email = form.email.value.trim();
      const phone = form.phone ? form.phone.value.replace(/[\s()-]/g, '').trim() : '';
      const pass = form.password.value;
      const confirm = form.confirm_password.value;

      if (fullName.length < 2) errors.push('Please enter your name.');
      if (company.length < 2) errors.push('Company name is required.');
      if (product.length < 2) errors.push('Product name is required.');
      if (!dept) errors.push('Please select your department.');
      if (!validateEmail(email)) errors.push('Enter a valid work email address.');
      if (form.phone && !/^\+?\d{10,15}$/.test(phone)) errors.push('Phone number must be 10–15 digits.');
      if (!/^(?=.*[A-Za-z])(?=.*\d).{8,}$/.test(pass)) {
        errors.push('Password must be 8+ characters and include at least one letter and one number.');
      }
      if (pass !== confirm) errors.push('Password and Confirm Password do not match.');

      showFormErrors(box, errors);
      if (errors.length) e.preventDefault();
    });
  }

  function initLoginValidation() {
    const form = document.querySelector('#loginForm');
    if (!form) return;
    const box = document.querySelector('#loginErrors');

    form.addEventListener('submit', (e) => {
      const errors = [];
      if (!validateEmail(form.email.value.trim())) errors.push('Enter a valid work email address.');
      if (form.password.value.length < 1) errors.push('Password is required.');
      showFormErrors(box, errors);
      if (errors.length) e.preventDefault();
    });
  }

  function initTicketValidation() {
    const form = document.querySelector('#ticketForm');
    if (!form) return;
    const box = document.querySelector('#ticketErrors');

    form.addEventListener('submit', (e) => {
      const errors = [];
      const title = form.title.value.trim();
      const desc = form.description.value.trim();
      if (title.length < 5) errors.push('Incident title must be at least 5 characters.');
      if (desc.length < 15) errors.push('Please describe the incident in at least 15 characters.');
      showFormErrors(box, errors);
      if (errors.length) e.preventDefault();
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initThemeToggle();
    initRegisterValidation();
    initLoginValidation();
    initTicketValidation();
  });
})();
