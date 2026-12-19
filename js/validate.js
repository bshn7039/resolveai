/* ResolveAI — Client-Side Validation, Password UX & Cookie Theme Manager */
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
      btn.textContent = isDark ? 'Light' : 'Dark';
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

  function showFormErrors(box, errors, focusInput) {
    if (!box) return;
    if (!errors.length) {
      box.hidden = true;
      box.textContent = '';
      return;
    }
    box.hidden = false;
    if (errors.length === 1) {
      box.textContent = errors[0];
    } else {
      const ul = document.createElement('ul');
      errors.forEach((msg) => {
        const li = document.createElement('li');
        li.textContent = msg;
        ul.appendChild(li);
      });
      box.replaceChildren(ul);
    }
    focusInput?.focus();
  }

  function setFieldValidity(input, isValid) {
    if (!input) return;
    input.classList.toggle('is-invalid', !isValid);
    input.setAttribute('aria-invalid', String(!isValid));
  }

  function validateEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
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
        btn.title = willShow ? 'Hide password' : 'Show password';
        const showIcon = btn.querySelector('.icon-eye');
        const hideIcon = btn.querySelector('.icon-eye-off');
        if (showIcon && hideIcon) {
          showIcon.toggleAttribute('hidden', willShow);
          hideIcon.toggleAttribute('hidden', !willShow);
        } else {
          btn.textContent = willShow ? 'Hide' : 'Show';
        }
        input.focus();
      });
    });
  }

  function initCapsLockHints() {
    const pairs = [
      ['#loginPassword', '#loginCapsHint'],
      ['#regPassword', '#regCapsHint'],
      ['#newPassword', '#resetCapsHint'],
    ];
    pairs.forEach(([inputSel, hintSel]) => {
      const input = document.querySelector(inputSel);
      const hint = document.querySelector(hintSel);
      if (!input || !hint) return;
      const check = (e) => {
        if (typeof e.getModifierState === 'function') {
          hint.hidden = !e.getModifierState('CapsLock');
        }
      };
      input.addEventListener('keydown', check);
      input.addEventListener('keyup', check);
      input.addEventListener('blur', () => {
        hint.hidden = true;
      });
    });
  }

  function initStrengthMeters() {
    document.querySelectorAll('[data-strength-target]').forEach((input) => {
      const meter = document.getElementById(input.dataset.strengthTarget);
      if (!meter) return;
      const fill = meter.querySelector('.strength-fill');
      const label = meter.querySelector('.strength-label');
      const ruleLen = meter.querySelector('[data-rule="len"]');
      const ruleLetter = meter.querySelector('[data-rule="letter"]');
      const ruleNum = meter.querySelector('[data-rule="num"]');

      input.addEventListener('input', () => {
        const val = input.value;
        meter.hidden = val.length === 0;
        if (!val.length) return;

        const hasLen = val.length >= 8;
        const hasLetter = /[A-Za-z]/.test(val);
        const hasNum = /\d/.test(val);
        const hasBonus = val.length >= 12 || /[^A-Za-z0-9]/.test(val);

        ruleLen?.classList.toggle('is-met', hasLen);
        ruleLetter?.classList.toggle('is-met', hasLetter);
        ruleNum?.classList.toggle('is-met', hasNum);

        let score = 0;
        if (hasLen) score += 1;
        if (hasLetter) score += 1;
        if (hasNum) score += 1;
        if (hasLen && hasLetter && hasNum && hasBonus) score += 1;

        const states = [
          { text: 'Weak', cls: 'is-weak', pct: '25%' },
          { text: 'Weak', cls: 'is-weak', pct: '30%' },
          { text: 'Fair', cls: 'is-fair', pct: '55%' },
          { text: 'Good', cls: 'is-good', pct: '80%' },
          { text: 'Strong', cls: 'is-strong', pct: '100%' },
        ];
        const st = states[score];
        if (fill) {
          fill.style.width = st.pct;
          fill.className = `strength-fill ${st.cls}`;
        }
        if (label) label.textContent = st.text;
      });
    });
  }

  function initPasswordMatchHints() {
    document.querySelectorAll('[data-match-source]').forEach((confirmInput) => {
      const source = document.getElementById(confirmInput.dataset.matchSource);
      const hint = document.getElementById(`${confirmInput.id}Match`);
      if (!source || !hint) return;

      const update = () => {
        const c = confirmInput.value;
        if (!c.length) {
          hint.hidden = true;
          confirmInput.classList.remove('is-invalid');
          return;
        }
        const matches = c === source.value;
        hint.hidden = false;
        hint.textContent = matches ? 'Passwords match' : 'Passwords do not match';
        hint.className = `match-hint ${matches ? 'is-match' : 'is-mismatch'}`;
        confirmInput.classList.toggle('is-invalid', !matches);
      };

      confirmInput.addEventListener('input', update);
      source.addEventListener('input', update);
    });
  }

  function initSlugPreview() {
    const companyInput = document.querySelector('#companyName');
    const preview = document.querySelector('#slugPreview code');
    if (!companyInput || !preview) return;

    const update = () => {
      const raw = companyInput.value.trim().toLowerCase();
      const slug = raw.replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'your-company';
      preview.textContent = `portal.php?workspace=${slug}`;
    };
    companyInput.addEventListener('input', update);
    update();
  }

  function initRegisterValidation() {
    const form = document.querySelector('#registerForm');
    if (!form) return;
    const box = document.querySelector('#registerErrors');

    form.addEventListener('submit', (e) => {
      const errors = [];
      let firstInvalid = null;
      const track = (el, ok, msg) => {
        setFieldValidity(el, ok);
        if (!ok) {
          errors.push(msg);
          if (!firstInvalid) firstInvalid = el;
        }
      };

      const fullName = form.full_name.value.trim();
      const company = form.company_name.value.trim();
      const email = form.email.value.trim();
      const pass = form.password.value;
      const confirm = form.confirm_password.value;

      track(form.full_name, fullName.length >= 2, 'Please enter your full name.');
      track(form.company_name, company.length >= 2, 'Company name is required.');
      track(form.email, validateEmail(email), 'Enter a valid work email address.');
      track(
        form.password,
        /^(?=.*[A-Za-z])(?=.*\d).{8,}$/.test(pass),
        'Password must be 8+ characters and include at least one letter and one number.'
      );
      track(form.confirm_password, pass !== '' && pass === confirm, 'Password and Confirm Password do not match.');

      showFormErrors(box, errors, firstInvalid);
      if (errors.length) e.preventDefault();
    });
  }

  function initLoginValidation() {
    const form = document.querySelector('#loginForm');
    if (!form) return;
    const box = document.querySelector('#loginErrors');

    form.addEventListener('submit', (e) => {
      const errors = [];
      let firstInvalid = null;
      const emailOk = validateEmail(form.email.value.trim());
      const passOk = form.password.value.length >= 1;

      setFieldValidity(form.email, emailOk);
      setFieldValidity(form.password, passOk);

      if (!emailOk) {
        errors.push('Enter a valid work email address.');
        firstInvalid = form.email;
      }
      if (!passOk) {
        errors.push('Password is required.');
        if (!firstInvalid) firstInvalid = form.password;
      }
      showFormErrors(box, errors, firstInvalid);
      if (errors.length) e.preventDefault();
    });
  }

  function initForgotValidation() {
    const form = document.querySelector('#forgotForm');
    if (!form) return;
    const box = document.querySelector('#forgotErrors');

    form.addEventListener('submit', (e) => {
      const emailOk = validateEmail(form.email.value.trim());
      setFieldValidity(form.email, emailOk);
      if (!emailOk) {
        e.preventDefault();
        showFormErrors(box, ['Please enter a valid work email address.'], form.email);
      } else {
        showFormErrors(box, []);
      }
    });
  }

  function initResetValidation() {
    const form = document.querySelector('#resetForm');
    if (!form) return;
    const box = document.querySelector('#resetErrors');

    form.addEventListener('submit', (e) => {
      const errors = [];
      let firstInvalid = null;
      const pass = form.password.value;
      const confirm = form.confirm_password.value;
      const passOk = /^(?=.*[A-Za-z])(?=.*\d).{8,}$/.test(pass);
      const matchOk = pass !== '' && pass === confirm;

      setFieldValidity(form.password, passOk);
      setFieldValidity(form.confirm_password, matchOk);

      if (!passOk) {
        errors.push('Password must be 8+ characters with at least one letter and one number.');
        firstInvalid = form.password;
      }
      if (!matchOk) {
        errors.push('Passwords do not match.');
        if (!firstInvalid) firstInvalid = form.confirm_password;
      }
      showFormErrors(box, errors, firstInvalid);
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
      if (title.length < 4) errors.push('Subject must be at least 4 characters.');
      if (desc.length < 10) errors.push('Please describe the issue in at least 10 characters.');
      showFormErrors(box, errors);
      if (errors.length) e.preventDefault();
    });
  }

  function initScrollReveals() {
    const els = document.querySelectorAll('[data-reveal]');
    if (!els.length) return;
    if (!('IntersectionObserver' in window)) {
      els.forEach((el) => el.classList.add('is-visible'));
      return;
    }
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    els.forEach((el) => observer.observe(el));
  }

  document.addEventListener('DOMContentLoaded', () => {
    initThemeToggle();
    initPasswordToggles();
    initCapsLockHints();
    initStrengthMeters();
    initPasswordMatchHints();
    initSlugPreview();
    initRegisterValidation();
    initLoginValidation();
    initForgotValidation();
    initResetValidation();
    initTicketValidation();
    initScrollReveals();
  });
})();
