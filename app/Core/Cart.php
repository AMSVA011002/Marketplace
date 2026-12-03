<?php
/**
 * AMSVA Marketplace — Cart engine (database backed, Bagisto style).
 */

declare(strict_types=1);

final class Cart
{
    private static ?array $amsva_cart = null;

    /** Resolve the cart for the current visitor, creating one when needed. */
    public static function current(bool $amsva_create = true): ?array
    {
        if (self::$amsva_cart !== null) {
            return self::$amsva_cart;
        }

        $amsva_customer_id = Auth::customerId();
        $amsva_session_id  = Session::id();

        $amsva_cart = null;

        if ($amsva_customer_id > 0) {
            $amsva_cart = Db::first('SELECT * FROM `carts` WHERE `customer_id` = ? ORDER BY `id` DESC LIMIT 1', [$amsva_customer_id]);
        }

        if ($amsva_cart === null && $amsva_session_id !== '') {
            $amsva_cart = Db::first('SELECT * FROM `carts` WHERE `session_id` = ? AND (`customer_id` IS NULL OR `customer_id` = 0) ORDER BY `id` DESC LIMIT 1', [$amsva_session_id]);
        }

        if ($amsva_cart === null && $amsva_create) {
            $amsva_cart_id = Db::insert('carts', [
                'customer_id'   => $amsva_customer_id ?: null,
                'session_id'    => $amsva_session_id !== '' ? $amsva_session_id : null,
                'is_guest'      => $amsva_customer_id > 0 ? 0 : 1,
                'currency'      => Helper::currency(),
                'channel_code'  => (string) Config::get('store.default_channel', 'default'),
                'items_count'   => 0,
                'items_qty'     => 0,
                'grand_total'   => 0,
                'sub_total'     => 0,
                'tax_total'     => 0,
                'discount_amount' => 0,
                'shipping_amount' => 0,
                'shipping_discount_amount' => 0,
                'checkout_method' => $amsva_customer_id > 0 ? 'customer' : 'guest',
                'created_at'    => Db::now(),
                'updated_at'    => Db::now(),
            ]);

            $amsva_cart = Db::first('SELECT * FROM `carts` WHERE `id` = ? LIMIT 1', [$amsva_cart_id]);
        }

        if ($amsva_cart !== null && $amsva_customer_id > 0 && empty($amsva_cart['customer_id'])) {
            Db::update('carts', ['customer_id' => $amsva_customer_id, 'is_guest' => 0, 'updated_at' => Db::now()], '`id` = ?', [(int) $amsva_cart['id']]);
            $amsva_cart['customer_id'] = $amsva_customer_id;
            $amsva_cart['is_guest']    = 0;
        }

        self::$amsva_cart = $amsva_cart;

        return $amsva_cart;
    }

    public static function id(): int
    {
        $amsva_cart = self::current();

        return $amsva_cart === null ? 0 : (int) $amsva_cart['id'];
    }

    /** Every cart row (with the resolved product attached). */
    public static function items(): array
    {
        $amsva_cart_id = self::id();

        if ($amsva_cart_id === 0) {
            return [];
        }

        $amsva_rows = Db::select('SELECT * FROM `cart_items` WHERE `cart_id` = ? ORDER BY `id` ASC', [$amsva_cart_id]);

        foreach ($amsva_rows as $amsva_index => $amsva_row) {
            $amsva_rows[$amsva_index]['product']     = Catalog::productById((int) $amsva_row['product_id']);
            $amsva_rows[$amsva_index]['image']       = Catalog::productMainImage((int) $amsva_row['product_id']);
            $amsva_rows[$amsva_index]['in_stock']    = Catalog::productInStock((int) $amsva_row['product_id']);
            $amsva_rows[$amsva_index]['available']   = Catalog::productQty((int) $amsva_row['product_id']);
            $amsva_rows[$amsva_index]['additional']  = json_decode((string) ($amsva_row['additional'] ?? 'null'), true) ?: [];
        }

        return $amsva_rows;
    }

    public static function isEmpty(): bool
    {
        return self::id() === 0 || count(self::items()) === 0;
    }

    public static function totalQty(): float
    {
        $amsva_total = 0;

        foreach (self::items() as $amsva_item) {
            $amsva_total += (float) $amsva_item['quantity'];
        }

        return $amsva_total;
    }

    public static function itemsCount(): int
    {
        return count(self::items());
    }

    /**
     * Add a product to the cart.
     *
     * @return array{ok: bool, message: string, item_id?: int}
     */
    public static function add(int $amsva_product_id, float $amsva_qty = 1, array $amsva_additional = []): array
    {
        $amsva_product = Catalog::productById($amsva_product_id);

        if ($amsva_product === null || (int) $amsva_product['status'] !== 1) {
            return ['ok' => false, 'message' => 'This product is no longer available.'];
        }

        if (!self::validQuantity($amsva_qty)) {
            return ['ok' => false, 'message' => 'Please enter a whole quantity of at least one.'];
        }

        $amsva_available = Catalog::productQty($amsva_product_id);

        if ($amsva_available <= 0) {
            return ['ok' => false, 'message' => 'This product is out of stock.'];
        }

        $amsva_cart_id = self::id();
        $amsva_additional_json = json_encode($amsva_additional, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // Merge into an existing line when the same product + options is present.
        $amsva_existing = Db::first(
            'SELECT * FROM `cart_items` WHERE `cart_id` = ? AND `product_id` = ? ORDER BY `id` ASC',
            [$amsva_cart_id, $amsva_product_id]
        );

        if ($amsva_existing !== null) {
            $amsva_existing_options = (string) ($amsva_existing['additional'] ?? 'null');

            if ($amsva_existing_options === $amsva_additional_json || $amsva_existing_options === 'null') {
                $amsva_new_qty = (float) $amsva_existing['quantity'] + $amsva_qty;

                if ($amsva_new_qty > $amsva_available) {
                    return ['ok' => false, 'message' => sprintf('Only %d item(s) available in stock.', $amsva_available)];
                }

                self::updateItem((int) $amsva_existing['id'], $amsva_new_qty);

                return ['ok' => true, 'message' => 'Product quantity updated in your cart.', 'item_id' => (int) $amsva_existing['id']];
            }
        }

        if ($amsva_qty > $amsva_available) {
            return ['ok' => false, 'message' => sprintf('Only %d item(s) available in stock.', $amsva_available)];
        }

        $amsva_price = Catalog::finalPrice($amsva_product);
        $amsva_tax_address = self::address('shipping') ?? self::address('billing');
        $amsva_tax_country = strtoupper(trim((string) ($amsva_tax_address['country'] ?? '')));
        $amsva_tax_percent = $amsva_tax_country === '' ? 0.0 : Catalog::taxPercent($amsva_product, $amsva_tax_country);

        $amsva_item_id = Db::insert('cart_items', [
            'quantity'        => $amsva_qty,
            'cart_id'         => $amsva_cart_id,
            'product_id'      => $amsva_product_id,
            'name'            => (string) $amsva_product['name'],
            'price'           => $amsva_price,
            'total'           => round($amsva_price * $amsva_qty, 4),
            'price_type'      => 'fixed',
            'sku'             => (string) $amsva_product['sku'],
            'type'            => (string) $amsva_product['type'],
            'parent_id'       => $amsva_product['parent_id'] ?? null,
            'additional'      => $amsva_additional_json,
            'discount_percent'=> 0,
            'discount_amount' => 0,
            'tax_percent'     => $amsva_tax_percent,
            'tax_amount'      => 0,
            'created_at'      => Db::now(),
            'updated_at'      => Db::now(),
        ]);

        self::recalculate();

        return ['ok' => true, 'message' => 'Product added to cart successfully.', 'item_id' => $amsva_item_id];
    }

    /** Inventory is stored as whole units. */
    public static function validQuantity(float $quantity): bool
    {
        return is_finite($quantity) && $quantity >= 1 && $quantity <= 1000000 && floor($quantity) === $quantity;
    }

    public static function updateItem(int $amsva_item_id, float $amsva_qty): array
    {
        $amsva_item = self::item($amsva_item_id);

        if ($amsva_item === null) {
            return ['ok' => false, 'message' => 'Cart item not found.'];
        }

        if ($amsva_qty === 0.0) {
            return self::removeItem($amsva_item_id);
        }
        if (!self::validQuantity($amsva_qty)) {
            return ['ok' => false, 'message' => 'Please enter a whole quantity of at least one.'];
        }

        $amsva_available = Catalog::productQty((int) $amsva_item['product_id']);

        if ($amsva_qty > $amsva_available) {
            return ['ok' => false, 'message' => sprintf('Only %d item(s) available in stock.', $amsva_available)];
        }

        Db::update(
            'cart_items',
            ['quantity' => $amsva_qty, 'total' => round((float) $amsva_item['price'] * $amsva_qty, 4), 'updated_at' => Db::now()],
            '`id` = ?',
            [$amsva_item_id]
        );

        self::recalculate();

        return ['ok' => true, 'message' => 'Cart updated successfully.'];
    }

    public static function removeItem(int $amsva_item_id): array
    {
        Db::delete('cart_items', '`id` = ? AND `cart_id` = ?', [$amsva_item_id, self::id()]);
        self::recalculate();

        return ['ok' => true, 'message' => 'Item removed from cart.'];
    }

    public static function clear(): void
    {
        $amsva_cart_id = self::id();

        if ($amsva_cart_id === 0) {
            return;
        }

        Db::delete('cart_items', '`cart_id` = ?', [$amsva_cart_id]);
        Db::delete('cart_addresses', '`cart_id` = ?', [$amsva_cart_id]);
        Db::delete('cart_shipping_rates', '`cart_id` = ?', [$amsva_cart_id]);

        Db::update('carts', [
            'coupon_code'    => null,
            'shipping_method'=> null,
            'shipping_title' => null,
            'shipping_amount'=> 0,
            'discount_amount'=> 0,
            'sub_total'      => 0,
            'tax_total'      => 0,
            'grand_total'    => 0,
            'items_count'    => 0,
            'items_qty'      => 0,
            'updated_at'     => Db::now(),
        ], '`id` = ?', [$amsva_cart_id]);

        self::$amsva_cart = null;
    }

    public static function item(int $amsva_item_id): ?array
    {
        return Db::first('SELECT * FROM `cart_items` WHERE `id` = ? AND `cart_id` = ? LIMIT 1', [$amsva_item_id, self::id()]);
    }

    /* ---------------------------------------------------------------
     | Addresses
     * -------------------------------------------------------------*/
    public static function address(string $amsva_type): ?array
    {
        return Db::first('SELECT * FROM `cart_addresses` WHERE `cart_id` = ? AND `address_type` = ? ORDER BY `id` DESC LIMIT 1', [self::id(), $amsva_type]);
    }

    public static function saveAddress(string $amsva_type, array $amsva_data): void
    {
        $amsva_payload = [
            'first_name'    => (string) ($amsva_data['first_name'] ?? ''),
            'last_name'     => (string) ($amsva_data['last_name'] ?? ''),
            'email'         => (string) ($amsva_data['email'] ?? ''),
            'address1'      => (string) ($amsva_data['address1'] ?? ''),
            'address2'      => (string) ($amsva_data['address2'] ?? ''),
            'city'          => (string) ($amsva_data['city'] ?? ''),
            'state'         => (string) ($amsva_data['state'] ?? ''),
            'postcode'      => (string) ($amsva_data['postcode'] ?? ''),
            'country'       => (string) ($amsva_data['country'] ?? ''),
            'phone'         => (string) ($amsva_data['phone'] ?? ''),
            'company_name'  => (string) ($amsva_data['company_name'] ?? ''),
        ];

        $amsva_existing = self::address($amsva_type);

        if ($amsva_existing !== null) {
            Db::update('cart_addresses', $amsva_payload, '`id` = ?', [(int) $amsva_existing['id']]);

            return;
        }

        $amsva_payload['cart_id']      = self::id();
        $amsva_payload['address_type'] = $amsva_type;
        $amsva_payload['created_at']   = Db::now();

        Db::insert('cart_addresses', $amsva_payload);
    }

    public static function removeAddress(string $amsva_type): void
    {
        Db::delete('cart_addresses', '`cart_id` = ? AND `address_type` = ?', [self::id(), $amsva_type]);
    }

    /* ---------------------------------------------------------------
     | Shipping
     * -------------------------------------------------------------*/
    /** Every shipping rate the store offers for the current cart. */
    public static function shippingRates(): array
    {
        $amsva_rates   = [];
        $amsva_subtotal = self::subtotal();

        $amsva_free_enabled  = (bool) Config::get('shipping.free_shipping_enabled', true);
        $amsva_free_subtotal = (float) Config::get('shipping.free_shipping_subtotal', 0);

        if ($amsva_free_enabled && $amsva_subtotal >= $amsva_free_subtotal) {
            $amsva_rates[] = [
                'carrier'            => 'freeshipping',
                'carrier_title'      => 'Free Shipping',
                'method'             => 'freeshipping_freeshipping',
                'method_title'       => 'Free Shipping',
                'method_description' => 'Free shipping on this order.',
                'price'              => 0,
            ];
        }

        if ((bool) Config::get('shipping.flat_rate_enabled', true)) {
            $amsva_price = (float) Config::get('shipping.flat_rate_price', 10);
            $amsva_type  = (string) Config::get('shipping.flat_rate_type', 'per_order');

            if ($amsva_type === 'per_unit') {
                $amsva_price = $amsva_price * max(1, self::totalQty());
            }

            $amsva_rates[] = [
                'carrier'            => 'flatrate',
                'carrier_title'      => 'Flat Rate',
                'method'             => 'flatrate_flatrate',
                'method_title'       => 'Flat Rate',
                'method_description' => 'A single flat rate for the whole order.',
                'price'              => $amsva_price,
            ];
        }

        return $amsva_rates;
    }

    public static function setShippingMethod(?string $amsva_method): bool
    {
        $amsva_cart = self::current();

        if ($amsva_cart === null) {
            return false;
        }

        foreach (self::shippingRates() as $amsva_rate) {
            if ($amsva_rate['method'] === $amsva_method) {
                Db::update('carts', [
                    'shipping_method' => $amsva_rate['method'],
                    'shipping_title'  => $amsva_rate['method_title'],
                    'updated_at'      => Db::now(),
                ], '`id` = ?', [(int) $amsva_cart['id']]);

                self::$amsva_cart = null;
                self::recalculate();

                return true;
            }
        }

        return false;
    }

    public static function selectedShipping(): ?array
    {
        $amsva_cart = self::current();

        if ($amsva_cart === null || empty($amsva_cart['shipping_method'])) {
            $amsva_rates = self::shippingRates();

            return $amsva_rates[0] ?? null;
        }

        foreach (self::shippingRates() as $amsva_rate) {
            if ($amsva_rate['method'] === $amsva_cart['shipping_method']) {
                return $amsva_rate;
            }
        }

        $amsva_rates = self::shippingRates();

        return $amsva_rates[0] ?? null;
    }

    /* ---------------------------------------------------------------
     | Promotions
     * -------------------------------------------------------------*/
    /** Apply a coupon code. Returns ['ok'=>bool,'message'=>string]. */
    public static function applyCoupon(string $amsva_code): array
    {
        $amsva_code = strtoupper(trim($amsva_code));

        if ($amsva_code === '') {
            return ['ok' => false, 'message' => 'Please enter a coupon code.'];
        }

        $amsva_coupon = Db::first(
            'SELECT cr.*, c.`code` AS `coupon_code`, c.`times_used` AS `coupon_times_used`, c.`usage_limit`
               FROM `cart_rule_coupons` c
               INNER JOIN `cart_rules` cr ON cr.`id` = c.`cart_rule_id`
              WHERE UPPER(c.`code`) = ?
              LIMIT 1',
            [$amsva_code]
        );

        if ($amsva_coupon === null) {
            return ['ok' => false, 'message' => 'Coupon code is not valid.'];
        }

        if ((int) $amsva_coupon['status'] !== 1) {
            return ['ok' => false, 'message' => 'This coupon is no longer active.'];
        }

        if ((int) ($amsva_coupon['usage_limit'] ?? 0) > 0 && (int) $amsva_coupon['coupon_times_used'] >= (int) $amsva_coupon['usage_limit']) {
            return ['ok' => false, 'message' => 'This coupon has reached its usage limit.'];
        }

        if (! self::ruleDateActive($amsva_coupon)) {
            return ['ok' => false, 'message' => 'This coupon is not active at the moment.'];
        }

        Db::update('carts', ['coupon_code' => $amsva_code, 'updated_at' => Db::now()], '`id` = ?', [self::id()]);
        self::$amsva_cart = null;
        self::recalculate();

        return ['ok' => true, 'message' => 'Coupon applied successfully.'];
    }

    public static function removeCoupon(): array
    {
        Db::update('carts', ['coupon_code' => null, 'updated_at' => Db::now()], '`id` = ?', [self::id()]);
        self::$amsva_cart = null;
        self::recalculate();

        return ['ok' => true, 'message' => 'Coupon removed successfully.'];
    }

    public static function couponCode(): ?string
    {
        $amsva_cart = self::current();

        $amsva_code = $amsva_cart['coupon_code'] ?? null;

        return empty($amsva_code) ? null : (string) $amsva_code;
    }

    private static function ruleDateActive(array $amsva_rule): bool
    {
        $amsva_today = date('Y-m-d');
        $amsva_from  = (string) ($amsva_rule['starts_from'] ?? '');
        $amsva_to    = (string) ($amsva_rule['ends_till'] ?? '');

        if ($amsva_from !== '' && $amsva_from !== '0000-00-00' && $amsva_today < $amsva_from) {
            return false;
        }

        if ($amsva_to !== '' && $amsva_to !== '0000-00-00' && $amsva_today > $amsva_to) {
            return false;
        }

        return true;
    }

    /** The best matching cart rule for the current cart, or null. */
    public static function matchedRule(): ?array
    {
        $amsva_subtotal = self::subtotal();
        $amsva_coupon   = self::couponCode();

        $amsva_rules = Db::select('SELECT * FROM `cart_rules` WHERE `status` = 1 ORDER BY `sort_order` ASC, `id` ASC');

        foreach ($amsva_rules as $amsva_rule) {
            if (! self::ruleDateActive($amsva_rule)) {
                continue;
            }

            $amsva_coupon_type = (string) ($amsva_rule['coupon_type'] ?? 'no_coupon');

            if ($amsva_coupon_type === 'specific' && ($amsva_coupon === null || ! self::couponBelongsToRule($amsva_coupon, (int) $amsva_rule['id']))) {
                continue;
            }

            if ($amsva_coupon_type === 'no_coupon' && $amsva_coupon !== null) {
                continue;
            }

            $amsva_conditions = json_decode((string) ($amsva_rule['conditions'] ?? 'null'), true) ?: [];

            if (! self::conditionsPass($amsva_conditions, $amsva_subtotal)) {
                continue;
            }

            return $amsva_rule;
        }

        return null;
    }

    private static function couponBelongsToRule(string $amsva_code, int $amsva_rule_id): bool
    {
        return Db::count('cart_rule_coupons', 'UPPER(`code`) = ? AND `cart_rule_id` = ?', [strtoupper($amsva_code), $amsva_rule_id]) > 0;
    }

    /** Evaluate a rule's conditions against the current cart. */
    private static function conditionsPass(array $amsva_conditions, float $amsva_subtotal): bool
    {
        if (count($amsva_conditions) === 0) {
            return true;
        }

        foreach ($amsva_conditions as $amsva_condition) {
            $amsva_type     = (string) ($amsva_condition['type'] ?? '');
            $amsva_operator = (string) ($amsva_condition['operator'] ?? '>=');
            $amsva_value    = $amsva_condition['value'] ?? null;

            if ($amsva_type === 'cart_subtotal') {
                if (! self::compare($amsva_subtotal, $amsva_operator, (float) $amsva_value)) {
                    return false;
                }

                continue;
            }

            if ($amsva_type === 'cart_qty') {
                if (! self::compare(self::totalQty(), $amsva_operator, (float) $amsva_value)) {
                    return false;
                }

                continue;
            }

            if ($amsva_type === 'category') {
                $amsva_category_ids = array_map('intval', (array) $amsva_value);
                $amsva_found = false;

                foreach (self::items() as $amsva_item) {
                    foreach (Catalog::productCategories((int) $amsva_item['product_id']) as $amsva_category) {
                        if (in_array((int) $amsva_category['id'], $amsva_category_ids, true)) {
                            $amsva_found = true;
                            break 2;
                        }
                    }
                }

                if (! $amsva_found) {
                    return false;
                }
            }
        }

        return true;
    }

    private static function compare(float $amsva_left, string $amsva_operator, float $amsva_right): bool
    {
        return match ($amsva_operator) {
            '>=' => $amsva_left >= $amsva_right,
            '<=' => $amsva_left <= $amsva_right,
            '>'  => $amsva_left > $amsva_right,
            '<'  => $amsva_left < $amsva_right,
            '==' => abs($amsva_left - $amsva_right) < 0.0001,
            '!=' => abs($amsva_left - $amsva_right) >= 0.0001,
            default => true,
        };
    }

    /* ---------------------------------------------------------------
     | Totals
     * -------------------------------------------------------------*/
    public static function subtotal(): float
    {
        $amsva_total = 0;

        foreach (self::items() as $amsva_item) {
            $amsva_total += (float) $amsva_item['price'] * (float) $amsva_item['quantity'];
        }

        return round($amsva_total, 4);
    }

    public static function discountAmount(): float
    {
        $amsva_rule = self::matchedRule();

        if ($amsva_rule === null) {
            return 0.0;
        }

        $amsva_amount = (float) $amsva_rule['discount_amount'];
        $amsva_subtotal = self::subtotal();

        $amsva_discount = match ((string) $amsva_rule['action_type']) {
            'by_percent'   => round($amsva_subtotal * ($amsva_amount / 100), 4),
            'fixed_amount' => min($amsva_subtotal, round($amsva_amount, 4)),
            default        => 0.0,
        };

        return max(0.0, $amsva_discount);
    }

    public static function shippingAmount(): float
    {
        $amsva_rate = self::selectedShipping();

        $amsva_amount = $amsva_rate === null ? 0.0 : (float) $amsva_rate['price'];

        $amsva_rule = self::matchedRule();

        if ($amsva_rule !== null && ! empty($amsva_rule['free_shipping'])) {
            $amsva_amount = 0.0;
        }

        return round($amsva_amount, 4);
    }

    public static function shippingDiscount(): float
    {
        $amsva_rule = self::matchedRule();

        if ($amsva_rule === null || empty($amsva_rule['apply_to_shipping'])) {
            return 0.0;
        }

        $amsva_amount = (float) $amsva_rule['discount_amount'];

        return match ((string) $amsva_rule['action_type']) {
            'by_percent'   => round(self::shippingAmount() * ($amsva_amount / 100), 4),
            default        => 0.0,
        };
    }

    public static function taxAmount(): float
    {
        $amsva_tax = 0;

        foreach (self::items() as $amsva_item) {
            $amsva_percent = (float) $amsva_item['tax_percent'];
            $amsva_total   = (float) $amsva_item['price'] * (float) $amsva_item['quantity'];
            $amsva_tax    += ($amsva_total * $amsva_percent) / 100;
        }

        return round($amsva_tax, 4);
    }

    public static function grandTotal(): float
    {
        if (self::itemsCount() === 0) {
            return 0.0;
        }

        $amsva_shipping = self::shippingAmount();
        $amsva_total    = self::subtotal() - self::discountAmount() + $amsva_shipping - self::shippingDiscount() + self::taxAmount();

        return round(max(0, $amsva_total), 4);
    }

    /** Refresh tax rates for the destination. Existing orders retain their snapshots. */
    public static function refreshTaxRates(): bool
    {
        $amsva_address = self::address('shipping') ?? self::address('billing');
        $amsva_country = strtoupper(trim((string) ($amsva_address['country'] ?? '')));
        if ($amsva_country === '') {
            return false;
        }
        $amsva_changed = false;
        foreach (self::items() as $amsva_item) {
            $amsva_product = $amsva_item['product'] ?? null;
            if (! is_array($amsva_product)) { continue; }
            $amsva_rate = Catalog::taxPercent($amsva_product, $amsva_country);
            if (abs((float) $amsva_item['tax_percent'] - $amsva_rate) > 0.00001) {
                Db::update('cart_items', ['tax_percent' => $amsva_rate, 'updated_at' => Db::now()], '`id` = ?', [(int) $amsva_item['id']]);
                $amsva_changed = true;
            }
        }
        return $amsva_changed;
    }

    /** Fingerprint the tax rates displayed on checkout so changed rates must be reviewed. */
    public static function taxFingerprint(): string
    {
        $amsva_rates = [];
        foreach (self::items() as $amsva_item) {
            $amsva_rates[] = [(int) $amsva_item['id'], (string) $amsva_item['tax_percent']];
        }
        return hash('sha256', (string) json_encode($amsva_rates));
    }

    /** Persist the computed totals back onto the cart row. */
    public static function recalculate(): void
    {
        $amsva_cart = self::current(false);

        if ($amsva_cart === null) {
            return;
        }

        $amsva_items     = self::items();
        $amsva_items_qty = 0;

        foreach ($amsva_items as $amsva_item) {
            $amsva_items_qty += (float) $amsva_item['quantity'];
        }

        $amsva_shipping = self::shippingAmount();
        $amsva_rule     = self::matchedRule();

        if ($amsva_rule !== null && ! empty($amsva_rule['free_shipping'])) {
            $amsva_shipping = 0.0;
        }

        Db::update('carts', [
            'items_count'            => count($amsva_items),
            'items_qty'              => $amsva_items_qty,
            'sub_total'              => self::subtotal(),
            'discount_amount'        => self::discountAmount(),
            'shipping_amount'        => $amsva_shipping,
            'shipping_discount_amount' => self::shippingDiscount(),
            'tax_total'              => self::taxAmount(),
            'grand_total'            => self::grandTotal(),
            'updated_at'             => Db::now(),
        ], '`id` = ?', [(int) $amsva_cart['id']]);

        self::$amsva_cart = null;
    }

    /** Summary block used by the cart, checkout and mini-cart. */
    public static function summary(): array
    {
        $amsva_rule = self::matchedRule();

        return [
            'amsva_subtotal'          => self::subtotal(),
            'amsva_discount'          => self::discountAmount(),
            'amsva_shipping'          => self::shippingAmount(),
            'amsva_shipping_discount' => self::shippingDiscount(),
            'amsva_tax'               => self::taxAmount(),
            'amsva_grand_total'       => self::grandTotal(),
            'amsva_items_count'       => self::itemsCount(),
            'amsva_items_qty'         => self::totalQty(),
            'amsva_coupon_code'       => self::couponCode(),
            'amsva_rule'              => $amsva_rule,
            'amsva_shipping_method'   => self::selectedShipping(),
        ];
    }
}
