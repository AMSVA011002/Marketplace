<?php
/**
 * AMSVA Marketplace — Demo data seeder.
 *
 * Populates a Bagisto-like demo store: channels, locales, currencies,
 * attributes, categories, products (simple + configurable), customers,
 * promotions, taxes, CMS content and a handful of historical orders so the
 * admin dashboard has something to chart on first run.
 */

declare(strict_types=1);

final class Seed
{
    private static int $amsva_product_id = 0;

    /** Current row counts (also the seeder's "is the database empty?" probe). */
    public static function counts(): array
    {
        return [
            'products'   => (int) Db::value('SELECT COUNT(*) FROM `products`', [], 0),
            'categories' => (int) Db::value('SELECT COUNT(*) FROM `categories`', [], 0),
            'customers'  => (int) Db::value('SELECT COUNT(*) FROM `customers`', [], 0),
            'orders'     => (int) Db::value('SELECT COUNT(*) FROM `orders`', [], 0),
        ];
    }

    /** Run the whole seeder. Returns a summary array for the installer screen. */
    public static function run(array $amsva_admin = []): array
    {
        // The seeder is for an empty database only (Bagisto's installer works
        // the same way): never duplicate rows into a store that already has
        // products or admin users.
        try {
            $amsva_existing = self::counts();

            if ($amsva_existing['products'] > 0 || $amsva_existing['categories'] > 0
                || (int) Db::value('SELECT COUNT(*) FROM `core_users`', [], 0) > 0) {
                return $amsva_existing;
            }
        } catch (Throwable) {
            // Tables not there yet — fall through and seed.
        }

        if (empty($amsva_admin['name']) || empty($amsva_admin['email']) || empty($amsva_admin['password'])) {
            throw new InvalidArgumentException('An administrator name, email and password are required for seeding.');
        }

        self::seedCore();
        self::seedSystem($amsva_admin);
        self::seedTaxes();
        self::seedAttributes();
        self::seedCustomers();
        $amsva_categories = self::seedCategories();
        self::seedProducts($amsva_categories);
        self::seedPromotions();
        self::seedContent();
        self::seedOrders();

        return self::counts();
    }

    /* ---------------------------------------------------------------
     | Core store configuration
     * -------------------------------------------------------------*/
    private static function seedCore(): void
    {
        Db::insert('locales', ['code' => 'en', 'name' => 'English', 'created_at' => Db::now()]);

        Db::insert('currencies', ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'created_at' => Db::now()]);
        Db::insert('currencies', ['code' => 'EUR', 'name' => 'Euro',       'symbol' => '€', 'created_at' => Db::now()]);
        Db::insert('currencies', ['code' => 'GBP', 'name' => 'British Pound', 'symbol' => '£', 'created_at' => Db::now()]);
        Db::insert('currencies', ['code' => 'LKR', 'name' => 'Sri Lankan Rupee', 'symbol' => 'Rs. ', 'created_at' => Db::now()]);

        Db::insert('currency_exchange_rates', ['rate' => 0.92, 'target_currency' => 'EUR', 'base_currency' => 'USD', 'created_at' => Db::now()]);
        Db::insert('currency_exchange_rates', ['rate' => 0.79, 'target_currency' => 'GBP', 'base_currency' => 'USD', 'created_at' => Db::now()]);
        Db::insert('currency_exchange_rates', ['rate' => 300.50, 'target_currency' => 'LKR', 'base_currency' => 'USD', 'created_at' => Db::now()]);

        $amsva_root_category_id = 1;

        Db::insert('channels', [
            'code'                 => 'default',
            'name'                 => 'Default',
            'theme'                => 'default',
            'hostname'             => '',
            'default_locale_code'  => 'en',
            'base_currency_code'   => (string) Config::get('store.base_currency', 'USD'),
            'root_category_id'     => $amsva_root_category_id,
            'home_seo'             => json_encode([
                'meta_title'       => 'AMSVA Marketplace — Bagisto style eCommerce',
                'meta_description' => 'Shop electronics, fashion, home & living, books and more at AMSVA Marketplace.',
                'meta_keywords'    => 'ecommerce, marketplace, bagisto, shop, online store',
            ]),
            'logo'                 => 'logo.svg',
            'favicon'              => 'favicon.svg',
            'maintenance_mode'     => 0,
            'created_at'           => Db::now(),
            'updated_at'           => Db::now(),
        ]);

        Db::insert('themes', ['code' => 'default', 'name' => 'Default', 'type' => 'shop', 'sort' => 1, 'created_at' => Db::now()]);
        Db::insert('themes', ['code' => 'dark', 'name' => 'Dark', 'type' => 'shop', 'sort' => 2, 'created_at' => Db::now()]);

        $amsva_sections = [
            ['name' => 'Image Carousel',       'type' => 'image_carousel',  'sort' => 1, 'options' => ['slides' => [
                ['image' => 'banner-1.svg', 'title' => 'New Season Arrivals', 'subtitle' => 'Up to 40% off on electronics, fashion and home essentials.', 'button_text' => 'Shop Now', 'button_link' => '/search?query=new'],
                ['image' => 'banner-2.svg', 'title' => 'Free Shipping Over $200', 'subtitle' => 'Fast delivery on every order above $200. No coupon needed.', 'button_text' => 'Browse Catalog', 'button_link' => '/'],
                ['image' => 'banner-3.svg', 'title' => 'Top Rated Audio', 'subtitle' => 'Headphones, speakers and earbuds hand-picked by our editors.', 'button_text' => 'Explore Audio', 'button_link' => '/category/audio'],
            ]]],
            ['name' => 'Static Content',       'type' => 'static_content',  'sort' => 2, 'options' => ['html' => '', 'css' => '']],
            ['name' => 'Category Carousel',    'type' => 'category_carousel', 'sort' => 3, 'options' => ['category_ids' => []]],
            ['name' => 'Featured Products',    'type' => 'product_carousel', 'sort' => 4, 'options' => ['filter' => 'featured', 'title' => 'Featured Products', 'limit' => 8]],
            ['name' => 'New Products',         'type' => 'product_carousel', 'sort' => 5, 'options' => ['filter' => 'new', 'title' => 'New Arrivals', 'limit' => 8]],
            ['name' => 'Footer Links',         'type' => 'footer_links',     'sort' => 6, 'options' => ['columns' => []]],
        ];

        foreach ($amsva_sections as $amsva_section) {
            Db::insert('theme_customizations', [
                'name'         => $amsva_section['name'],
                'type'         => $amsva_section['type'],
                'sort'         => $amsva_section['sort'],
                'status'       => 1,
                'theme_code'   => 'default',
                'channel_code' => 'default',
                'options'      => json_encode($amsva_section['options'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_at'   => Db::now(),
                'updated_at'   => Db::now(),
            ]);
        }

        $amsva_configs = [
            'general.locale.timezone'                => (string) Config::get('app.timezone', 'UTC'),
            'catalog.products.listing_mode'          => 'grid',
            'catalog.products.products_per_page'     => '12',
            'catalog.products.sort_by'               => 'created_at-desc',
            'catalog.products.review.summary'       => 'star_counts',
            'catalog.products.guest_checkout'       => '1',
            'customer.settings.account.confirmation'=> '0',
            'customer.settings.newsletter.subscription' => '1',
            'customer.settings.wishlist.wishlist_option' => '1',
            'sales.shipping.origin_country'         => 'US',
            'sales.order_processing.status'         => 'processing',
        ];

        foreach ($amsva_configs as $amsva_code => $amsva_value) {
            Db::insert('core_config', [
                'code' => $amsva_code, 'value' => $amsva_value, 'channel_code' => 'default',
                'locale_code' => 'en', 'created_at' => Db::now(), 'updated_at' => Db::now(),
            ]);
        }
    }

    /* ---------------------------------------------------------------
     | Admin users, roles, inventory sources
     * -------------------------------------------------------------*/
    private static function seedSystem(array $amsva_admin): void
    {
        $amsva_role_id = Db::insert('roles', [
            'name' => 'Administrator', 'description' => 'Full access to every area of the store.',
            'permission_type' => 'all', 'created_at' => Db::now(),
        ]);

        Db::insert('roles', [
            'name' => 'Sales', 'description' => 'Can manage orders, shipments, invoices and refunds.',
            'permission_type' => 'custom', 'created_at' => Db::now(),
        ]);
        foreach (['Finance Manager', 'Finance Executive', 'Finance Assistant'] as $amsva_role_name) {
            Db::insert('roles', ['name' => $amsva_role_name, 'description' => 'Finance division access only.', 'permission_type' => 'custom', 'created_at' => Db::now()]);
        }

        Db::insert('core_users', [
            'name'      => (string) $amsva_admin['name'],
            'email'     => (string) $amsva_admin['email'],
            'password'  => Helper::hash((string) $amsva_admin['password']),
            'api_token' => Helper::token(40),
            'status'    => 1,
            'role_id'   => $amsva_role_id,
            'created_at' => Db::now(),
            'updated_at' => Db::now(),
        ]);

        Db::insert('inventory_sources', [
            'code' => 'default', 'name' => 'Main Warehouse', 'status' => 1,
            'contact_name' => 'AMSVA Fulfilment', 'email' => 'warehouse@amsva.test', 'contact_number' => '+1 555 0100',
            'address' => '100 Commerce Street', 'city' => 'New York', 'postcode' => '10001',
            'state' => 'NY', 'country' => 'US', 'priority' => 1,
            'latitude' => 40.7128, 'longitude' => -74.0060, 'created_at' => Db::now(), 'updated_at' => Db::now(),
        ]);
    }

    /* ---------------------------------------------------------------
     | Taxes
     * -------------------------------------------------------------*/
    private static function seedTaxes(): void
    {
        $amsva_tax_category_id = Db::insert('tax_categories', [
            'code' => 'default', 'name' => 'Default Tax Category', 'description' => 'Applied to every taxable product.', 'created_at' => Db::now(), 'updated_at' => Db::now(),
        ]);

        Db::insert('tax_categories', [
            'code' => 'shipping', 'name' => 'Shipping', 'description' => 'Tax applied to shipping charges.', 'created_at' => Db::now(), 'updated_at' => Db::now(),
        ]);

        $amsva_tax_rate_id = Db::insert('tax_rates', [
            'identifier' => 'US-Standard', 'country' => 'US', 'state' => '', 'zip_code' => '*', 'zip_from' => '', 'zip_to' => '',
            'tax_rate' => 8.25, 'created_at' => Db::now(), 'updated_at' => Db::now(),
        ]);

        Db::insert('tax_rates', [
            'identifier' => 'UK-VAT', 'country' => 'GB', 'state' => '', 'zip_code' => '*', 'zip_from' => '', 'zip_to' => '',
            'tax_rate' => 20, 'created_at' => Db::now(), 'updated_at' => Db::now(),
        ]);

        Db::insert('tax_mappings', ['tax_category_id' => $amsva_tax_category_id, 'tax_rate_id' => $amsva_tax_rate_id, 'product_id' => 0, 'created_at' => Db::now()]);
    }

    /* ---------------------------------------------------------------
     | Attributes and attribute families
     * -------------------------------------------------------------*/
    private static function seedAttributes(): array
    {
        Db::insert('attribute_groups', ['name' => 'Default', 'code' => 'default', 'is_user_defined' => 0, 'created_at' => Db::now()]);

        $amsva_attributes = [
            ['code' => 'brand',      'admin_name' => 'Brand',      'type' => 'select', 'position' => 1, 'is_filterable' => 1, 'is_visible_on_front' => 1, 'is_comparable' => 1, 'options' => ['Apple', 'Samsung', 'Sony', 'Nike', 'Adidas', 'IKEA', 'Logitech', 'Canon', 'Philips', 'Dyson', 'Generic']],
            ['code' => 'color',      'admin_name' => 'Color',      'type' => 'select', 'position' => 2, 'is_filterable' => 1, 'is_configurable' => 1, 'is_visible_on_front' => 1, 'is_comparable' => 1, 'swatch_type' => 'color', 'options' => ['Black', 'White', 'Blue', 'Red', 'Grey', 'Natural Titanium', 'Blue Titanium']],
            ['code' => 'size',       'admin_name' => 'Size',       'type' => 'select', 'position' => 3, 'is_filterable' => 1, 'is_configurable' => 1, 'is_visible_on_front' => 1, 'is_comparable' => 1, 'options' => ['S', 'M', 'L', 'XL', '40', '41', '42', '43', '44']],
            ['code' => 'storage',    'admin_name' => 'Storage',    'type' => 'select', 'position' => 4, 'is_filterable' => 1, 'is_configurable' => 1, 'is_visible_on_front' => 1, 'is_comparable' => 1, 'options' => ['128GB', '256GB', '512GB', '1TB']],
            ['code' => 'material',   'admin_name' => 'Material',   'type' => 'select', 'position' => 5, 'is_filterable' => 1, 'is_visible_on_front' => 1, 'is_comparable' => 1, 'options' => ['Cotton', 'Leather', 'Steel', 'Plastic', 'Wood', 'Aluminium', 'Rubber']],
            ['code' => 'warranty',   'admin_name' => 'Warranty',   'type' => 'text',   'position' => 6, 'is_visible_on_front' => 1, 'is_comparable' => 1, 'options' => []],
            ['code' => 'weight_info','admin_name' => 'Weight',     'type' => 'text',   'position' => 7, 'is_visible_on_front' => 1, 'is_comparable' => 1, 'options' => []],
            ['code' => 'description_short', 'admin_name' => 'Short Description', 'type' => 'textarea', 'position' => 8, 'options' => []],
        ];

        $amsva_ids = [];

        foreach ($amsva_attributes as $amsva_attribute) {
            $amsva_options = $amsva_attribute['options'];
            unset($amsva_attribute['options']);

            $amsva_attribute['is_required'] = 0;
            $amsva_attribute['is_unique']   = 0;
            $amsva_attribute['value_per_locale']  = 0;
            $amsva_attribute['value_per_channel'] = 0;
            $amsva_attribute['swatch_type'] = $amsva_attribute['swatch_type'] ?? 'text';
            $amsva_attribute['created_at']  = Db::now();
            $amsva_attribute['updated_at']  = Db::now();

            $amsva_attribute_id = Db::insert('attributes', $amsva_attribute);
            $amsva_ids[$amsva_attribute['code']] = $amsva_attribute_id;

            foreach ($amsva_options as $amsva_index => $amsva_option) {
                Db::insert('attribute_options', [
                    'attribute_id' => $amsva_attribute_id,
                    'code'         => Helper::slug($amsva_option),
                    'label'        => $amsva_option,
                    'swatch_value' => (string) $amsva_attribute['swatch_type'] === 'color' ? self::colorHex($amsva_option) : '',
                    'position'     => $amsva_index,
                ]);
            }
        }

        return $amsva_ids;
    }

    private static function colorHex(string $amsva_label): string
    {
        $amsva_map = [
            'Black' => '#111111', 'White' => '#f5f5f5', 'Blue' => '#2563eb', 'Red' => '#dc2626',
            'Grey' => '#6b7280', 'Natural Titanium' => '#b8a99a', 'Blue Titanium' => '#3b4a63',
        ];

        return $amsva_map[$amsva_label] ?? '#060C3B';
    }

    /* ---------------------------------------------------------------
     | Customers
     * -------------------------------------------------------------*/
    private static function seedCustomers(): void
    {
        $amsva_general_id = Db::insert('customer_groups', ['name' => 'General', 'is_user_defined' => 1, 'created_at' => Db::now()]);
        Db::insert('customer_groups', ['name' => 'Wholesale', 'is_user_defined' => 1, 'created_at' => Db::now()]);

        $amsva_customers = [
            ['Nimal', 'Perera', 'nimal@example.com', '+94 77 123 4567', 'LK', 'male'],
            ['Sarah', 'Johnson', 'sarah@example.com', '+1 555 0101', 'US', 'female'],
            ['David', 'Miller', 'david@example.com', '+1 555 0102', 'US', 'male'],
            ['Emma', 'Wilson', 'emma@example.com', '+44 20 7946 0958', 'GB', 'female'],
            ['Kamal', 'Silva', 'kamal@example.com', '+94 76 987 6543', 'LK', 'male'],
        ];

        foreach ($amsva_customers as $amsva_index => $amsva_customer) {
            [$amsva_first, $amsva_last, $amsva_email, $amsva_phone, $amsva_country, $amsva_gender] = $amsva_customer;

            $amsva_customer_id = Db::insert('customers', [
                'email' => $amsva_email, 'first_name' => $amsva_first, 'last_name' => $amsva_last,
                // Demo identities are never usable as login accounts in fresh installs.
                'password' => Helper::hash(bin2hex(random_bytes(32))), 'phone' => $amsva_phone, 'gender' => $amsva_gender,
                'customer_group_id' => $amsva_general_id, 'status' => 0, 'is_verified' => 0,
                'token' => Helper::token(40), 'subscribed_to_news_letter' => $amsva_index % 2,
                'created_at' => Db::now(), 'updated_at' => Db::now(),
            ]);

            Db::insert('customer_addresses', [
                'customer_id' => $amsva_customer_id, 'first_name' => $amsva_first, 'last_name' => $amsva_last,
                'email' => $amsva_email, 'address1' => '100 Main Street', 'address2' => 'Apt 4B',
                'city' => $amsva_country === 'LK' ? 'Colombo' : ($amsva_country === 'GB' ? 'London' : 'New York'),
                'state' => $amsva_country === 'LK' ? 'Western' : ($amsva_country === 'GB' ? 'Greater London' : 'NY'),
                'postcode' => $amsva_country === 'LK' ? '00500' : ($amsva_country === 'GB' ? 'EC1A 1AA' : '10001'),
                'country' => $amsva_country, 'phone' => $amsva_phone, 'default_address' => 1, 'created_at' => Db::now(),
            ]);

            if ($amsva_index % 2 === 0) {
                Db::insert('newsletter_subscribers', [
                    'email' => $amsva_email, 'token' => Helper::token(20), 'is_subscribed' => 1,
                    'customer_id' => $amsva_customer_id, 'created_at' => Db::now(), 'updated_at' => Db::now(),
                ]);
            }
        }
    }

    /* ---------------------------------------------------------------
     | Categories
     * -------------------------------------------------------------*/
    private static function seedCategories(): array
    {
        $amsva_categories = [
            ['name' => 'Electronics', 'slug' => 'electronics', 'description' => 'Phones, laptops, cameras and audio gear from the brands you trust.'],
            ['name' => 'Fashion',     'slug' => 'fashion',     'description' => 'Everyday apparel, footwear and accessories for the whole family.'],
            ['name' => 'Home & Living', 'slug' => 'home-living', 'description' => 'Furniture, appliances and décor that make a house feel like home.'],
            ['name' => 'Books',       'slug' => 'books',       'description' => 'Best sellers, business reads and timeless classics.'],
            ['name' => 'Sports & Fitness', 'slug' => 'sports-fitness', 'description' => 'Training equipment, activewear and recovery essentials.'],
            ['name' => 'Beauty & Health', 'slug' => 'beauty-health', 'description' => 'Skincare, personal care and wellness must-haves.'],
        ];

        $amsva_children = [
            'electronics' => [['Computers', 'computers'], ['Mobiles & Tablets', 'mobiles-tablets'], ['Audio', 'audio'], ['Cameras', 'cameras']],
            'fashion'     => [['Men', 'men'], ['Women', 'women'], ['Kids', 'kids']],
            'home-living' => [['Furniture', 'furniture'], ['Kitchen', 'kitchen'], ['Appliances', 'appliances']],
        ];

        $amsva_ids = [];

        foreach ($amsva_categories as $amsva_index => $amsva_category) {
            $amsva_image = self::saveCategoryArtwork($amsva_category['name'], $amsva_index);

            $amsva_id = Db::insert('categories', [
                'parent_id' => 0, 'position' => $amsva_index + 1, 'status' => 1, 'display_mode' => 'products_and_description',
                'image' => $amsva_image, 'name' => $amsva_category['name'], 'slug' => $amsva_category['slug'],
                'description' => $amsva_category['description'], 'meta_title' => $amsva_category['name'],
                'meta_description' => $amsva_category['description'],
                'created_at' => Db::now(), 'updated_at' => Db::now(),
            ]);

            $amsva_ids[$amsva_category['slug']] = $amsva_id;

            foreach (($amsva_children[$amsva_category['slug']] ?? []) as $amsva_child_index => $amsva_child) {
                [$amsva_child_name, $amsva_child_slug] = $amsva_child;

                $amsva_child_id = Db::insert('categories', [
                    'parent_id' => $amsva_id, 'position' => $amsva_child_index + 1, 'status' => 1, 'display_mode' => 'products_and_description',
                    'image' => '', 'name' => $amsva_child_name, 'slug' => $amsva_child_slug,
                    'description' => $amsva_child_name . ' products from AMSVA Marketplace.',
                    'meta_title' => $amsva_child_name, 'meta_description' => 'Shop ' . $amsva_child_name . ' online.',
                    'created_at' => Db::now(), 'updated_at' => Db::now(),
                ]);

                $amsva_ids[$amsva_child_slug] = $amsva_child_id;
            }
        }

        // Point the channel at the real root category list.
        Db::statement('UPDATE `channels` SET `root_category_id` = 1 WHERE `code` = "default"');

        return $amsva_ids;
    }

    /* ---------------------------------------------------------------
     | Products
     * -------------------------------------------------------------*/
    private static function seedProducts(array $amsva_categories): void
    {
        $amsva_tax_category_id = (int) (Db::value('SELECT `id` FROM `tax_categories` WHERE `code` = "default" LIMIT 1') ?: 0);

        // [sku, name, category_slug, price, special_price, type, flags, attributes]
        $amsva_products = [
            ['IPHONE-15-PRO', 'Apple iPhone 15 Pro 256GB', 'mobiles-tablets', 1099.00, 999.00, 'configurable', ['new' => 1, 'featured' => 1], ['brand' => 'Apple', 'warranty' => '1 Year Apple Warranty']],
            ['GALAXY-S24', 'Samsung Galaxy S24 Ultra', 'mobiles-tablets', 1299.00, 1149.00, 'simple', ['new' => 1, 'featured' => 1], ['brand' => 'Samsung', 'color' => 'Grey', 'storage' => '256GB', 'warranty' => '1 Year']],
            ['ASPIRE-3', 'Acer Aspire 3 Laptop 15.6"', 'computers', 649.00, null, 'simple', ['featured' => 1], ['brand' => 'Generic', 'material' => 'Plastic', 'warranty' => '2 Years']],
            ['IDEAPAD-3', 'Lenovo IdeaPad 3 Ryzen 5', 'computers', 729.00, 649.00, 'simple', [], ['brand' => 'Generic', 'warranty' => '1 Year']],
            ['MX-MASTER-3S', 'Logitech MX Master 3S Wireless Mouse', 'computers', 99.99, 79.99, 'simple', ['new' => 1], ['brand' => 'Logitech', 'color' => 'Black', 'material' => 'Plastic']],
            ['K380-KEYBOARD', 'Logitech K380 Multi-Device Keyboard', 'computers', 39.99, null, 'simple', [], ['brand' => 'Logitech', 'color' => 'Blue']],
            ['EOS-1500D', 'Canon EOS 1500D DSLR Camera with 18-55mm Lens', 'cameras', 549.00, 479.00, 'simple', ['featured' => 1], ['brand' => 'Canon', 'color' => 'Black']],
            ['POWER-SHOT', 'Canon PowerShot G7 X Mark III', 'cameras', 899.00, null, 'simple', [], ['brand' => 'Canon']],
            ['WH-1000XM5', 'Sony WH-1000XM5 Wireless Noise Cancelling Headphones', 'audio', 399.99, 329.00, 'simple', ['new' => 1, 'featured' => 1], ['brand' => 'Sony', 'color' => 'Black', 'warranty' => '1 Year']],
            ['JBL-FLIP-6', 'JBL Flip 6 Portable Bluetooth Speaker', 'audio', 149.99, 119.99, 'simple', [], ['brand' => 'Generic', 'color' => 'Blue']],
            ['AIRPODS-PRO', 'Apple AirPods Pro (2nd Generation)', 'audio', 249.00, null, 'simple', ['new' => 1], ['brand' => 'Apple', 'color' => 'White']],
            ['LEVIS-511', "Levi's 511 Slim Fit Jeans", 'men', 69.50, 49.50, 'simple', [], ['brand' => 'Generic', 'color' => 'Blue', 'material' => 'Cotton']],
            ['NIKE-AIR-MAX', 'Nike Air Max 270 Running Shoes', 'men', 160.00, 129.99, 'configurable', ['featured' => 1], ['brand' => 'Nike', 'material' => 'Rubber']],
            ['ADIDAS-ULTRABOOST', 'Adidas Ultraboost Light Running Shoes', 'women', 190.00, null, 'simple', ['new' => 1], ['brand' => 'Adidas', 'color' => 'White', 'material' => 'Rubber']],
            ['POLO-SHIRT', 'Polo Ralph Lauren Classic Fit Shirt', 'men', 98.00, 79.00, 'simple', [], ['brand' => 'Generic', 'material' => 'Cotton']],
            ['ZARA-COAT', 'Zara Women Wool Blend Coat', 'women', 159.00, null, 'simple', [], ['brand' => 'Generic', 'color' => 'Grey', 'material' => 'Cotton']],
            ['KIDS-JACKET', 'H&M Kids Puffer Jacket', 'kids', 49.99, 34.99, 'simple', [], ['brand' => 'Generic', 'color' => 'Red', 'material' => 'Plastic']],
            ['MALM-BED', 'IKEA MALM Bed Frame Queen', 'furniture', 399.00, 349.00, 'simple', ['featured' => 1], ['brand' => 'IKEA', 'material' => 'Wood']],
            ['SOFA-3SEAT', 'West Elm 3-Seater Fabric Sofa', 'furniture', 1299.00, null, 'simple', [], ['brand' => 'Generic', 'color' => 'Grey', 'material' => 'Cotton']],
            ['DYSON-V15', 'Dyson V15 Detect Cordless Vacuum', 'appliances', 749.99, 649.99, 'simple', ['new' => 1, 'featured' => 1], ['brand' => 'Dyson', 'color' => 'Blue']],
            ['AIRFRYER', 'Philips Airfryer XXL Premium', 'kitchen', 299.00, 249.00, 'simple', [], ['brand' => 'Philips', 'color' => 'Black']],
            ['QLED-55', 'Samsung 55" QLED 4K Smart TV', 'appliances', 899.00, null, 'simple', ['featured' => 1], ['brand' => 'Samsung']],
            ['ATOMIC-HABITS', 'Atomic Habits — James Clear', 'books', 27.00, 19.99, 'simple', [], ['brand' => 'Generic']],
            ['PSYCHOLOGY-MONEY', 'The Psychology of Money — Morgan Housel', 'books', 24.00, null, 'simple', [], ['brand' => 'Generic']],
            ['YOGA-MAT', 'Manduka PRO Yoga Mat 6mm', 'sports-fitness', 128.00, 99.00, 'simple', [], ['brand' => 'Generic', 'color' => 'Black', 'material' => 'Rubber']],
            ['DUMBBELLS', 'Bowflex SelectTech 552 Adjustable Dumbbells', 'sports-fitness', 349.00, null, 'simple', [], ['brand' => 'Generic', 'material' => 'Steel']],
            ['NIACINAMIDE', 'The Ordinary Niacinamide 10% + Zinc 1%', 'beauty-health', 12.90, null, 'simple', ['new' => 1], ['brand' => 'Generic']],
            ['BODY-WASH', 'Dove Deeply Nourishing Body Wash 1L', 'beauty-health', 9.50, 7.99, 'simple', [], ['brand' => 'Generic']],
        ];

        $amsva_attribute_ids = [];

        foreach (Db::select('SELECT `id`, `code` FROM `attributes`') as $amsva_attribute) {
            $amsva_attribute_ids[$amsva_attribute['code']] = (int) $amsva_attribute['id'];
        }

        $amsva_family_id = (int) (Db::value('SELECT `id` FROM `attribute_groups` ORDER BY `id` LIMIT 1') ?: 1);
        $amsva_inventory_source_id = (int) (Db::value('SELECT `id` FROM `inventory_sources` ORDER BY `id` LIMIT 1') ?: 1);

        foreach ($amsva_products as $amsva_index => $amsva_product) {
            [$amsva_sku, $amsva_name, $amsva_category_slug, $amsva_price, $amsva_special, $amsva_type, $amsva_flags, $amsva_attribute_values] = $amsva_product;

            $amsva_slug = Helper::slug($amsva_name);
            $amsva_category_id = (int) ($amsva_categories[$amsva_category_slug] ?? 1);

            $amsva_product_id = Db::insert('products', [
                'type' => $amsva_type, 'sku' => $amsva_sku, 'parent_id' => null, 'attribute_family_id' => $amsva_family_id,
                'name' => $amsva_name, 'slug' => $amsva_slug,
                'short_description' => self::shortDescription($amsva_name, $amsva_category_slug),
                'description' => self::longDescription($amsva_name, $amsva_category_slug),
                'price' => $amsva_price, 'special_price' => $amsva_special,
                'special_price_from' => $amsva_special !== null ? date('Y-m-d', strtotime('-10 days')) : null,
                'special_price_to'   => $amsva_special !== null ? date('Y-m-d', strtotime('+60 days')) : null,
                'status' => 1, 'visible_individually' => 1, 'weight' => 1.2, 'width' => 20, 'height' => 15, 'depth' => 10,
                'guest_checkout' => 1, 'new' => (int) ($amsva_flags['new'] ?? 0), 'featured' => (int) ($amsva_flags['featured'] ?? 0),
                'tax_category_id' => $amsva_tax_category_id, 'meta_title' => $amsva_name,
                'meta_description' => self::shortDescription($amsva_name, $amsva_category_slug),
                'meta_keywords' => strtolower($amsva_name), 'url_key' => $amsva_slug,
                'created_at' => date('Y-m-d H:i:s', strtotime('-' . (40 - $amsva_index) . ' days')),
                'updated_at' => Db::now(),
            ]);

            // Attach to the category and its parent.
            Db::insert('product_categories', ['product_id' => $amsva_product_id, 'category_id' => $amsva_category_id]);

            $amsva_parent = Db::first('SELECT `parent_id` FROM `categories` WHERE `id` = ?', [$amsva_category_id]);

            if ($amsva_parent !== null && (int) $amsva_parent['parent_id'] > 0) {
                Db::insert('product_categories', ['product_id' => $amsva_product_id, 'category_id' => (int) $amsva_parent['parent_id']]);
            }

            // Artwork.
            $amsva_artwork = self::saveProductArtwork($amsva_name, $amsva_index, $amsva_category_slug);

            Db::insert('product_images', ['type' => 'base', 'path' => $amsva_artwork, 'product_id' => $amsva_product_id, 'position' => 1]);
            Db::insert('product_images', ['type' => 'small', 'path' => $amsva_artwork, 'product_id' => $amsva_product_id, 'position' => 2]);

            // Stock.
            Db::insert('product_inventories', [
                'qty' => 25 + (($amsva_index * 7) % 60), 'product_id' => $amsva_product_id, 'inventory_source_id' => $amsva_inventory_source_id,
            ]);

            // Attribute values.
            foreach ($amsva_attribute_values as $amsva_code => $amsva_value) {
                if (! isset($amsva_attribute_ids[$amsva_code])) {
                    continue;
                }

                Db::insert('product_attribute_values', [
                    'product_id' => $amsva_product_id, 'attribute_id' => $amsva_attribute_ids[$amsva_code],
                    'text_value' => (string) $amsva_value, 'boolean_value' => 0, 'integer_value' => 0, 'float_value' => 0,
                    'datetime_value' => null, 'date_value' => null, 'json_value' => null,
                ]);
            }

            // Configurable variants.
            if ($amsva_type === 'configurable') {
                self::seedVariants($amsva_product_id, $amsva_product, $amsva_attribute_ids, $amsva_inventory_source_id);
            }
        }
    }

    private static function seedVariants(int $amsva_parent_id, array $amsva_parent, array $amsva_attribute_ids, int $amsva_inventory_source_id): void
    {
        $amsva_combinations = [];

        if (($amsva_parent[5] ?? '') === 'configurable' && str_contains((string) $amsva_parent[1], 'iPhone')) {
            Db::insert('product_super_attributes', ['product_id' => $amsva_parent_id, 'attribute_id' => $amsva_attribute_ids['color']]);
            Db::insert('product_super_attributes', ['product_id' => $amsva_parent_id, 'attribute_id' => $amsva_attribute_ids['storage']]);

            $amsva_combinations = [
                ['Natural Titanium', '128GB', 999.00],  ['Natural Titanium', '256GB', 1099.00], ['Natural Titanium', '512GB', 1299.00],
                ['Blue Titanium', '128GB', 999.00],     ['Blue Titanium', '256GB', 1099.00],    ['Blue Titanium', '512GB', 1299.00],
                ['White', '256GB', 1099.00],
            ];
        } else {
            Db::insert('product_super_attributes', ['product_id' => $amsva_parent_id, 'attribute_id' => $amsva_attribute_ids['color']]);
            Db::insert('product_super_attributes', ['product_id' => $amsva_parent_id, 'attribute_id' => $amsva_attribute_ids['size']]);

            $amsva_combinations = [
                ['Black', '40', 0], ['Black', '41', 0], ['Black', '42', 0], ['Black', '43', 0],
                ['White', '41', 10], ['White', '42', 10], ['White', '43', 10],
                ['Red', '42', 0], ['Blue', '43', 15],
            ];
        }

        $amsva_base_price = (float) ($amsva_parent[3] ?? 0);

        foreach ($amsva_combinations as $amsva_index => $amsva_combination) {
            $amsva_price_override = (float) end($amsva_combination);
            $amsva_labels = array_slice($amsva_combination, 0, -1);
            $amsva_price  = count($amsva_combination) === 3 && (float) $amsva_combination[2] > 100 ? $amsva_price_override : $amsva_base_price + $amsva_price_override;

            $amsva_variant_sku = strtoupper(str_replace(' ', '', substr((string) $amsva_parent[0], 0, 12))) . '-' . strtoupper(preg_replace('#[^a-z0-9]+#', '', strtolower(implode('', $amsva_labels))));
            $amsva_variant_name = trim((string) $amsva_parent[1] . ' - ' . implode(' / ', $amsva_labels));

            $amsva_variant_id = Db::insert('products', [
                'type' => 'simple', 'sku' => $amsva_variant_sku, 'parent_id' => $amsva_parent_id, 'attribute_family_id' => (int) ($amsva_parent[6] ?? 1) ?: 1,
                'name' => $amsva_variant_name, 'slug' => Helper::slug($amsva_variant_name),
                'short_description' => $amsva_variant_name, 'description' => '',
                'price' => $amsva_price, 'special_price' => null, 'special_price_from' => null, 'special_price_to' => null,
                'status' => 1, 'visible_individually' => 0, 'weight' => 1.0, 'width' => 10, 'height' => 10, 'depth' => 10,
                'guest_checkout' => 1, 'new' => 0, 'featured' => 0, 'tax_category_id' => (int) ($amsva_parent[7] ?? 0),
                'meta_title' => $amsva_variant_name, 'meta_description' => $amsva_variant_name, 'meta_keywords' => strtolower($amsva_variant_name),
                'url_key' => Helper::slug($amsva_variant_name), 'created_at' => Db::now(), 'updated_at' => Db::now(),
            ]);

            $amsva_attribute_codes = isset($amsva_attribute_ids['storage']) && str_contains((string) $amsva_parent[1], 'iPhone')
                ? ['color', 'storage']
                : ['color', 'size'];

            foreach ($amsva_labels as $amsva_label_index => $amsva_label) {
                $amsva_code = $amsva_attribute_codes[$amsva_label_index] ?? null;

                if ($amsva_code === null || ! isset($amsva_attribute_ids[$amsva_code])) {
                    continue;
                }

                Db::insert('product_attribute_values', [
                    'product_id' => $amsva_variant_id, 'attribute_id' => $amsva_attribute_ids[$amsva_code],
                    'text_value' => (string) $amsva_label, 'boolean_value' => 0, 'integer_value' => 0, 'float_value' => 0,
                    'datetime_value' => null, 'date_value' => null, 'json_value' => null,
                ]);
            }

            // Reuse the parent artwork for variants.
            $amsva_parent_image = (string) (Db::value('SELECT `path` FROM `product_images` WHERE `product_id` = ? ORDER BY `id` LIMIT 1', [$amsva_parent_id], '') ?? '');

            if ($amsva_parent_image !== '') {
                Db::insert('product_images', ['type' => 'base', 'path' => $amsva_parent_image, 'product_id' => $amsva_variant_id, 'position' => 1]);
            }

            Db::insert('product_inventories', [
                'qty' => $amsva_index % 4 === 3 ? 0 : 8 + $amsva_index * 3,
                'product_id' => $amsva_variant_id, 'inventory_source_id' => $amsva_inventory_source_id,
            ]);
        }
    }

    /* ---------------------------------------------------------------
     | Promotions
     * -------------------------------------------------------------*/
    private static function seedPromotions(): void
    {
        $amsva_rule_id = Db::insert('cart_rules', [
            'name' => 'Welcome 10% Off', 'description' => '10% off your first order above $50.',
            'starts_from' => date('Y-m-d', strtotime('-30 days')), 'ends_till' => date('Y-m-d', strtotime('+90 days')),
            'status' => 1, 'coupon_type' => 'specific', 'usage_per_coupon' => 0, 'usage_per_customer' => 0,
            'uses_per_coupon' => 0, 'uses_per_customer' => 0, 'times_used' => 0,
            'condition_type' => 'all', 'conditions' => json_encode([['type' => 'cart_subtotal', 'operator' => '>=', 'value' => 50]]),
            'action_type' => 'by_percent', 'discount_amount' => 10, 'discount_step' => 0,
            'apply_to_shipping' => 0, 'free_shipping' => 0, 'end_other_rules' => 0, 'sort_order' => 1,
            'created_at' => Db::now(), 'updated_at' => Db::now(),
        ]);

        Db::insert('cart_rule_coupons', [
            'cart_rule_id' => $amsva_rule_id, 'code' => 'WELCOME10', 'usage_limit' => 0, 'usage_per_customer' => 0,
            'times_used' => 0, 'type' => 'no_coupon', 'created_at' => Db::now(),
        ]);

        $amsva_free_rule_id = Db::insert('cart_rules', [
            'name' => 'Free Shipping Over $200', 'description' => 'Automatically free shipping on orders above $200.',
            'starts_from' => null, 'ends_till' => null, 'status' => 1, 'coupon_type' => 'no_coupon',
            'usage_per_coupon' => 0, 'usage_per_customer' => 0, 'uses_per_coupon' => 0, 'uses_per_customer' => 0, 'times_used' => 0,
            'condition_type' => 'all', 'conditions' => json_encode([['type' => 'cart_subtotal', 'operator' => '>=', 'value' => 200]]),
            'action_type' => 'by_percent', 'discount_amount' => 0, 'discount_step' => 0,
            'apply_to_shipping' => 0, 'free_shipping' => 1, 'end_other_rules' => 0, 'sort_order' => 2,
            'created_at' => Db::now(), 'updated_at' => Db::now(),
        ]);

        Db::insert('catalog_rules', [
            'name' => 'Audio Season Sale', 'description' => '5% off every product in the Audio category.',
            'starts_from' => date('Y-m-d', strtotime('-5 days')), 'ends_till' => date('Y-m-d', strtotime('+45 days')),
            'status' => 1, 'condition_type' => 'all',
            'conditions' => json_encode([['type' => 'category', 'operator' => '==', 'value' => (int) (Db::value('SELECT `id` FROM `categories` WHERE `slug` = "audio" LIMIT 1') ?: 0)]]),
            'action_type' => 'by_percent', 'discount_amount' => 5, 'sort_order' => 1,
            'created_at' => Db::now(), 'updated_at' => Db::now(),
        ]);

        Db::insert('search_terms', ['term' => 'iphone', 'results' => 3, 'uses' => 128, 'popular' => 1, 'redirect_url' => '', 'created_at' => Db::now()]);
        Db::insert('search_terms', ['term' => 'headphones', 'results' => 4, 'uses' => 96, 'popular' => 1, 'redirect_url' => '', 'created_at' => Db::now()]);
        Db::insert('search_terms', ['term' => 'nike', 'results' => 2, 'uses' => 61, 'popular' => 0, 'redirect_url' => '', 'created_at' => Db::now()]);
    }

    /* ---------------------------------------------------------------
     | CMS + email templates
     * -------------------------------------------------------------*/
    private static function seedContent(): void
    {
        $amsva_pages = [
            [
                'url_key' => 'about-us', 'page_title' => 'About Us',
                'html_content' => '<p>AMSVA Marketplace is a Bagisto style eCommerce storefront and admin panel rebuilt with PHP, MySQL, HTML, CSS, JavaScript and Bootstrap 5.</p><p>We source the best products across electronics, fashion, home &amp; living, books, sports and beauty so that you can shop everything you need in one place.</p>',
                'content' => '<p>AMSVA Marketplace is a Bagisto style eCommerce storefront and admin panel rebuilt with PHP, MySQL, HTML, CSS, JavaScript and Bootstrap 5.</p><p>We source the best products across electronics, fashion, home &amp; living, books, sports and beauty so that you can shop everything you need in one place.</p>',
                'meta_title' => 'About Us', 'meta_description' => 'Learn more about AMSVA Marketplace.',
            ],
            [
                'url_key' => 'privacy-policy', 'page_title' => 'Privacy Policy',
                'html_content' => '<p>Your privacy matters to us. We only collect the information required to process your order and improve your shopping experience.</p><p>We never sell your personal data to third parties and you may request deletion of your account at any time from your profile page.</p>',
                'content' => '<p>Your privacy matters to us. We only collect the information required to process your order and improve your shopping experience.</p>',
                'meta_title' => 'Privacy Policy', 'meta_description' => 'How AMSVA Marketplace handles your data.',
            ],
            [
                'url_key' => 'terms-conditions', 'page_title' => 'Terms & Conditions',
                'html_content' => '<p>By using AMSVA Marketplace you agree to these terms. Prices are shown in the store default currency and include applicable taxes where required by law.</p><p>Orders may be canceled if the product is unavailable. Refunds are processed to the original payment method within 7 business days.</p>',
                'content' => '<p>By using AMSVA Marketplace you agree to these terms.</p>',
                'meta_title' => 'Terms & Conditions', 'meta_description' => 'Terms and conditions of AMSVA Marketplace.',
            ],
            [
                'url_key' => 'return-policy', 'page_title' => 'Return Policy',
                'html_content' => '<p>You may return most items within 30 days of delivery for a full refund. Items must be unused and in their original packaging.</p>',
                'content' => '<p>You may return most items within 30 days of delivery for a full refund.</p>',
                'meta_title' => 'Return Policy', 'meta_description' => 'AMSVA Marketplace return policy.',
            ],
        ];

        foreach ($amsva_pages as $amsva_page) {
            Db::insert('cms_pages', array_merge($amsva_page, [
                'layout' => 'full_width', 'channels' => json_encode(['default']),
                'meta_keywords' => '', 'created_at' => Db::now(), 'updated_at' => Db::now(),
            ]));
        }

        Db::insert('cms_blocks', [
            'title' => 'Homepage Info', 'html_content' => '<p>Free shipping over $200 · 30 day returns · Secure checkout</p>',
            'content' => '<p>Free shipping over $200 · 30 day returns · Secure checkout</p>', 'position' => 1,
            'created_at' => Db::now(), 'updated_at' => Db::now(),
        ]);

        $amsva_emails = [
            ['code' => 'order_placed', 'name' => 'Order Placed', 'content' => '<p>Hello {{ customer_name }},</p><p>Thank you for your order #{{ order_id }}. We are preparing it for shipment.</p><p>Total: {{ grand_total }}</p>'],
            ['code' => 'invoice_created', 'name' => 'Invoice Created', 'content' => '<p>Hello {{ customer_name }},</p><p>An invoice has been created for your order #{{ order_id }}.</p>'],
            ['code' => 'shipment_created', 'name' => 'Shipment Created', 'content' => '<p>Hello {{ customer_name }},</p><p>Your order #{{ order_id }} has been shipped.</p>'],
            ['code' => 'refund_created', 'name' => 'Refund Created', 'content' => '<p>Hello {{ customer_name }},</p><p>A refund has been issued for your order #{{ order_id }}.</p>'],
            ['code' => 'customer_registered', 'name' => 'Customer Registered', 'content' => '<p>Hello {{ customer_name }},</p><p>Welcome to AMSVA Marketplace!</p>'],
        ];

        foreach ($amsva_emails as $amsva_email) {
            Db::insert('email_templates', array_merge($amsva_email, ['status' => 1, 'created_at' => Db::now()]));
        }

        // Homepage hero banners.
        foreach ([1 => 'New Season Arrivals', 2 => 'Free Shipping Over $200', 3 => 'Top Rated Audio'] as $amsva_index => $amsva_title) {
            self::saveBannerArtwork($amsva_index, $amsva_title);
        }
    }

    /* ---------------------------------------------------------------
     | Sample historical orders
     * -------------------------------------------------------------*/
    private static function seedOrders(): void
    {
        $amsva_products = Db::select('SELECT `id`, `name`, `sku`, `price` FROM `products` WHERE `status` = 1 AND `visible_individually` = 1 ORDER BY `id` ASC LIMIT 12');
        $amsva_customers = Db::select('SELECT * FROM `customers` ORDER BY `id` ASC');

        if (count($amsva_products) === 0 || count($amsva_customers) === 0) {
            return;
        }

        $amsva_statuses = ['completed', 'completed', 'completed', 'processing', 'processing', 'pending', 'completed', 'canceled'];
        $amsva_payments = ['cod', 'paypal', 'stripe', 'transfer'];

        for ($amsva_order_index = 1; $amsva_order_index <= 26; $amsva_order_index++) {
            $amsva_customer = $amsva_customers[$amsva_order_index % count($amsva_customers)];
            $amsva_item_count = 1 + ($amsva_order_index % 3);
            $amsva_items = [];
            $amsva_sub_total = 0.0;
            $amsva_total_qty = 0.0;

            for ($amsva_item_index = 0; $amsva_item_index < $amsva_item_count; $amsva_item_index++) {
                $amsva_product = $amsva_products[($amsva_order_index + $amsva_item_index * 3) % count($amsva_products)];
                $amsva_qty = 1 + (($amsva_order_index + $amsva_item_index) % 2);
                $amsva_line_total = round((float) $amsva_product['price'] * $amsva_qty, 2);

                $amsva_items[] = ['product' => $amsva_product, 'qty' => $amsva_qty, 'total' => $amsva_line_total];
                $amsva_sub_total += $amsva_line_total;
                $amsva_total_qty += $amsva_qty;
            }

            $amsva_shipping = $amsva_sub_total >= 200 ? 0.0 : 10.00;
            $amsva_tax = round($amsva_sub_total * 0.0825, 2);
            $amsva_discount = $amsva_order_index % 5 === 0 ? round($amsva_sub_total * 0.1, 2) : 0.0;
            $amsva_grand_total = round($amsva_sub_total - $amsva_discount + $amsva_shipping + $amsva_tax, 2);
            $amsva_status = $amsva_statuses[$amsva_order_index % count($amsva_statuses)];
            $amsva_created = date('Y-m-d H:i:s', strtotime('-' . (int) floor($amsva_order_index * 1.35) . ' days'));

            $amsva_order_id = Db::insert('orders', [
                'status' => $amsva_status, 'channel_code' => 'default',
                'customer_email' => $amsva_customer['email'],
                'customer_first_name' => $amsva_customer['first_name'],
                'customer_last_name' => $amsva_customer['last_name'],
                'customer_id' => (int) $amsva_customer['id'],
                'shipping_title' => $amsva_shipping === 0.0 ? 'Free Shipping' : 'Flat Rate',
                'shipping_method' => $amsva_shipping === 0.0 ? 'freeshipping_freeshipping' : 'flatrate_flatrate',
                'shipping_description' => $amsva_shipping === 0.0 ? 'Free shipping on this order.' : 'A single flat rate for the whole order.',
                'shipping_amount' => $amsva_shipping, 'sub_total' => $amsva_sub_total, 'grand_total' => $amsva_grand_total,
                'tax_amount' => $amsva_tax, 'discount_amount' => $amsva_discount,
                'coupon_code' => $amsva_discount > 0 ? 'WELCOME10' : null,
                'shipping_discount_amount' => 0, 'shipping_tax_amount' => 0,
                'total_qty_ordered' => $amsva_total_qty, 'base_currency_code' => 'USD', 'order_currency_code' => 'USD',
                'cart_type' => 'default', 'is_gift' => 0, 'gift_message' => '', 'inventory_source_id' => 1,
                'shipping_address_id' => 0, 'billing_address_id' => 0,
                'created_at' => $amsva_created, 'updated_at' => $amsva_created,
            ]);

            foreach (['billing', 'shipping'] as $amsva_address_type) {
                $amsva_address_id = Db::insert('order_addresses', [
                    'order_id' => $amsva_order_id, 'address_type' => $amsva_address_type,
                    'first_name' => $amsva_customer['first_name'], 'last_name' => $amsva_customer['last_name'],
                    'email' => $amsva_customer['email'], 'address1' => '100 Main Street', 'address2' => 'Apt 4B',
                    'city' => 'New York', 'state' => 'NY', 'postcode' => '10001', 'country' => 'US',
                    'phone' => (string) $amsva_customer['phone'], 'company_name' => '', 'created_at' => $amsva_created,
                ]);

                if ($amsva_address_type === 'shipping') {
                    Db::update('orders', ['shipping_address_id' => $amsva_address_id], '`id` = ?', [$amsva_order_id]);
                } else {
                    Db::update('orders', ['billing_address_id' => $amsva_address_id], '`id` = ?', [$amsva_order_id]);
                }
            }

            foreach ($amsva_items as $amsva_item) {
                $amsva_tax_amount = round($amsva_item['total'] * 0.0825, 2);
                $amsva_invoiced = $amsva_status === 'completed' ? $amsva_item['qty'] : 0;
                $amsva_shipped  = $amsva_status === 'completed' ? $amsva_item['qty'] : 0;

                $amsva_order_item_id = Db::insert('order_items', [
                    'name' => $amsva_item['product']['name'], 'sku' => $amsva_item['product']['sku'],
                    'qty' => $amsva_item['qty'], 'price' => (float) $amsva_item['product']['price'],
                    'total' => $amsva_item['total'], 'tax_percent' => 8.25, 'tax_amount' => $amsva_tax_amount,
                    'discount_percent' => 0, 'discount_amount' => 0, 'product_type' => 'simple',
                    'order_id' => $amsva_order_id, 'product_id' => (int) ($amsva_item['product']['product_id'] ?? $amsva_item['product']['id']),
                    'parent_id' => null, 'additional' => null, 'qty_invoiced' => $amsva_invoiced,
                    'qty_shipped' => $amsva_shipped, 'qty_refunded' => 0, 'created_at' => $amsva_created,
                ]);

                if ($amsva_status === 'completed') {
                    $amsva_invoice_id = Db::insert('order_invoices', [
                        'order_id' => $amsva_order_id, 'total_qty' => $amsva_item['qty'], 'state' => 'paid',
                        'grand_total' => round($amsva_item['total'] + $amsva_tax_amount, 2), 'sub_total' => $amsva_item['total'],
                        'tax_amount' => $amsva_tax_amount, 'discount_amount' => 0, 'shipping_amount' => 0, 'created_at' => $amsva_created,
                    ]);

                    Db::insert('invoice_items', [
                        'name' => $amsva_item['product']['name'], 'sku' => $amsva_item['product']['sku'], 'qty' => $amsva_item['qty'],
                        'price' => (float) $amsva_item['product']['price'], 'total' => $amsva_item['total'],
                        'tax_amount' => $amsva_tax_amount, 'discount_amount' => 0,
                        'product_id' => (int) ($amsva_item['product']['id'] ?? 0), 'invoice_id' => $amsva_invoice_id,
                        'order_item_id' => $amsva_order_item_id, 'created_at' => $amsva_created,
                    ]);

                    $amsva_shipment_id = Db::insert('order_shipments', [
                        'total_qty' => $amsva_item['qty'], 'order_id' => $amsva_order_id, 'carrier_title' => 'DHL Express',
                        'track_number' => 'DHL' . str_pad((string) $amsva_order_id, 8, '0', STR_PAD_LEFT), 'created_at' => $amsva_created,
                    ]);

                    Db::insert('shipment_items', [
                        'name' => $amsva_item['product']['name'], 'sku' => $amsva_item['product']['sku'], 'qty' => $amsva_item['qty'],
                        'shipment_id' => $amsva_shipment_id, 'product_id' => (int) ($amsva_item['product']['id'] ?? 0),
                        'order_item_id' => $amsva_order_item_id, 'created_at' => $amsva_created,
                    ]);
                }
            }

            Db::insert('order_payments', [
                'method' => $amsva_payments[$amsva_order_index % count($amsva_payments)],
                'method_title' => ucfirst($amsva_payments[$amsva_order_index % count($amsva_payments)]),
                'order_id' => $amsva_order_id, 'created_at' => $amsva_created,
            ]);

            Db::insert('order_comments', [
                'order_id' => $amsva_order_id, 'customer_notified' => 1,
                'comment' => 'Order placed successfully.', 'created_at' => $amsva_created,
            ]);

            // A couple of approved reviews on popular products.
            if ($amsva_order_index % 3 === 0) {
                $amsva_review_product = $amsva_products[$amsva_order_index % count($amsva_products)];

                Db::insert('customer_reviews', [
                    'customer_id' => (int) $amsva_customer['id'], 'product_id' => (int) $amsva_review_product['id'],
                    'name' => $amsva_customer['first_name'] . ' ' . $amsva_customer['last_name'],
                    'title' => self::reviewTitle($amsva_order_index), 'rating' => 3 + ($amsva_order_index % 3),
                    'comment' => self::reviewBody($amsva_review_product['name'], $amsva_order_index),
                    'status' => 'approved', 'created_at' => $amsva_created, 'updated_at' => $amsva_created,
                ]);
            }
        }
    }

    private static function reviewTitle(int $amsva_index): string
    {
        $amsva_titles = ['Great value for money', 'Exactly as described', 'Would buy again', 'Solid quality', 'Fast delivery', 'Better than expected'];

        return $amsva_titles[$amsva_index % count($amsva_titles)];
    }

    private static function reviewBody(string $amsva_product_name, int $amsva_index): string
    {
        $amsva_bodies = [
            'Really happy with this purchase. Packaging was secure and delivery was quicker than expected.',
            'Quality is excellent for the price. Would definitely recommend to friends and family.',
            'Works exactly as advertised. Setup took two minutes and everything works perfectly.',
            'Good product overall. Only small complaint is that the manual could be clearer.',
            'Third time buying from this store. Consistent quality and great customer support.',
        ];

        return sprintf('%s — reviewed by a verified buyer of %s.', $amsva_bodies[$amsva_index % count($amsva_bodies)], $amsva_product_name);
    }

    /* ---------------------------------------------------------------
     | Artwork generation (pure SVG, no external assets)
     * -------------------------------------------------------------*/
    private static function shortDescription(string $amsva_name, string $amsva_category): string
    {
        $amsva_category_labels = [
            'computers' => 'laptop and workstation', 'mobiles-tablets' => 'smartphone and tablet',
            'audio' => 'audio and sound', 'cameras' => 'camera and imaging',
            'men' => 'menswear', 'women' => 'womenswear', 'kids' => 'kids clothing',
            'furniture' => 'furniture', 'kitchen' => 'kitchen', 'appliances' => 'home appliance',
            'books' => 'book', 'sports-fitness' => 'sports and fitness', 'beauty-health' => 'beauty and health',
        ];

        $amsva_label = $amsva_category_labels[$amsva_category] ?? 'general';

        return sprintf('%s — a premium %s pick at AMSVA Marketplace with fast delivery, genuine warranty and easy 30-day returns.', $amsva_name, $amsva_label);
    }

    private static function longDescription(string $amsva_name, string $amsva_category): string
    {
        return implode('', [
            '<p>' . self::shortDescription($amsva_name, $amsva_category) . '</p>',
            '<h4>Highlights</h4>',
            '<ul><li>Genuine product sourced directly from authorised distributors.</li>',
            '<li>Free shipping on orders above $200 and 30-day hassle-free returns.</li>',
            '<li>Backed by a manufacturer warranty and AMSVA customer support.</li></ul>',
            '<h4>In the box</h4>',
            '<p>' . $amsva_name . ', user guide, warranty card and all standard accessories.</p>',
        ]);
    }

    /** Write a product artwork SVG into storage/uploads/product and return its relative path. */
    private static function saveProductArtwork(string $amsva_name, int $amsva_index, string $amsva_category): string
    {
        $amsva_palettes = [
            ['#E8EEFB', '#060C3B', '#4C6FBF'], ['#FBEDE8', '#7A2E1E', '#E07A5F'],
            ['#EAF6EF', '#1F5136', '#40994A'], ['#F6F2EB', '#3A3226', '#C9A227'],
            ['#F3EAFB', '#3B2A5A', '#7E57C2'], ['#E9F4F8', '#16404F', '#2E8CA6'],
        ];

        [$amsva_bg, $amsva_fg, $amsva_accent] = $amsva_palettes[$amsva_index % count($amsva_palettes)];
        $amsva_glyph = self::categoryGlyph($amsva_category);
        $amsva_initials = strtoupper(substr($amsva_name, 0, 2));
        $amsva_safe_name = htmlspecialchars($amsva_name, ENT_QUOTES, 'UTF-8');

        $amsva_svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 800" width="800" height="800">
  <defs>
    <linearGradient id="amsva_bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="{$amsva_bg}"/>
      <stop offset="100%" stop-color="#FFFFFF"/>
    </linearGradient>
    <radialGradient id="amsva_glow" cx="50%" cy="42%" r="52%">
      <stop offset="0%" stop-color="{$amsva_accent}" stop-opacity="0.35"/>
      <stop offset="100%" stop-color="{$amsva_accent}" stop-opacity="0"/>
    </radialGradient>
  </defs>
  <rect width="800" height="800" fill="url(#amsva_bg)"/>
  <rect width="800" height="800" fill="url(#amsva_glow)"/>
  <g transform="translate(400,330)" fill="none" stroke="{$amsva_fg}" stroke-width="14" stroke-linecap="round" stroke-linejoin="round">{$amsva_glyph}</g>
  <text x="400" y="620" text-anchor="middle" font-family="Poppins, Arial, sans-serif" font-size="40" font-weight="600" fill="{$amsva_fg}">{$amsva_safe_name}</text>
  <text x="400" y="668" text-anchor="middle" font-family="Poppins, Arial, sans-serif" font-size="24" fill="{$amsva_accent}" letter-spacing="6">AM SVA · MARKETPLACE</text>
  <text x="72" y="112" font-family="Poppins, Arial, sans-serif" font-size="26" font-weight="700" fill="{$amsva_accent}">{$amsva_initials}</text>
</svg>
SVG;

        return self::writeArtwork('product', 'product-' . Helper::slug($amsva_name) . '-' . $amsva_index . '.svg', $amsva_svg);
    }

    private static function saveCategoryArtwork(string $amsva_name, int $amsva_index): string
    {
        $amsva_palettes = [['#E8EEFB', '#060C3B'], ['#FBEDE8', '#7A2E1E'], ['#EAF6EF', '#1F5136'], ['#F6F2EB', '#3A3226'], ['#F3EAFB', '#3B2A5A'], ['#E9F4F8', '#16404F']];
        [$amsva_bg, $amsva_fg] = $amsva_palettes[$amsva_index % count($amsva_palettes)];
        $amsva_slug = Helper::slug($amsva_name);
        $amsva_glyph = self::categoryGlyph($amsva_slug);
        $amsva_safe_name = htmlspecialchars($amsva_name, ENT_QUOTES, 'UTF-8');

        $amsva_svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 400" width="600" height="400">
  <rect width="600" height="400" fill="{$amsva_bg}"/>
  <g transform="translate(300,168) scale(0.8)" fill="none" stroke="{$amsva_fg}" stroke-width="13" stroke-linecap="round" stroke-linejoin="round">{$amsva_glyph}</g>
  <text x="300" y="330" text-anchor="middle" font-family="Poppins, Arial, sans-serif" font-size="30" font-weight="600" fill="{$amsva_fg}">{$amsva_safe_name}</text>
</svg>
SVG;

        return self::writeArtwork('category', 'category-' . $amsva_slug . '.svg', $amsva_svg);
    }

    private static function saveBannerArtwork(int $amsva_index, string $amsva_title): string
    {
        $amsva_palettes = [
            ['#060C3B', '#F6F2EB', '#4C6FBF'], ['#1F5136', '#F6F2EB', '#40994A'],
            ['#3B2A5A', '#F6F2EB', '#7E57C2'],
        ];

        [$amsva_bg, $amsva_fg, $amsva_accent] = $amsva_palettes[($amsva_index - 1) % count($amsva_palettes)];
        $amsva_glyph = self::categoryGlyph(['electronics', 'home-living', 'audio'][($amsva_index - 1) % 3]);
        $amsva_safe_title = htmlspecialchars($amsva_title, ENT_QUOTES, 'UTF-8');

        $amsva_svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1600 520" width="1600" height="520">
  <defs>
    <linearGradient id="amsva_banner" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="{$amsva_bg}"/>
      <stop offset="100%" stop-color="{$amsva_accent}"/>
    </linearGradient>
  </defs>
  <rect width="1600" height="520" fill="url(#amsva_banner)"/>
  <circle cx="1220" cy="260" r="190" fill="{$amsva_fg}" fill-opacity="0.10"/>
  <circle cx="1220" cy="260" r="130" fill="{$amsva_fg}" fill-opacity="0.12"/>
  <g transform="translate(1220,260) scale(1.35)" fill="none" stroke="{$amsva_fg}" stroke-width="12" stroke-linecap="round" stroke-linejoin="round">{$amsva_glyph}</g>
  <text x="120" y="248" font-family="Poppins, Arial, sans-serif" font-size="64" font-weight="700" fill="{$amsva_fg}">{$amsva_safe_title}</text>
  <text x="120" y="300" font-family="Poppins, Arial, sans-serif" font-size="24" fill="{$amsva_fg}" fill-opacity="0.75" letter-spacing="4">AM SVA · MARKETPLACE</text>
</svg>
SVG;

        return self::writeArtwork('banner', 'banner-' . $amsva_index . '.svg', $amsva_svg);
    }

    /** Simple line-art glyph per category so demo artwork looks intentional. */
    private static function categoryGlyph(string $amsva_category): string
    {
        return match ($amsva_category) {
            'electronics', 'computers'      => '<rect x="-110" y="-80" width="220" height="140" rx="12"/><path d="M-150 80h300"/>',
            'mobiles-tablets'               => '<rect x="-60" y="-120" width="120" height="240" rx="18"/><path d="M-20 96h40"/>',
            'audio'                         => '<path d="M-90 40v-30a90 90 0 01180 0v30"/><rect x="-120" y="30" width="46" height="90" rx="14"/><rect x="74" y="30" width="46" height="90" rx="14"/>',
            'cameras'                       => '<path d="M-130-40h60l24-34h92l24 34h60v150h-260z"/><circle cx="0" cy="30" r="48"/>',
            'men', 'women', 'kids', 'fashion' => '<path d="M-70-90l70 40 70-40 60 40-30 60-30-14v104h-140v-104l-30 14-30-60z"/>',
            'furniture', 'home-living'      => '<path d="M-130 20h260v110h-260z"/><path d="M-100-60h200v80h-200z"/><path d="M-110 130v40M110 130v40"/>',
            'kitchen'                       => '<path d="M-90-110v230M-90 60h180M90-110v230"/><circle cx="0" cy="-40" r="34"/>',
            'appliances'                    => '<rect x="-90" y="-130" width="180" height="260" rx="18"/><circle cx="0" cy="20" r="52"/><path d="M-50-96h100"/>',
            'books'                         => '<path d="M-120-100h96a44 44 0 0144 44v156a44 44 0 00-44-44h-96z"/><path d="M120-100H24a44 44 0 00-44 44v156a44 44 0 0144-44h96z"/>',
            'sports-fitness'                => '<path d="M-140 0h280"/><rect x="-170" y="-34" width="34" height="68" rx="10"/><rect x="136" y="-34" width="34" height="68" rx="10"/><rect x="-130" y="-56" width="30" height="112" rx="10"/><rect x="100" y="-56" width="30" height="112" rx="10"/>',
            'beauty-health'                 => '<path d="M-46-130h92v54h-92z"/><path d="M-70-76h140v206h-140z"/><path d="M-34 40h68v60h-68z"/>',
            default                         => '<circle cx="0" cy="0" r="110"/><path d="M-40 0h80M0-40v80"/>',
        };
    }

    /** Persist an SVG file and return its storage-relative path. */
    private static function writeArtwork(string $amsva_folder, string $amsva_filename, string $amsva_svg): string
    {
        $amsva_directory = Config::storagePath('uploads/' . $amsva_folder);
        $amsva_target    = $amsva_directory . '/' . $amsva_filename;

        file_put_contents($amsva_target, $amsva_svg);

        return $amsva_folder . '/' . $amsva_filename;
    }
}
