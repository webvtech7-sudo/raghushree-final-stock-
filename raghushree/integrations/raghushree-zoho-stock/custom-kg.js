/**
 * Raghushree Zoho Stock & Custom Quantity — product page behaviour.
 *
 * Loads after the theme's shipping-quote.js and, for enabled products, swaps
 * the fixed pack <select> for a kg input whose value is checked against live
 * Zoho stock. The quote request is intercepted at document capture so the
 * theme's handler never runs for custom quantities; everything downstream
 * (checkout.js, Razorpay, confirmation) consumes the same `raghushree:quote`
 * event as before.
 */
(() => {
  'use strict';
  const cfg = window.RGZS_CONFIG || {};
  const products = cfg.products || {};
  const money = (paise) => '₹' + (Number(paise) / 100).toFixed(2);
  const fmtKg = (g) => String(Math.round(Number(g)) / 1000);
  // '%s' takes the first value (every occurrence); '%1$s', '%2$s', … are positional.
  const fill = (tpl, ...vals) => String(tpl || '').replace(/%(\d+)\$s|%s/g, (m, n) => String(vals[n ? Math.min(Number(n) - 1, vals.length - 1) : 0] ?? ''));
  const parseKg = (raw) => {
    const m = /^(\d{1,6})(?:[.,](\d{1,3}))?$/.exec(String(raw).trim());
    if (!m) return NaN;
    return parseInt(m[1], 10) * 1000 + parseInt((m[2] || '').padEnd(3, '0'), 10);
  };
  const states = new Map();

  function currentGrams(state) {
    const p = state.p;
    let g = parseKg(state.input.value);
    if (!Number.isFinite(g)) return NaN;
    const step = Math.max(1, Number(p.step_g) || 1000);
    g = Math.round(g / step) * step;
    if (g < p.min_g) g = Number(p.min_g);
    if (p.max_g && g > p.max_g) g = Number(p.max_g);
    return g;
  }
  function normalize(state) {
    const g = currentGrams(state);
    if (Number.isFinite(g)) state.input.value = fmtKg(g);
  }
  function nudge(state, dir) {
    const p = state.p;
    let g = currentGrams(state);
    if (!Number.isFinite(g)) g = Number(p.min_g);
    g += dir * Number(p.step_g);
    if (g < p.min_g) g = Number(p.min_g);
    if (p.max_g && g > p.max_g) g = Number(p.max_g);
    state.input.value = fmtKg(g);
    state.input.dispatchEvent(new Event('input', { bubbles: true }));
  }
  const sampleMode = (state) => !!(state.sample && state.sample.checked);

  // Runs after the theme's own input/change handlers (registered later), so
  // the price, note and validity it leaves behind are corrected here.
  function update(state) {
    const { p, input, hidden, stockEl, price, note } = state;
    const L = p.labels || {};
    if (sampleMode(state)) {
      hidden.value = 'sample';
      input.disabled = true;
      input.setCustomValidity('');
      if (note) note.textContent = L.sample_note || '';
      stockEl.textContent = '';
      stockEl.removeAttribute('data-state');
      return true;
    }
    input.disabled = false;
    const g = currentGrams(state);
    if (!Number.isFinite(g)) {
      hidden.value = 'custom_0g';
      if (price) price.textContent = '—';
      if (note) note.textContent = L.note || '';
      stockEl.textContent = '';
      stockEl.removeAttribute('data-state');
      input.setCustomValidity(L.invalid || 'Enter a quantity in kg.');
      return false;
    }
    hidden.value = 'custom_' + g + 'g';
    const rate = rateFor(p, g);
    const productPaise = rate > 0 ? Math.round((rate * g + 500) / 1000) : 0;
    if (price) price.textContent = rate > 0 ? money(productPaise) : '—';
    if (note) note.textContent = rate > 0 && L.rate_note ? fill(L.rate_note, money(rate), fmtKg(g), money(productPaise)) + ' ' + (L.note || '') : (L.note || '');
    let ok = true;
    let msg = '';
    let st = 'ok';
    if (!state.stockOk) { ok = false; msg = state.stockMsg || L.checking || ''; st = 'unknown'; }
    else if (state.availableG <= 0) { ok = false; msg = L.out || ''; st = 'out'; }
    else if (g > state.availableG) { ok = false; msg = fill(L.only, fmtKg(state.availableG)); st = 'over'; }
    else { msg = p.show_stock ? fill(L.available, fmtKg(state.availableG)) : (L.in_stock || ''); }
    if (state.stockOk && state.availableG > 0) input.max = fmtKg(p.max_g ? Math.min(p.max_g, state.availableG) : state.availableG);
    else input.removeAttribute('max');
    stockEl.textContent = msg;
    stockEl.dataset.state = st;
    input.setCustomValidity(ok ? '' : msg);
    return ok;
  }

  function applyStock(state, d) {
    if (typeof d.available_g === 'number') { state.stockOk = true; state.availableG = d.available_g; state.stockMsg = ''; }
    if (typeof d.rate_paise_per_kg === 'number' && d.rate_paise_per_kg > 0) state.p.rate_paise_per_kg = d.rate_paise_per_kg;
    if (Array.isArray(d.tiers) && d.tiers.length) state.p.tiers = d.tiers;
  }
  // ₹/kg for a quantity: the highest pack tier whose minimum is reached (mirrors rgzs_rate_for_grams on the server).
  function rateFor(p, g) {
    let rate = 0;
    if (Array.isArray(p.tiers)) { for (const t of p.tiers) { if (Number(t.min_g) <= g) rate = Number(t.rate_paise_per_kg) || 0; else break; } }
    return rate > 0 ? rate : (Number(p.rate_paise_per_kg) || 0);
  }
  async function refresh(state, force) {
    const now = Date.now();
    if (!force && now - state.lastFetch < 15000) return;
    state.lastFetch = now;
    const form = state.form;
    try {
      const body = new URLSearchParams({ action: 'rgzs_stock', nonce: form.dataset.nonce, product_id: form.dataset.product });
      const response = await fetch(form.dataset.endpoint, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' }, body });
      const data = await response.json();
      if (data.success && data.data) applyStock(state, data.data);
      else { state.stockOk = false; state.stockMsg = (data.data && data.data.message) || state.p.labels.unavailable; }
    } catch (_) {
      state.stockOk = false;
      state.stockMsg = state.p.labels.unavailable;
    }
    update(state);
  }

  async function submitQuote(state) {
    const { form, p, input, result, button } = state;
    const L = p.labels || {};
    normalize(state);
    const ok = update(state);
    if (!form.reportValidity()) { if (result && !ok) result.textContent = input.validationMessage || ''; return; }
    // Account gate (raghushree-account): same behaviour as the theme's handler.
    if (typeof window.rgaccGate === 'function' && !window.rgaccGate(form)) return;
    const rev = ++state.revision;
    form.dispatchEvent(new CustomEvent('raghushree:quote-invalid'));
    if (button) button.disabled = true;
    if (result) result.textContent = L.checking_quote || 'Checking…';
    const body = new URLSearchParams({ action: 'raghushree_shipping_quote', nonce: form.dataset.nonce, product_id: form.dataset.product, option: state.hidden.value, custom_kg: input.value, pincode: form.elements.pincode.value });
    try {
      const response = await fetch(form.dataset.endpoint, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' }, body });
      const data = await response.json();
      if (rev !== state.revision) return;
      if (data.data && typeof data.data.available_g === 'number') { applyStock(state, data.data); update(state); }
      if (!data.success) {
        const message = (data.data && data.data.message) || 'Shipping rates are temporarily unavailable.';
        const ref = data.data && data.data.reference;
        throw new Error(message + (typeof ref === 'string' && /^SR-[A-Z-]+$/.test(ref) ? ' Reference: ' + ref + '.' : ''));
      }
      const quote = data.data;
      if (result) result.textContent = 'Estimated total ' + money(quote.total_paise) + ' including GST and shipping' + (quote.courier_name ? ' (' + quote.courier_name + ')' : '') + '.' + (quote.checkout_token ? ' Continue below.' : ' Online ordering is not available right now — please use Enquire now.');
      form.dispatchEvent(new CustomEvent('raghushree:quote', { detail: quote }));
    } catch (error) {
      if (rev === state.revision && result) result.textContent = error.message || 'Shipping rates are temporarily unavailable.';
    } finally {
      if (button) button.disabled = false;
    }
  }

  document.querySelectorAll('.product-quote').forEach((form) => {
    const p = products[form.dataset.product];
    if (!p || !p.enabled || form.dataset.type === 'pipe') return;
    const select = form.querySelector('select[name="option"]');
    if (!select) return;
    let packs = {};
    try { packs = JSON.parse(form.dataset.packs || '{}'); } catch (_) { packs = {}; }
    const L = p.labels || {};
    const id = 'rgzs-kg-' + form.dataset.product;

    const wrap = document.createElement('div'); wrap.className = 'rgzs-field';
    const label = document.createElement('label'); label.htmlFor = id; label.textContent = L.quantity || 'Quantity (kg)';
    const row = document.createElement('div'); row.className = 'rgzs-row';
    const stepper = document.createElement('div'); stepper.className = 'packet-stepper rgzs-stepper';
    const minus = document.createElement('button'); minus.type = 'button'; minus.textContent = '−'; minus.setAttribute('aria-label', L.decrease || 'Decrease quantity');
    const input = document.createElement('input');
    input.type = 'number'; input.id = id; input.name = 'custom_kg'; input.inputMode = 'decimal'; input.required = true; input.autocomplete = 'off';
    input.min = fmtKg(p.min_g); input.step = fmtKg(p.step_g); input.value = fmtKg(p.min_g);
    const plus = document.createElement('button'); plus.type = 'button'; plus.textContent = '+'; plus.setAttribute('aria-label', L.increase || 'Increase quantity');
    stepper.append(minus, input, plus);
    const unit = document.createElement('span'); unit.className = 'rgzs-unit'; unit.textContent = 'kg';
    row.append(stepper, unit);
    const stockEl = document.createElement('p'); stockEl.className = 'rgzs-stock'; stockEl.setAttribute('role', 'status'); stockEl.setAttribute('aria-live', 'polite');
    wrap.append(label, row, stockEl);
    let sample = null;
    if (packs.sample) {
      const sl = document.createElement('label'); sl.className = 'purchase-sample rgzs-sample';
      sample = document.createElement('input'); sample.type = 'checkbox'; sample.setAttribute('data-rgzs-sample', '');
      sl.append(sample, ' ' + (L.sample || 'Order free sample instead'));
      wrap.append(sl);
    }
    const hidden = document.createElement('input'); hidden.type = 'hidden'; hidden.name = 'option'; hidden.value = 'custom_' + p.min_g + 'g';
    const oldLabel = select.id ? form.querySelector('label[for="' + select.id + '"]') : null;
    select.replaceWith(wrap);
    wrap.after(hidden);
    if (oldLabel) oldLabel.remove();

    const state = {
      form, p, input, hidden, stockEl, sample,
      price: form.querySelector('[data-purchase-price]'),
      note: form.querySelector('[data-purchase-note]'),
      result: form.querySelector('.product-quote__result'),
      button: form.querySelector('button[type="submit"]'),
      stockOk: !!p.stock_ok, availableG: Number(p.available_g) || 0, stockMsg: p.stock_msg || '',
      lastFetch: p.fetched_utc ? Date.now() : 0, revision: 0,
    };
    states.set(form, state);
    minus.addEventListener('click', () => nudge(state, -1));
    plus.addEventListener('click', () => nudge(state, 1));
    form.addEventListener('input', () => update(state));
    form.addEventListener('change', () => { normalize(state); update(state); });
    input.addEventListener('focus', () => refresh(state, false));
    update(state);
    if (!state.stockOk) refresh(state, true);
    window.setInterval(() => { if (document.visibilityState === 'visible') refresh(state, false); }, 60000);
  });

  // Capture phase on document runs before the theme's submit listener on the form.
  document.addEventListener('submit', (event) => {
    const state = states.get(event.target);
    if (!state) return;
    if (sampleMode(state)) return; // Free sample: the theme's fixed-pack flow handles it unchanged.
    event.preventDefault();
    event.stopImmediatePropagation();
    submitQuote(state);
  }, true);
})();
