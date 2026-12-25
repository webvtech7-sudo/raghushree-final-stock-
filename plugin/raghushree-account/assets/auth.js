(() => {
  const cfg = window.rgaccCfg;
  if (!cfg) return;

  let modal = null;
  let pendingForm = null;
  let busy = false;
  let gisLoading = false;

  const store = {
    get(k) { try { return sessionStorage.getItem(k); } catch (e) { return null; } },
    set(k, v) { try { sessionStorage.setItem(k, v); } catch (e) {} },
  };

  async function post(action, fields) {
    const body = new URLSearchParams({ action, nonce: cfg.nonce, ...fields });
    const response = await fetch(cfg.ajaxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body,
    });
    const data = await response.json();
    if (!data.success) throw new Error((data.data && data.data.message) || 'Something went wrong. Please try again.');
    return data.data;
  }

  /* ---------------- modal ---------------- */

  function modalHtml(showGuest) {
    return `
      <div class="rgacc-backdrop" data-rgacc-close></div>
      <div class="rgacc-card" role="dialog" aria-modal="true" aria-labelledby="rgacc-title">
        <button type="button" class="rgacc-x" data-rgacc-close aria-label="Close">&times;</button>
        <h2 id="rgacc-title">Sign in or create an account</h2>
        <p class="rgacc-sub">Track orders &amp; download invoices — or continue as guest.</p>
        <div class="rgacc-tabs" role="tablist">
          <button type="button" role="tab" data-tab="login" class="is-active">Sign in</button>
          <button type="button" role="tab" data-tab="register">Sign up</button>
        </div>
        <form class="rgacc-form" data-mode="login" novalidate>
          <div class="rgacc-field rgacc-field--name" hidden>
            <label>First name<input name="first_name" type="text" maxlength="50" autocomplete="given-name"></label>
            <label>Last name<input name="last_name" type="text" maxlength="50" autocomplete="family-name"></label>
          </div>
          <label>Email<input name="email" type="email" maxlength="100" required autocomplete="email" inputmode="email"></label>
          <div class="rgacc-field rgacc-field--phone" hidden>
            <label>Mobile number (optional)<input name="phone" type="tel" maxlength="10" pattern="[6-9][0-9]{9}" inputmode="numeric" autocomplete="tel-national"></label>
          </div>
          <label>Password<input name="password" type="password" minlength="8" required autocomplete="current-password"></label>
          <p class="rgacc-hint" data-hint hidden></p>
          <button type="submit" class="rgacc-btn rgacc-btn--primary rgacc-btn--block" data-submit>Sign in</button>
          <p class="rgacc-forgot"><a href="${cfg.lostPasswordUrl || '#'}" target="_blank" rel="noopener">Forgot password?</a></p>
        </form>
        <div class="rgacc-or"><span>or</span></div>
        <div id="rgacc-google" class="rgacc-google"></div>
        <p class="rgacc-msg" role="status" aria-live="polite"></p>
        ${showGuest ? '<button type="button" class="rgacc-btn rgacc-btn--ghost rgacc-btn--block" data-guest>Continue as guest</button>' : ''}
      </div>`;
  }

  function setTab(tab) {
    if (!modal) return;
    const form = modal.querySelector('.rgacc-form');
    const isRegister = tab === 'register';
    modal.querySelectorAll('[data-tab]').forEach((b) => b.classList.toggle('is-active', b.dataset.tab === tab));
    form.dataset.mode = tab;
    form.querySelector('.rgacc-field--name').hidden = !isRegister;
    form.querySelector('.rgacc-field--phone').hidden = !isRegister;
    form.querySelector('[data-hint]').hidden = !isRegister;
    form.querySelector('[data-hint]').textContent = isRegister ? 'Minimum 8 characters.' : '';
    form.querySelector('[data-submit]').textContent = isRegister ? 'Create account' : 'Sign in';
    const pw = form.querySelector('[name="password"]');
    pw.autocomplete = isRegister ? 'new-password' : 'current-password';
    if (isRegister) pw.setAttribute('minlength', '8');
    else pw.removeAttribute('minlength');
    form.querySelector('.rgacc-forgot').style.display = isRegister ? 'none' : '';
    setMsg('');
  }

  function setMsg(text) {
    if (!modal) return;
    modal.querySelector('.rgacc-msg').textContent = text || '';
  }

  function setBusy(state) {
    busy = state;
    if (!modal) return;
    modal.querySelectorAll('button, input').forEach((el) => { el.disabled = state; });
  }

  function openModal(showGuest) {
    if (modal) {
      const guest = modal.querySelector('[data-guest]');
      if (guest) guest.hidden = !showGuest;
      return;
    }
    const wrap = document.createElement('div');
    wrap.className = 'rgacc-modal';
    wrap.innerHTML = modalHtml(!!showGuest);
    document.body.appendChild(wrap);
    modal = wrap;
    document.body.classList.add('rgacc-noScroll');
    setTab('login');

    wrap.querySelectorAll('[data-rgacc-close]').forEach((el) => el.addEventListener('click', closeModal));
    wrap.querySelectorAll('[data-tab]').forEach((el) => el.addEventListener('click', () => setTab(el.dataset.tab)));

    const guestBtn = wrap.querySelector('[data-guest]');
    if (guestBtn) guestBtn.addEventListener('click', () => {
      store.set('rgacc_guest', '1');
      closeModal();
      resumePending();
    });

    wrap.querySelector('.rgacc-form').addEventListener('submit', onFormSubmit);

    const googleHolder = wrap.querySelector('#rgacc-google');
    if (cfg.googleEnabled) initGoogle(googleHolder);
    else googleHolder.remove();

    const first = wrap.querySelector('.rgacc-form [name="email"]');
    if (first) setTimeout(() => first.focus(), 50);
  }

  function closeModal() {
    if (!modal) return;
    modal.remove();
    modal = null;
    pendingForm = null;
    document.body.classList.remove('rgacc-noScroll');
  }

  function resumePending() {
    const form = pendingForm;
    pendingForm = null;
    if (!form) return;
    const btn = form.querySelector('button[type="submit"]');
    try {
      form.requestSubmit(btn || undefined);
    } catch (e) {
      form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
    }
  }

  async function onFormSubmit(event) {
    event.preventDefault();
    if (busy) return;
    const form = event.currentTarget;
    const mode = form.dataset.mode;
    const fields = Object.fromEntries(new FormData(form).entries());

    if (mode === 'register') {
      if (!fields.first_name || !fields.last_name) { setMsg('Please enter your first and last name.'); return; }
      if (!fields.password || fields.password.length < 8) { setMsg('Your password must be at least 8 characters long.'); return; }
      if (fields.phone && !/^[6-9][0-9]{9}$/.test(fields.phone)) { setMsg('Please enter a valid 10-digit mobile number, or leave it blank.'); return; }
    }
    if (!fields.email || !fields.password) { setMsg('Please enter your email and password.'); return; }
    if (!form.checkValidity()) { form.reportValidity(); return; }

    setBusy(true);
    setMsg(mode === 'register' ? 'Creating your account…' : 'Signing in…');
    try {
      const data = await post(mode === 'register' ? 'rgacc_register' : 'rgacc_login', fields);
      onAuthed(data);
    } catch (error) {
      setBusy(false);
      setMsg(error.message);
    }
  }

  function onAuthed(data) {
    cfg.loggedIn = true;
    if (data && data.user) cfg.user = data.user;
    const hadPending = !!pendingForm;
    closeModal();
    prefillCheckout();
    if (hadPending) resumePending();
    else window.location.reload();
  }

  /* ---------------- Google ---------------- */

  function initGoogle(holder) {
    if (!holder) return;
    if (window.google && window.google.accounts) { renderGoogle(holder); return; }
    if (gisLoading) return;
    gisLoading = true;
    const script = document.createElement('script');
    script.src = 'https://accounts.google.com/gsi/client';
    script.async = true;
    script.defer = true;
    script.onload = () => { gisLoading = false; if (modal) renderGoogle(modal.querySelector('#rgacc-google')); };
    script.onerror = () => {
      gisLoading = false;
      setMsg('Google sign-in could not load. Check your connection, or use email instead.');
    };
    document.head.appendChild(script);
  }

  function renderGoogle(holder) {
    if (!holder || !modal || !cfg.googleEnabled || holder.dataset.rendered === '1') return;
    try {
      window.google.accounts.id.initialize({
        client_id: cfg.googleClientId,
        callback: onGoogleCredential,
      });
      window.google.accounts.id.renderButton(holder, {
        theme: 'outline',
        size: 'large',
        text: 'continue_with',
        width: Math.max(240, Math.min(360, holder.clientWidth || 280)),
      });
      holder.dataset.rendered = '1';
    } catch (e) {
      setMsg('Google sign-in is unavailable right now. You can use email instead.');
    }
  }

  async function onGoogleCredential(response) {
    if (!response || !response.credential || busy) return;
    setBusy(true);
    setMsg('Signing in with Google…');
    try {
      const data = await post('rgacc_google_login', { credential: response.credential });
      onAuthed(data);
    } catch (error) {
      setBusy(false);
      setMsg(error.message);
    }
  }

  /* ---------------- checkout gate + prefill ---------------- */

  window.rgaccGate = function (form) {
    if (cfg.loggedIn) return true;
    if (store.get('rgacc_guest') === '1') return true;
    pendingForm = form;
    openModal(true);
    return false;
  };

  function prefillCheckout() {
    if (!cfg.loggedIn || !cfg.user) return;
    const form = document.querySelector('.product-checkout');
    if (!form) return;
    ['first_name', 'last_name', 'email', 'phone'].forEach((name) => {
      const el = form.querySelector(`[name="${name}"]`);
      if (el && !el.value && cfg.user[name]) el.value = cfg.user[name];
    });
  }

  /* ---------------- dashboard wiring ---------------- */

  document.addEventListener('click', async (event) => {
    const open = event.target.closest('[data-rgacc-open]');
    if (open) { event.preventDefault(); openModal(false); return; }
    const logout = event.target.closest('[data-rgacc-logout]');
    if (logout) {
      event.preventDefault();
      logout.disabled = true;
      try { await post('rgacc_logout', {}); } catch (e) {}
      window.location.reload();
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && modal) closeModal();
  });

  prefillCheckout();
})();
