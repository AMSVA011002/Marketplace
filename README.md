# AMSVA Marketplace

A Bagisto-style eCommerce application — storefront **and** admin panel — rebuilt from
<https://github.com/bagisto/bagisto> using **only HTML, CSS, JavaScript, PHP and Bootstrap**.
No Laravel, no Composer packages, no build step: deploy to a compatible PHP host and run the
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
| PHP | 8.1 (PDO + `pdo_sqlite` or `pdo_mysql`, `gd` optional, `mbstring` recommended) | PHP-Wasm 8.1 and 8.4 (SQLite) |
| Web server | Apache with `mod_rewrite` (`.htaccess` supplied) or nginx (snippet below) | php-wasm dev server (Apache rules written but not executed in the sandbox) |
| Database | SQLite 3 (file) **or** MySQL 8 / MariaDB 10.4+ | SQLite |

No Composer, Node, npm or any build tool is required.

## Installation

1. Upload the repository to your PHP host, enable HTTPS, and make `storage/` plus the three catalog upload directories under `assets/img/` writable by PHP. Protect the installer from other visitors until setup is complete.
2. For MySQL / MariaDB, create a **new empty database** and database user in your host's control panel first. SQLite needs no database server.
3. Open your site's root URL (it redirects to `/install.php` on a fresh installation), or open `/install.php` directly. Enter your store name, tagline, timezone, database type and connection details, email sender and delivery method, and a new administrator name, email and password. For SQLite, choose a filename; it is stored in `storage/database/`. MySQL uses host, port, database, username, password and an optional socket.
4. Click **Install now**. The installer creates the schema and demo data, saves the settings and locks itself. Sign in at `/admin` with the administrator credentials you entered.

The application supports SQLite and MySQL / MariaDB through PDO; **Microsoft SQL Server is not supported**. The MySQL PDO extension must be enabled on the host. The installer will refuse to install over existing Marketplace tables; use a fresh database instead. After an interrupted installation, remove the incomplete tables or create a new empty database before retrying.

Settings are stored in `storage/config/settings.php`, not in the tracked `config.php`. The file contains database credentials: do not commit, share or publish it. The installer generates a unique application key. Apache deny rules are supplied; nginx users must apply the private-storage rules below. Ensure the web server cannot serve private storage, restrict filesystem access and back up the file securely with the database. Installation does not modify existing installations.

**Demo data is installed:** fresh installations create disabled sample customers with random passwords, plus sample products, orders, promotions, shipping and tax defaults. Existing installations are not automatically changed and may still contain active customers with the old known demo password. Inventory and remove demo data safely and review all defaults before production. Mail defaults to logging; select PHP `mail()` only if your host is configured for delivery. No SMTP integration is provided.

### Command-line installation

The CLI reads `AMSVA_` environment variables rather than accepting passwords in command-line arguments. Supply at least the administrator details below (avoid putting secrets into shell history or a shared process environment):

```sh
export AMSVA_ADMIN_NAME='Store Administrator'
export AMSVA_ADMIN_EMAIL='admin@example.com'
# Set AMSVA_ADMIN_PASSWORD securely in your environment (12–72 bytes).
php install.php
```

Optional environment settings are `AMSVA_STORE_NAME`, `AMSVA_TAGLINE`, `AMSVA_TIMEZONE`, `AMSVA_DRIVER` (`sqlite` or `mysql`), `AMSVA_SQLITE_FILE`, `AMSVA_DB_HOST`, `AMSVA_DB_PORT`, `AMSVA_DB_NAME`, `AMSVA_DB_USER`, `AMSVA_DB_PASSWORD`, `AMSVA_DB_SOCKET`, `AMSVA_MAIL_TRANSPORT` (`log` or `mail`), `AMSVA_MAIL_FROM`, and `AMSVA_MAIL_NAME`. Unspecified fields use the defaults from `config.php` or the installed settings.

The marker `storage/installed` locks the browser installer. A destructive CLI reinstall requires `php install.php --reset` and new administrator environment variables; it drops Marketplace tables in the selected database. Back up first. Browser reinstallation is disabled by default and may also be blocked by Apache.

**Database security:** database encryption at rest must be enabled and verified with the hosting provider; this repository does not enable it. Remote MySQL can be configured to require verified TLS. See [DATABASE_SECURITY.md](DATABASE_SECURITY.md) for the threat model, setup, backup encryption and limitations.

## Demo accounts & data

| Role | E-mail | Password |
|---|---|---|
| Admin | Set during installation | Set during installation |
| Sample customers | Demo addresses | Disabled with random passwords on fresh installs |

**Existing installs:** old sample customers may still be active with the known password `customer123`; inspect and disable/remove demo accounts explicitly after a backup. Do not blindly disable accounts belonging to real customers.

Seeded: 6 root categories (Electronics, Fashion, Home & Living, Books, Sports & Fitness, Beauty & Health) with sub-categories, 28 products incl. two configurables (iPhone 15 Pro with colour/storage variants, Nike Air Max 270 with colour/size variants), attribute families, tax categories/rates (8.25 %), flat-rate shipping ($10) and free shipping over $200, cart price rules (coupon **`WELCOME10`** = 10 % off orders ≥ $50, automatic free shipping), a catalog rule (Audio −5 %), CMS pages/blocks, 5 customers, ~26 historical orders spread over the last 60 days (so the dashboard charts have data), reviews, inventory source, locales, currencies, exchange rates, roles, e-mail templates.

By default e-mails are appended to `storage/logs/mail.log`; if PHP `mail()` is selected, the host handles delivery.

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
config.php                default settings (host-specific overrides in storage/config/settings.php)
app/Core/                 Config, Db (PDO), Router, Http (Request/Session/Cookie), Support (View/Helper/Flash), Auth, Catalog, Cart, Orders, Schema
app/Controllers/          BaseController, ShopController, AdminController, ResourceController (generic CRUD)
app/Config/               admin_resources.php — definitions for the ~25 generic admin sections
database/                 schema.php (table DSL → MySQL/SQLite DDL), Seed.php (demo data)
views/shop, views/admin   PHP templates with layouts/partials; views/errors/error.php
assets/                   css/{shop,admin}.css, js/{shop,admin}.js, img/, vendor/{bootstrap,bootstrap-icons}
storage/                  config/, database/, uploads/, logs/, cache/, sessions/, installed
```

Every request flows `index.php → Router → Controller → Domain class (Catalog/Cart/Orders) → Db → View`.
The application uses server-side output escaping in many views, POST CSRF tokens (`_token` field or `X-CSRF-TOKEN` header), password hashing, and HttpOnly + SameSite=Lax session cookies with strict mode. These do not establish complete security coverage; see [SECURITY_DETAILS.md](SECURITY_DETAILS.md) for implemented controls, limitations, and deployment requirements.

## Configuration (`config.php`)

The installer collects the main deployment settings. Remaining advanced defaults are defined in `config.php`; values saved by the installer override matching defaults.

| Key | Purpose |
|---|---|
| `app.name`, `app.tagline`, `app.timezone`, `app.debug` | Store identity, error verbosity (`false` in production), `app.allow_reinstall` |
| `db.*` | `driver` (`sqlite`/`mysql`), credentials, `sqlite` file path |
| `store.*` | base currency, default locale/channel, weight unit; optional `store.contact.address`, `store.contact.phone` and `store.contact.email` for the footer |
| `catalog.*` | products per page, per-page options, default sort, search min length, guest checkout, review login/approval (catalog uploads enforce their own strict 2 MiB limit) |
| `shipping.*` | flat-rate carrier (price, per-order/per-unit), free-shipping threshold (a cart rule may override) |
| `payments.*` | Cash On Delivery and Money Transfer (offline only); PayPal and Stripe placeholders are blocked pending a real verified integration |
| `mail.*` | `transport: log` (append to `storage/logs/mail.log`) or `mail` (PHP `mail()`), from-address |
| `security.*` | session name/path/lifetime, CSRF header name, bcrypt cost |
| `paths.*` | root, storage, uploads, public asset path |

To display store contact details in the footer, set `store.contact.address`, `store.contact.phone` and `store.contact.email` in the host's private `storage/config/settings.php` (inside its `store` array). Leave any unknown values blank; when none are set, the footer links to the contact page instead. Back up the settings file before editing it and do not commit it. Footer checks: `php tests/footer.test.php` and, with `puppeteer-core` installed outside the repository, `NODE_PATH=<node_modules-path> CHROME_PATH=<chromium-executable> node tests/footer-browser.test.js <installed-storefront-url>`.

## Deployment to a host

### Protecting server-side source

A visitor can always inspect the HTML, CSS, JavaScript and images delivered to their browser, and a hosting administrator with filesystem access can read server-side PHP. Minification or obfuscation cannot prevent reverse engineering, and a public Git repository is itself accessible to anyone. Do not put secrets or proprietary decisions in browser-side code. Keep this repository private if source confidentiality is important.

**Preferred deployment: set the web server document root to `<project>/public`**, not the project root. The PHP entry points in `public/` load the rest of the application from its parent, which must not be web-accessible. The tracked relative symlinks `public/assets` → `../assets` and `public/storage/uploads` → `../../storage/uploads` expose only public assets and legacy images while preserving the paths used by catalog uploads. Deploy using a method that preserves symlinks, and make sure the server can follow these links. Never place secrets, backups or scripts in those public asset directories. Keep the project directory and symlinks writable only by trusted deployers; the PHP user needs write access only to the required runtime storage and catalog-image directories.

### Apache

1. Upload the project **outside** the public document root, preserving `public/.htaccess`, symlinks and the private `storage/*/.htaccess` files. Set the site's document root to the project's `public/` directory. Do not copy existing development database, sessions, logs, installed marker or private settings into a fresh installation.
2. Enable PHP 8.1+, `mod_rewrite`, and `.htaccess` overrides for rewrite and `DirectoryIndex` (`AllowOverride` with `FileInfo` and `Indexes`, or `All`). Allow `FollowSymLinks` for the public links. Disable directory listing in the virtual host and deny access to the parent project from all other virtual hosts and aliases. Never enable PHP execution in asset/upload locations; the included rewrite rules also reject non-static extensions, but only when overrides are active. Confirm PHP is correctly executed, not served as source. Shared hosts that cannot set a document root, preserve symlinks or allow these rules need equivalent host-level configuration; otherwise do not deploy sensitive data there.
3. Make `storage/` and `assets/img/products`, `assets/img/categories`, `assets/img/brands` writable by the PHP user with least-privilege ownership and permissions. Do not make project code or symlinks writable by the web process.
4. Visit `/install.php` to install. The installer refuses reinstallation by default after installation; remove `public/install.php` after setup or block it in the host, and keep `app.allow_reinstall` false. Keep `app.debug` false. Configure HTTPS and the other controls in [SECURITY_DETAILS.md](SECURITY_DETAILS.md).
5. Before adding real credentials or data, verify public CSS/images still load and direct requests for `/app/Core/Auth.php`, `/config.php`, `/.git/HEAD`, `/storage/config/settings.php`, `/README.md`, and `/tests/security.test.php` are 403 or 404, never source or a download. Check that arbitrary files and executable scripts in the public asset directories cannot be retrieved or run. `node tests/source-protection-http.test.js <disposable-installed-site-url>` provides a non-destructive external smoke test. The smoke test alone cannot prove that a non-existent file would be blocked. On a disposable host, also create harmless canary files (including a `.php` script with a unique marker) in each writable public upload directory and verify they cannot be read or executed; remove the canaries afterwards. Test the actual virtual host and reverse proxy; a local application test cannot verify web-server rules.

The root `.htaccess` remains as a compatibility defense for existing project-root hosts, but it is weaker than a separate public document root and depends on Apache honoring overrides. Remove Git metadata, development tests, documentation, backups and deployment artifacts from publicly reachable paths regardless of rewrite rules.

Configure PHP `upload_max_filesize` to at least `2M`, `post_max_size` above `40M`, and `max_file_uploads` to at least `20` to permit twenty images per product. The application rejects each image at or above 2 MiB and rejects totals over 20. PHP/web-server limits can reject or truncate a request before the application receives it; account for multipart overhead and set the web-server body limit accordingly.

For a practical MySQL/cPanel checklist, including schema upgrades, reduced runtime privileges and host-side tests, see [CPANEL_DEPLOYMENT.md](CPANEL_DEPLOYMENT.md). These steps do not establish production readiness.

### nginx

Example for a site at the host root. Replace the root and PHP-FPM socket; do not expose the project parent in another server or alias. nginx must be able to follow the two public symlinks. Apply TLS, host validation and other production controls separately.

```nginx
server {
    root /var/www/marketplace/public;
    index index.php;
    autoindex off;

    # Deny hidden files before matching static asset locations.
    location ~ (^|/)\. { return 404; }
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    # Remove or block this location after installation.
    location = /install.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root/install.php;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    # No generic PHP handler: only the two exact entry points execute PHP.
    # Catalog image uploads are raster only; legacy seeded SVGs stay available.
    location ~* ^/assets/img/(products|categories|brands)/.+\.(jpg|jpeg|png|gif|webp)$ {
        try_files $uri =404;
        add_header X-Content-Type-Options nosniff always;
    }
    location ~* ^/assets/img/(products|categories|brands)(/|$) { return 404; }
    location ~* ^/storage/uploads/.+\.(jpg|jpeg|png|gif|webp|svg)$ {
        try_files $uri =404;
        add_header X-Content-Type-Options nosniff always;
    }
    location ~* ^/storage/uploads(/|$) { return 404; }
    location ~* ^/assets/.+\.(css|js|jpg|jpeg|png|gif|webp|svg|ico|woff|woff2)$ {
        try_files $uri =404;
        add_header X-Content-Type-Options nosniff always;
    }
    location ~* ^/assets(/|$) { return 404; }
    location / { rewrite ^ /index.php last; }
}
```

After changing configuration, validate nginx syntax and externally verify the paths above on the real host. This snippet is not tested in nginx in the sandbox; PHP, rewrites, symlinks, MIME types and access controls need host-side testing.

### URL rewriting is required

The generated links use pretty URLs. Apache must allow the supplied rewrite rules, or nginx must use the equivalent rewrite configuration above. The `_route_` query parameter does not select a route; direct `/index.php?_route_=` fallback is no longer supported. Do not trust client-supplied rewrite headers.

### Troubleshooting hosting

* **HTTP 500 before the installer appears:** select PHP 8.1 or newer, check the hosting PHP/Apache error log, and ensure the host permits the directives in `.htaccess`. Verify the document root points to the uploaded project’s `public/` directory and that hidden files were uploaded.
* **Installer reports a PHP extension or storage problem:** enable PDO, PDO SQLite or PDO MySQL, JSON, Filter, Ctype and Session in the hosting PHP settings. Ensure the PHP user can write every directory under `storage/`; the installer reports unwritable paths. Enable cookies for the setup session.
* **Database connection failed:** create a new empty MySQL/MariaDB database and user first, grant that user access, and use the host, port, database name and credentials provided by the host. The SQLite option does not require a database server. SQL Server is not supported.
* **Installation fails while creating tables or loading data:** check the private PHP error log for an `AMSVA installer` entry. An interrupted installation may leave partial tables; use a new empty database before retrying. Never drop an existing store's tables without a backup.
* **Home works but other URLs return 404:** enable URL rewriting and confirm the document root and `.htaccess` overrides, or apply the nginx configuration above.
* **Installer says already installed:** `storage/installed` locks installation. Do not remove it on an existing store; for a new deployment, do not upload runtime files from another installation.

If asking for help, share the hosting provider, PHP version, web server, database type, failing URL and the error text or a **sanitized** log excerpt. Never share passwords, database credentials, application keys or the private configuration file.

## Verification checklist used in the sandbox

A fresh SQLite install, installer redirect and basic storefront were also exercised on PHP-Wasm 8.1. An optional non-destructive check for a **fresh, disposable** test site is `node tests/deployment.test.js http://127.0.0.1:8083/`; it is a development test, not a deployment dependency. The private-storage check tests the server's configuration and does not prove that a different hosting provider is secure.

Everything below was executed with `curl` against the app running on PHP 8.4 inside the sandbox
(`curl -b/-c` cookie jars, CSRF token extracted from the `<meta name="amsva-csrf-token">` tag),
and every response was scanned for PHP warnings/notices/deprecations:

* Installer: fresh install → marker written → locked; reset blocked; seeder does not duplicate.
* Storefront GET sweep (home, category with filters/sort/pagination/mode, search, product pages incl. configurable, cart, compare, CMS, contact, auth, account pages, 404s) → 200/302/403/404 as expected, zero PHP errors.
* AJAX: add to cart (simple + configurable variant, out-of-stock rejection), cart update/remove, coupon apply, shipping estimate, wishlist/compare, newsletter, checkout steps (address → shipping → payment → place) → JSON contracts.
* Full customer journeys: guest checkout, registered checkout (order placed, success page, account order view, admin order view, order e-mail logged), registration, password reset via token (recovery now requires HTTPS and real mail delivery; see SECURITY_DETAILS.md).
* Admin: login, dashboard, every grid page with search/status/type filters and pagination, product create/edit/delete, category create/delete, attribute family CRUD, order status/comment/cancel, invoice/shipment/refund creation, cart-rule toggle, account update, CSV exports (RFC-4180 output, no PHP 8.4 `fputcsv` deprecation).

## Security notes

* Remove or disable demo customer accounts and review demo data before using the store in production; existing installations may retain known demo credentials. The administrator password is chosen during setup.
* Keep `app.debug` = `false` in production; errors are logged to the PHP error log and a generic page is shown.
* `install.php` is locked by the `storage/installed` marker (and forbidden by `.htaccess`); delete it for extra safety.
* Guest order confirmations are available only to the ordering session; registered customers can view their own orders. Password or email changes invalidate customer sessions and pending recovery links. Email addresses are not yet verified.
* PayPal and Stripe checkout placeholders are disabled even if configured; only enabled offline payment methods can be used. Manual admin payment records are not proof of a provider capture.
* New catalog uploads accept JPEG/PNG/GIF/WEBP only, verify image contents and must be strictly smaller than 2 MiB. They are stored under `assets/img` and must be served as static images only, with no script execution. Existing legacy images continue to resolve from `storage/uploads`.
* Sessions are stored server-side in `storage/sessions` (strict mode, HttpOnly, SameSite=Lax).

## Finance workspace

On a new installation the finance table and **Finance Manager**, **Finance Executive** and **Finance Assistant** roles are created automatically. On an existing installation, take and verify a backup first, sign in as Administrator, open **Finance** and select **Initialise finance**. This creates the journal table and missing roles without deleting existing data; the setup can be repeated. An existing role using one of the reserved finance names becomes finance-restricted. The administrator assigns users to these roles under Settings → Users. The three finance roles currently have the same finance permissions, including tax changes and reversals; they cannot access other admin sections, except their own account and logout. Only an active Administrator or active finance user can access finance. User and role management is restricted to Administrator, and the system roles cannot be changed or removed through the UI. This is not a general overhaul of permissions in the rest of the admin.

### Reports and cash

The overview compares today, the last 7 days, the last 30 days, or a custom inclusive range of up to 366 days with the preceding equal-length period. Values are filtered to the configured base currency; there is no exchange-rate conversion. The journal starts empty: enter an opening balance and only actual receipts and payments, including purchases, operating expenses, tax payments and refunds. Use references and reconcile with bank statements; the system cannot detect duplicate payments or automatically reconcile a bank or gateway. Entries cannot be edited or deleted: reverse mistakes with a dated opposing entry and record the correction. The journal CSV export covers the selected date range and currency.

Net invoiced sales and tax come from invoice and credit-memo snapshots, **not** order status or proof of payment. The operating result is a mixed-basis management estimate: invoiced sales less credit notes, plus recorded other income, less cash-paid purchases and operating expenses. Purchases are period costs, not inventory-adjusted cost of goods sold. It is not a double-entry ledger, balance sheet, audited profit and loss statement, or accrual-based account; payables, receivables, depreciation, inventory valuation and approval workflows are not provided. Cash position is the sum of manually recorded cash movements through the end date, not a verified bank balance. Net invoiced tax and recorded tax payments are activity figures, not a tax liability or return.

### Sri Lankan currency and tax

For a new Sri Lankan store choose **LKR** and **Asia/Colombo** in the installer before recording real prices and transactions. Sample catalog prices, historic orders, US/UK tax rates and exchange rates are demo data, not converted local prices or current tax guidance. Existing store base currency is the installed `store.base_currency` setting; changing it later does not convert prior prices, orders or journal entries. Back up and consult an accountant before migrating a live store's currency.

Finance → Taxes creates categories and a rate mapped to a category and two-letter country code (use `LK` for Sri Lanka). An administrator assigns product tax categories in the catalog. Checkout uses the latest matching country-specific rate for a product's category, falling back to a country-neutral rate; it refreshes the rate for the shipping address, or billing address when shipping is the same. Existing order snapshots are unchanged by later rate edits. This simplified engine applies **one** rate, not multiple or compound taxes, and does not handle effective dates, thresholds, exemptions, input credits, returns or statutory filing. No Sri Lankan rates or compliance rules are preconfigured or asserted. Have a qualified Sri Lankan tax professional confirm VAT, SSCL, registration and applicability before enabling rates or taking orders; the current engine may not meet your requirements.

### Checks

Run `php tests/finance.test.php` with PDO SQLite for isolated calculation, period, setup and reversal checks, `php tests/admin-sidebar.test.php` for sidebar selection, and `node tests/icon-assets.test.js` for icon assets. An optional browser check for the sidebar is `NODE_PATH=<node_modules-path> CHROME_PATH=<chromium-executable> node tests/admin-sidebar-browser.test.js <installed-url> <admin-email> <password>` with `puppeteer-core` installed outside the repository and finance already initialised. `node tests/deployment.test.js <disposable-fresh-site-url>` checks installer security without installing. Verify finance access, transactions, tax calculations and host configuration on a disposable copy before deployment. The finance changes have been exercised against SQLite in a PHP-Wasm sandbox; MySQL/MariaDB and Apache still require verification on a real host.


## Catalog images, SKUs and brands

Fresh installations include the required catalog schema. For an existing store, back up the database and media, sign in as Administrator, open **Catalog → Brands** and choose **Upgrade catalog** before creating or editing products or brands. Setup adds brand tables and a unique SKU index; it refuses to proceed if existing SKUs collide case-insensitively. Resolve any duplicate legacy SKUs with an administrator after a backup; existing SKUs are never silently renamed. Database permissions must permit table and index creation. Product SKUs are generated on creation and remain immutable on edit; a database uniqueness constraint protects against collisions.

Products accept up to 20 images **in total**, each strictly under 2 MiB; categories and brands accept one image each. Uploads are verified JPEG, PNG, GIF or WEBP, not SVG. New product files are stored in `assets/img/products/<SKU>/`, category files in `assets/img/categories/<slug>/`, and brand files in `assets/img/brands/<brand-name-slug>.<extension>`. Category and brand names are normalized to safe slugs for paths. Brand names that normalize to the same filename are rejected. Changing a category slug or brand name moves its newly uploaded image to the new location. Existing images in `storage/uploads` are preserved and remain usable; they are not automatically migrated. Legacy products whose existing SKU contains unsafe path characters cannot receive new images until their SKU is safely migrated by an administrator.

Manage brands under Catalog → Brands; assign a brand on the product form. An assigned brand must be removed from all products before deletion. Uploaded images are runtime data, ignored by Git: include these three directories in backups and deployment transfers alongside the database and legacy `storage/uploads`. Ensure the PHP user can write the directories and the web server serves only the image formats there (never executes scripts or exposes temporary files). Disable directory listing. See the Apache rules and nginx example above.

Tests: `php tests/catalog.test.php` uses an in-memory SQLite database. `node tests/catalog-http.test.js <URL> --disposable <admin-email> <password>` creates catalog records and uploads files, so use it **only on a disposable installed copy** with catalog setup completed. Sandbox validation used SQLite/PHP-Wasm; Apache, nginx and real MySQL/MariaDB remain unverified.

### Customer social sign-in

Google, Facebook and X buttons are disabled until configured. The first successful sign-in with an unconnected provider creates a separate customer account with no email or password; the customer can add their name and contact email in My Account. They can optionally set a password there within ten minutes of a social sign-in. To connect a provider to an existing marketplace account, sign in to that account first and connect it under My Account using the account password. Connected providers can then be used to sign in or disconnected from the same page. If the customer chooses a provider first rather than linking it, a separate account is created; accounts are not automatically merged. Provider emails are not used for linking, and a provider identity can belong to only one customer. Instagram remains a social link, not a sign-in provider.

On the PHP host enable the cURL extension and configure each provider using **either** PHP/web-server environment variables **or** the private JSON file described below. Never commit credentials or paste them into support requests. Environment settings take priority: if either environment credential is set for a provider, both must be set there; they are not mixed with file credentials. Set these variables in the web server/PHP environment:

- `AMSVA_SOCIAL_BASE_URL`: canonical HTTPS storefront URL, including any installation subdirectory, e.g. `https://shop.example.com/store`. No trailing route, query or fragment. Configure HTTPS throughout; when this is set to HTTPS, the session cookie is Secure (HTTP access will not retain sessions).
- `AMSVA_SOCIAL_GOOGLE_CLIENT_ID` and `AMSVA_SOCIAL_GOOGLE_CLIENT_SECRET`
- `AMSVA_SOCIAL_FACEBOOK_CLIENT_ID` and `AMSVA_SOCIAL_FACEBOOK_CLIENT_SECRET`
- `AMSVA_SOCIAL_X_CLIENT_ID` and `AMSVA_SOCIAL_X_CLIENT_SECRET`

**Shared hosting alternative:** copy `docs/social-config.example.json` (or the prepared `docs/social-config.amsvatest.example.json` for `https://amsvatest.hstn.me`) to `storage/config/social.json` on the host, then privately enter the canonical HTTPS `base_url` and each provider's `client_id` and `client_secret` in the hosting file manager. Leave unwanted providers blank. This file is ignored by Git and is not included in releases; it must be owned/readable by the PHP user and not readable by other accounts. The web server must deny all access to `storage/config/`; verify that requesting `/storage/config/social.json` returns **403 before adding credentials**. If the hosting panel supports it, store the JSON **outside the web root** instead and point the PHP environment variable `AMSVA_SOCIAL_CONFIG_FILE` at its absolute path. Never put the file in a public assets folder. Restart PHP if your host caches configuration or environment changes.

After deploying this version, sign in as the full Administrator and open **Admin → My Account → Customer social sign-in setup**. This read-only panel checks the PHP process serving the website, shows whether cURL, the HTTPS base and each credential pair are present, identifies environment versus private-file precedence, checks social identity uniqueness and nullable customer email/password fields without changing data, and provides callback URLs without displaying credentials. “Locally configured” does not prove provider approval or a working login. If the panel is absent, deploy the updated code. Alternatively, run `php tools/social-check.php` on the host to show local configuration status and exact callback URLs without printing credentials. A configured status only confirms local settings; it does **not** verify provider approval, connectivity or a real sign-in. The web PHP process may have a different cURL extension or environment from the CLI. The buttons become available only when the web PHP process has cURL, a valid HTTPS URL and both credentials for the provider. Run `php tests/social-config.test.php`, `php tests/social-auth.test.php` and `php tests/social-provider-mock.test.php` for local regression checks. On a disposable installed copy configured with fake credentials and a fake HTTPS base, `node tests/social-start-http.test.js <disposable-url> <fake-https-base>` tests the redirects and state handling without contacting providers.

Set up a web/confidential OAuth application with each provider and register the exact callback URLs formed by appending `/customer/social/google/callback`, `/customer/social/facebook/callback`, and `/customer/social/x/callback` respectively to the canonical base URL. Configure Google OAuth consent, Meta Facebook Login (Graph API v25.0, `public_profile`) and X OAuth 2.0 (`users.read` and `tweet.read`); provider app review, access level, terms, limits or charges may apply. X needs a confidential client secret. Only configure providers you intend to use. Provider endpoints require outbound HTTPS and valid system CA certificates. On an existing installation run `php tools/security-upgrade.php` using migration privileges to create and verify the social identity table and its indexes before reducing database privileges; see `CPANEL_DEPLOYMENT.md`. If a table exists without its required unique indexes, the upgrade fails closed for administrator review. If the diagnostic still says the database is not ready after the upgrade, have a database administrator inspect the customer table and privileges; social-only accounts require `customers.email` and `customers.password` to accept NULL. The upgrade does not alter those legacy columns automatically. Back up and test any schema change before applying it. The table holds hashed provider subject IDs, not provider access tokens. Authorization uses a short-lived, single-use session state and PKCE for Google and X. Facebook uses its server-side code flow, app-secret proof and token inspection. Review provider policies and verify each provider end to end on the real HTTPS deployment before enabling for customers. Add appropriate rate limiting for login/link attempts at the web server or edge. If a configured provider still fails after redirecting, inspect the private PHP error log for `Social authentication failed`: transport failures contain only a cURL error number or HTTP status, never the provider URL, token or response. A 401/403 or provider error page generally requires checking credentials, app mode/permissions and exact redirect URI with that provider; never paste secrets, OAuth codes or access tokens into support requests. The application does not configure provider accounts for you.

### Brand image credits

Payment card and Google Pay images are from [Datatrans payment-logos](https://github.com/datatrans/payment-logos), [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/); they are unmodified. The X glyph is from [Simple Icons](https://simpleicons.org/) ([CC0](https://github.com/simple-icons/simple-icons/blob/develop/LICENSE.md)). Google, Facebook, Instagram and YouTube color marks are from [theSVG](https://github.com/glincker/thesvg) (CC0; trademarks remain subject to brand guidelines). Koko, Payzy and Mintpay imagery comes from the respective providers: [Koko](https://paykoko.com/img/logo1.7ff549c0.png), [Payzy](https://app.payzy.lk/logoWordDark.png) and [Mintpay](https://mintpay.lk/terms); verify trademark/asset permissions with each provider before production. Brand marks do not establish that a payment method is enabled; checkout is authoritative. The social profile URLs in the footer remain placeholders and should be replaced with the business's actual profiles.

### Live search

The storefront's desktop and mobile search boxes show up to eight visible products after three characters; suggestions use the same matching rules as the full search and do not log partial queries. Enter still opens the full results page, and arrow keys, Enter and Escape work with suggestions. Admin list searches filter the server-side table after three characters (clearing or shortening the search restores the unfiltered list); the top-bar product search shows a table without leaving the current page. The normal search and filter forms remain usable without JavaScript.

Search tests: `php tests/search.test.php` uses in-memory SQLite; `node tests/search-http.test.js <disposable-installed-url> <admin-email> <password>` checks the endpoints and seeded admin tables. For the optional DOM interaction test, install `jsdom` outside the repository and run `NODE_PATH=<node_modules-path> node tests/search-ui.test.js <disposable-installed-url> <admin-email> <password>`. These tests do not replace testing in real browsers or on a MySQL/MariaDB host.

For responsive category navigation, an optional browser test can be run with `NODE_PATH=<node_modules-path> CHROME_PATH=<chromium-executable> node tests/navigation-browser.test.js <installed-storefront-url>`, after installing `puppeteer-core` outside the repository. Use a seeded storefront with enough categories to overflow and at least one child category. The test checks links, resizing, focus, the More dropdown, and the small-screen drawer. To check responsive card images, run `NODE_PATH=<node_modules-path> CHROME_PATH=<chromium-executable> node tests/card-images-browser.test.js <installed-storefront-url> <category-path>` using a category containing products. The same environment can run `node tests/card-widths-browser.test.js <installed-storefront-url> <category-path>` to compare category and product widths at responsive breakpoints, and `node tests/storefront-cards-browser.test.js <disposable-installed-url> <category-path>` to check uniform cards and the cart badge. The latter adds and removes cart items, so use a disposable seeded site with at least two available simple products. Customer account navigation can be checked with `php tests/account-nav.test.php` and, in a browser, `NODE_PATH=<node_modules-path> CHROME_PATH=<chromium-executable> node tests/account-nav-browser.test.js <installed-storefront-url> <customer-email> <password>`.
