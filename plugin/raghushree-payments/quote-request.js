/**
 * Quote-only flow (Raghushree site). Mirrors checkout.js but never loads
 * Razorpay: after the shipping quote succeeds the delivery form appears, and
 * submitting it saves a quotation request (action rgpay_request_quote). The
 * Zoho Books plugin then creates the Quote and the confirmation page shows it.
 */
(() => {
  const quoteForm = document.querySelector('.product-quote');
  const form = document.querySelector('.product-checkout');
  if (!quoteForm || !form) return;
  const status = form.querySelector('.product-checkout__status');
  const button = form.querySelector('button[type="submit"]');
  const section = form.closest('.checkout-section');
  let quoteToken = '';
  let started = false;
  quoteForm.addEventListener('raghushree:quote', (event) => {
    if (started) return;
    quoteToken = event.detail.checkout_token || '';
    form.hidden = !quoteToken;
    if (section) section.hidden = !quoteToken;
    status.textContent = '';
    if (quoteToken) {
      const quote = event.detail;
      const money = (paise) => '₹' + (Number(paise) / 100).toFixed(2);
      ['product_paise', 'product_gst_paise', 'rate_paise', 'shipping_gst_paise', 'total_paise'].forEach((key) => {
        const field = form.querySelector(`[data-summary="${key}"]`);
        if (field) field.textContent = money(quote[key]);
      });
      const product = form.querySelector('[data-summary="product"]');
      if (product) product.textContent = `${quote.product_name} — ${quote.option_name}`;
      const gst = form.querySelector('[data-summary="gst_label"]');
      if (gst) gst.textContent = `Product GST (${quote.product_gst_bps / 100}%)`;
      const courier = form.querySelector('[data-summary="courier"]');
      if (courier) courier.textContent = quote.courier_name ? `Lowest available courier: ${quote.courier_name}` : 'Lowest available courier';
      form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  });
  quoteForm.addEventListener('raghushree:quote-invalid', () => {
    if (!started) { quoteToken = ''; form.hidden = true; if (section) section.hidden = true; }
  });
  async function post(action, fields) {
    const body = new URLSearchParams({ action, nonce: quoteForm.dataset.nonce, ...fields });
    const response = await fetch(quoteForm.dataset.endpoint, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' }, body });
    const data = await response.json();
    if (!data.success) throw new Error(data.data?.message || 'An error occurred. Please contact us.');
    return data.data;
  }
  function showPreloader(title, subtitle) {
    if (!document.getElementById('rgpay-preloader-style')) {
      const style = document.createElement('style');
      style.id = 'rgpay-preloader-style';
      style.textContent = [
        '#rgpay-preloader{position:fixed;inset:0;z-index:2147483000;display:flex;align-items:center;justify-content:center;background:rgba(15,17,19,.72);backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px)}',
        '#rgpay-preloader .rgpay-preloader__box{background:#fff;border-radius:16px;padding:32px 36px;max-width:380px;width:calc(100% - 48px);text-align:center;box-shadow:0 24px 64px rgba(15,17,19,.35)}',
        '.rgpay-preloader__spinner{width:44px;height:44px;margin:0 auto 18px;border-radius:50%;border:4px solid #f3d9db;border-top-color:#c5303c;animation:rgpay-preloader-spin .8s linear infinite}',
        '.rgpay-preloader__title{margin:0 0 6px;font-size:1.05rem;font-weight:700;color:#0f1113}',
        '.rgpay-preloader__sub{margin:0;font-size:.88rem;color:#5b6166;line-height:1.5}',
        '@keyframes rgpay-preloader-spin{to{transform:rotate(360deg)}}',
      ].join('');
      document.head.appendChild(style);
    }
    let el = document.getElementById('rgpay-preloader');
    if (!el) {
      el = document.createElement('div');
      el.id = 'rgpay-preloader';
      el.setAttribute('role', 'status');
      el.setAttribute('aria-live', 'polite');
      el.innerHTML = '<div class="rgpay-preloader__box"><div class="rgpay-preloader__spinner" aria-hidden="true"></div><p class="rgpay-preloader__title"></p><p class="rgpay-preloader__sub"></p></div>';
      document.body.appendChild(el);
    }
    el.querySelector('.rgpay-preloader__title').textContent = title || '';
    el.querySelector('.rgpay-preloader__sub').textContent = subtitle || '';
  }
  function hidePreloader() {
    const el = document.getElementById('rgpay-preloader');
    if (el) el.remove();
  }
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!quoteToken || started || !form.reportValidity()) return;
    button.disabled = true;
    status.textContent = 'Preparing your quotation…';
    showPreloader('Preparing your quotation…', 'Saving your details and generating the quote. This only takes a few seconds.');
    let result;
    try {
      result = await post('rgpay_request_quote', { ...Object.fromEntries(new FormData(form)), quote_token: quoteToken });
    } catch (error) {
      hidePreloader();
      quoteToken = '';
      button.disabled = false;
      status.textContent = error.message + ' Please check shipping again before retrying.';
      return;
    }
    started = true;
    quoteForm.querySelectorAll('input, select, button').forEach((element) => { element.disabled = true; });
    form.querySelectorAll('input, select').forEach((element) => { element.disabled = true; });
    const reference = ' Reference #' + result.internal_order_id + (result.quote_number ? ' · Quote ' + result.quote_number : '');
    status.textContent = result.message + reference;
    const confirmUrl = form.dataset.confirmUrl || result.confirm_url || '';
    if (confirmUrl) {
      // Same hand-off as the paid flow: the order ID travels in a cookie because some
      // hosts strip query strings on redirect.
      document.cookie = 'rgzb_order_id=' + String(result.internal_order_id) + '; path=/; max-age=7200; SameSite=Lax';
      const url = confirmUrl.replace(/__ORDER__\S*/i, '').replace(/[?&]$/, '');
      showPreloader('Quotation ready!', 'Opening your quotation…');
      setTimeout(() => { window.location.href = url || confirmUrl; }, 1200);
      return;
    }
    hidePreloader();
    if (result.pdf_url) {
      const link = document.createElement('a');
      link.href = result.pdf_url;
      link.target = '_blank';
      link.rel = 'noopener';
      link.className = 'btn btn--primary';
      link.textContent = 'Download your quotation (PDF)';
      status.appendChild(document.createElement('br'));
      status.appendChild(link);
    }
  });
})();
