<?php
/**
 * AMSVA Marketplace — Global Configuration
 *
 * Bagisto-style e-commerce application built with PHP, MySQL/SQLite, HTML, CSS,
 * JavaScript and Bootstrap 5.
 *
 * Every variable in this project follows the "amsva_" prefix convention.
 */

return [

    /*
    |--------------------------------------------------------------------------
    | Application
    |--------------------------------------------------------------------------
    */
    'app' => [
        'name'      => 'Marketplace',
        'tagline'   => 'Bagisto Style eCommerce',
        'debug'     => false,
        'timezone'  => 'UTC',
        'key'       => 'amsva_base64:QW1zdmFNYXJrZXRwbGFjZVNlY3JldEtleVJlcGxhY2VNZQ==',
        'installed' => false,

        // Allow install.php to run (and reset) again from the browser once the
        // store is installed. Keep false on a public host; use the CLI
        // `php install.php --reset` for local development instead.
        'allow_reinstall' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Database
    |--------------------------------------------------------------------------
    | driver: "mysql" (production / shared hosting) or "sqlite" (local sandbox)
    */
    'db' => [
        'driver'   => 'sqlite',
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'database' => 'amsva_marketplace',
        'username' => 'root',
        'password' => '',
        'socket'   => null,
        // For TCP MySQL on a remote host: provide a trusted CA and require TLS.
        // Enable only after the hosting provider confirms certificate verification.
        'tls'      => ['required' => false, 'ca_file' => ''],
        'prefix'   => '',
        'sqlite'   => __DIR__ . '/storage/database/amsva_marketplace.sqlite',
        'options'  => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Store / Channel defaults
    |--------------------------------------------------------------------------
    */
    'store' => [
        'base_currency'   => 'USD',
        'default_locale'  => 'en',
        'default_channel' => 'default',
        'weight_unit'     => 'kg',
        // Optional merchant contact information shown in the storefront footer.
        'contact'         => ['address' => '', 'phone' => '', 'email' => ''],
    ],

    /*
    |--------------------------------------------------------------------------
    | Catalog
    |--------------------------------------------------------------------------
    */
    'catalog' => [
        'products_per_page'      => 12,
        'per_page_options'       => [12, 24, 36, 48],
        'default_sort'           => 'position',
        'review_requires_login'  => true,
        'review_auto_approve'    => false,
        'allow_guest_checkout'   => true,
        'product_image_max_kb'   => 4096, // Legacy Image::store limit; catalog images use a strict 2 MiB limit.
        'search_min_length'      => 3,
    ],

    /*
    |--------------------------------------------------------------------------
    | Shipping (flat-rate table driven, Bagisto "Carriers" equivalent)
    |--------------------------------------------------------------------------
    */
    'shipping' => [
        'free_shipping_enabled'   => true,
        'free_shipping_subtotal'  => 200,
        'flat_rate_enabled'       => true,
        'flat_rate_price'         => 10.00,
        'flat_rate_per_unit'      => false,
        'flat_rate_type'          => 'per_order',
    ],

    /*
    |--------------------------------------------------------------------------
    | Payment methods (offline / sandbox modes, no external SDKs)
    |--------------------------------------------------------------------------
    */
    'payments' => [
        'cod'      => ['title' => 'Cash On Delivery', 'enabled' => true, 'description' => 'Pay with cash upon delivery.'],
        'transfer' => ['title' => 'Money Transfer',   'enabled' => true, 'description' => 'Transfer the amount to our bank account.'],
        'paypal'   => ['title' => 'PayPal Standard',  'enabled' => false, 'description' => 'Redirected to PayPal to complete the payment (sandbox).'],
        'stripe'   => ['title' => 'Stripe',           'enabled' => false, 'description' => 'Pay securely with your credit card (sandbox).'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Mail (uses PHP mail(); mail_log writes to storage/logs/mail.log)
    |--------------------------------------------------------------------------
    */
    'mail' => [
        'transport' => 'log',
        'from'      => ['address' => 'no-reply@amsva-marketplace.test', 'name' => 'AMSVA Marketplace'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Security
    |--------------------------------------------------------------------------
    */
    'security' => [
        // Canonical HTTPS store URL used for password recovery (no trailing slash).
        'public_base_url'  => '',
        'trust_rewrite_header' => false, // Only behind a trusted proxy that replaces this header.
        'session_name'     => 'amsva_session',
        'session_lifetime' => 120,
        /* 'storage' keeps session files in storage/sessions (portable); '' uses the PHP default */
        'session_path'     => 'storage',
        'bcrypt_cost'      => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Paths
    |--------------------------------------------------------------------------
    */
    'paths' => [
        'root'    => __DIR__,
        'storage' => __DIR__ . '/storage',
        'uploads' => __DIR__ . '/storage/uploads',
        'public'  => '/assets',
        'upload_public' => '/storage/uploads',
    ],
];
