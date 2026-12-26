# Raghushree Zoho Books

Creates a **Zoho Books Quote (Proforma Invoice)** automatically after a successful Razorpay payment. Runs in the background so checkout is never blocked. No theme conflicts.

## How it fits together

```
Customer pays (Razorpay)
   -> raghushree-payments verifies payment, marks order paid
   -> fires do_action( 'rgpay_order_paid', order_id, payment_id )
   -> this plugin enqueues a single scheduled event
   -> on the next WP-cron tick the event runs:
        find-or-create customer -> create Quote -> set template
        -> mark sent -> email -> download PDF
   -> customer is redirected to the [rgzb_confirm] page (shows the PDF link)
```

The access token is refreshed automatically with the long-lived refresh token. You authorize once in the admin; you never update tokens hourly.

## Files

- `raghushree-zoho-books.php` — the plugin (OAuth, API client, queue, admin, shortcode).

## Install

1. Copy this folder to `wp-content/plugins/` and activate **Raghushree Zoho Books**.
2. Activate **Raghushree Payments & Orders** (required; it owns the order data and fires the hook).
3. Go to **Settings → Raghushree Zoho Books** and fill the Connection section (see below).

## Setup (one time, ~10 minutes)

### 1. Zoho Developer Console — Self Client

1. Open the console for your region. India: `https://api-console.zoho.in`.
2. Create a **Self Client**. Copy its **Client ID** and **Client Secret**.
3. Use **Generate Code**. Set scopes (comma-separated, no spaces):

   ```
   ZohoBooks.contacts.READ,ZohoBooks.contacts.CREATE,ZohoBooks.estimates.READ,ZohoBooks.estimates.CREATE,ZohoBooks.estimates.UPDATE,ZohoBooks.settings.READ
   ```

4. Create the code (it is single-use and short-lived — about 3 minutes for a Self Client).

### 2. Paste into the plugin

In **Settings → Raghushree Zoho Books**:

- **Client ID** / **Client Secret** — from the Self Client.
- **Accounts URL** — your Zoho data-centre accounts URL. India = `https://accounts.zoho.in`.
- **API base** — the matching Books base. India = `https://www.zohoapis.in/books/v3`.
- **Organisation ID** — from Zoho Books → Settings → Organisation (or the Status screen will try to auto-fill it).
- Paste the **Generate Code** code into the *Authorize* box and click **Exchange code**. The plugin stores the refresh token server-side.

### 3. The Proforma Invoice template (in Zoho Books)

Zoho has no separate "proforma invoice" entity. A Quote *is* the proforma invoice.

1. In Zoho Books go to **Settings → PDF Templates → Quotes → new template**.
2. Under **Document Details**, enable **Show Document Title** and set the title to `Proforma Invoice`.
3. Save the template and copy its **Template ID** into the plugin's **PDF template ID** field.

### 4. Quote settings

- **Estimate number prefix** — default `PF` (e.g. `PF-123`).
- **Reference prefix** — default `RG`; combined with the order + payment reference for traceability.
- **Company name**, **Place of supply**, **Your GSTIN** — shown on the quote.
- **Email the quote** — sends the Quote to the customer from Zoho.
- **Confirmation page** — URL of a page containing the `[rgzb_confirm]` shortcode. The customer is sent here after a verified payment. The order ID is passed securely via a **cookie** (not a URL parameter), so enter just the plain page URL — no `__ORDER__` placeholder needed. This works reliably on all hosts, including those that strip query parameters via server-side redirects.

## Testing the whole flow

1. Keep **Test mode** ON in the plugin. Nothing is written to your real Zoho organisation; every API call is logged to **Status & logs** so you can see the exact payload.
2. In **Raghushree Payments** settings, set payment mode to **Test** and use your Razorpay test keys.
3. Create a page, add the shortcode `[rgzb_confirm]`, and set that page URL as the **Confirmation page**.
4. Place a test order on the site and pay with a Razorpay test card.
5. Watch the **Status & logs** screen: you should see the payload logged, then the order's **Zoho Quote** column in **Products → Payment Orders** moving `pending → processing → created_test`.
6. Open the confirmation page. Because test mode is on, the PDF link will not appear (no real document); once you turn **Test mode OFF** and repeat a test order, the real Quote is created, the PDF is downloaded to your uploads folder, and the confirmation page shows the **Download Proforma Invoice** button.

### Verify in Zoho Books

- Quotes → the new Quote appears, numbered `PF-<order>`.
- Its PDF is titled "Proforma Invoice".
- The customer email (if enabled) is sent from Zoho.

## What data is sent

Everything comes from the server-side order record (never the browser):

| Quote field | Source |
| --- | --- |
| Customer | first/last name, email, phone, address, city, state, pincode from the order |
| Line 1 | product name — option, qty 1, rate = product price, HSN if present |
| Line 2 | Shipping & handling, rate = shipping quote |
| Line 3 | GST line (product + shipping GST) so the Quote total equals the amount paid |
| Estimate number | `PF-<order_id>` (prefix configurable) |
| Reference number | `RG-<order_id>-<payment suffix>` |
| Date / expiry | today / +30 days (`yyyy-MM-dd`) |

## Notes

- **No tax invoice, no payment recorded in Books.** This creates a Quote only. The Razorpay payment is captured by your site, not by Zoho. If you later want the Quote to show as paid in Zoho, record a customer payment against it separately.
- **GST** is carried as a single line so the total matches. For proper CGST/SGST/IGST splitting on a real tax invoice, configure Zoho Books taxes and switch to the invoices endpoint later.
- **Retry:** failed orders show a **Retry** link in the Payment Orders list.
- **Token limits (Zoho):** the plugin caches one access token and refreshes on expiry, so it stays well within the per-refresh-token limits.
