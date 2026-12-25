# Raghushree Account

Customer **sign in / sign up** (email + password, or Google) with a **My Account** dashboard showing order history and proforma-invoice downloads. **Guest checkout is unchanged** — guests never create a user row.

## How it fits with the existing stack

```
Product page → "Check delivery" click
   ├─ signed in ──────────────► quote → checkout (order stamped with _rgpay_user_id)
   ├─ guest (chosen once) ────► quote → checkout (no account, exactly as today)
   └─ not decided yet ────────► popup: Sign in | Sign up | Continue as guest
                                        │
                    email+password or Google (find-or-create customer)
                                        │
                    auto-resume the Check → normal quote → Razorpay flow

Payment verified → raghushree-payments fires rgpay_order_paid → Zoho Books PDF
                                        │
[rgacc_dashboard] page: orders where _rgpay_user_id = you + Download PDF
```

- Orders are linked at checkout (`_rgpay_user_id` + `_rgpay_customer_email` meta, stamped by `raghushree-payments`).
- First sign-in also **claims older guest orders** with the same email.
- Invoice downloads reuse the PDF already stored by `raghushree-zoho-books` (`_rgzb_pdf_token`), served through `/?rgacc_invoice=<order>` with a server-side ownership check.
- Customers get the `rgcustomer` role (read-only): no wp-admin, no admin bar.

## Install

1. Copy `raghushree-account/` to `wp-content/plugins/` and activate **Raghushree Account**.
2. Go to **Settings → Raghushree Account** → click **Create “My Account” page automatically** (or create a page yourself containing `[rgacc_dashboard]`).
3. Add that page to your menu.
4. Optional — Google sign-in: follow the numbered steps shown on the same settings page (Google Cloud Console → OAuth client ID → paste **Client ID**). Site must be HTTPS.

## Popup behaviour

- Clicking **Check** on a product page (PIN filled) opens the popup once per browser session until a choice is made.
- **Continue as guest** → remembered in `sessionStorage`; the current and future Checks run exactly as before, no account created.
- **Sign in / Sign up** → after success the Check action resumes automatically and checkout fields (name, email, mobile) are prefilled when known.

## Files

| File | Responsibility |
| --- | --- |
| `raghushree-account.php` | Settings page, roles, AJAX auth endpoints, Google token verification, order claiming, `[rgacc_dashboard]`, invoice download gate. |
| `assets/auth.js` | Popup, login/signup forms, Google button (GIS), `window.rgaccGate` hook used by the theme's `shipping-quote.js`, checkout prefill, logout. |
| `assets/auth.css` | Popup + dashboard styles. |

## Security notes

- No open registration: WP's "Anyone can register" is never used; accounts are created only through these endpoints (rate-limited per IP).
- Google ID tokens are verified server-side against Google (`aud`, `iss`, `exp`, `email_verified`) before any account is touched.
- Invoice links check `_rgpay_user_id === current user` on every request — the `rgzb_order_id` cookie is never trusted for ownership.
