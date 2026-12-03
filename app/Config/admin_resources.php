<?php
/**
 * AMSVA Marketplace — Admin resource definitions.
 *
 * Each entry describes a back-office CRUD section: the table it manages, the
 * columns shown in the datagrid, and the fields rendered on the create/edit
 * form. `ResourceController` turns these definitions into full pages, which
 * keeps the dozens of smaller admin sections consistent and small.
 */

return [

    /* ---------------------------- Catalog -------------------------- */
    'catalog/attributes' => [
        'title'      => 'Attributes',
        'table'      => 'attributes',
        'creatable'  => true,
        'order_by'   => '`position` ASC, `id` ASC',
        'search'     => ['code', 'admin_name'],
        'columns'    => ['id' => 'ID', 'code' => 'Code', 'admin_name' => 'Label', 'type' => 'Type', 'is_required' => 'Required', 'is_configurable' => 'Configurable', 'is_filterable' => 'Filterable'],
        'fields'     => [
            'code'             => ['label' => 'Code', 'type' => 'text', 'rules' => 'required|max:191'],
            'admin_name'       => ['label' => 'Label', 'type' => 'text', 'rules' => 'required|max:191'],
            'type'             => ['label' => 'Catalog Input Type', 'type' => 'select', 'options' => ['text' => 'Text', 'textarea' => 'Text Area', 'select' => 'Select', 'multiselect' => 'Multi Select', 'checkbox' => 'Checkbox', 'boolean' => 'Yes/No', 'integer' => 'Integer', 'float' => 'Decimal', 'date' => 'Date', 'datetime' => 'DateTime', 'json' => 'JSON']],
            'swatch_type'      => ['label' => 'Swatch Type', 'type' => 'select', 'options' => ['text' => 'Text', 'color' => 'Color', 'image' => 'Image', 'dropdown' => 'Dropdown']],
            'position'         => ['label' => 'Position', 'type' => 'number', 'default' => 0],
            'is_required'      => ['label' => 'Value Required', 'type' => 'boolean'],
            'is_unique'        => ['label' => 'Value Unique', 'type' => 'boolean'],
            'is_filterable'    => ['label' => 'Use in Filter', 'type' => 'boolean'],
            'is_configurable'  => ['label' => 'Use to Create Configurable Product', 'type' => 'boolean'],
            'is_visible_on_front' => ['label' => 'Visible on Product View Page', 'type' => 'boolean'],
            'is_comparable'    => ['label' => 'Comparable', 'type' => 'boolean'],
        ],
    ],

    'catalog/families' => [
        'title'     => 'Attribute Families',
        'table'     => 'attribute_groups',
        'creatable' => true,
        'order_by'  => '`id` ASC',
        'search'    => ['name', 'code'],
        'columns'   => ['id' => 'ID', 'code' => 'Code', 'name' => 'Name', 'is_user_defined' => 'User Defined'],
        'fields'    => [
            'code' => ['label' => 'Code', 'type' => 'text', 'rules' => 'required|max:100'],
            'name' => ['label' => 'Name', 'type' => 'text', 'rules' => 'required|max:100'],
            'is_user_defined' => ['label' => 'User Defined', 'type' => 'boolean', 'default' => 1],
        ],
    ],

    /* ----------------------------- Sales --------------------------- */
    'sales/invoices' => [
        'title'      => 'Invoices',
        'table'      => 'order_invoices',
        'creatable'  => false,
        'read_only'  => true,
        'order_by'   => '`id` DESC',
        'search'     => ['order_id', 'state'],
        'columns'    => ['id' => 'Invoice #', 'order_id' => 'Order #', 'total_qty' => 'Qty', 'state' => 'State', 'grand_total' => 'Grand Total', 'created_at' => 'Created'],
        'link'       => ['order_id' => '/admin/sales/orders/view/{order_id}'],
        'badges'     => ['state' => 'doc_status'],
        'money'      => ['grand_total'],
    ],

    'sales/shipments' => [
        'title'     => 'Shipments',
        'table'     => 'order_shipments',
        'creatable' => false,
        'read_only' => true,
        'order_by'  => '`id` DESC',
        'search'    => ['carrier_title', 'track_number'],
        'columns'   => ['id' => 'Shipment #', 'order_id' => 'Order #', 'total_qty' => 'Qty', 'carrier_title' => 'Carrier', 'track_number' => 'Tracking #', 'created_at' => 'Created'],
        'link'      => ['order_id' => '/admin/sales/orders/view/{order_id}'],
    ],

    'sales/refunds' => [
        'title'     => 'Refunds',
        'table'     => 'order_refunds',
        'creatable' => false,
        'read_only' => true,
        'order_by'  => '`id` DESC',
        'search'    => ['order_id', 'state'],
        'columns'   => ['id' => 'Refund #', 'order_id' => 'Order #', 'total_qty' => 'Qty', 'state' => 'State', 'grand_total' => 'Refunded', 'created_at' => 'Created'],
        'link'      => ['order_id' => '/admin/sales/orders/view/{order_id}'],
        'badges'    => ['state' => 'doc_status'],
        'money'     => ['grand_total'],
    ],

    'sales/transactions' => [
        'title'     => 'Transactions',
        'table'     => 'order_transactions',
        'creatable' => false,
        'read_only' => true,
        'order_by'  => '`id` DESC',
        'search'    => ['transaction_id', 'status'],
        'columns'   => ['id' => 'ID', 'transaction_id' => 'Transaction ID', 'status' => 'Status', 'title' => 'Title', 'amount' => 'Amount', 'order_id' => 'Order #', 'created_at' => 'Created'],
        'link'      => ['order_id' => '/admin/sales/orders/view/{order_id}'],
        'badges'    => ['status' => 'doc_status'],
        'money'     => ['amount'],
    ],

    /* --------------------------- Customers ------------------------- */
    'customers/groups' => [
        'title'     => 'Customer Groups',
        'table'     => 'customer_groups',
        'creatable' => true,
        'order_by'  => '`id` ASC',
        'columns'   => ['id' => 'ID', 'name' => 'Group Name', 'is_user_defined' => 'User Defined'],
        'fields'    => [
            'name'            => ['label' => 'Group Name', 'type' => 'text', 'rules' => 'required|max:100'],
            'is_user_defined' => ['label' => 'User Defined', 'type' => 'boolean', 'default' => 1],
        ],
    ],

    'customers/reviews' => [
        'title'     => 'Reviews',
        'table'     => 'customer_reviews',
        'creatable' => false,
        'order_by'  => '`id` DESC',
        'search'    => ['title', 'name', 'comment'],
        'joins'     => 'LEFT JOIN `products` p ON p.`id` = t.`product_id`',
        'select'    => 't.*, p.`name` AS `amsva_product_name`',
        'columns'   => ['id' => 'ID', 'amsva_product_name' => 'Product', 'name' => 'Customer', 'title' => 'Title', 'rating' => 'Rating', 'status' => 'Status', 'created_at' => 'Created'],
        'badges'    => ['status' => 'doc_status'],
        'fields'    => [
            'status'  => ['label' => 'Status', 'type' => 'select', 'options' => ['approved' => 'Approved', 'pending' => 'Pending', 'disapproved' => 'Disapproved'], 'rules' => 'required'],
            'title'   => ['label' => 'Title', 'type' => 'text', 'rules' => 'required|max:191'],
            'rating'  => ['label' => 'Rating (1-5)', 'type' => 'number', 'rules' => 'required|integer'],
            'comment' => ['label' => 'Comment', 'type' => 'textarea', 'rules' => 'required|max:5000'],
        ],
    ],

    /* --------------------------- Marketing ------------------------- */
    'marketing/promotions/cart-rules' => [
        'title'     => 'Cart Rules',
        'table'     => 'cart_rules',
        'creatable' => true,
        'order_by'  => '`sort_order` ASC, `id` DESC',
        'search'    => ['name', 'coupon_type'],
        'columns'   => ['id' => 'ID', 'name' => 'Name', 'coupon_type' => 'Coupon', 'action_type' => 'Action', 'discount_amount' => 'Discount', 'status' => 'Status', 'starts_from' => 'From', 'ends_till' => 'To'],
        'booleans'  => ['status'],
        'fields'    => [
            'name'            => ['label' => 'Name', 'type' => 'text', 'rules' => 'required|max:191'],
            'description'     => ['label' => 'Description', 'type' => 'textarea'],
            'status'          => ['label' => 'Status', 'type' => 'boolean', 'default' => 1],
            'coupon_type'     => ['label' => 'Coupon', 'type' => 'select', 'options' => ['no_coupon' => 'No Coupon', 'specific' => 'Specific Coupon'], 'default' => 'no_coupon'],
            'starts_from'     => ['label' => 'From', 'type' => 'date'],
            'ends_till'       => ['label' => 'To', 'type' => 'date'],
            'action_type'     => ['label' => 'Action', 'type' => 'select', 'options' => ['by_percent' => 'Percentage of Product Price', 'fixed_amount' => 'Fixed Amount'], 'default' => 'by_percent'],
            'discount_amount' => ['label' => 'Discount', 'type' => 'number', 'step' => '0.01', 'rules' => 'required|numeric'],
            'usage_per_customer' => ['label' => 'Uses per Customer', 'type' => 'number', 'default' => 0],
            'apply_to_shipping'  => ['label' => 'Apply to Shipping', 'type' => 'boolean'],
            'free_shipping'      => ['label' => 'Free Shipping', 'type' => 'boolean'],
            'sort_order'         => ['label' => 'Sort Order', 'type' => 'number', 'default' => 0],
            'conditions'         => ['label' => 'Conditions (JSON)', 'type' => 'json', 'hint' => 'e.g. [{"type":"cart_subtotal","operator":">=","value":50}]'],
        ],
    ],

    'marketing/promotions/catalog-rules' => [
        'title'     => 'Catalog Rules',
        'table'     => 'catalog_rules',
        'creatable' => true,
        'order_by'  => '`sort_order` ASC, `id` DESC',
        'search'    => ['name'],
        'columns'   => ['id' => 'ID', 'name' => 'Name', 'action_type' => 'Action', 'discount_amount' => 'Discount', 'status' => 'Status', 'starts_from' => 'From', 'ends_till' => 'To'],
        'booleans'  => ['status'],
        'fields'    => [
            'name'            => ['label' => 'Name', 'type' => 'text', 'rules' => 'required|max:191'],
            'description'     => ['label' => 'Description', 'type' => 'textarea'],
            'status'          => ['label' => 'Status', 'type' => 'boolean', 'default' => 1],
            'starts_from'     => ['label' => 'From', 'type' => 'date'],
            'ends_till'       => ['label' => 'To', 'type' => 'date'],
            'action_type'     => ['label' => 'Action', 'type' => 'select', 'options' => ['by_percent' => 'Percentage of Product Price', 'fixed_amount' => 'Fixed Amount'], 'default' => 'by_percent'],
            'discount_amount' => ['label' => 'Discount', 'type' => 'number', 'step' => '0.01', 'rules' => 'required|numeric'],
            'sort_order'      => ['label' => 'Sort Order', 'type' => 'number', 'default' => 0],
            'conditions'      => ['label' => 'Conditions (JSON)', 'type' => 'json', 'hint' => 'e.g. [{"type":"category","operator":"==","value":3}]'],
        ],
    ],

    'marketing/communications/subscribers' => [
        'title'     => 'Subscribers',
        'table'     => 'newsletter_subscribers',
        'creatable' => true,
        'order_by'  => '`id` DESC',
        'search'    => ['email'],
        'columns'   => ['id' => 'ID', 'email' => 'Email', 'is_subscribed' => 'Subscribed', 'token' => 'Token', 'created_at' => 'Subscribed At'],
        'booleans'  => ['is_subscribed'],
        'fields'    => [
            'email'         => ['label' => 'Email', 'type' => 'text', 'rules' => 'required|email'],
            'is_subscribed' => ['label' => 'Subscribed', 'type' => 'boolean', 'default' => 1],
            'token'         => ['label' => 'Token', 'type' => 'text'],
        ],
    ],

    'marketing/communications/email-templates' => [
        'title'     => 'Email Templates',
        'table'     => 'email_templates',
        'creatable' => true,
        'order_by'  => '`id` ASC',
        'search'    => ['name', 'code'],
        'columns'   => ['id' => 'ID', 'name' => 'Name', 'code' => 'Code', 'status' => 'Status'],
        'booleans'  => ['status'],
        'fields'    => [
            'name'    => ['label' => 'Name', 'type' => 'text', 'rules' => 'required|max:191'],
            'code'    => ['label' => 'Code', 'type' => 'text', 'rules' => 'required|max:191'],
            'status'  => ['label' => 'Active', 'type' => 'boolean', 'default' => 1],
            'content' => ['label' => 'Content (HTML)', 'type' => 'textarea', 'rows' => 12],
        ],
    ],

    'marketing/search-seo/search-terms' => [
        'title'     => 'Search Terms',
        'table'     => 'search_terms',
        'creatable' => true,
        'order_by'  => '`uses` DESC, `id` DESC',
        'search'    => ['term'],
        'columns'   => ['id' => 'ID', 'term' => 'Search Query', 'results' => 'Results', 'uses' => 'Uses', 'popular' => 'Popular', 'redirect_url' => 'Redirect URL'],
        'booleans'  => ['popular'],
        'fields'    => [
            'term'         => ['label' => 'Search Query', 'type' => 'text', 'rules' => 'required|max:191'],
            'results'      => ['label' => 'Results', 'type' => 'number', 'default' => 0],
            'uses'         => ['label' => 'Uses', 'type' => 'number', 'default' => 0],
            'popular'      => ['label' => 'Popular', 'type' => 'boolean'],
            'redirect_url' => ['label' => 'Redirect URL', 'type' => 'text'],
        ],
    ],

    'marketing/search-seo/search-synonyms' => [
        'title'     => 'Search Synonyms',
        'table'     => 'search_synonyms',
        'creatable' => true,
        'order_by'  => '`id` DESC',
        'columns'   => ['id' => 'ID', 'term' => 'Term', 'synonyms' => 'Synonyms'],
        'fields'    => [
            'term'     => ['label' => 'Term', 'type' => 'text', 'rules' => 'required|max:191'],
            'synonyms' => ['label' => 'Synonyms (comma separated)', 'type' => 'text', 'rules' => 'required'],
        ],
    ],

    /* ---------------------------- Content -------------------------- */
    'content/cms/pages' => [
        'title'     => 'CMS Pages',
        'table'     => 'cms_pages',
        'creatable' => true,
        'order_by'  => '`id` DESC',
        'search'    => ['page_title', 'url_key'],
        'columns'   => ['id' => 'ID', 'page_title' => 'Page Title', 'url_key' => 'URL Key', 'layout' => 'Layout', 'updated_at' => 'Updated'],
        'link'      => ['url_key' => '/page/{url_key}', 'external' => true],
        'fields'    => [
            'page_title'       => ['label' => 'Page Title', 'type' => 'text', 'rules' => 'required|max:191'],
            'url_key'          => ['label' => 'URL Key', 'type' => 'text', 'rules' => 'required|max:191'],
            'layout'           => ['label' => 'Layout', 'type' => 'select', 'options' => ['full_width' => 'Full Width', 'one_column' => 'One Column', 'two_column_left' => 'Two Column with Left Bar', 'two_column_right' => 'Two Column with Right Bar', 'three_column' => 'Three Column'], 'default' => 'full_width'],
            'html_content'     => ['label' => 'Content (HTML)', 'type' => 'textarea', 'rows' => 14],
            'content'          => ['label' => 'Content (Plain)', 'type' => 'textarea', 'rows' => 8],
            'meta_title'       => ['label' => 'Meta Title', 'type' => 'text'],
            'meta_description' => ['label' => 'Meta Description', 'type' => 'textarea', 'rows' => 3],
            'meta_keywords'    => ['label' => 'Meta Keywords', 'type' => 'text'],
            'channels'         => ['label' => 'Channels (JSON array)', 'type' => 'json', 'default' => '["default"]'],
        ],
    ],

    'content/cms/blocks' => [
        'title'     => 'CMS Blocks',
        'table'     => 'cms_blocks',
        'creatable' => true,
        'order_by'  => '`position` ASC, `id` DESC',
        'search'    => ['title'],
        'columns'   => ['id' => 'ID', 'title' => 'Title', 'position' => 'Position', 'updated_at' => 'Updated'],
        'fields'    => [
            'title'        => ['label' => 'Title', 'type' => 'text', 'rules' => 'required|max:191'],
            'html_content' => ['label' => 'Content (HTML)', 'type' => 'textarea', 'rows' => 10],
            'content'      => ['label' => 'Content (Plain)', 'type' => 'textarea', 'rows' => 6],
            'position'     => ['label' => 'Position', 'type' => 'number', 'default' => 0],
        ],
    ],

    /* ---------------------------- Settings ------------------------- */
    'settings/users' => [
        'title'     => 'Users',
        'table'     => 'core_users',
        'creatable' => true,
        'order_by'  => '`id` ASC',
        'search'    => ['name', 'email'],
        'joins'     => 'LEFT JOIN `roles` r ON r.`id` = t.`role_id`',
        'select'    => 't.*, r.`name` AS `amsva_role_name`',
        'columns'   => ['id' => 'ID', 'name' => 'Name', 'email' => 'Email', 'amsva_role_name' => 'Role', 'status' => 'Status', 'created_at' => 'Created'],
        'booleans'  => ['status'],
        'fields'    => [
            'name'       => ['label' => 'Name', 'type' => 'text', 'rules' => 'required|max:191'],
            'email'      => ['label' => 'Email', 'type' => 'email', 'rules' => 'required|email'],
            'password'   => ['label' => 'Password', 'type' => 'password', 'rules' => 'required|min:12|max:72', 'hint' => 'Leave blank to keep the current password when editing.'],
            'role_id'    => ['label' => 'Role', 'type' => 'select', 'options' => 'roles', 'rules' => 'required'],
            'status'     => ['label' => 'Status', 'type' => 'boolean', 'default' => 1],
            'api_token'  => ['label' => 'API Token', 'type' => 'text', 'hint' => 'Generated automatically when left blank.'],
        ],
        'hash'      => ['password'],
        'protect'   => [1],
    ],

    'settings/roles' => [
        'title'     => 'Roles',
        'table'     => 'roles',
        'creatable' => true,
        'order_by'  => '`id` ASC',
        'search'    => ['name'],
        'columns'   => ['id' => 'ID', 'name' => 'Name', 'description' => 'Description', 'permission_type' => 'Permission Type'],
        'fields'    => [
            'name'            => ['label' => 'Name', 'type' => 'text', 'rules' => 'required|max:100'],
            'description'     => ['label' => 'Description', 'type' => 'textarea'],
            'permission_type' => ['label' => 'Permission Type', 'type' => 'select', 'options' => ['all' => 'All', 'custom' => 'Custom'], 'default' => 'all'],
        ],
        'protect'   => [1],
    ],

    'settings/taxes/tax-categories' => [
        'title'     => 'Tax Categories',
        'table'     => 'tax_categories',
        'creatable' => true,
        'order_by'  => '`id` ASC',
        'search'    => ['code', 'name'],
        'columns'   => ['id' => 'ID', 'code' => 'Code', 'name' => 'Name', 'description' => 'Description'],
        'fields'    => [
            'code'        => ['label' => 'Code', 'type' => 'text', 'rules' => 'required|max:100'],
            'name'        => ['label' => 'Name', 'type' => 'text', 'rules' => 'required|max:100'],
            'description' => ['label' => 'Description', 'type' => 'textarea'],
        ],
    ],

    'settings/taxes/tax-rates' => [
        'title'     => 'Tax Rates',
        'table'     => 'tax_rates',
        'creatable' => true,
        'order_by'  => '`id` ASC',
        'search'    => ['identifier', 'country'],
        'columns'   => ['id' => 'ID', 'identifier' => 'Identifier', 'country' => 'Country', 'state' => 'State', 'zip_code' => 'Zip Code', 'tax_rate' => 'Rate %'],
        'fields'    => [
            'identifier' => ['label' => 'Identifier', 'type' => 'text', 'rules' => 'required|max:100'],
            'country'    => ['label' => 'Country', 'type' => 'text', 'rules' => 'required|max:100'],
            'state'      => ['label' => 'State', 'type' => 'text'],
            'zip_code'   => ['label' => 'Zip Code', 'type' => 'text', 'default' => '*'],
            'zip_from'   => ['label' => 'Zip From', 'type' => 'text'],
            'zip_to'     => ['label' => 'Zip To', 'type' => 'text'],
            'tax_rate'   => ['label' => 'Rate %', 'type' => 'number', 'step' => '0.0001', 'rules' => 'required|numeric'],
        ],
    ],

    'settings/locales' => [
        'title'     => 'Locales',
        'table'     => 'locales',
        'creatable' => true,
        'order_by'  => '`id` ASC',
        'columns'   => ['id' => 'ID', 'code' => 'Code', 'name' => 'Name'],
        'fields'    => [
            'code' => ['label' => 'Code', 'type' => 'text', 'rules' => 'required|max:10'],
            'name' => ['label' => 'Name', 'type' => 'text', 'rules' => 'required|max:100'],
        ],
    ],

    'settings/currencies' => [
        'title'     => 'Currencies',
        'table'     => 'currencies',
        'creatable' => true,
        'order_by'  => '`id` ASC',
        'columns'   => ['id' => 'ID', 'code' => 'Code', 'name' => 'Name', 'symbol' => 'Symbol'],
        'fields'    => [
            'code'   => ['label' => 'Code', 'type' => 'text', 'rules' => 'required|max:10'],
            'name'   => ['label' => 'Name', 'type' => 'text', 'rules' => 'required|max:100'],
            'symbol' => ['label' => 'Symbol', 'type' => 'text', 'rules' => 'required|max:10'],
        ],
    ],

    'settings/channels' => [
        'title'     => 'Channels',
        'table'     => 'channels',
        'creatable' => true,
        'order_by'  => '`id` ASC',
        'search'    => ['code', 'name'],
        'columns'   => ['id' => 'ID', 'code' => 'Code', 'name' => 'Name', 'theme' => 'Theme', 'hostname' => 'Hostname', 'base_currency_code' => 'Currency', 'maintenance_mode' => 'Maintenance'],
        'booleans'  => ['maintenance_mode'],
        'fields'    => [
            'code'                => ['label' => 'Code', 'type' => 'text', 'rules' => 'required|max:50'],
            'name'                => ['label' => 'Name', 'type' => 'text', 'rules' => 'required|max:100'],
            'theme'               => ['label' => 'Theme', 'type' => 'select', 'options' => ['default' => 'Default', 'dark' => 'Dark'], 'default' => 'default'],
            'hostname'            => ['label' => 'Hostname', 'type' => 'text'],
            'default_locale_code' => ['label' => 'Default Locale', 'type' => 'text', 'default' => 'en'],
            'base_currency_code'  => ['label' => 'Base Currency', 'type' => 'text', 'default' => 'USD'],
            'logo'                => ['label' => 'Logo', 'type' => 'text'],
            'favicon'             => ['label' => 'Favicon', 'type' => 'text'],
            'maintenance_mode'    => ['label' => 'Maintenance Mode', 'type' => 'boolean'],
        ],
    ],

    'settings/inventory-sources' => [
        'title'     => 'Inventory Sources',
        'table'     => 'inventory_sources',
        'creatable' => true,
        'order_by'  => '`id` ASC',
        'search'    => ['code', 'name'],
        'columns'   => ['id' => 'ID', 'code' => 'Code', 'name' => 'Name', 'status' => 'Status', 'contact_name' => 'Contact', 'city' => 'City', 'country' => 'Country'],
        'fields'    => [
            'code'          => ['label' => 'Code', 'type' => 'text', 'rules' => 'required|max:191'],
            'name'          => ['label' => 'Name', 'type' => 'text', 'rules' => 'required|max:191'],
            'status'        => ['label' => 'Status', 'type' => 'boolean', 'default' => 1],
            'contact_name'  => ['label' => 'Contact Name', 'type' => 'text'],
            'email'         => ['label' => 'Email', 'type' => 'email'],
            'contact_number'=> ['label' => 'Contact Number', 'type' => 'text'],
            'address'       => ['label' => 'Address', 'type' => 'text'],
            'city'          => ['label' => 'City', 'type' => 'text'],
            'postcode'      => ['label' => 'Postcode', 'type' => 'text'],
            'state'         => ['label' => 'State', 'type' => 'text'],
            'country'       => ['label' => 'Country', 'type' => 'text'],
            'priority'      => ['label' => 'Priority', 'type' => 'number', 'default' => 0],
        ],
    ],

    'settings/exchange-rates' => [
        'title'     => 'Exchange Rates',
        'table'     => 'currency_exchange_rates',
        'creatable' => true,
        'order_by'  => '`id` ASC',
        'columns'   => ['id' => 'ID', 'target_currency' => 'Currency', 'base_currency' => 'Base Currency', 'rate' => 'Rate'],
        'fields'    => [
            'target_currency' => ['label' => 'Currency', 'type' => 'text', 'rules' => 'required|max:10'],
            'base_currency'   => ['label' => 'Base Currency', 'type' => 'text', 'rules' => 'required|max:10'],
            'rate'            => ['label' => 'Rate', 'type' => 'number', 'step' => '0.000001', 'rules' => 'required|numeric'],
        ],
    ],

    'appearance/themes' => [
        'title'     => 'Themes',
        'table'     => 'themes',
        'creatable' => true,
        'order_by'  => '`sort` ASC, `id` ASC',
        'columns'   => ['id' => 'ID', 'code' => 'Code', 'name' => 'Name', 'type' => 'Type', 'sort' => 'Sort'],
        'fields'    => [
            'code' => ['label' => 'Code', 'type' => 'text', 'rules' => 'required|max:100'],
            'name' => ['label' => 'Name', 'type' => 'text', 'rules' => 'required|max:100'],
            'type' => ['label' => 'Type', 'type' => 'select', 'options' => ['shop' => 'Shop', 'admin' => 'Admin'], 'default' => 'shop'],
            'sort' => ['label' => 'Sort Order', 'type' => 'number', 'default' => 0],
        ],
    ],
];
