<?php
/**
 * AMSVA Marketplace — Storefront controller.
 */

declare(strict_types=1);

class ShopController extends BaseController
{
    /* ===============================================================
     | Home
     * =============================================================*/
    public function home(array $amsva_params = []): void
    {
        $amsva_slides = (array) Db::select('SELECT * FROM `theme_customizations` WHERE `type` = "image_carousel" AND `status` = 1 ORDER BY `sort` ASC LIMIT 1');
        $amsva_slide_options = count($amsva_slides) > 0 ? (json_decode((string) $amsva_slides[0]['options'], true) ?: []) : [];

        $amsva_featured = Catalog::featuredProducts(10);
        $amsva_new      = Catalog::newProducts(10);
        $amsva_categories = Catalog::rootCategories();

        $amsva_child_map = $this->childMap();

        foreach ($amsva_categories as $amsva_index => $amsva_category) {
            $amsva_categories[$amsva_index]['amsva_children'] = $amsva_child_map[(int) $amsva_category['id']] ?? [];
        }

        $amsva_product_ids = array_map(static fn ($amsva_product) => (int) $amsva_product['id'], array_merge($amsva_featured, $amsva_new));
        $amsva_ratings = Catalog::ratingsFor($amsva_product_ids);

        $amsva_block = Catalog::cmsBlock('Homepage Info');

        View::render('shop/pages/home', array_merge($this->shopShared(), [
            'amsva_page_title'    => 'Home',
            'amsva_meta_title'    => 'AMSVA Marketplace — Bagisto style eCommerce',
            'amsva_meta_description' => 'Shop electronics, fashion, home & living, books and more at AMSVA Marketplace.',
            'amsva_slides'        => $amsva_slide_options['slides'] ?? [],
            'amsva_featured'      => $amsva_featured,
            'amsva_new'           => $amsva_new,
            'amsva_categories'    => $amsva_categories,
            'amsva_ratings'       => $amsva_ratings,
            'amsva_block'         => $amsva_block,
        ]), 'shop/layouts/master');
    }

    /* ===============================================================
     | Category listing
     * =============================================================*/
    public function category(array $amsva_params = []): void
    {
        $amsva_slug = (string) ($amsva_params['slug'] ?? '');
        $amsva_category = Catalog::categoryBySlug($amsva_slug);

        if ($amsva_category === null || (int) $amsva_category['status'] !== 1) {
            self::abort(404, 'The category you are looking for could not be found.');
        }

        $this->renderListing((int) $amsva_category['id'], [
            'amsva_category' => $amsva_category,
            'amsva_trail'     => Catalog::categoryTrail((int) $amsva_category['id']),
            'amsva_page_title' => (string) $amsva_category['name'],
        ]);
    }

    public function search(array $amsva_params = []): void
    {
        $amsva_query = Request::string('query');

        $amsva_total = $this->renderListing(0, [
            'amsva_category'  => null,
            'amsva_trail'     => [['name' => 'Search results for "' . $amsva_query . '"', 'slug' => '']],
            'amsva_page_title'=> $amsva_query !== '' ? 'Search: ' . $amsva_query : 'Search',
            'amsva_search_query' => $amsva_query,
        ]);

        self::logSearchTerm($amsva_query, $amsva_total);
    }

    /** Public, bounded suggestions use the same visibility and matching rules as search. */
    public function searchSuggestions(array $amsva_params = []): void
    {
        header('Cache-Control: no-store');
        $amsva_query = Request::string('query');
        $amsva_length = preg_match_all('/./us', $amsva_query, $amsva_chars);
        if ($amsva_length === false || $amsva_length < 3 || $amsva_length > 100 || strlen($amsva_query) > 400) {
            $this->json(['results' => []]);
        }
        $amsva_listing = Catalog::queryProducts(['query' => $amsva_query, 'limit' => 8]);
        $amsva_results = array_map(static fn (array $amsva_product): array => [
            'name' => (string) $amsva_product['name'],
            'sku' => (string) $amsva_product['sku'],
            'url' => Helper::url('/product/' . rawurlencode((string) $amsva_product['slug'])),
            'price' => Helper::money(Catalog::finalPrice($amsva_product)),
        ], $amsva_listing['products']);
        $this->json(['results' => $amsva_results]);
    }

    /** Record the query (Bagisto "search_terms"), never letting it break the page. */
    private static function logSearchTerm(string $amsva_query, int $amsva_results): void
    {
        $amsva_term = strtolower(trim($amsva_query));

        if ($amsva_term === '' || strlen($amsva_term) < (int) Config::get('catalog.search_min_length', 3) || strlen($amsva_term) > 191) {
            return;
        }

        try {
            $amsva_existing = Db::first('SELECT `id` FROM `search_terms` WHERE `term` = ?', [$amsva_term]);

            if ($amsva_existing !== null) {
                Db::statement(
                    'UPDATE `search_terms` SET `uses` = `uses` + 1, `results` = ?, `popular` = ? WHERE `id` = ?',
                    [$amsva_results, $amsva_results > 0 ? 1 : 0, (int) $amsva_existing['id']]
                );

                return;
            }

            Db::insert('search_terms', [
                'term'         => $amsva_term,
                'results'      => $amsva_results,
                'uses'         => 1,
                'popular'      => $amsva_results > 0 ? 1 : 0,
                'redirect_url' => '',
                'created_at'   => Db::now(),
            ]);
        } catch (Throwable) {
            // Analytics only — ignore.
        }
    }

    /** Shared renderer for category pages and search results. Returns the hit count. */
    private function renderListing(int $amsva_category_id, array $amsva_extra = []): int
    {
        $amsva_page     = max(1, Request::integer('page', 1));
        $amsva_per_page = (int) (Request::input('per_page') ?: Config::get('catalog.products_per_page', 12));
        $amsva_allowed  = (array) Config::get('catalog.per_page_options', [12, 24, 36, 48]);

        if (! in_array($amsva_per_page, $amsva_allowed, true)) {
            $amsva_per_page = (int) Config::get('catalog.products_per_page', 12);
        }

        $amsva_sort = (string) (Request::query('sort') ?: Config::get('catalog.default_sort', 'position'));

        $amsva_filters = [];
        $amsva_price_from = Request::query('price_from', '');
        $amsva_price_to   = Request::query('price_to', '');

        foreach (Request::all() as $amsva_key => $amsva_value) {
            if (str_starts_with((string) $amsva_key, 'amsva_filter_')) {
                $amsva_code = substr((string) $amsva_key, strlen('amsva_filter_'));

                if (is_array($amsva_value)) {
                    $amsva_filters[$amsva_code] = array_values(array_filter($amsva_value, static fn ($amsva_item) => $amsva_item !== ''));
                } elseif (is_string($amsva_value) && $amsva_value !== '') {
                    $amsva_filters[$amsva_code] = [$amsva_value];
                }
            }
        }

        $amsva_result = Catalog::queryProducts([
            'category_ids' => $amsva_category_id > 0 ? Catalog::categoryAndDescendants($amsva_category_id) : [],
            'query'        => $amsva_extra['amsva_search_query'] ?? '',
            'page'         => $amsva_page,
            'per_page'     => $amsva_per_page,
            'sort'         => $amsva_sort,
            'price_from'   => $amsva_price_from,
            'price_to'     => $amsva_price_to,
            'attributes'   => $amsva_filters,
        ]);

        $amsva_query_params = $_GET;
        unset($amsva_query_params['page']);

        $amsva_base_url = Request::path();

        $amsva_pagination = Helper::paginate(
            (int) $amsva_result['total'],
            (int) $amsva_result['per_page'],
            (int) $amsva_result['page'],
            $amsva_base_url,
            $amsva_query_params
        );

        $amsva_product_ids = array_map(static fn ($amsva_product) => (int) $amsva_product['id'], $amsva_result['products']);
        $amsva_ratings = Catalog::ratingsFor($amsva_product_ids);
        $amsva_filter_options = $amsva_category_id > 0 ? Catalog::filterOptions(Catalog::categoryAndDescendants($amsva_category_id)) : [];

        $amsva_mode = (string) (Request::query('mode') === 'list' ? 'list' : 'grid');

        View::render('shop/pages/category', array_merge($this->shopShared(), $amsva_extra, [
            'amsva_products'        => $amsva_result['products'],
            'amsva_total'           => $amsva_result['total'],
            'amsva_ratings'         => $amsva_ratings,
            'amsva_pagination'      => $amsva_pagination,
            'amsva_sort'            => $amsva_sort,
            'amsva_mode'            => $amsva_mode,
            'amsva_per_page'        => $amsva_per_page,
            'amsva_per_page_options'=> $amsva_allowed,
            'amsva_filters'         => $amsva_filters,
            'amsva_filter_options'  => $amsva_filter_options,
            'amsva_price_from'      => $amsva_price_from,
            'amsva_price_to'        => $amsva_price_to,
            'amsva_query_params'    => $amsva_query_params,
            'amsva_meta_title'      => $amsva_extra['amsva_page_title'] ?? 'Products',
        ]), 'shop/layouts/master');

        return (int) $amsva_result['total'];
    }

    /* ===============================================================
     | Product view
     * =============================================================*/
    public function product(array $amsva_params = []): void
    {
        $amsva_slug = (string) ($amsva_params['slug'] ?? '');
        $amsva_product = Catalog::productBySlug($amsva_slug);

        if ($amsva_product === null) {
            self::abort(404, 'The product you are looking for could not be found.');
        }

        $amsva_product_id = (int) $amsva_product['id'];

        $amsva_images      = Catalog::productImages($amsva_product_id);
        $amsva_categories  = Catalog::productCategories($amsva_product_id);
        $amsva_qty         = Catalog::productQty($amsva_product_id);
        $amsva_summary     = Catalog::reviewSummary($amsva_product_id);
        $amsva_reviews     = Catalog::reviews($amsva_product_id);
        $amsva_related     = Catalog::relatedProducts($amsva_product_id, 8);
        $amsva_featured    = Catalog::featuredProducts(8, [$amsva_product_id]);

        $amsva_variants = [];
        $amsva_super_attributes = [];

        if (($amsva_product['type'] ?? '') === 'configurable') {
            $amsva_variants = Catalog::variants($amsva_product_id);
            $amsva_super_attributes = Catalog::superAttributes($amsva_product_id);

            foreach ($amsva_super_attributes as $amsva_index => $amsva_attribute) {
                $amsva_available = [];

                foreach ($amsva_variants as $amsva_variant) {
                    $amsva_label = (string) ($amsva_variant['values'][$amsva_attribute['code']] ?? '');

                    if ($amsva_label !== '' && ! in_array($amsva_label, $amsva_available, true)) {
                        $amsva_available[] = $amsva_label;
                    }
                }

                $amsva_super_attributes[$amsva_index]['amsva_options'] = $amsva_available;
            }
        }

        $amsva_price = Catalog::finalPrice($amsva_product);
        $amsva_regular = (float) $amsva_product['price'];
        $amsva_discount = Catalog::discountPercent($amsva_product);

        $amsva_product_ids = array_map(static fn ($amsva_item) => (int) $amsva_item['id'], array_merge($amsva_related, $amsva_featured));

        View::render('shop/pages/product', array_merge($this->shopShared(), [
            'amsva_page_title'        => (string) $amsva_product['name'],
            'amsva_meta_title'        => (string) ($amsva_product['meta_title'] ?: $amsva_product['name']),
            'amsva_meta_description'  => (string) ($amsva_product['meta_description'] ?: $amsva_product['short_description']),
            'amsva_product'           => $amsva_product,
            'amsva_product_id'        => $amsva_product_id,
            'amsva_brand'             => CatalogAdmin::ready() ? Db::first('SELECT b.* FROM `brands` b JOIN `product_brands` pb ON pb.`brand_id` = b.`id` WHERE pb.`product_id` = ? LIMIT 1', [$amsva_product_id]) : null,
            'amsva_images'            => $amsva_images,
            'amsva_categories'        => $amsva_categories,
            'amsva_qty'               => $amsva_qty,
            'amsva_price'             => $amsva_price,
            'amsva_regular_price'     => $amsva_regular,
            'amsva_discount_percent'  => $amsva_discount,
            'amsva_on_sale'           => Catalog::onSale($amsva_product),
            'amsva_tax_percent'       => Catalog::taxPercent($amsva_product),
            'amsva_variants'          => $amsva_variants,
            'amsva_super_attributes'  => $amsva_super_attributes,
            'amsva_review_summary'    => $amsva_summary,
            'amsva_reviews'           => $amsva_reviews,
            'amsva_related'           => $amsva_related,
            'amsva_featured'          => $amsva_featured,
            'amsva_ratings'           => Catalog::ratingsFor($amsva_product_ids),
            'amsva_in_wishlist'       => in_array($amsva_product_id, $this->wishlistIds(), true),
            'amsva_in_compare'        => in_array($amsva_product_id, $this->compareIds(), true),
            'amsva_can_review'        => Auth::customerCheck(),
        ]), 'shop/layouts/master');
    }

    public function addReview(array $amsva_params = []): void
    {
        $this->requireCustomer();

        $amsva_product_id = Request::integer('product_id');
        $amsva_product = Catalog::productById($amsva_product_id);

        if ($amsva_product === null) {
            $this->flashRedirect('error', 'Product not found.', '/');
        }

        $amsva_validator = new Validator(Request::all(), [
            'rating'  => 'required|integer',
            'title'   => 'required|max:191',
            'comment' => 'required|max:5000',
        ]);

        $amsva_rating = max(1, min(5, Request::integer('rating', 5)));

        if (! $amsva_validator->validate()->passes()) {
            $this->flashRedirect('error', $amsva_validator->firstError(), '/product/' . $amsva_product['slug']);
        }

        $amsva_customer = Auth::customer();
        $amsva_auto_approve = (bool) Config::get('catalog.review_auto_approve', false);

        Db::insert('customer_reviews', [
            'customer_id' => Auth::customerId(),
            'product_id'  => $amsva_product_id,
            'name'        => trim(($amsva_customer['first_name'] ?? '') . ' ' . ($amsva_customer['last_name'] ?? '')),
            'title'       => Request::string('title'),
            'rating'      => $amsva_rating,
            'comment'     => Request::string('comment'),
            'status'      => $amsva_auto_approve ? 'approved' : 'pending',
            'created_at'  => Db::now(),
            'updated_at'  => Db::now(),
        ]);

        $this->flashRedirect(
            'success',
            $amsva_auto_approve ? 'Review submitted successfully.' : 'Review submitted and awaiting approval.',
            '/product/' . $amsva_product['slug']
        );
    }

    /* ===============================================================
     | Cart
     * =============================================================*/
    public function cart(array $amsva_params = []): void
    {
        Cart::recalculate();

        $amsva_items = Cart::items();
        $amsva_rates = Cart::shippingRates();
        $amsva_selected = Cart::selectedShipping();
        $amsva_summary = Cart::summary();

        View::render('shop/pages/cart', array_merge($this->shopShared(), [
            'amsva_page_title' => 'Shopping Cart',
            'amsva_items'      => $amsva_items,
            'amsva_summary'    => $amsva_summary,
            'amsva_rates'      => $amsva_rates,
            'amsva_selected_shipping' => $amsva_selected,
            'amsva_countries'  => Helper::countries(),
        ]), 'shop/layouts/master');
    }

    public function addToCart(array $amsva_params = []): void
    {
        $amsva_product_id = Request::integer('product_id');
        $amsva_qty        = Request::float('qty', 1);

        // Configurable products: resolve the chosen variant.
        $amsva_additional = [];
        $amsva_variant_labels = [];

        foreach (Request::all() as $amsva_key => $amsva_value) {
            if (str_starts_with((string) $amsva_key, 'amsva_option_') && is_string($amsva_value) && $amsva_value !== '') {
                $amsva_code = substr((string) $amsva_key, strlen('amsva_option_'));
                $amsva_variant_labels[$amsva_code] = $amsva_value;
            }
        }

        if (count($amsva_variant_labels) > 0) {
            $amsva_parent = Catalog::productById($amsva_product_id);

            if ($amsva_parent === null || ($amsva_parent['type'] ?? '') !== 'configurable') {
                $this->respond(false, 'Product not found.', Request::header('Referer') ?? '/');
            }

            $amsva_variant = Catalog::findVariant($amsva_product_id, $amsva_variant_labels);

            if ($amsva_variant === null) {
                $this->respond(false, 'Please select all available options.', '/product/' . $amsva_parent['slug']);
            }

            $amsva_additional = ['parent_id' => $amsva_product_id, 'options' => $amsva_variant_labels];
            $amsva_product_id = (int) $amsva_variant['product']['id'];
        }

        $amsva_result = Cart::add($amsva_product_id, $amsva_qty, $amsva_additional);

        $amsva_back = (string) (Request::header('Referer') ?: Helper::url('/cart'));

        $this->respond(
            (bool) $amsva_result['ok'],
            (string) $amsva_result['message'],
            $amsva_back,
            ['cart_count' => Cart::itemsCount(), 'cart_total' => Helper::money(Cart::grandTotal())]
        );
    }

    public function updateCart(array $amsva_params = []): void
    {
        $amsva_item_id = Request::integer('item_id');
        $amsva_qty     = Request::float('qty', 0);
        $amsva_result  = Cart::updateItem($amsva_item_id, $amsva_qty);

        $this->respond((bool) $amsva_result['ok'], (string) $amsva_result['message'], '/cart',
            ['cart_count' => Cart::itemsCount(), 'cart_total' => Helper::money(Cart::grandTotal())]);
    }

    public function removeFromCart(array $amsva_params = []): void
    {
        $amsva_result = Cart::removeItem(Request::integer('item_id'));

        $this->respond(true, (string) $amsva_result['message'], '/cart',
            ['cart_count' => Cart::itemsCount(), 'cart_total' => Helper::money(Cart::grandTotal())]);
    }

    public function clearCart(array $amsva_params = []): void
    {
        Cart::clear();

        $this->flashRedirect('success', 'Cart cleared.', '/cart');
    }

    public function applyCoupon(array $amsva_params = []): void
    {
        $amsva_result = Cart::applyCoupon(Request::string('coupon_code'));

        $this->respond((bool) $amsva_result['ok'], (string) $amsva_result['message'], '/cart');
    }

    public function removeCoupon(array $amsva_params = []): void
    {
        $amsva_result = Cart::removeCoupon();

        $this->respond(true, (string) $amsva_result['message'], '/cart');
    }

    public function estimateShipping(array $amsva_params = []): void
    {
        Cart::recalculate();

        $amsva_rates = Cart::shippingRates();

        $amsva_html = View::make('shop/partials/shipping-estimate', [
            'amsva_rates'   => $amsva_rates,
            'amsva_selected'=> Cart::selectedShipping(),
            'amsva_country' => Request::string('country', 'US'),
        ]);

        if (Request::ajax()) {
            $this->json(['ok' => true, 'html' => $amsva_html]);
        }

        $this->flashRedirect('success', 'Shipping rates updated.', '/cart');
    }

    /* ===============================================================
     | Checkout
     * =============================================================*/
    public function checkout(array $amsva_params = []): void
    {
        if (Cart::isEmpty()) {
            $this->flashRedirect('warning', 'Your cart is empty.', '/cart');
        }

        Cart::refreshTaxRates();
        Cart::recalculate();
        Session::put('amsva_reviewed_tax_fingerprint', Cart::taxFingerprint());

        $amsva_billing  = Cart::address('billing');
        $amsva_shipping = Cart::address('shipping');
        $amsva_rates    = Cart::shippingRates();
        $amsva_selected = Cart::selectedShipping();
        $amsva_payments = array_filter((array) Config::get('payments', []), static fn ($payment, $method): bool => Orders::paymentAllowed((string) $method), ARRAY_FILTER_USE_BOTH);
        $amsva_selected_payment = (string) Session::get('amsva_payment_method', 'cod');
        $amsva_summary  = Cart::summary();

        $amsva_saved_addresses = Auth::customerCheck()
            ? Db::select('SELECT * FROM `customer_addresses` WHERE `customer_id` = ? ORDER BY `default_address` DESC, `id` ASC', [Auth::customerId()])
            : [];

        $amsva_customer = Auth::customer();

        View::render('shop/pages/checkout', array_merge($this->shopShared(), [
            'amsva_page_title'       => 'Checkout',
            'amsva_billing'          => $amsva_billing,
            'amsva_shipping'         => $amsva_shipping,
            'amsva_rates'            => $amsva_rates,
            'amsva_selected_shipping'=> $amsva_selected,
            'amsva_payments'         => $amsva_payments,
            'amsva_selected_payment' => $amsva_selected_payment,
            'amsva_summary'          => $amsva_summary,
            'amsva_items'            => Cart::items(),
            'amsva_saved_addresses'  => $amsva_saved_addresses,
            'amsva_customer'         => $amsva_customer,
            'amsva_countries'        => Helper::countries(),
            'amsva_same_as_billing'  => empty($amsva_shipping) || self::sameAddress($amsva_billing, $amsva_shipping),
        ]), 'shop/layouts/master');
    }

    private static function sameAddress(?array $amsva_a, ?array $amsva_b): bool
    {
        if ($amsva_a === null || $amsva_b === null) {
            return true;
        }

        foreach (['first_name', 'last_name', 'address1', 'city', 'postcode', 'country'] as $amsva_field) {
            if (trim((string) ($amsva_a[$amsva_field] ?? '')) !== trim((string) ($amsva_b[$amsva_field] ?? ''))) {
                return false;
            }
        }

        return true;
    }

    public function checkoutAddress(array $amsva_params = []): void
    {
        if (Cart::isEmpty()) {
            $this->respond(false, 'Your cart is empty.', '/cart');
        }

        $amsva_validator = new Validator(Request::all(), [
            'first_name' => 'required|max:100',
            'last_name'  => 'required|max:100',
            'email'      => 'required|email',
            'address1'   => 'required|max:191',
            'city'       => 'required|max:100',
            'postcode'   => 'required|max:20',
            'country'    => 'required|max:100',
            'phone'      => 'nullable|max:30',
        ]);

        if (! $amsva_validator->validate()->passes()) {
            $this->respond(false, $amsva_validator->firstError(), '/checkout');
        }

        Cart::saveAddress('billing', Request::all());

        if (Request::boolean('ship_to_same_address') || Request::boolean('same_as_billing')) {
            Cart::removeAddress('shipping');
        } elseif (Request::string('shipping_first_name') !== '') {
            Cart::saveAddress('shipping', [
                'first_name'   => Request::string('shipping_first_name'),
                'last_name'    => Request::string('shipping_last_name'),
                'email'        => Request::string('shipping_email') ?: Request::string('email'),
                'address1'     => Request::string('shipping_address1'),
                'address2'     => Request::string('shipping_address2'),
                'city'         => Request::string('shipping_city'),
                'state'        => Request::string('shipping_state'),
                'postcode'     => Request::string('shipping_postcode'),
                'country'      => Request::string('shipping_country'),
                'phone'        => Request::string('shipping_phone'),
                'company_name' => Request::string('shipping_company_name'),
            ]);
        }

        Cart::refreshTaxRates();
        Cart::recalculate();

        // Pre-fill the account e-mail for guest checkouts.
        Session::put('amsva_checkout_email', Request::string('email'));
        Session::put('amsva_checkout_first_name', Request::string('first_name'));
        Session::put('amsva_checkout_last_name', Request::string('last_name'));

        if (! Auth::customerCheck() && Request::boolean('create_account')) {
            try {
                Auth::registerCustomer([
                    'email'      => Request::string('email'),
                    'first_name' => Request::string('first_name'),
                    'last_name'  => Request::string('last_name'),
                    'password'   => Request::post('password'),
                    'phone'      => Request::string('phone'),
                    'is_subscribed' => Request::boolean('is_subscribed'),
                ]);
            } catch (Throwable $amsva_throwable) {
                // A guest checkout continues even if the account already exists.
            }
        }

        $this->respond(true, 'Address saved.', '/checkout');
    }

    public function checkoutShipping(array $amsva_params = []): void
    {
        $amsva_method = Request::string('shipping_method');

        if (! Cart::setShippingMethod($amsva_method)) {
            $this->respond(false, 'Please select a valid shipping method.', '/checkout');
        }

        $this->respond(true, 'Shipping method saved.', '/checkout');
    }

    public function checkoutPayment(array $amsva_params = []): void
    {
        $amsva_method = Request::string('payment_method');

        if (! Orders::paymentAllowed($amsva_method)) {
            $this->respond(false, 'Please select a valid payment method.', '/checkout');
        }

        Session::put('amsva_payment_method', $amsva_method);

        $this->respond(true, 'Payment method saved.', '/checkout');
    }

    public function placeOrder(array $amsva_params = []): void
    {
        if (Cart::isEmpty()) {
            $this->respond(false, 'Your cart is empty.', '/cart');
        }

        $amsva_billing = Cart::address('billing');

        if ($amsva_billing === null) {
            $this->respond(false, 'Please complete the billing address step.', '/checkout');
        }

        $amsva_payment_method = (string) Session::get('amsva_payment_method', 'cod');

        if (!Orders::paymentAllowed($amsva_payment_method)) {
            $this->respond(false, 'Please select an available payment method.', '/checkout');
        }

        Cart::refreshTaxRates();
        Cart::recalculate();
        $amsva_reviewed_tax = (string) Session::get('amsva_reviewed_tax_fingerprint', '');
        if ($amsva_reviewed_tax === '' || ! hash_equals($amsva_reviewed_tax, Cart::taxFingerprint())) {
            $this->respond(false, 'Tax rates changed. Please reload checkout and review the updated total before placing your order.', '/checkout');
        }

        $amsva_result = Orders::placeOrder([
            'billing'        => $amsva_billing,
            'shipping'       => Cart::address('shipping') ?? $amsva_billing,
            'shipping_method'=> Cart::selectedShipping()['method'] ?? null,
            'payment_method' => $amsva_payment_method,
            'customer_id'    => Auth::customerId(),
            'email'          => (string) ($amsva_billing['email'] ?? ''),
            'first_name'     => (string) ($amsva_billing['first_name'] ?? ''),
            'last_name'      => (string) ($amsva_billing['last_name'] ?? ''),
            'is_gift'        => Request::boolean('is_gift'),
            'gift_message'   => Request::string('gift_message'),
        ]);

        if (empty($amsva_result['ok'])) {
            $this->respond(false, (string) $amsva_result['message'], '/checkout');
        }

        $amsva_order_id = (int) $amsva_result['order_id'];
        $amsva_order = Orders::orderById($amsva_order_id);
        if ($amsva_order !== null && (int) ($amsva_order['customer_id'] ?? 0) === 0) {
            Orders::rememberGuestConfirmation($amsva_order_id);
        }

        Session::forget('amsva_payment_method');
        Session::forget('amsva_reviewed_tax_fingerprint');

        if ($amsva_order !== null) {
            Mail::send(
                (string) $amsva_order['customer_email'],
                'Your AMSVA Marketplace order #' . $amsva_order_id,
                '<p>Hello ' . View::e($amsva_order['customer_first_name']) . ',</p>'
                . '<p>Thank you for your order. Your order number is <strong>#' . $amsva_order_id . '</strong>.</p>'
                . '<p>Order total: <strong>' . View::e(Helper::money($amsva_order['grand_total'])) . '</strong></p>'
            );
        }

        if (Request::ajax()) {
            $this->json(['ok' => true, 'message' => 'Order placed successfully.', 'redirect' => Helper::url('/checkout/success/' . $amsva_order_id)]);
        }

        $this->redirect('/checkout/success/' . $amsva_order_id);
    }

    public function checkoutSuccess(array $amsva_params = []): void
    {
        $amsva_order_id = (int) ($amsva_params['id'] ?? 0);
        $amsva_order = Orders::orderById($amsva_order_id);

        if ($amsva_order === null || !Orders::canViewConfirmation($amsva_order, Auth::customerId())) {
            self::abort(404, 'Order not found.');
        }

        View::render('shop/pages/checkout-success', array_merge($this->shopShared(), [
            'amsva_page_title' => 'Order Confirmation',
            'amsva_order'      => $amsva_order,
            'amsva_order_id'   => $amsva_order_id,
            'amsva_items'      => Orders::orderItems($amsva_order_id),
            'amsva_payment'    => Orders::orderPayment($amsva_order_id),
            'amsva_addresses'  => Orders::orderAddresses($amsva_order_id),
            'amsva_status'     => Helper::orderStatus((string) $amsva_order['status']),
        ]), 'shop/layouts/master');
    }

    /* ===============================================================
     | Authentication
     * =============================================================*/
    public function login(array $amsva_params = []): void
    {
        if (Auth::customerCheck()) {
            $this->redirect('/customer/account');
        }

        View::render('shop/pages/auth/login', array_merge($this->shopShared(), [
            'amsva_page_title' => 'Sign In',
            'amsva_old_email'  => Session::get('amsva_old_email', ''),
        ]), 'shop/layouts/master');
    }

    public function loginPost(array $amsva_params = []): void
    {
        $amsva_email    = Request::string('email');
        $amsva_password = (string) (Request::post('password') ?? '');

        if (Auth::customerAttempt($amsva_email, $amsva_password)) {
            $amsva_intended = $this->intendedUrl('amsva_intended', '/customer/account');
            Flash::success('Welcome back! You are signed in.');
            $this->redirect($amsva_intended);
        }

        Session::put('amsva_old_email', $amsva_email);
        Flash::error('These credentials do not match our records.');

        $this->redirect('/customer/login');
    }

    public function register(array $amsva_params = []): void
    {
        if (Auth::customerCheck()) {
            $this->redirect('/customer/account');
        }

        View::render('shop/pages/auth/register', array_merge($this->shopShared(), [
            'amsva_page_title' => 'Create an Account',
            'amsva_old'        => Session::get('amsva_old_register', []),
        ]), 'shop/layouts/master');
    }

    public function registerPost(array $amsva_params = []): void
    {
        $amsva_validator = new Validator(Request::all(), [
            'first_name'            => 'required|max:100',
            'last_name'             => 'required|max:100',
            'email'                 => 'required|email',
            'password'              => 'required|min:12|max:72|confirmed',
            'password_confirmation' => 'required',
        ]);

        if (! $amsva_validator->validate()->passes() || !Helper::validNewPassword(Request::post('password'))) {
            Session::put('amsva_old_register', array_diff_key($_POST, array_flip(['password', 'password_confirmation', '_token'])));
            Flash::error($amsva_validator->firstError());
            $this->redirect('/customer/register');
        }

        try {
            $amsva_customer_id = Auth::registerCustomer([
                'email'         => Request::string('email'),
                'first_name'    => Request::string('first_name'),
                'last_name'     => Request::string('last_name'),
                'password'      => (string) Request::post('password'),
                'phone'         => Request::string('phone'),
                'gender'        => Request::string('gender'),
                'is_subscribed' => Request::boolean('is_subscribed'),
            ]);
        } catch (Throwable $amsva_throwable) {
            Session::put('amsva_old_register', array_diff_key($_POST, array_flip(['password', 'password_confirmation', '_token'])));
            Flash::error($amsva_throwable->getMessage());
            $this->redirect('/customer/register');
        }

        if (Request::boolean('is_subscribed')) {
            Db::statement(
                'INSERT INTO `newsletter_subscribers` (`email`, `token`, `is_subscribed`, `customer_id`, `created_at`, `updated_at`) VALUES (?, ?, 1, ?, ?, ?)',
                [Request::string('email'), Helper::token(20), $amsva_customer_id, Db::now(), Db::now()]
            );
        }

        Mail::send(
            Request::string('email'),
            'Welcome to AMSVA Marketplace',
            '<p>Hello ' . View::e(Request::string('first_name')) . ',</p><p>Your account has been created successfully.</p>'
        );

        Flash::success('Account created successfully. Welcome aboard!');
        $this->redirect('/customer/account');
    }

    public function logout(array $amsva_params = []): void
    {
        Auth::customerLogout();
        Flash::success('You have been signed out.');

        $this->redirect('/');
    }

    public function forgotPassword(array $amsva_params = []): void
    {
        View::render('shop/pages/auth/forgot-password', array_merge($this->shopShared(), [
            'amsva_page_title' => 'Forgot Password',
        ]), 'shop/layouts/master');
    }

    public function forgotPasswordPost(array $amsva_params = []): void
    {
        $amsva_email = Request::string('email');

        $amsva_validator = new Validator(['email' => $amsva_email], ['email' => 'required|email']);

        if (! $amsva_validator->validate()->passes()) {
            Flash::error($amsva_validator->firstError());
            $this->redirect('/customer/forgot-password');
        }

        // Log transport is not delivery: never issue or disclose recovery links in that mode.
        $amsva_base = PasswordReset::publicBaseUrl();
        if ($amsva_base !== null && Config::get('mail.transport') === 'mail' && function_exists('mail')) {
            $amsva_token = null;
            try {
                $amsva_token = PasswordReset::issue($amsva_email);
                if ($amsva_token !== null) {
                    $amsva_link = $amsva_base . '/customer/reset-password/' . $amsva_token;
                    if (!Mail::send($amsva_email, 'Reset your marketplace password', '<p>Use this link within 30 minutes to reset your password:</p><p><a href="' . View::e($amsva_link) . '">Reset password</a></p>')) {
                        PasswordReset::revoke($amsva_token);
                        error_log('Password recovery mail delivery failed.');
                    }
                }
            } catch (Throwable $amsva_error) {
                if (is_string($amsva_token)) {
                    try { PasswordReset::revoke($amsva_token); } catch (Throwable $ignored) {}
                }
                error_log('Password recovery could not be initiated.');
            }
        }

        Flash::success('If recovery is available and that e-mail exists, a password reset link will be sent.');
        $this->redirect('/customer/forgot-password');
    }

    public function resetPassword(array $amsva_params = []): void
    {
        $amsva_token = (string) ($amsva_params['token'] ?? '');
        if (! PasswordReset::valid($amsva_token)) {
            Flash::error('This password reset link is no longer valid.');
            $this->redirect('/customer/forgot-password');
        }

        View::render('shop/pages/auth/reset-password', array_merge($this->shopShared(), [
            'amsva_page_title' => 'Reset Password',
            'amsva_token'      => $amsva_token,
        ]), 'shop/layouts/master');
    }

    public function resetPasswordPost(array $amsva_params = []): void
    {
        $amsva_token = Request::string('token');
        if (! PasswordReset::valid($amsva_token)) {
            Flash::error('This password reset link is no longer valid.');
            $this->redirect('/customer/forgot-password');
        }

        $amsva_validator = new Validator(Request::all(), [
            'password' => 'required|min:12|confirmed',
        ]);

        $amsva_password = Request::post('password');
        if (! $amsva_validator->validate()->passes() || !is_string($amsva_password) || strlen($amsva_password) > 72 || str_contains($amsva_password, "\0")) {
            Flash::error('Passwords must match and contain between 12 and 72 bytes.');
            $this->redirect('/customer/reset-password/' . $amsva_token);
        }
        if (!PasswordReset::consume($amsva_token, $amsva_password)) {
            $this->flashRedirect('error', 'This password reset link is no longer valid.', '/customer/forgot-password');
        }
        Flash::success('Your password has been reset. Please sign in.');
        $this->redirect('/customer/login');
    }

    /* ===============================================================
     | Customer account
     * =============================================================*/
    public function account(array $amsva_params = []): void
    {
        $this->requireCustomer();

        $amsva_customer = Auth::customer();
        $amsva_orders = Orders::forCustomer(Auth::customerId());
        $amsva_social_connected = [];
        if (array_filter(array_keys(SocialAuth::PROVIDERS), static fn ($provider) => SocialAuth::config($provider) !== null)) {
            try {
                SocialAuth::ensureSchema();
                $amsva_social_connected = array_column(Db::select('SELECT `provider` FROM `customer_social_identities` WHERE `customer_id` = ?', [Auth::customerId()]), 'provider');
            } catch (Throwable $e) {
                Flash::error('Social sign-in settings are temporarily unavailable.');
            }
        }

        View::render('shop/pages/account/dashboard', array_merge($this->shopShared(), [
            'amsva_page_title'  => 'My Account',
            'amsva_customer'    => $amsva_customer,
            'amsva_social_connected' => $amsva_social_connected,
            'amsva_orders'      => array_slice($amsva_orders, 0, 5),
            'amsva_orders_total'=> count($amsva_orders),
            'amsva_addresses'   => Db::select('SELECT * FROM `customer_addresses` WHERE `customer_id` = ? ORDER BY `id` DESC', [Auth::customerId()]),
            'amsva_reviews'     => Db::select('SELECT COUNT(*) AS `c` FROM `customer_reviews` WHERE `customer_id` = ?', [Auth::customerId()])[0]['c'] ?? 0,
            'amsva_wishlist'    => $this->wishlistIds(),
        ]), 'shop/layouts/master');
    }

    public function profile(array $amsva_params = []): void
    {
        $this->requireCustomer();

        View::render('shop/pages/account/profile', array_merge($this->shopShared(), [
            'amsva_page_title' => 'Profile',
            'amsva_customer'   => Auth::customer(),
        ]), 'shop/layouts/master');
    }

    public function profilePost(array $amsva_params = []): void
    {
        $this->requireCustomer();

        $amsva_customer_id = Auth::customerId();
        $amsva_customer = Auth::customer();

        $amsva_validator = new Validator(Request::all(), [
            'first_name' => 'required|max:100',
            'last_name'  => 'required|max:100',
            'email'      => 'required|email',
        ]);

        if (! $amsva_validator->validate()->passes()) {
            $this->flashRedirect('error', $amsva_validator->firstError(), '/customer/account/profile');
        }

        $amsva_email = strtolower(Request::string('email'));

        if (Db::count('customers', '`email` = ? AND `id` <> ?', [$amsva_email, $amsva_customer_id]) > 0) {
            $this->flashRedirect('error', 'That e-mail is already in use.', '/customer/account/profile');
        }

        $amsva_update = [
            'first_name' => Request::string('first_name'),
            'last_name'  => Request::string('last_name'),
            'email'      => $amsva_email,
            'phone'      => Request::string('phone'),
            'gender'     => Request::string('gender'),
            'updated_at' => Db::now(),
        ];

        $amsva_password = (string) (Request::post('new_password') ?? '');
        $amsva_email_changed = $amsva_email !== strtolower((string) ($amsva_customer['email'] ?? ''));
        if ($amsva_password !== '' || $amsva_email_changed) {
            $amsva_has_password = ! empty($amsva_customer['password']);
            $amsva_recent = Session::get('amsva_recent_social_auth');
            $amsva_recent_age = time() - (int) (is_array($amsva_recent) ? ($amsva_recent['time'] ?? 0) : 0);
            $amsva_recent_social = is_array($amsva_recent)
                && (int) ($amsva_recent['customer_id'] ?? 0) === $amsva_customer_id
                && $amsva_recent_age >= 0 && $amsva_recent_age <= 600;
            if (($amsva_has_password && ! Helper::verifyPassword(Request::post('current_password'), (string) $amsva_customer['password']))
                || (! $amsva_has_password && ! $amsva_recent_social)) {
                $this->flashRedirect('error', $amsva_has_password ? 'Enter your current password to change your email or password.' : 'Sign out and sign in with your social account again before changing your email or password.', '/customer/account/profile');
            }
        }
        if ($amsva_password !== '') {
            if (!Helper::validNewPassword($amsva_password) || $amsva_password !== Request::post('new_password_confirmation')) {
                $this->flashRedirect('error', 'Passwords must match and contain between 12 and 72 bytes.', '/customer/account/profile');
            }
            $amsva_update['password'] = Helper::hash($amsva_password);
        }

        $amsva_subscribed = Request::boolean('subscribed_to_news_letter');
        $amsva_update['subscribed_to_news_letter'] = $amsva_subscribed ? 1 : 0;
        $amsva_sensitive = $amsva_password !== '' || $amsva_email_changed;
        if ($amsva_sensitive) PasswordReset::ensureSchema();
        $amsva_updated = Db::transaction(static function () use ($amsva_customer_id, $amsva_customer, $amsva_update, $amsva_sensitive, $amsva_subscribed, $amsva_email): bool {
            $lock = Db::driver() === 'mysql' ? ' FOR UPDATE' : '';
            $current = Db::first('SELECT `email`, `password`, `status` FROM `customers` WHERE `id` = ?' . $lock, [$amsva_customer_id]);
            // Reauthentication and the session were checked against this snapshot.
            // Reject all stale submissions, including ordinary profile edits that
            // could otherwise restore an old email after a concurrent change.
            if (!$current || (int) $current['status'] !== 1
                || $current['email'] !== $amsva_customer['email'] || $current['password'] !== $amsva_customer['password']) return false;
            Db::update('customers', $amsva_update, '`id` = ?', [$amsva_customer_id]);
            if ($amsva_sensitive) Db::delete('customer_password_resets', '`customer_id` = ?', [$amsva_customer_id]);
            if ($amsva_subscribed && Db::count('newsletter_subscribers', '`email` = ?', [$amsva_email]) === 0) {
                Db::insert('newsletter_subscribers', [
                    'email' => $amsva_email, 'token' => Helper::token(20), 'is_subscribed' => 1,
                    'customer_id' => $amsva_customer_id, 'created_at' => Db::now(), 'updated_at' => Db::now(),
                ]);
            }
            return true;
        });
        if (!$amsva_updated) $this->flashRedirect('error', 'Your account changed. Please sign in again and retry.', '/customer/account/profile');
        if ($amsva_sensitive) Session::forget('amsva_recent_social_auth');

        $this->flashRedirect('success', 'Profile updated successfully.', '/customer/account/profile');
    }

    public function orders(array $amsva_params = []): void
    {
        $this->requireCustomer();

        View::render('shop/pages/account/orders', array_merge($this->shopShared(), [
            'amsva_page_title' => 'Orders',
            'amsva_orders'     => Orders::forCustomer(Auth::customerId()),
        ]), 'shop/layouts/master');
    }

    public function orderView(array $amsva_params = []): void
    {
        $this->requireCustomer();

        $amsva_order_id = (int) ($amsva_params['id'] ?? 0);

        if (! Orders::canView($amsva_order_id, Auth::customerId())) {
            self::abort(403, 'You are not allowed to view this order.');
        }

        $amsva_order = Orders::orderById($amsva_order_id);

        View::render('shop/pages/account/order-view', array_merge($this->shopShared(), [
            'amsva_page_title' => 'Order #' . $amsva_order_id,
            'amsva_order'      => $amsva_order,
            'amsva_order_id'   => $amsva_order_id,
            'amsva_items'      => Orders::orderItems($amsva_order_id),
            'amsva_addresses'  => Orders::orderAddresses($amsva_order_id),
            'amsva_payment'    => Orders::orderPayment($amsva_order_id),
            'amsva_invoices'   => Orders::invoices($amsva_order_id),
            'amsva_shipments'  => Orders::shipments($amsva_order_id),
            'amsva_refunds'    => Orders::refunds($amsva_order_id),
            'amsva_comments'   => Orders::comments($amsva_order_id),
            'amsva_status'     => Helper::orderStatus((string) $amsva_order['status']),
        ]), 'shop/layouts/master');
    }

    public function addresses(array $amsva_params = []): void
    {
        $this->requireCustomer();

        View::render('shop/pages/account/addresses', array_merge($this->shopShared(), [
            'amsva_page_title' => 'Address Book',
            'amsva_addresses'  => Db::select('SELECT * FROM `customer_addresses` WHERE `customer_id` = ? ORDER BY `default_address` DESC, `id` DESC', [Auth::customerId()]),
            'amsva_countries'  => Helper::countries(),
        ]), 'shop/layouts/master');
    }

    public function addressCreate(array $amsva_params = []): void
    {
        $this->requireCustomer();

        View::render('shop/pages/account/address-form', array_merge($this->shopShared(), [
            'amsva_page_title' => 'Add Address',
            'amsva_address'    => null,
            'amsva_countries'  => Helper::countries(),
            'amsva_form_action'=> Helper::url('/customer/account/addresses/create'),
        ]), 'shop/layouts/master');
    }

    public function addressStore(array $amsva_params = []): void
    {
        $this->requireCustomer();
        $this->saveCustomerAddress(null);
    }

    public function addressEdit(array $amsva_params = []): void
    {
        $this->requireCustomer();

        $amsva_address = $this->ownAddress((int) ($amsva_params['id'] ?? 0));

        if ($amsva_address === null) {
            self::abort(404, 'Address not found.');
        }

        View::render('shop/pages/account/address-form', array_merge($this->shopShared(), [
            'amsva_page_title' => 'Edit Address',
            'amsva_address'    => $amsva_address,
            'amsva_countries'  => Helper::countries(),
            'amsva_form_action'=> Helper::url('/customer/account/addresses/edit/' . (int) $amsva_address['id']),
        ]), 'shop/layouts/master');
    }

    public function addressUpdate(array $amsva_params = []): void
    {
        $this->requireCustomer();
        $this->saveCustomerAddress((int) ($amsva_params['id'] ?? 0));
    }

    private function saveCustomerAddress(?int $amsva_address_id): never
    {
        $amsva_payload = [
            'first_name'   => Request::string('first_name'),
            'last_name'    => Request::string('last_name'),
            'email'        => Request::string('email'),
            'address1'     => Request::string('address1'),
            'address2'     => Request::string('address2'),
            'city'         => Request::string('city'),
            'state'        => Request::string('state'),
            'postcode'     => Request::string('postcode'),
            'country'      => Request::string('country'),
            'phone'        => Request::string('phone'),
            'company_name' => Request::string('company_name'),
            'vat_id'       => Request::string('vat_id'),
        ];

        $amsva_validator = new Validator($amsva_payload, [
            'first_name' => 'required|max:100', 'last_name' => 'required|max:100',
            'address1' => 'required|max:191', 'city' => 'required|max:100',
            'postcode' => 'required|max:20', 'country' => 'required',
            'email' => 'nullable|email',
        ]);

        if (! $amsva_validator->validate()->passes()) {
            $this->flashRedirect('error', $amsva_validator->firstError(), '/customer/account/addresses');
        }

        $amsva_is_default = Request::boolean('default_address');

        if ($amsva_is_default) {
            Db::update('customer_addresses', ['default_address' => 0], '`customer_id` = ?', [Auth::customerId()]);
        }

        $amsva_payload['default_address'] = $amsva_is_default ? 1 : 0;

        if ($amsva_address_id === null) {
            $amsva_payload['customer_id'] = Auth::customerId();
            $amsva_payload['created_at']  = Db::now();
            Db::insert('customer_addresses', $amsva_payload);
        } else {
            if ($this->ownAddress($amsva_address_id) === null) {
                self::abort(404, 'Address not found.');
            }

            Db::update('customer_addresses', $amsva_payload, '`id` = ?', [$amsva_address_id]);
        }

        $this->flashRedirect('success', 'Address saved successfully.', '/customer/account/addresses');
    }

    public function addressDelete(array $amsva_params = []): void
    {
        $this->requireCustomer();

        $amsva_address = $this->ownAddress((int) ($amsva_params['id'] ?? 0));

        if ($amsva_address === null) {
            self::abort(404, 'Address not found.');
        }

        Db::delete('customer_addresses', '`id` = ?', [(int) $amsva_address['id']]);

        $this->flashRedirect('success', 'Address deleted.', '/customer/account/addresses');
    }

    private function ownAddress(int $amsva_address_id): ?array
    {
        return Db::first('SELECT * FROM `customer_addresses` WHERE `id` = ? AND `customer_id` = ? LIMIT 1', [$amsva_address_id, Auth::customerId()]);
    }

    public function reviews(array $amsva_params = []): void
    {
        $this->requireCustomer();

        $amsva_reviews = Db::select(
            'SELECT r.*, p.`name` AS `amsva_product_name`, p.`slug` AS `amsva_product_slug`
               FROM `customer_reviews` r
               LEFT JOIN `products` p ON p.`id` = r.`product_id`
              WHERE r.`customer_id` = ?
              ORDER BY r.`id` DESC',
            [Auth::customerId()]
        );

        View::render('shop/pages/account/reviews', array_merge($this->shopShared(), [
            'amsva_page_title' => 'My Reviews',
            'amsva_reviews'    => $amsva_reviews,
        ]), 'shop/layouts/master');
    }

    public function reviewDelete(array $amsva_params = []): void
    {
        $this->requireCustomer();

        Db::delete('customer_reviews', '`id` = ? AND `customer_id` = ?', [(int) ($amsva_params['id'] ?? 0), Auth::customerId()]);

        $this->flashRedirect('success', 'Review deleted.', '/customer/account/reviews');
    }

    public function wishlist(array $amsva_params = []): void
    {
        $amsva_ids = $this->wishlistIds();
        $amsva_products = [];

        if (count($amsva_ids) > 0) {
            $amsva_placeholders = implode(',', array_fill(0, count($amsva_ids), '?'));
            $amsva_products = Db::select(
                'SELECT * FROM `products` WHERE `id` IN (' . $amsva_placeholders . ') AND `status` = 1 ORDER BY `id` DESC',
                $amsva_ids
            );
        }

        View::render('shop/pages/account/wishlist', array_merge($this->shopShared(), [
            'amsva_page_title' => 'Wishlist',
            'amsva_products'   => $amsva_products,
            'amsva_ratings'    => Catalog::ratingsFor($amsva_ids),
            'amsva_wishlist_ids' => $amsva_ids,
        ]), 'shop/layouts/master');
    }

    public function wishlistAdd(array $amsva_params = []): void
    {
        $amsva_product_id = Request::integer('product_id');

        if (Catalog::productById($amsva_product_id) === null) {
            $this->respond(false, 'Product not found.', '/');
        }

        if (Auth::customerCheck()) {
            if (Db::count('customer_wishlist', '`customer_id` = ? AND `product_id` = ?', [Auth::customerId(), $amsva_product_id]) === 0) {
                Db::insert('customer_wishlist', ['customer_id' => Auth::customerId(), 'product_id' => $amsva_product_id, 'additional' => null, 'created_at' => Db::now()]);
                $amsva_message = 'Product added to wishlist.';
            } else {
                Db::delete('customer_wishlist', '`customer_id` = ? AND `product_id` = ?', [Auth::customerId(), $amsva_product_id]);
                $amsva_message = 'Product removed from wishlist.';
            }
        } else {
            $amsva_guest = Session::get('amsva_guest_wishlist', []);
            $amsva_guest = is_array($amsva_guest) ? $amsva_guest : [];

            if (in_array($amsva_product_id, $amsva_guest, true)) {
                $amsva_guest = array_values(array_diff($amsva_guest, [$amsva_product_id]));
                $amsva_message = 'Product removed from wishlist.';
            } else {
                $amsva_guest[] = $amsva_product_id;
                $amsva_message = 'Product added to wishlist.';
            }

            Session::put('amsva_guest_wishlist', array_map('intval', $amsva_guest));
        }

        $this->respond(true, $amsva_message, (string) (Request::header('Referer') ?: Helper::url('/')));
    }

    public function wishlistRemove(array $amsva_params = []): void
    {
        $amsva_product_id = (int) ($amsva_params['id'] ?? 0);

        if (Auth::customerCheck()) {
            Db::delete('customer_wishlist', '`customer_id` = ? AND `product_id` = ?', [Auth::customerId(), $amsva_product_id]);
        } else {
            $amsva_guest = Session::get('amsva_guest_wishlist', []);
            $amsva_guest = is_array($amsva_guest) ? array_values(array_diff($amsva_guest, [$amsva_product_id])) : [];
            Session::put('amsva_guest_wishlist', array_map('intval', $amsva_guest));
        }

        $this->flashRedirect('success', 'Product removed from wishlist.', '/customer/account/wishlist');
    }

    public function compareAdd(array $amsva_params = []): void
    {
        $amsva_product_id = Request::integer('product_id');

        if (Catalog::productById($amsva_product_id) === null) {
            $this->respond(false, 'Product not found.', '/');
        }

        if (Auth::customerCheck()) {
            if (Db::count('customer_compare', '`customer_id` = ? AND `product_id` = ?', [Auth::customerId(), $amsva_product_id]) === 0) {
                Db::insert('customer_compare', ['customer_id' => Auth::customerId(), 'product_id' => $amsva_product_id, 'created_at' => Db::now()]);
            }
        } else {
            $amsva_guest = Session::get('amsva_guest_compare', []);
            $amsva_guest = is_array($amsva_guest) ? $amsva_guest : [];

            if (! in_array($amsva_product_id, $amsva_guest, true)) {
                $amsva_guest[] = $amsva_product_id;
            }

            Session::put('amsva_guest_compare', array_map('intval', array_slice($amsva_guest, 0, 6)));
        }

        $this->respond(true, 'Product added to compare list.', (string) (Request::header('Referer') ?: Helper::url('/compare')));
    }

    public function compareRemove(array $amsva_params = []): void
    {
        $amsva_product_id = (int) ($amsva_params['id'] ?? 0);

        if (Auth::customerCheck()) {
            Db::delete('customer_compare', '`customer_id` = ? AND `product_id` = ?', [Auth::customerId(), $amsva_product_id]);
        } else {
            $amsva_guest = Session::get('amsva_guest_compare', []);
            $amsva_guest = is_array($amsva_guest) ? array_values(array_diff($amsva_guest, [$amsva_product_id])) : [];
            Session::put('amsva_guest_compare', array_map('intval', $amsva_guest));
        }

        $this->flashRedirect('success', 'Product removed from compare list.', '/compare');
    }

    public function compare(array $amsva_params = []): void
    {
        $amsva_ids = $this->compareIds();
        $amsva_products = [];

        if (count($amsva_ids) > 0) {
            $amsva_placeholders = implode(',', array_fill(0, count($amsva_ids), '?'));
            $amsva_products = Db::select('SELECT * FROM `products` WHERE `id` IN (' . $amsva_placeholders . ')', $amsva_ids);

            foreach ($amsva_products as $amsva_index => $amsva_product) {
                $amsva_products[$amsva_index]['amsva_attributes'] = Catalog::productAttributeValues((int) $amsva_product['id']);
                $amsva_products[$amsva_index]['amsva_image'] = Catalog::productMainImage((int) $amsva_product['id']);
            }
        }

        $amsva_attribute_codes = [];

        foreach ($amsva_products as $amsva_product) {
            foreach (array_keys((array) ($amsva_product['amsva_attributes'] ?? [])) as $amsva_code) {
                $amsva_attribute_codes[$amsva_code] = ucfirst(str_replace('_', ' ', (string) $amsva_code));
            }
        }

        View::render('shop/pages/compare', array_merge($this->shopShared(), [
            'amsva_page_title' => 'Compare Products',
            'amsva_products'   => $amsva_products,
            'amsva_attribute_codes' => $amsva_attribute_codes,
            'amsva_ratings'    => Catalog::ratingsFor($amsva_ids),
        ]), 'shop/layouts/master');
    }

    /* ===============================================================
     | CMS, contact, newsletter
     * =============================================================*/
    public function cms(array $amsva_params = []): void
    {
        $amsva_page = Catalog::cmsPage((string) ($amsva_params['slug'] ?? ''));

        if ($amsva_page === null) {
            self::abort(404, 'The page you are looking for could not be found.');
        }

        View::render('shop/pages/cms', array_merge($this->shopShared(), [
            'amsva_page_title'   => (string) $amsva_page['page_title'],
            'amsva_meta_title'   => (string) $amsva_page['meta_title'],
            'amsva_meta_description' => (string) $amsva_page['meta_description'],
            'amsva_cms_page'     => $amsva_page,
        ]), 'shop/layouts/master');
    }

    public function contact(array $amsva_params = []): void
    {
        View::render('shop/pages/contact', array_merge($this->shopShared(), [
            'amsva_page_title' => 'Contact Us',
        ]), 'shop/layouts/master');
    }

    public function contactPost(array $amsva_params = []): void
    {
        $amsva_validator = new Validator(Request::all(), [
            'name'    => 'required|max:191',
            'email'   => 'required|email',
            'subject' => 'required|max:191',
            'message' => 'required|max:5000',
        ]);

        if (! $amsva_validator->validate()->passes()) {
            $this->flashRedirect('error', $amsva_validator->firstError(), '/contact-us');
        }

        $amsva_admin_email = (string) (Db::value('SELECT `email` FROM `core_users` ORDER BY `id` LIMIT 1') ?: 'admin@amsva.test');

        Mail::send(
            $amsva_admin_email,
            '[Contact] ' . Request::string('subject'),
            '<p><strong>' . View::e(Request::string('name')) . '</strong> (' . View::e(Request::string('email')) . ') wrote:</p>'
            . '<p>' . nl2br(View::e(Request::string('message'))) . '</p>'
        );

        Db::insert('activity_logs', [
            'user_type' => 'guest', 'user_id' => 0, 'action' => 'contact_form',
            'description' => Request::string('subject'), 'ip_address' => Request::ip(), 'created_at' => Db::now(),
        ]);

        $this->flashRedirect('success', 'Thanks for reaching out! We will get back to you soon.', '/contact-us');
    }

    public function newsletterSubscribe(array $amsva_params = []): void
    {
        $amsva_email = strtolower(Request::string('email'));

        if (! Validator::checkValue($amsva_email, 'email')) {
            $this->respond(false, 'Please enter a valid email address.', (string) (Request::header('Referer') ?: '/'));
        }

        if (Db::count('newsletter_subscribers', '`email` = ?', [$amsva_email]) === 0) {
            Db::insert('newsletter_subscribers', [
                'email' => $amsva_email, 'token' => Helper::token(20), 'is_subscribed' => 1,
                'customer_id' => Auth::customerId() ?: null, 'created_at' => Db::now(), 'updated_at' => Db::now(),
            ]);
        } else {
            Db::update('newsletter_subscribers', ['is_subscribed' => 1, 'updated_at' => Db::now()], '`email` = ?', [$amsva_email]);
        }

        $this->respond(true, 'You are subscribed to our newsletter.', (string) (Request::header('Referer') ?: '/'));
    }

    /* ===============================================================
     | Fallback: /{slug} resolves a product, then a category
     * =============================================================*/
    public function dynamic(array $amsva_params = []): void
    {
        $amsva_slug = (string) ($amsva_params['slug'] ?? '');

        if ($amsva_slug === '') {
            self::abort(404, 'Page not found.');
        }

        $amsva_product = Catalog::productBySlug($amsva_slug);

        if ($amsva_product !== null) {
            $this->product(['slug' => $amsva_slug]);

            return;
        }

        $amsva_category = Catalog::categoryBySlug($amsva_slug);

        if ($amsva_category !== null) {
            $this->category(['slug' => $amsva_slug]);

            return;
        }

        $amsva_cms = Catalog::cmsPage($amsva_slug);

        if ($amsva_cms !== null) {
            $this->cms(['slug' => $amsva_slug]);

            return;
        }

        self::abort(404, 'The page you are looking for could not be found.');
    }
}
