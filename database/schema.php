<?php
/**
 * AMSVA Marketplace — Schema definition.
 *
 * Single source of truth for the database structure. `install.php` renders it
 * into MySQL or SQLite DDL depending on the configured driver, so both the
 * production host and the local sandbox share one definition.
 *
 * Column DSL:
 *   'pk'              auto-increment primary key
 *   'int'             integer
 *   'string:N'        varchar(N)
 *   'text'            long text
 *   'decimal:P,S'     fixed point number
 *   'bool'            0/1 flag
 *   'date'            Y-m-d
 *   'datetime'        Y-m-d H:i:s
 *   'json'            structured payload
 */

return [

    /* ---------------------------------------------------------------------
     | Core / store configuration
     * -------------------------------------------------------------------*/
    'locales' => [
        'columns' => ['id' => 'pk', 'code' => 'string:10', 'name' => 'string:100', 'created_at' => 'datetime'],
        'indexes' => ['code'],
    ],
    'currencies' => [
        'columns' => ['id' => 'pk', 'code' => 'string:10', 'name' => 'string:100', 'symbol' => 'string:10', 'created_at' => 'datetime'],
        'indexes' => ['code'],
    ],
    'currency_exchange_rates' => [
        'columns' => ['id' => 'pk', 'rate' => 'decimal:12,6', 'target_currency' => 'string:10', 'base_currency' => 'string:10', 'created_at' => 'datetime'],
        'indexes' => [['target_currency', 'base_currency']],
    ],
    'channels' => [
        'columns' => [
            'id' => 'pk', 'code' => 'string:50', 'name' => 'string:100', 'theme' => 'string:100',
            'hostname' => 'string:191', 'default_locale_code' => 'string:10', 'base_currency_code' => 'string:10',
            'root_category_id' => 'int', 'home_seo' => 'json', 'logo' => 'string:255', 'favicon' => 'string:255',
            'maintenance_mode' => 'bool', 'created_at' => 'datetime', 'updated_at' => 'datetime',
        ],
        'indexes' => ['code'],
    ],
    'core_config' => [
        'columns' => [
            'id' => 'pk', 'code' => 'string:191', 'value' => 'text', 'channel_code' => 'string:50',
            'locale_code' => 'string:10', 'created_at' => 'datetime', 'updated_at' => 'datetime',
        ],
        'indexes' => ['code'],
    ],
    'themes' => [
        'columns' => ['id' => 'pk', 'code' => 'string:100', 'name' => 'string:100', 'type' => 'string:50', 'sort' => 'int', 'created_at' => 'datetime'],
        'indexes' => ['code'],
    ],
    'theme_customizations' => [
        'columns' => [
            'id' => 'pk', 'name' => 'string:191', 'type' => 'string:50', 'sort' => 'int', 'status' => 'int',
            'theme_code' => 'string:100', 'channel_code' => 'string:50', 'options' => 'json',
            'created_at' => 'datetime', 'updated_at' => 'datetime',
        ],
        'indexes' => ['type'],
    ],

    /* ---------------------------------------------------------------------
     | Customers
     * -------------------------------------------------------------------*/
    'customer_groups' => [
        'columns' => ['id' => 'pk', 'name' => 'string:100', 'is_user_defined' => 'bool', 'created_at' => 'datetime'],
        'indexes' => ['name'],
    ],
    'customers' => [
        'columns' => [
            'id' => 'pk', 'email' => 'string:191', 'first_name' => 'string:100', 'last_name' => 'string:100',
            'password' => 'string:255', 'phone' => 'string:30', 'gender' => 'string:10', 'date_of_birth' => 'date',
            'customer_group_id' => 'int', 'status' => 'int', 'is_verified' => 'bool', 'token' => 'string:191',
            'remember_token' => 'string:100', 'notes' => 'text', 'subscribed_to_news_letter' => 'bool',
            'created_at' => 'datetime', 'updated_at' => 'datetime',
        ],
        'indexes' => ['email', 'customer_group_id'],
    ],
    'customer_password_resets' => [
        'columns' => ['id' => 'pk', 'customer_id' => 'int', 'token_hash' => 'string:64', 'expires_at' => 'int'],
        'unique' => [['customer_id'], ['token_hash']],
    ],
    'customer_social_identities' => [
        'columns' => ['id' => 'pk', 'customer_id' => 'int', 'provider' => 'string:20', 'subject_hash' => 'string:64', 'created_at' => 'datetime'],
        'indexes' => ['customer_id'],
        'unique' => [['provider', 'subject_hash'], ['customer_id', 'provider']],
    ],
    'customer_addresses' => [
        'columns' => [
            'id' => 'pk', 'customer_id' => 'int', 'company_name' => 'string:191', 'first_name' => 'string:100',
            'last_name' => 'string:100', 'email' => 'string:191', 'address1' => 'string:191', 'address2' => 'string:191',
            'city' => 'string:100', 'state' => 'string:100', 'postcode' => 'string:20', 'country' => 'string:100',
            'phone' => 'string:30', 'default_address' => 'bool', 'vat_id' => 'string:50', 'created_at' => 'datetime',
        ],
        'indexes' => ['customer_id'],
    ],
    'customer_wishlist' => [
        'columns' => ['id' => 'pk', 'customer_id' => 'int', 'product_id' => 'int', 'additional' => 'json', 'created_at' => 'datetime'],
        'indexes' => ['customer_id', 'product_id'],
    ],
    'customer_compare' => [
        'columns' => ['id' => 'pk', 'customer_id' => 'int', 'product_id' => 'int', 'created_at' => 'datetime'],
        'indexes' => ['customer_id', 'product_id'],
    ],
    'customer_reviews' => [
        'columns' => [
            'id' => 'pk', 'customer_id' => 'int', 'product_id' => 'int', 'name' => 'string:191', 'title' => 'string:191',
            'rating' => 'int', 'comment' => 'text', 'status' => 'string:20', 'created_at' => 'datetime', 'updated_at' => 'datetime',
        ],
        'indexes' => ['product_id', 'customer_id', 'status'],
    ],

    /* ---------------------------------------------------------------------
     | Catalog
     * -------------------------------------------------------------------*/
    'categories' => [
        'columns' => [
            'id' => 'pk', 'parent_id' => 'int', 'position' => 'int', 'status' => 'int', 'display_mode' => 'string:30',
            'image' => 'string:255', 'name' => 'string:191', 'slug' => 'string:191', 'description' => 'text',
            'meta_title' => 'string:191', 'meta_description' => 'string:500', 'meta_keywords' => 'string:500',
            'created_at' => 'datetime', 'updated_at' => 'datetime',
        ],
        'indexes' => ['parent_id', 'slug', 'status'],
    ],
    'brands' => [
        'columns' => ['id' => 'pk', 'name' => 'string:191', 'slug' => 'string:191', 'image' => 'string:255', 'created_at' => 'datetime', 'updated_at' => 'datetime'],
        'unique' => ['slug'],
    ],
    'product_brands' => [
        'columns' => ['id' => 'pk', 'product_id' => 'int', 'brand_id' => 'int'],
        'indexes' => ['brand_id'],
        'unique' => ['product_id'],
    ],
    'product_categories' => [
        'columns' => ['id' => 'pk', 'product_id' => 'int', 'category_id' => 'int'],
        'indexes' => ['product_id', 'category_id'],
    ],
    'attributes' => [
        'columns' => [
            'id' => 'pk', 'code' => 'string:191', 'admin_name' => 'string:191', 'type' => 'string:50',
            'validation' => 'string:50', 'position' => 'int', 'is_required' => 'bool', 'is_unique' => 'bool',
            'value_per_locale' => 'bool', 'value_per_channel' => 'bool', 'is_filterable' => 'bool',
            'is_configurable' => 'bool', 'is_visible_on_front' => 'bool', 'is_comparable' => 'bool',
            'swatch_type' => 'string:30', 'created_at' => 'datetime', 'updated_at' => 'datetime',
        ],
        'indexes' => ['code'],
    ],
    'attribute_options' => [
        'columns' => ['id' => 'pk', 'attribute_id' => 'int', 'code' => 'string:191', 'label' => 'string:191', 'swatch_value' => 'string:50', 'position' => 'int'],
        'indexes' => ['attribute_id'],
    ],
    'attribute_groups' => [
        'columns' => ['id' => 'pk', 'name' => 'string:100', 'code' => 'string:100', 'is_user_defined' => 'bool', 'created_at' => 'datetime'],
        'indexes' => ['code'],
    ],
    'products' => [
        'columns' => [
            'id' => 'pk', 'type' => 'string:30', 'sku' => 'string:191', 'parent_id' => 'intnull', 'attribute_family_id' => 'intnull',
            'name' => 'string:191', 'slug' => 'string:191', 'short_description' => 'text', 'description' => 'text',
            'price' => 'decimal:12,4', 'special_price' => 'decimalnull:12,4', 'special_price_from' => 'date', 'special_price_to' => 'date',
            'status' => 'int', 'visible_individually' => 'bool', 'weight' => 'decimal:12,4', 'width' => 'decimal:12,4',
            'height' => 'decimal:12,4', 'depth' => 'decimal:12,4', 'guest_checkout' => 'bool', 'new' => 'bool',
            'featured' => 'bool', 'tax_category_id' => 'intnull', 'meta_title' => 'string:191',
            'meta_description' => 'string:500', 'meta_keywords' => 'string:500', 'url_key' => 'string:191',
            'created_at' => 'datetime', 'updated_at' => 'datetime',
        ],
        'indexes' => ['slug', 'parent_id', 'status', 'type'],
        'unique' => ['sku'],
    ],
    'product_images' => [
        'columns' => ['id' => 'pk', 'type' => 'string:30', 'path' => 'string:255', 'product_id' => 'int', 'position' => 'int'],
        'indexes' => ['product_id'],
    ],
    'inventory_sources' => [
        'columns' => [
            'id' => 'pk', 'code' => 'string:191', 'name' => 'string:191', 'status' => 'int', 'contact_name' => 'string:191',
            'email' => 'string:191', 'contact_number' => 'string:30', 'address' => 'string:500', 'city' => 'string:100',
            'postcode' => 'string:20', 'state' => 'string:100', 'country' => 'string:100', 'priority' => 'int',
            'latitude' => 'decimal:12,6', 'longitude' => 'decimal:12,6', 'created_at' => 'datetime', 'updated_at' => 'datetime',
        ],
        'indexes' => ['code'],
    ],
    'product_inventories' => [
        'columns' => ['id' => 'pk', 'qty' => 'int', 'product_id' => 'int', 'inventory_source_id' => 'int'],
        'indexes' => ['product_id', 'inventory_source_id'],
    ],
    'product_attribute_values' => [
        'columns' => [
            'id' => 'pk', 'product_id' => 'int', 'attribute_id' => 'int', 'text_value' => 'text', 'boolean_value' => 'bool',
            'integer_value' => 'int', 'float_value' => 'decimal:12,4', 'datetime_value' => 'datetime', 'date_value' => 'date',
            'json_value' => 'json',
        ],
        'indexes' => ['product_id', 'attribute_id'],
    ],
    'product_super_attributes' => [
        'columns' => ['id' => 'pk', 'product_id' => 'int', 'attribute_id' => 'int'],
        'indexes' => ['product_id', 'attribute_id'],
    ],

    /* ---------------------------------------------------------------------
     | Sales — cart
     * -------------------------------------------------------------------*/
    'carts' => [
        'columns' => [
            'id' => 'pk', 'customer_email' => 'string:191', 'customer_id' => 'intnull', 'session_id' => 'string:191',
            'is_guest' => 'bool', 'currency' => 'string:10', 'channel_code' => 'string:50', 'items_count' => 'int',
            'items_qty' => 'decimal:12,4', 'grand_total' => 'decimal:12,4', 'sub_total' => 'decimal:12,4',
            'tax_total' => 'decimal:12,4', 'discount_amount' => 'decimal:12,4', 'coupon_code' => 'string:50',
            'shipping_method' => 'string:100', 'shipping_title' => 'string:100', 'shipping_amount' => 'decimal:12,4',
            'shipping_discount_amount' => 'decimal:12,4', 'checkout_method' => 'string:20',
            'created_at' => 'datetime', 'updated_at' => 'datetime',
        ],
        'indexes' => ['customer_id', 'session_id'],
    ],
    'cart_items' => [
        'columns' => [
            'id' => 'pk', 'quantity' => 'decimal:12,4', 'cart_id' => 'int', 'product_id' => 'int', 'name' => 'string:191',
            'price' => 'decimal:12,4', 'total' => 'decimal:12,4', 'price_type' => 'string:30', 'sku' => 'string:191',
            'type' => 'string:30', 'parent_id' => 'intnull', 'additional' => 'json', 'discount_percent' => 'decimal:12,4',
            'discount_amount' => 'decimal:12,4', 'tax_percent' => 'decimal:12,4', 'tax_amount' => 'decimal:12,4',
            'created_at' => 'datetime', 'updated_at' => 'datetime',
        ],
        'indexes' => ['cart_id', 'product_id'],
    ],
    'cart_addresses' => [
        'columns' => [
            'id' => 'pk', 'cart_id' => 'int', 'address_type' => 'string:20', 'first_name' => 'string:100',
            'last_name' => 'string:100', 'email' => 'string:191', 'address1' => 'string:191', 'address2' => 'string:191',
            'city' => 'string:100', 'state' => 'string:100', 'postcode' => 'string:20', 'country' => 'string:100',
            'phone' => 'string:30', 'company_name' => 'string:191', 'created_at' => 'datetime',
        ],
        'indexes' => ['cart_id', 'address_type'],
    ],
    'cart_shipping_rates' => [
        'columns' => [
            'id' => 'pk', 'carrier' => 'string:100', 'carrier_title' => 'string:100', 'method' => 'string:100',
            'method_title' => 'string:100', 'method_description' => 'string:255', 'price' => 'decimal:12,4',
            'cart_address_id' => 'int', 'cart_id' => 'int', 'created_at' => 'datetime',
        ],
        'indexes' => ['cart_id'],
    ],

    /* ---------------------------------------------------------------------
     | Sales — orders
     * -------------------------------------------------------------------*/
    'orders' => [
        'columns' => [
            'id' => 'pk', 'status' => 'string:30', 'channel_code' => 'string:50', 'customer_email' => 'string:191',
            'customer_first_name' => 'string:100', 'customer_last_name' => 'string:100', 'customer_id' => 'intnull',
            'shipping_title' => 'string:100', 'shipping_method' => 'string:100', 'shipping_description' => 'string:255',
            'shipping_amount' => 'decimal:12,4', 'sub_total' => 'decimal:12,4', 'grand_total' => 'decimal:12,4',
            'tax_amount' => 'decimal:12,4', 'discount_amount' => 'decimal:12,4', 'coupon_code' => 'string:50',
            'shipping_discount_amount' => 'decimal:12,4', 'shipping_tax_amount' => 'decimal:12,4',
            'total_qty_ordered' => 'decimal:12,4', 'base_currency_code' => 'string:10', 'order_currency_code' => 'string:10',
            'cart_type' => 'string:30', 'is_gift' => 'bool', 'gift_message' => 'text', 'inventory_source_id' => 'intnull',
            'shipping_address_id' => 'intnull', 'billing_address_id' => 'intnull', 'created_at' => 'datetime', 'updated_at' => 'datetime',
        ],
        'indexes' => ['customer_id', 'status', 'created_at'],
    ],
    'order_addresses' => [
        'columns' => [
            'id' => 'pk', 'order_id' => 'int', 'address_type' => 'string:20', 'first_name' => 'string:100',
            'last_name' => 'string:100', 'email' => 'string:191', 'address1' => 'string:191', 'address2' => 'string:191',
            'city' => 'string:100', 'state' => 'string:100', 'postcode' => 'string:20', 'country' => 'string:100',
            'phone' => 'string:30', 'company_name' => 'string:191', 'created_at' => 'datetime',
        ],
        'indexes' => ['order_id', 'address_type'],
    ],
    'order_items' => [
        'columns' => [
            'id' => 'pk', 'name' => 'string:191', 'sku' => 'string:191', 'qty' => 'decimal:12,4', 'price' => 'decimal:12,4',
            'total' => 'decimal:12,4', 'tax_percent' => 'decimal:12,4', 'tax_amount' => 'decimal:12,4',
            'discount_percent' => 'decimal:12,4', 'discount_amount' => 'decimal:12,4', 'product_type' => 'string:30',
            'order_id' => 'int', 'product_id' => 'int', 'parent_id' => 'intnull', 'additional' => 'json',
            'qty_invoiced' => 'decimal:12,4', 'qty_shipped' => 'decimal:12,4', 'qty_refunded' => 'decimal:12,4',
            'created_at' => 'datetime',
        ],
        'indexes' => ['order_id', 'product_id'],
    ],
    'order_payments' => [
        'columns' => ['id' => 'pk', 'method' => 'string:100', 'method_title' => 'string:100', 'order_id' => 'int', 'created_at' => 'datetime'],
        'indexes' => ['order_id'],
    ],
    'order_shipments' => [
        'columns' => ['id' => 'pk', 'total_qty' => 'decimal:12,4', 'order_id' => 'int', 'carrier_title' => 'string:100', 'track_number' => 'string:100', 'created_at' => 'datetime'],
        'indexes' => ['order_id'],
    ],
    'shipment_items' => [
        'columns' => ['id' => 'pk', 'name' => 'string:191', 'sku' => 'string:191', 'qty' => 'decimal:12,4', 'shipment_id' => 'int', 'product_id' => 'int', 'order_item_id' => 'int', 'created_at' => 'datetime'],
        'indexes' => ['shipment_id'],
    ],
    'order_invoices' => [
        'columns' => [
            'id' => 'pk', 'order_id' => 'int', 'total_qty' => 'decimal:12,4', 'state' => 'string:30',
            'grand_total' => 'decimal:12,4', 'sub_total' => 'decimal:12,4', 'tax_amount' => 'decimal:12,4',
            'discount_amount' => 'decimal:12,4', 'shipping_amount' => 'decimal:12,4', 'created_at' => 'datetime',
        ],
        'indexes' => ['order_id'],
    ],
    'invoice_items' => [
        'columns' => ['id' => 'pk', 'name' => 'string:191', 'sku' => 'string:191', 'qty' => 'decimal:12,4', 'price' => 'decimal:12,4', 'total' => 'decimal:12,4', 'tax_amount' => 'decimal:12,4', 'discount_amount' => 'decimal:12,4', 'product_id' => 'int', 'invoice_id' => 'int', 'order_item_id' => 'int', 'created_at' => 'datetime'],
        'indexes' => ['invoice_id'],
    ],
    'order_refunds' => [
        'columns' => [
            'id' => 'pk', 'order_id' => 'int', 'total_qty' => 'decimal:12,4', 'state' => 'string:30',
            'adjustment_refund' => 'decimal:12,4', 'adjustment_fee' => 'decimal:12,4', 'sub_total' => 'decimal:12,4',
            'tax_amount' => 'decimal:12,4', 'shipping_amount' => 'decimal:12,4', 'discount_amount' => 'decimal:12,4',
            'grand_total' => 'decimal:12,4', 'created_at' => 'datetime',
        ],
        'indexes' => ['order_id'],
    ],
    'refund_items' => [
        'columns' => ['id' => 'pk', 'name' => 'string:191', 'sku' => 'string:191', 'qty' => 'decimal:12,4', 'price' => 'decimal:12,4', 'total' => 'decimal:12,4', 'product_id' => 'int', 'refund_id' => 'int', 'order_item_id' => 'int', 'created_at' => 'datetime'],
        'indexes' => ['refund_id'],
    ],
    'order_transactions' => [
        'columns' => ['id' => 'pk', 'transaction_id' => 'string:191', 'status' => 'string:30', 'title' => 'string:191', 'amount' => 'decimal:12,4', 'price' => 'decimal:12,4', 'order_id' => 'int', 'invoice_id' => 'intnull', 'created_at' => 'datetime'],
        'indexes' => ['order_id'],
    ],
    'order_comments' => [
        'columns' => ['id' => 'pk', 'order_id' => 'int', 'customer_notified' => 'bool', 'comment' => 'text', 'created_at' => 'datetime'],
        'indexes' => ['order_id'],
    ],

    /* ---------------------------------------------------------------------
     | Promotions
     * -------------------------------------------------------------------*/
    'cart_rules' => [
        'columns' => [
            'id' => 'pk', 'name' => 'string:191', 'description' => 'text', 'starts_from' => 'date', 'ends_till' => 'date',
            'status' => 'int', 'coupon_type' => 'string:30', 'usage_per_coupon' => 'int', 'usage_per_customer' => 'int',
            'uses_per_coupon' => 'int', 'uses_per_customer' => 'int', 'times_used' => 'int', 'condition_type' => 'string:10',
            'conditions' => 'json', 'action_type' => 'string:30', 'discount_amount' => 'decimal:12,4', 'discount_step' => 'int',
            'apply_to_shipping' => 'bool', 'free_shipping' => 'bool', 'end_other_rules' => 'bool', 'sort_order' => 'int',
            'created_at' => 'datetime', 'updated_at' => 'datetime',
        ],
        'indexes' => ['status'],
    ],
    'cart_rule_coupons' => [
        'columns' => ['id' => 'pk', 'cart_rule_id' => 'int', 'code' => 'string:50', 'usage_limit' => 'int', 'usage_per_customer' => 'int', 'times_used' => 'int', 'type' => 'string:20', 'created_at' => 'datetime'],
        'indexes' => ['code', 'cart_rule_id'],
    ],
    'cart_rule_channels' => [
        'columns' => ['id' => 'pk', 'cart_rule_id' => 'int', 'channel_id' => 'int'],
        'indexes' => ['cart_rule_id'],
    ],
    'cart_rule_customers' => [
        'columns' => ['id' => 'pk', 'cart_rule_id' => 'int', 'customer_id' => 'int'],
        'indexes' => ['cart_rule_id', 'customer_id'],
    ],
    'catalog_rules' => [
        'columns' => [
            'id' => 'pk', 'name' => 'string:191', 'description' => 'text', 'starts_from' => 'date', 'ends_till' => 'date',
            'status' => 'int', 'condition_type' => 'string:10', 'conditions' => 'json', 'action_type' => 'string:30',
            'discount_amount' => 'decimal:12,4', 'sort_order' => 'int', 'created_at' => 'datetime', 'updated_at' => 'datetime',
        ],
        'indexes' => ['status'],
    ],
    'catalog_rule_products' => [
        'columns' => ['id' => 'pk', 'catalog_rule_id' => 'int', 'product_id' => 'int'],
        'indexes' => ['catalog_rule_id', 'product_id'],
    ],

    /* ---------------------------------------------------------------------
     | Content, marketing, search
     * -------------------------------------------------------------------*/
    'cms_pages' => [
        'columns' => [
            'id' => 'pk', 'layout' => 'string:50', 'url_key' => 'string:191', 'page_title' => 'string:191',
            'html_content' => 'text', 'content' => 'text', 'meta_title' => 'string:191',
            'meta_description' => 'string:500', 'meta_keywords' => 'string:500', 'channels' => 'json',
            'created_at' => 'datetime', 'updated_at' => 'datetime',
        ],
        'indexes' => ['url_key'],
    ],
    'cms_blocks' => [
        'columns' => ['id' => 'pk', 'title' => 'string:191', 'html_content' => 'text', 'content' => 'text', 'position' => 'int', 'created_at' => 'datetime', 'updated_at' => 'datetime'],
        'indexes' => ['title'],
    ],
    'newsletter_subscribers' => [
        'columns' => ['id' => 'pk', 'email' => 'string:191', 'token' => 'string:100', 'is_subscribed' => 'bool', 'customer_id' => 'intnull', 'created_at' => 'datetime', 'updated_at' => 'datetime'],
        'indexes' => ['email'],
    ],
    'email_templates' => [
        'columns' => ['id' => 'pk', 'name' => 'string:191', 'code' => 'string:191', 'content' => 'text', 'status' => 'int', 'created_at' => 'datetime'],
        'indexes' => ['code'],
    ],
    'search_terms' => [
        'columns' => ['id' => 'pk', 'term' => 'string:191', 'results' => 'int', 'uses' => 'int', 'popular' => 'bool', 'redirect_url' => 'string:255', 'created_at' => 'datetime'],
        'indexes' => ['term'],
        'unique'  => ['term'],
    ],
    'search_synonyms' => [
        'columns' => ['id' => 'pk', 'term' => 'string:191', 'synonyms' => 'text', 'created_at' => 'datetime'],
        'indexes' => ['term'],
    ],

    /* Finance cash journal. Reversals are new rows, never destructive edits. */
    'finance_entries' => [
        'columns' => [
            'id' => 'pk', 'entry_date' => 'date', 'kind' => 'string:30',
            'amount' => 'decimal:12,2', 'currency' => 'string:10', 'description' => 'string:191',
            'counterparty' => 'string:191', 'reference' => 'string:100',
            'created_by' => 'int', 'reversal_of' => 'intnull', 'created_at' => 'datetime',
        ],
        'indexes' => ['entry_date', 'kind'],
        'unique' => ['reversal_of'],
    ],

    /* ---------------------------------------------------------------------
     | System — users, roles, taxes
     * -------------------------------------------------------------------*/
    'roles' => [
        'columns' => ['id' => 'pk', 'name' => 'string:100', 'description' => 'text', 'permission_type' => 'string:30', 'created_at' => 'datetime'],
        'indexes' => ['name'],
    ],
    'user_permissions' => [
        'columns' => ['id' => 'pk', 'role_id' => 'int', 'permission' => 'string:191'],
        'indexes' => ['role_id'],
    ],
    'core_users' => [
        'columns' => [
            'id' => 'pk', 'name' => 'string:191', 'email' => 'string:191', 'password' => 'string:255', 'api_token' => 'string:191',
            'status' => 'int', 'role_id' => 'int', 'created_at' => 'datetime', 'updated_at' => 'datetime',
        ],
        'indexes' => ['email', 'role_id'],
    ],
    'tax_categories' => [
        'columns' => ['id' => 'pk', 'code' => 'string:100', 'name' => 'string:100', 'description' => 'text', 'created_at' => 'datetime', 'updated_at' => 'datetime'],
        'indexes' => ['code'],
    ],
    'tax_rates' => [
        'columns' => ['id' => 'pk', 'identifier' => 'string:100', 'country' => 'string:100', 'state' => 'string:100', 'zip_code' => 'string:20', 'zip_from' => 'string:20', 'zip_to' => 'string:20', 'tax_rate' => 'decimal:12,4', 'created_at' => 'datetime', 'updated_at' => 'datetime'],
        'indexes' => ['identifier'],
    ],
    'tax_mappings' => [
        'columns' => ['id' => 'pk', 'tax_category_id' => 'int', 'tax_rate_id' => 'int', 'product_id' => 'intnull', 'created_at' => 'datetime'],
        'indexes' => ['tax_category_id'],
    ],

    /* ---------------------------------------------------------------------
     | Misc
     * -------------------------------------------------------------------*/
    'core_sessions' => [
        'columns' => ['id' => 'pk', 'session_id' => 'string:191', 'payload' => 'text', 'last_activity' => 'int'],
        'indexes' => ['session_id'],
    ],
    'activity_logs' => [
        'columns' => ['id' => 'pk', 'user_type' => 'string:30', 'user_id' => 'int', 'action' => 'string:191', 'description' => 'text', 'ip_address' => 'string:50', 'created_at' => 'datetime'],
        'indexes' => ['created_at'],
    ],
];
