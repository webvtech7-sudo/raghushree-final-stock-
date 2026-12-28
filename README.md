# raghushree-final-stock-

WordPress code for **Raghushree Plast Products Pvt. Ltd.** — two websites, one shared plugin engine.

| Folder | What it is |
| --- | --- |
| `raghushree/` | Theme for **raghushree.com** — polymer raw materials, **quote-only** (kg → price → delivery PIN → *Get quote*). Contains **no pipe catalog or pipe data**; see [`raghushree/README.md`](raghushree/README.md). |
| `vipul-pipes/` | Theme for the separate **VIPUL Pipes** website — pipe catalog with Razorpay checkout; see [`vipul-pipes/README.md`](vipul-pipes/README.md). |
| `plugin/` | The shared plugins used by both sites: Payments & Orders, Zoho Books, Zoho Stock (custom kg), Account, Product Access. |
| `downloads/` | Installable ZIPs built from the folders above (upload under **Appearance → Themes → Add New → Upload** / **Plugins → Add New → Upload**). |
| `ANALYSIS-REPORT.md` | Original code analysis. |

## Installable ZIPs (`downloads/`)

| ZIP | Install on |
| --- | --- |
| `raghushree.zip` | raghushree.com (theme) |
| `vipul-pipes.zip` | VIPUL Pipes site (theme) |
| `raghushree-payments.zip`, `raghushree-zoho-books.zip`, `raghushree-zoho-stock.zip`, `raghushree-account.zip`, `raghushree-product-access.zip` | both sites (plugins) |

Theme ZIPs exclude the `tests/` folders (and, for `raghushree/`, the `integrations/` plugin mirror — install the plugin ZIPs instead).

## Tests

Each theme and plugin ships standalone PHP smoke tests with mocked WordPress functions, e.g. `php raghushree/tests/clean-theme-test.php`, `php raghushree/tests/product-master-test.php`, `php vipul-pipes/tests/vipul-theme-test.php`. `raghushree/tests/product-access-test.php` and the `*.js` browser tests need a real WordPress install / Playwright.
