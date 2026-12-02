# AMSVA Marketplace

A Bagisto-style eCommerce application — storefront **and** admin panel — rebuilt from
<https://github.com/bagisto/bagisto> using **only HTML, CSS, JavaScript, PHP and Bootstrap**.
No Laravel, no Composer packages, no build step: upload the folder to any PHP host and run the
installer.

* **Frontend:** Bootstrap 5.3.9 + Bootstrap Icons 1.13.2 (vendored in `assets/vendor/`), Poppins / DM Serif Display (shop), Inter (admin). Charts are hand-drawn on `<canvas>`.
* **Backend:** plain PHP 8.1+ (developed and verified on PHP 8.4). A 61-table schema with a thin PDO layer that runs on **SQLite** out of the box and on **MySQL 8** for hosting.
* **Naming:** every variable, function argument, CSS class, data attribute and session key is prefixed `amsva_` / `amsva-` (`AMSVA_` for constants).

---

## Table of contents

1. [Requirements](#requirements)
2. [Installation](#installation)
3. [Demo accounts & data](#demo-accounts--data)
4. [Features](#features)
5. [Project structure](#project-structure)
6. [Configuration (`config.php`)](#configuration-configphp)
7. [Deployment to a host](#deployment-to-a-host)
8. [Verification checklist used in the sandbox](#verification-checklist-used-in-the-sandbox)
9. [Security notes](#security-notes)

---

## Requirements

| | Minimum | Verified with |
|---|---|---|
| PHP | 8.1 (PDO + `pdo_sqlite` or `pdo_mysql`, `gd` optional, `mbstring` recommended) | 8.4.28 |
| Web server | Apache with `mod_rewrite` (`.htaccess` supplied) or nginx (snippet below) | php-wasm dev server (Apache rules written but not executed in the sandbox) |
| Database | SQLite 3 (file) **or** MySQL 8 / MariaDB 10.4+ | SQLite |

No Composer, Node, npm or any build tool is required.

## Installation

1. Copy the whole repository to the document root (or a sub-folder — the base URL is detected from the script location).
2. Make `storage/` writable by PHP (`chmod -R 775 storage` on shared hosting).
3. Open `http://your-domain/install.php` and click **Install now** (or run `php install.php` from the CLI).
   The installer creates every table, loads the demo catalogue and writes `storage/installed`.
4. Sign in to the admin panel at `/admin` and change the default password.

The installer locks itself once `storage/installed` exists. A destructive re-install from the
browser is only possible when `app.allow_reinstall` is `true` in `config.php`; from the CLI use
`php install.php --reset`. The seeder never duplicates rows into a database that already has
products or admin users.

### Switching to MySQL

Edit `config.php` → `db`:

```php
'driver'   => 'mysql',
'host'     => '127.0.0.1',
'port'     => 3306,
'database' => 'your_db',
'username' => 'your_user',
'password' => 'your_password',
```

Create an empty database (utf8mb4) and run the installer. The same schema definition is rendered
to MySQL DDL (`InnoDB`, `utf8mb4_unicode_ci`, unique keys) or SQLite DDL.

## Demo accounts & data

| Role | E-mail | Password |
|---|---|---|
| Admin | `admin@amsva.test` | `admin123` |
| Customer | `nimal@example.com` | `customer123` |
| Customer | `sarah@example.com` | `customer123` |

Seeded: 6 root categories (Electronics, Fashion, Home & Living, Books, Sports & Fitness, Beauty & Health) with sub-categories, 28 products incl. two configurables (iPhone 15 Pro with colour/storage variants, Nike Air Max 270 with colour/size variants), attribute families, tax categories/rates (8.25 %), flat-rate shipping ($10) and free shipping over $200, cart price rules (coupon **`WELCOME10`** = 10 % off orders ≥ $50, automatic free shipping), a catalog rule (Audio −5 %), CMS pages/blocks, 5 customers, ~26 historical orders spread over the last 60 days (so the dashboard charts have data), reviews, inventory source, locales, currencies, exchange rates, roles, e-mail templates.

E-mails are not sent anywhere: every message is appended to `storage/logs/mail.log` (order confirmation, invoice, shipment, refund, reset-password …).

## Features

### Storefront (Bagisto "Shop" package)
* Responsive header with mega-menu (3-level categories), search, compare, wishlist, account, cart badge, off-canvas mini cart and mobile drawer.
* Home: hero carousel (Bootstrap carousel), category tiles, featured / new product rails, promotional banners, perks strip, newsletter.
* Catalog: category pages with layered navigation (attributes incl. **variants' values of configurables**, price range), sort (position, name, price, newest), grid/list modes, 12/24/36/48 per page, pagination; search with search-term tracking; CMS-driven URL resolution for `/{slug}`.
* Product page: gallery, swatches, variant pricing/stock/sku per selection, qty stepper, add to cart / wishlist / compare, shipping estimator, tabs (description, additional info, reviews with rating histogram), related products, gift options.
* Cart: qty updates, remove, coupon apply/remove, shipping estimate, summary with discount/shipping/tax/grand total; persistent guest carts (session re-keyed on login).
* Checkout: address → shipping method → payment method → review, same-as-billing, saved addresses, gift message, guest checkout or create-account-during-checkout, order placement with stock decrement, coupons, taxes, order e-mail.
* Customer account: dashboard, profile, password, address book CRUD, orders + order view with invoices/shipments/refunds, wishlist, reviews, newsletter preference; login, register, forgot/reset password.
* Compare list, contact form, CMS pages (About us, Return policy, Privacy policy, Terms & conditions).
* JavaScript (`assets/js/shop.js`, no dependencies beyond Bootstrap bundle): add-to-cart, cart badge, qty steps, coupon, checkout step AJAX, variant selection, wishlist/compare, star picker, tabs, password toggle, scroll reveal, newsletter, confirmation dialogs, client-side validation.

### Admin panel (Bagisto "Admin" package)
* Login, dashboard with KPI cards, sales chart (canvas), order-status doughnut, top products, recent orders/customers, low-stock list.
* **Catalog:** products (grid with search/type/status filters, pagination, create/edit with images, categories picker, attribute values per family, inventories per source, configurable variants generator, price/special price/weight/SEO, guest-checkout flags), categories (tree + form), attributes, attribute families.
* **Sales:** orders (filter by status, search), order view (items, addresses, payment, totals, timeline), status update, cancel, comments with customer notification, invoices, shipments with tracking, credit memos (refunds), transactions; invoice/shipment/refund grids.
* **Customers:** customers grid + 360° view (addresses, orders, reviews, wishlist), customer groups, reviews.
* **Marketing:** cart rules, catalog rules, newsletter subscribers, e-mail templates, search terms, search synonyms.
* **Content:** CMS pages, CMS blocks.
* **Settings:** users, roles, tax categories, tax rates, locales, currencies, channels, inventory sources, exchange rates.
* **Appearance:** themes.
* Account page (name/e-mail/password), CSV export of orders/products/customers, flash messages, toasts, bulk select, confirm/copy helpers, toggle switches.

### Architecture
```
index.php                 front controller: routes (inline), admin auth gate, CSRF check, dispatch, 500 handler
install.php               installer (browser + CLI), locks itself after success
config.php                every tunable (app, db, store, catalog, shipping, payments, mail, security, paths)
app/Core/                 Config, Db (PDO), Router, Http (Request/Session/Cookie), Support (View/Helper/Flash), Auth, Catalog, Cart, Orders, Schema
app/Controllers/          BaseController, ShopController, AdminController, ResourceController (generic CRUD)
app/Config/               admin_resources.php — definitions for the ~25 generic admin sections
database/                 schema.php (table DSL → MySQL/SQLite DDL), Seed.php (demo data)
views/shop, views/admin   PHP templates with layouts/partials; views/errors/error.php
assets/                   css/{shop,admin}.css, js/{shop,admin}.js, img/, vendor/{bootstrap,bootstrap-icons}
storage/                  database/, uploads/, logs/, cache/, sessions/, installed
```

Every request flows `index.php → Router → Controller → Domain class (Catalog/Cart/Orders) → Db → View`.
All output is escaped with `View::e()`; every POST is CSRF-protected (`_token` field or `X-CSRF-TOKEN` header); passwords use `password_hash()`; sessions use HttpOnly + SameSite=Lax cookies with strict mode.

## Configuration (`config.php`)

| Key | Purpose |
|---|---|
| `app.name`, `app.tagline`, `app.timezone`, `app.debug` | Store identity, error verbosity (`false` in production), `app.allow_reinstall` |
| `db.*` | `driver` (`sqlite`/`mysql`), credentials, `sqlite` file path |
| `store.*` | base currency, default locale/channel, weight unit |
| `catalog.*` | products per page, per-page options, default sort, search min length, guest checkout, review login/approval, max image size |
| `shipping.*` | flat-rate carrier (price, per-order/per-unit), free-shipping threshold (a cart rule may override) |
| `payments.*` | methods offered at checkout: Cash On Delivery, Money Transfer, PayPal Standard, Stripe (sandbox/offline modes — no external SDKs) |
| `mail.*` | `transport: log` (append to `storage/logs/mail.log`) or `mail` (PHP `mail()`), from-address |
| `security.*` | session name/path/lifetime, CSRF header name, bcrypt cost |
| `paths.*` | root, storage, uploads, public asset path |

## Deployment to a host

### Apache
`.htaccess` is included: it blocks `app/`, `database/`, `views/`, `config.php`, `storage/{database,logs,sessions,cache}` and (once installed) `install.php`, serves real files directly, rewrites everything else to `index.php`, and adds basic security headers. `storage/{database,logs,sessions,cache}/.htaccess` deny direct access independently of the root rules.

Checklist:

1. Upload the repository (without `storage/database/*.sqlite`, `storage/sessions/*`, `storage/logs/*` if you clone from git — the installer creates them).
2. `chmod -R 775 storage`.
3. Visit `/install.php` → **Install now**.
4. Set `app.debug` to `false` (it ships `true` for the sandbox preview).
5. Optionally delete `install.php`.

### nginx
```nginx
server {
    root  /var/www/marketplace;
    index index.php;

    # never serve sources or private storage
    location ~ ^/(app|database|views|config\.php)(/|$) { return 403; }
    location ~ ^/storage/(database|logs|sessions|cache)(/|$) { return 403; }

    location / { try_files $uri $uri/ /index.php?$query_string; }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;   # adjust
    }
}
```

### Shared hosting without URL rewriting
The router reads the request path from `REQUEST_URI`; pretty URLs therefore need rewriting. If
rewriting is impossible, links of the form `/index.php?_route_=/category/electronics` are also
accepted (`Request::path()` understands `_route_`).

## Verification checklist used in the sandbox

Everything below was executed with `curl` against the app running on PHP 8.4 inside the sandbox
(`curl -b/-c` cookie jars, CSRF token extracted from the `<meta name="amsva-csrf-token">` tag),
and every response was scanned for PHP warnings/notices/deprecations:

* Installer: fresh install → marker written → locked; reset blocked; seeder does not duplicate.
* Storefront GET sweep (home, category with filters/sort/pagination/mode, search, product pages incl. configurable, cart, compare, CMS, contact, auth, account pages, 404s) → 200/302/403/404 as expected, zero PHP errors.
* AJAX: add to cart (simple + configurable variant, out-of-stock rejection), cart update/remove, coupon apply, shipping estimate, wishlist/compare, newsletter, checkout steps (address → shipping → payment → place) → JSON contracts.
* Full customer journeys: guest checkout, registered checkout (order placed, success page, account order view, admin order view, order e-mail logged), registration, password reset via token.
* Admin: login, dashboard, every grid page with search/status/type filters and pagination, product create/edit/delete, category create/delete, attribute family CRUD, order status/comment/cancel, invoice/shipment/refund creation, cart-rule toggle, account update, CSV exports (RFC-4180 output, no PHP 8.4 `fputcsv` deprecation).

## Security notes

* Change the demo passwords immediately after installation.
* Keep `app.debug` = `false` in production; errors are logged to the PHP error log and a generic page is shown.
* `install.php` is locked by the `storage/installed` marker (and forbidden by `.htaccess`); delete it for extra safety.
* Uploads are restricted to JPEG/PNG/GIF/WEBP (verified with `getimagesize()`), size-limited (`catalog.product_image_max_kb`), renamed and stored under `storage/uploads`.
* Sessions are stored server-side in `storage/sessions` (strict mode, HttpOnly, SameSite=Lax).
