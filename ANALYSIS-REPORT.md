# Repository Analysis — `raghushree-final-stock-`

> Branch: `arena/b7ede5b1-raghushree-final-stock` · single commit `1e07f78` ("first commit") · working tree clean.
> Analyzed statically (no PHP runtime in sandbox). 103 theme PHP files, 6 plugin PHP files, 27 test files.

## 1. What this project is

A **custom WordPress B2B theme** (`raghushree/`) for *Raghushree Plast Products Pvt. Ltd.* — an Indian manufacturer/exporter of thermoplastic polymers (PP, HDPE, LDPE, LLDPE, PVC, PET, recycled/reprocessed). It ships with **4 bundled plugins**:

| Plugin | Folder(s) | Purpose |
|---|---|---|
| `raghushree-account` | `plugin/…`, `raghushree/integrations/…` | Auth / account |
| `raghushree-payments` | `plugin/…`, `raghushree/integrations/…` | Razorpay orders, snapshots, webhook, manual orders |
| `raghushree-product-access` | `plugin/…`, `raghushree/integrations/…` | Admin workspace / product access |
| `raghushree-zoho-books` | `plugin/…`, `raghushree/integrations/…` | Zoho Books Quote (proforma invoice) after payment |

Flow: product page → Shiprocket **quote only** (no fulfilment) → Razorpay payment → `do_action('rgpay_order_paid')` → Zoho Books Quote created in background → customer sent to `[rgzb_confirm]` page. **README states the payment flow is NOT verified end-to-end on the live site; keep live checkout disabled until staging checks pass.**

## 2. Critical structural problem — `plugin/` is a redundant, partly-corrupted duplicate

The repo keeps the **same 4 plugins in two places**:

- `raghushree/integrations/<plugin>/` ← **canonical** (tests, docs and code-architecture all reference this path)
- `plugin/<plugin>/` ← **orphan copy**; nothing in the repo references `plugin/` (grep across .md/.php/.json found zero references)

Verification:
- `raghushree-account`, `raghushree-payments`, `raghushree-product-access` are **byte-for-byte identical** in both locations (`diff -rq` = no output).
- `raghushree-zoho-books` is **divergent and mangled** in `plugin/`:
  - It contains BOTH a top-level `raghushree-zoho-books.php` **and a nested `raghushree-zoho-books/raghushree-zoho-books.php`** (a plugin-inside-a-plugin — invalid for WordPress deployment).
  - Top-level `plugin/…/raghushree-zoho-books.php` is an **older** build than the canonical one: it is **missing the box-shadow** and still labels the detail **"Invoice"** instead of **"Proforma Invoice"**.
  - The nested copy also **differs** from the canonical one (different duplicate-contact / contact-person handling).

**Risk:** shipping both trees (or the wrong `plugin/` copy) deploys stale/incorrect code. Them being out of sync is exactly how a "works on my machine" regression ships.

## 3. Documentation ↔ code mismatches

### 3a. Order-ID passing mechanism (Zoho confirm page)
Actual code is **cookie-based**:
- `checkout.js` sets `document.cookie = 'rgzb_order_id=…; path=/; max-age=7200; SameSite=Lax'` and navigates to the plain confirm URL (any `__ORDER__` segment is explicitly stripped).
- `raghushree-zoho-books.php::rgzb_confirm_order_id()` resolves order from cookie → `?order=` → path segment, in that priority.

But **2 of 3 READMEs still document the old `__ORDER__` URL-placeholder method**:
- `raghushree/integrations/raghushree-zoho-books/README.md` → says "Use `__ORDER__` in the URL to have the order ID substituted."
- `plugin/raghushree-zoho-books/README.md` (top) → same outdated text.
- `plugin/raghushree-zoho-books/raghushree-zoho-books/README.md` (nested) → correctly says cookie.

### 3b. Missing build pipeline referenced by docs
`raghushree/docs/code-architecture/README.md` instructs: *"rebuilt from source with `python3 scripts/package-payment-plugin.py`"* and links `plugin-download/raghushree-payments.zip`. **Neither `scripts/` nor `plugin-download/` exists** anywhere in the repo (verified). The documented release/build step cannot be run as written.

### 3c. No dependency / ignore manifest
No `composer.json`, `package.json`, or `.gitignore` present. Fonts (`*.woff2`), `screenshot.png`, and `node_modules`/build artifacts are tracked implicitly; there is no declared build or install contract.

## 4. Code / test issues

- **Hardcoded dev-machine paths in tests.** `raghushree/tests/product-access-test.php` (lines 7–10) `require_once`s `/repo/integrations/…`, `/repo/inc/custom-post-types.php`, etc. Those absolute paths exist only on the original author's machine and will **fail on any other checkout**. Every other test correctly uses `__DIR__.'/../integrations/…'`.
- **Test/code drift on confirmation copy.** One README says "a copy has been sent" while the plugin comment notes the page must "never lie about 'a copy has been sent'" — the email copy is conditional on `$email`, so the rendered text is fine, but docs are inconsistent about behaviour.
- **Webhook ordering caveat (documented, not fixed):** an `order.paid` webhook arriving *before* its order row is saved may be acknowledged (HTTP 200) without recording payment. README flags reconciliation as still necessary.
- **Enqueue:** `product-checkout.php` correctly guards `rgzb_confirm_page_url()` with `function_exists()`, and the payments plugin self-enqueues `checkout.js` — so theme/plugin coupling is handled safely.

## 5. Verification status (from README, not yet independently confirmed)

- Payment flow **unverified** end-to-end with real merchant accounts.
- Shiprocket is hit in **production even when Razorpay is in Test mode** (per architecture README) — test-mode payments still consume the live courier API.
- Credentials stored in WordPress **without application-level encryption**.
- Commercial values (grade specs, MOQ, pack prices) intentionally left blank/unverified.

## 6. Recommendations (in priority order)

1. **Pick one source of truth for the plugins.** Keep `raghushree/integrations/` (it is what tests/docs use) and **delete the entire `plugin/` tree** — or, if `plugin/` is meant to be the deployable, delete `raghushree/integrations/` and repoint the 3 tests + docs. Do not keep both.
2. **Remove the nested `plugin/raghushree-zoho-books/raghushree-zoho-books/` folder** (plugin-inside-plugin); if `plugin/` is kept at all, also discard the stale top-level zoho copy in favour of the canonical one.
3. **Fix `raghushree/tests/product-access-test.php`** to use `__DIR__.'/../integrations/…'` and `__DIR__.'/../inc/…'` instead of `/repo/…`.
4. **Update the two outdated Zoho READMEs** to describe the cookie (`rgzb_order_id`) mechanism, matching the code and the nested README.
5. **Restore or remove the documented build pipeline** (`scripts/package-payment-plugin.py`, `plugin-download/`) — currently referenced but absent.
6. **Before enabling live checkout:** complete the staging/staging-live verification, confirm Shiprocket-vs-test-mode behaviour, and add the missing reconciliation for early webhooks.

---
*This is a static analysis. It has not executed any PHP, so runtime behaviour (signature verification, Zoho API success, cron delivery) is taken from code + docs and remains to be verified by the steps above.*
