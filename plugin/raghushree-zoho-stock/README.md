# Raghushree Zoho Stock & Custom Quantity

Replaces the fixed **5 / 10 / 15 / 20 / 25 kg dropdown** on polymer products with a **custom kg input** that is checked **live against Zoho Books / Zoho Inventory stock**.

- Zoho has 100 kg of *Off grade* → a customer typing **110 kg** is told "Only 100 kg available right now" and cannot order.
- **100 kg or less** → quoted, paid through the existing Razorpay checkout, confirmed on the existing confirmation page, proforma invoice created by the Zoho Books plugin as before.
- After payment the quantity is **committed in Zoho** as a confirmed **Sales Order** (so Zoho's "available for sale" drops), and held locally until that happens so two customers cannot both buy the last bag.
- The old **"30 kg or more? Contact us for a custom quote"** note is gone on these products. There is no upper limit other than stock (and an optional per-order cap).

No theme files are changed. Everything is a plugin that steps in front of the theme's quote handler and the payments plugin's checkout handler **only** for custom quantities; fixed packs, pipes and free samples behave exactly as before.

## Two flows (0.2.0+)

The plugin follows the theme's `RAGHUSHREE_CHECKOUT_FLOW` constant (read through the payments plugin 0.4.0+):

| Site | Flow | Custom-kg behaviour |
| --- | --- | --- |
| VIPUL Pipes (`vipul-pipes` theme) | `pay` | As described above: quote → Razorpay checkout → local hold → paid → Zoho sales order. |
| Raghushree raw materials (`raghushree` theme) | `quote` | Same live stock check and delivery estimate, but the delivery form calls `rgpay_request_quote`; the plugin's `rgzs_quote_request_intercept` re-validates stock and saves the quantity on the order (`_rgzs_custom.flow = quote`). **No hold, no Razorpay, no sales order** — the Zoho Books plugin creates the quotation immediately. |

## Requirements

| Needs | Why |
| --- | --- |
| `raghushree-payments` (Razorpay checkout) | Orders are created in its `rgpay_order` format; verification, webhook, Payment Orders screen and the account dashboard work unchanged. |
| `raghushree-zoho-books` | Supplies the Zoho OAuth connection (one authorisation for both plugins) and the customer-contact helpers reused for the sales order. |
| Theme ≥ GST-pricing version | Uses `raghushree_product_commerce()`, `raghushree_tax_paise()` and the Shiprocket helpers. |
| Zoho items with **inventory tracking** | Items without stock figures are refused (fail closed). |

## Setup

1. **Activate** the plugin (after the two plugins above).
2. **Re-authorise Zoho once with extra scopes.** The existing Zoho Books authorisation only covers contacts and estimates. In the Zoho API Console → your Self Client → *Generate Code* with:

   ```
   ZohoBooks.contacts.READ,ZohoBooks.contacts.CREATE,ZohoBooks.contacts.UPDATE,ZohoBooks.estimates.READ,ZohoBooks.estimates.CREATE,ZohoBooks.estimates.UPDATE,ZohoBooks.settings.READ,ZohoBooks.items.READ,ZohoBooks.salesorders.READ,ZohoBooks.salesorders.CREATE,ZohoBooks.salesorders.UPDATE
   ```

   On **Settings → Raghushree Zoho Books** click *Revoke and re-authorize*, paste the new code and click *Exchange code*. Both plugins share the refreshed token from then on. (Zoho error code 57 in the log means this step is still pending.)
3. **Products → Custom Quantity** (under the Products menu in the admin sidebar): tick *Enable*, set the quantity rules, the **flat ₹/kg freight** fallback and check the Status table shows everything green. Use *Test an item ID* to see a live stock figure.
4. **Map each product**: edit the product → *Custom Quantity — Zoho Stock* box → search the Zoho item by name, pick it, set **kg per Zoho unit** (1 if the item is tracked in kg, 25 for 25-kg bags, 1000 for MT), optionally a WordPress price per kg (otherwise the Product Master pack prices, then the Zoho selling price, are used — the box shows which one applies). Keep **at least one pack enabled in Product Master** — the theme only renders the order form when a pack is enabled, and the largest pack's measurements size the courier quote.
5. Visit the product page: the dropdown is replaced by **Quantity (kg)** with *Available now: 100 kg*.

## How the numbers work

| Value | Source |
| --- | --- |
| Available kg | Zoho item (`available_for_sale_stock`, most conservative of accounting/physical by default; configurable field and warehouse) × kg-per-unit − local holds |
| Price | Product's *Price per kg* if set; otherwise (by the *Price per kg* setting) **Product Master pack prices first** (5 kg at ₹1000 → ₹200/kg; several enabled packs become volume tiers, e.g. 25 kg at ₹4500 → ₹180/kg from 25 kg) and then the Zoho item's selling rate ÷ kg-per-unit. × kg, rounded to the paise. The page shows the ₹/kg, the kg and the total live as the quantity changes |
| Product GST | Product Master GST % (basis points) exactly as for fixed packs |
| Shipping | *Shiprocket live rate, then flat ₹/kg* (default), *flat ₹/kg only*, or *none*. Shiprocket is asked for one consignment first (largest configured pack scaled to the quantity); when no courier takes that weight — B2C couriers stop around 25–30 kg per package — the order is quoted as **one parcel per bag** (30 kg = a 25 kg bag + a 5 kg bag, 110 kg = 4 × 25 kg + 10 kg) and the per-parcel rates are added. Only then the flat ₹/kg. 18% GST on shipping as before |
| Order total | product + product GST + shipping + shipping GST — all computed server-side and re-verified at checkout start |

Stock is read from Zoho **fresh** at quote time and again at checkout start; product-page displays use a short cache (30 s default) and refresh in the browser.

## Holds and Zoho sync

| Moment | What happens |
| --- | --- |
| Checkout started | Quantity held for *pending minutes* (30). A customer who abandons Razorpay and starts again releases their own earlier hold automatically. |
| Payment confirmed (`rgpay_order_paid`) | Hold becomes *paid* for *reserve hours* (72). With *After payment = Sales Order*, a Zoho Sales Order is created for the customer (same contact as the proforma) with the item, quantity in Zoho units, rate, freight and HSN, then confirmed (`/status/open`, falling back to `/status/confirmed`). Once confirmed the local hold is released because Zoho now shows the deduction. |
| Sales order fails or stays draft | Hold stays; the error is shown on **Products → Custom Quantity** with *Create / confirm sales order* retry and *Mark synced manually*. |
| Zoho Books plugin in **test mode** | Stock is still read live, but no sales order is written; quantities are held locally only. |
| *After payment = Nothing* | Nothing is written to Zoho; you reduce stock yourself and click *Mark synced manually* (or let the hold expire). |

GST on the Zoho Sales Order follows the item's tax configuration in Zoho (the plugin sends `is_inclusive_tax = false`); the amount actually paid is in the sales-order notes.

## Front-end behaviour

`custom-kg.js` loads after the theme's `shipping-quote.js`, swaps the `<select>` for a number input with +/− buttons and a stock line, keeps the hidden `option` field in the `custom_<grams>g` form the server expects, and intercepts the quote submit at document capture so the theme's handler never runs for custom quantities. It still calls the account gate (`rgaccGate`) and dispatches the same `raghushree:quote` / `raghushree:quote-invalid` events that `checkout.js` listens for. If a product also has a free sample enabled, the *Order free sample instead* checkbox hands that submission back to the theme's unchanged sample flow.

## Tests

```bash
php tests/zoho-stock-test.php        # parsing, pricing, stock-field extraction, ledger maths, shipping modes
php tests/zoho-stock-flow-test.php   # quote → block at 110 kg → quote 100 kg → checkout → hold → paid → Zoho sales order
php tests/zoho-stock-quote-test.php  # quote-only site: quotation saved with the custom quantity, no hold, no Razorpay, stale/over-stock requests refused
```

## Not covered / verify on staging

- Shiprocket courier availability varies by PIN; set the flat ₹/kg fallback so orders always get a price even when no courier serves a bag to that PIN. When a quote fails, logged-in admins see the Shiprocket reason appended to the message.
- Zoho organisations differ (Books-only vs Inventory, accounting vs physical stock mode, multi-warehouse). Confirm the *Stock figure* setting matches how your team counts sellable stock.
- Like the rest of the checkout, run a test-mode order end-to-end on the deployed site before enabling live payments.
