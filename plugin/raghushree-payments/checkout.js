(() => {
  const quoteForm = document.querySelector('.product-quote');
  const form = document.querySelector('.product-checkout');
  if (!quoteForm || !form) return;
  const status = form.querySelector('.product-checkout__status');
  const button = form.querySelector('button[type="submit"]');
  const section = form.closest('.checkout-section');
  let quoteToken = '';
  let started = false;
  let finished = false;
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
      form.querySelector('[data-summary="product"]').textContent = `${quote.product_name} — ${quote.option_name}`;
      form.querySelector('[data-summary="gst_label"]').textContent = `Product GST (${quote.product_gst_bps / 100}%)`;
      form.querySelector('[data-summary="courier"]').textContent = quote.courier_name ? `Lowest available courier: ${quote.courier_name}` : 'Lowest available courier';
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
  // Full-screen preloader shown between the Razorpay modal closing and the
  // confirmation page opening, so the wait feels intentional.
  function ensurePreloaderStyle() {
    if (document.getElementById('rgpay-preloader-style')) return;
    const style = document.createElement('style');
    style.id = 'rgpay-preloader-style';
    style.textContent = [
      '#rgpay-preloader{position:fixed;inset:0;z-index:2147483000;display:flex;align-items:center;justify-content:center;background:rgba(15,17,19,.72);backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px);animation:rgpay-preloader-in .2s ease}',
      '#rgpay-preloader .rgpay-preloader__box{background:#fff;border-radius:16px;padding:32px 36px;max-width:380px;width:calc(100% - 48px);text-align:center;box-shadow:0 24px 64px rgba(15,17,19,.35)}',
      '.rgpay-preloader__spinner{width:44px;height:44px;margin:0 auto 18px;border-radius:50%;border:4px solid #f3d9db;border-top-color:#c5303c;animation:rgpay-preloader-spin .8s linear infinite}',
      '.rgpay-preloader__title{margin:0 0 6px;font-size:1.05rem;font-weight:700;color:#0f1113}',
      '.rgpay-preloader__sub{margin:0;font-size:.88rem;color:#5b6166;line-height:1.5}',
      '@keyframes rgpay-preloader-spin{to{transform:rotate(360deg)}}',
      '@keyframes rgpay-preloader-in{from{opacity:0}to{opacity:1}}',
      '@media (prefers-reduced-motion:reduce){.rgpay-preloader__spinner{animation-duration:1.6s}#rgpay-preloader{animation:none}}',
    ].join('');
    document.head.appendChild(style);
  }
  function updatePreloader(title, subtitle) {
    const el = document.getElementById('rgpay-preloader');
    if (!el) return;
    el.querySelector('.rgpay-preloader__title').textContent = title || '';
    el.querySelector('.rgpay-preloader__sub').textContent = subtitle || '';
  }
  function showPreloader(title, subtitle) {
    ensurePreloaderStyle();
    let el = document.getElementById('rgpay-preloader');
    if (!el) {
      el = document.createElement('div');
      el.id = 'rgpay-preloader';
      el.setAttribute('role', 'status');
      el.setAttribute('aria-live', 'polite');
      el.innerHTML = '<div class="rgpay-preloader__box"><div class="rgpay-preloader__spinner" aria-hidden="true"></div><p class="rgpay-preloader__title"></p><p class="rgpay-preloader__sub"></p></div>';
      document.body.appendChild(el);
    }
    updatePreloader(title, subtitle);
  }
  function hidePreloader() {
    const el = document.getElementById('rgpay-preloader');
    if (el) el.remove();
  }
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!quoteToken || started || !form.reportValidity()) return;
    if (typeof window.Razorpay !== 'function') { status.textContent = 'Razorpay Checkout could not load. Please try again later.'; return; }
    button.disabled = true;
    status.textContent = 'Preparing your order…';
    let order;
    try {
      order = await post('rgpay_start_checkout', { ...Object.fromEntries(new FormData(form)), quote_token: quoteToken });
      started = true;
      quoteForm.querySelectorAll('input, select, button').forEach((element) => { element.disabled = true; });
    } catch (error) {
      quoteToken = '';
      button.disabled = false;
      status.textContent = error.message + ' Please check shipping again before retrying.';
      return;
    }
    const checkout = new window.Razorpay({
      key: order.key, order_id: order.razorpay_order_id, amount: order.amount, currency: 'INR',
      name: 'Raghushree', description: order.description, prefill: order.prefill,
      handler: async (response) => {
        finished = true;
        button.disabled = true;
        status.textContent = 'Verifying payment…';
        showPreloader('Verifying your payment…', 'Securely confirming with Razorpay. This only takes a few seconds.');
        try {
          const result = await post('rgpay_verify_checkout', { internal_order_id: String(order.internal_order_id), receipt_token: order.receipt_token, razorpay_payment_id: response.razorpay_payment_id, razorpay_order_id: response.razorpay_order_id, razorpay_signature: response.razorpay_signature });
          status.textContent = result.message + ' Order #' + order.internal_order_id;
          if (result.status === 'paid') {
            // Send the customer to the confirmation page (shows the Proforma Invoice once ready).
            // The order ID is passed via a cookie because some hosts (e.g. Hostinger) strip
            // query parameters from certain paths via server-side redirect, losing ?order=.
            // Cookies survive any URL rewriting.
            const confirmUrl = form.dataset.confirmUrl || '';
            if (confirmUrl) {
              const orderId = String(order.internal_order_id);
              // Set cookie (expires in 2 hours — plenty for the redirect, cleared on page view).
              document.cookie = 'rgzb_order_id=' + orderId + '; path=/; max-age=7200; SameSite=Lax';
              // Build the redirect URL. Strip any __ORDER__ placeholder — the ID is in the cookie.
              const url = confirmUrl.replace(/__ORDER__\S*/i, '').replace(/[?&]$/, '');
              updatePreloader('Payment confirmed!', 'Opening your order confirmation and invoice…');
              setTimeout(() => { window.location.href = url || confirmUrl; }, 1500);
            } else {
              hidePreloader();
            }
          } else {
            hidePreloader();
          }
        } catch (error) {
          hidePreloader();
          status.textContent = 'Payment confirmation is pending. Do not pay again. Contact us with order #' + order.internal_order_id + ' and your payment reference.';
        }
      },
      modal: { ondismiss: () => { if (finished) return; button.disabled = false; button.textContent = 'Resume payment'; status.textContent = 'Checkout closed. Resume the same order, or contact us if payment was already made. Order #' + order.internal_order_id; } },
    });
    checkout.on('payment.failed', () => { status.textContent = 'Payment failed or is pending. Check your payment status before retrying. Order #' + order.internal_order_id; });
    // Reopen the same Razorpay order, never create another on a retry.
    form.onsubmit = (e) => { e.preventDefault(); if (!finished) checkout.open(); };
    status.textContent = 'Opening secure payment…';
    checkout.open();
  });
})();
