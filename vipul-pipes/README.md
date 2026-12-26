# VIPUL Pipes (विपुल पाइप्स) — WordPress Theme

Consumer & farmer-facing WordPress theme for **VIPUL Pipes**, the agricultural and irrigation pipe brand of **Raghushree Plast Products Pvt. Ltd., Kanpur**. It is the sister theme of the Raghushree raw-materials theme (`../raghushree/`): same engine (products CPT, Product Master pricing, live Zoho stock, Shiprocket delivery estimate), different brand and a different purchase flow.

| | VIPUL Pipes site (this theme) | Raghushree site (`raghushree/`) |
| --- | --- | --- |
| Catalog | PVC Tubing · PVC Suction Pipes · Lay Flat Pipes · Industrial Hoses | Polymer granules & resin |
| Product page | quantity → price → delivery PIN → **Buy now** → **Razorpay** | quantity → price → delivery PIN → **Get quote** (Zoho Books quotation only) |
| Flow constant | `RAGHUSHREE_CHECKOUT_FLOW = 'pay'` (`functions.php`) | `'quote'` |
| Home page | The VIPUL brand experience (`front-page.php`) | Polymer home |

Function names keep the `raghushree_` prefix on purpose so the shared plugins work on both sites without changes.

## 1. Install (new domain)

1. **Appearance → Themes → Add New → Upload Theme** → upload the `vipul-pipes` folder as a ZIP and activate it. On activation the theme creates the pages *Home*, *Products*, *About VIPUL Pipes*, *Contact*, sets *Home* as the static front page, and — if the site has no products yet — installs the pipe catalog (4 categories, 11 products). Nothing is overwritten if pages or products already exist.
2. **Plugins → Add New → Upload Plugin** → install and activate the same plugin copies used on the Raghushree site (repository folder `plugin/`):
   - `raghushree-payments` (Payments & Orders, **0.4.0+** — reads the flow constant),
   - `raghushree-zoho-books` (**0.2.0+**),
   - `raghushree-zoho-stock` (**0.2.0+**, custom-kg quantity + live stock),
   - `raghushree-account` (customer sign-in, orders),
   - optionally `raghushree-product-access` (restricted Product Manager role).
3. **Settings → Permalinks** → *Post name* → Save.

## 2. Setup checklist (Appearance → VIPUL Pipes Setup)

The admin setup page has four cards; do them in order.

1. **Company & contact** — *Appearance → Customize → VIPUL Pipes Company & Contact*. Brand name defaults to **VIPUL Pipes**, legal name/address/phone/email default to the verified Raghushree Plast details. Set **"Raghushree Plast website URL"** (e.g. `https://raghushree.com`) to show the "Raghushree Plast" cross-link in the header button, mobile menu, footer and About page; leave empty to hide it.
2. **Pipe catalog** — created **automatically on activation** when the site has no products: the four pipe categories and their 11 products (`Vipul PVC Flexible & Garden Pipes`, `PVC Flexible Suction Pipe`, `Lay Flat Tubes`, `Oil Hoses`, …). If *Products → All Products* still shows 0, use the one-click **Install VIPUL pipe catalog now** button shown on that screen (or *Appearance → VIPUL Pipes Setup* / *Products → New Catalog Setup*). Then open each product → set a **Featured Image**, and in **Product Master** set the type (`pipe`), GST, HSN, packs/prices (or the ₹/kg tiers used by the custom-kg quantity selector).
   - **Every published product is shown** on the home page grid and the Products page — products you add yourself under *Products → Add New*, products in a new *Pipe Category* you create, and products with no category (grouped as "Other Pipes & Hoses"). Nothing is hidden by the installer; it is safe to run again.
   - The product's **Featured Image** is used on the home grid, the Products page and the pipe selector; without one, the category fallback image from *Customize → Product Card Fallback Images* is shown.
   - Category URLs use `/pipe-category/<slug>/`; the `polymer_cat=<slug>` filter parameter is kept for plugin compatibility.
3. **Online payment & shipping** — *Products → Payment & Shipping Setup*: Razorpay Key ID/Secret + webhook secret, Shiprocket API user, pickup PIN, **Flat rate ₹ per kg** (if the per-kg shipping mode is used), Zoho connection. Keep Razorpay in **Test mode** until the staging run below passes.
4. **Images** — *Appearance → Customize → VIPUL Pipes Page Images (Home & About)*: hero photo, official logo image, pipe-marking photos, product shots, application photos. Header/footer logos are built in (`assets/images/logo-default-334x88.png`, `logo-wht.png`); a Site Identity logo upload overrides the header one.

## 3. Test the paid flow (incognito window)

Product page → choose quantity (kg or pack) → price shown → enter delivery PIN → **Check** → total with GST + shipping → **Buy now** → delivery form → **Razorpay** test payment → confirmation page (`[rgzb_confirm]`) → order visible under **Products → Payment Orders** and the estimate in Zoho Books; the Zoho stock ledger shows the hold → paid transition.

## 4. What is different from the Raghushree theme

- `functions.php` — `RAGHUSHREE_CHECKOUT_FLOW = 'pay'`; includes `inc/vipul-pipes.php` (VIPUL data helpers, Customizer section for testimonials/videos, parent-site URL) instead of `inc/vipul-redirect.php`.
- `front-page.php` — the VIPUL brand experience: hero → brand recognition → products range → identification guide → applications → pipe selector → farmer trust & dealer support → purchase & enquiry hub. `page-templates/template-vipul-pipes.php` renders the same sections if a secondary landing page is ever needed.
- `page-templates/template-about.php` + `template-parts/sections/about/vipul-about.php` — factual About page (legal entity, address, the four pipe families, how to buy) followed by the brand-recognition and trust sections. The polymer About/Home sections, GSAP story, shop coverflow and their assets are not shipped.
- `inc/catalog-v2.php` — pipes-only definitions; `raghushree_install_catalog_items()` is the idempotent installer (admin screen, activation seeder and the Products-list "no products yet" notice all call it); it never snapshots existing products as hidden "legacy" items (the Raghushree theme does, to hide its old polymer catalog). `inc/seed-data.php` — seeds pages (`vipul_pipes_seeded_v1`), auto-installs the catalog once on a product-less site (`vipul_pipes_catalog_seeded_v1`, also runs once on existing installs) and flushes rewrites once per `vipul_pipes_rewrite_version`.
- `inc/vipul-pipes.php` — `raghushree_get_vipul_products()` fetches *all* published products (cached per request) and maps each to a display category (`raghushree_vipul_product_category()`); `raghushree_vipul_catalog_categories()` builds the filter pills. `template-parts/sections/product/listing-content.php` is term-driven in the same way.
- `inc/image-placeholders.php` — `raghushree_render_image()` also accepts the legacy `( $slot, $post_id, $args )` call style; all VIPUL sections now use `( $slot, array( 'post_id' => …, 'size' => …, 'alt' => … ) )` so Featured Images, sizes and alt text are honoured.
- Trust & purchase sections (`trust-confidence.php`, `purchase-enquiry.php`) have their own styles in `assets/css/vipul-pipes.css` (trust pillars, voices/videos panels, dealer card, FAQ, action tiles); testimonials and videos only appear when configured in the Customizer, otherwise honest customer-facing placeholders are shown (admin hints only for users who can edit the theme).
- `header.php` / `footer.php` — VIPUL logos, pipe-range footer column, "Raghushree Plast" cross-link (only when the URL is configured). No VIPUL tooltip/entry button (this *is* the VIPUL site).
- `inc/seo-meta.php`, `inc/schema.php` — VIPUL titles/descriptions, `Brand` entity on the front page, `vipul_hero` as the default share image.
- Contact form (`template-parts/sections/contact/*`) — pipe-oriented enquiry types (`Find a VIPUL Pipes Dealer`, `Dealer / Distribution Enquiry`, `Request Product Information`, …) so the links from the home sections pre-select correctly; product list defaults to the pipe products.
- Customizer image panel — only the VIPUL, Contact, Catalogue, Header and Product-fallback groups are offered; legacy polymer slots stay resolvable but hidden.

## 5. Tests

`tests/vipul-theme-test.php` boots `functions.php` with WordPress stubs and checks the flow constant, the pipes-only catalog, branding defaults, Customizer wiring, product fetching (installed family + owner-created category + uncategorized product, Featured Image on cards, listing sidebar/grouping/filter), the image helper signatures, the trust/purchase markup + styles, and renders the header, footer, front page, Products page and About page (no notices, no polymer copy, cross-link only when configured). Run with `php tests/vipul-theme-test.php`.

The shared plugin tests live in `../raghushree/tests/` (`payment-flow-test.php`, `zoho-stock-flow-test.php`, `checkout-create-test.php` cover the paid flow this theme uses).
