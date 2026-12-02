<?php
/**
 * AMSVA Marketplace — Orders: checkout, documents and reporting.
 */

declare(strict_types=1);

final class Orders
{
    /** Order statuses offered by the back office. */
    public static function statuses(): array
    {
        return [
            'pending'         => 'Pending',
            'pending_payment' => 'Pending Payment',
            'processing'      => 'Processing',
            'completed'       => 'Completed',
            'canceled'        => 'Canceled',
            'closed'          => 'Closed',
            'holded'          => 'On Hold',
        ];
    }

    public static function orderById(int $amsva_id): ?array
    {
        return Db::first('SELECT * FROM `orders` WHERE `id` = ? LIMIT 1', [$amsva_id]);
    }

    public static function orderItems(int $amsva_order_id): array
    {
        return Db::select('SELECT * FROM `order_items` WHERE `order_id` = ? ORDER BY `id` ASC', [$amsva_order_id]);
    }

    public static function orderAddresses(int $amsva_order_id): array
    {
        $amsva_rows = Db::select('SELECT * FROM `order_addresses` WHERE `order_id` = ?', [$amsva_order_id]);
        $amsva_result = ['billing' => null, 'shipping' => null];

        foreach ($amsva_rows as $amsva_row) {
            $amsva_result[(string) $amsva_row['address_type']] = $amsva_row;
        }

        return $amsva_result;
    }

    public static function orderPayment(int $amsva_order_id): ?array
    {
        return Db::first('SELECT * FROM `order_payments` WHERE `order_id` = ? ORDER BY `id` DESC LIMIT 1', [$amsva_order_id]);
    }

    public static function invoices(int $amsva_order_id): array
    {
        return Db::select('SELECT * FROM `order_invoices` WHERE `order_id` = ? ORDER BY `id` DESC', [$amsva_order_id]);
    }

    public static function invoiceItems(int $amsva_invoice_id): array
    {
        return Db::select('SELECT * FROM `invoice_items` WHERE `invoice_id` = ? ORDER BY `id` ASC', [$amsva_invoice_id]);
    }

    public static function shipments(int $amsva_order_id): array
    {
        return Db::select('SELECT * FROM `order_shipments` WHERE `order_id` = ? ORDER BY `id` DESC', [$amsva_order_id]);
    }

    public static function shipmentItems(int $amsva_shipment_id): array
    {
        return Db::select('SELECT * FROM `shipment_items` WHERE `shipment_id` = ? ORDER BY `id` ASC', [$amsva_shipment_id]);
    }

    public static function refunds(int $amsva_order_id): array
    {
        return Db::select('SELECT * FROM `order_refunds` WHERE `order_id` = ? ORDER BY `id` DESC', [$amsva_order_id]);
    }

    public static function refundItems(int $amsva_refund_id): array
    {
        return Db::select('SELECT * FROM `refund_items` WHERE `refund_id` = ? ORDER BY `id` ASC', [$amsva_refund_id]);
    }

    public static function comments(int $amsva_order_id): array
    {
        return Db::select('SELECT * FROM `order_comments` WHERE `order_id` = ? ORDER BY `id` DESC', [$amsva_order_id]);
    }

    public static function transactions(int $amsva_order_id): array
    {
        return Db::select('SELECT * FROM `order_transactions` WHERE `order_id` = ? ORDER BY `id` DESC', [$amsva_order_id]);
    }

    /* ---------------------------------------------------------------
     | Checkout
     * -------------------------------------------------------------*/
    /**
     * Convert the current cart into an order.
     *
     * $amsva_checkout keys: billing, shipping, shipping_method, payment_method,
     *                      customer_id, email, first_name, last_name, checkout_method.
     *
     * @return array{ok: bool, message: string, order_id?: int}
     */
    public static function placeOrder(array $amsva_checkout): array
    {
        $amsva_items = Cart::items();

        if (count($amsva_items) === 0) {
            return ['ok' => false, 'message' => 'Your cart is empty.'];
        }

        foreach ($amsva_items as $amsva_item) {
            $amsva_available = Catalog::productQty((int) $amsva_item['product_id']);

            if ((float) $amsva_item['quantity'] > $amsva_available) {
                return ['ok' => false, 'message' => sprintf('"%s" only has %d item(s) left in stock.', $amsva_item['name'], $amsva_available)];
            }
        }

        $amsva_billing  = (array) ($amsva_checkout['billing'] ?? []);
        $amsva_shipping = ! empty($amsva_checkout['shipping']) ? (array) $amsva_checkout['shipping'] : $amsva_billing;

        if (trim((string) ($amsva_billing['first_name'] ?? '')) === '' || trim((string) ($amsva_billing['email'] ?? '')) === '') {
            return ['ok' => false, 'message' => 'Please provide a valid billing address.'];
        }

        if (! empty($amsva_checkout['shipping_method'])) {
            Cart::setShippingMethod((string) $amsva_checkout['shipping_method']);
        }

        $amsva_summary   = Cart::summary();
        $amsva_shipping_rate = Cart::selectedShipping();

        $amsva_order_id = Db::transaction(static function () use ($amsva_checkout, $amsva_items, $amsva_summary, $amsva_shipping_rate, $amsva_billing, $amsva_shipping): int {
            $amsva_customer_id = (int) ($amsva_checkout['customer_id'] ?? Auth::customerId());

            $amsva_order_id = Db::insert('orders', [
                'status'                    => 'pending',
                'channel_code'              => (string) Config::get('store.default_channel', 'default'),
                'customer_email'            => (string) ($amsva_checkout['email'] ?? $amsva_billing['email'] ?? ''),
                'customer_first_name'       => (string) ($amsva_checkout['first_name'] ?? $amsva_billing['first_name'] ?? ''),
                'customer_last_name'        => (string) ($amsva_checkout['last_name'] ?? $amsva_billing['last_name'] ?? ''),
                'customer_id'               => $amsva_customer_id ?: null,
                'shipping_title'            => (string) ($amsva_shipping_rate['method_title'] ?? ''),
                'shipping_method'           => (string) ($amsva_shipping_rate['method'] ?? ''),
                'shipping_description'      => (string) ($amsva_shipping_rate['method_description'] ?? ''),
                'shipping_amount'           => (float) $amsva_summary['amsva_shipping'],
                'sub_total'                 => (float) $amsva_summary['amsva_subtotal'],
                'grand_total'               => (float) $amsva_summary['amsva_grand_total'],
                'tax_amount'                => (float) $amsva_summary['amsva_tax'],
                'discount_amount'           => (float) $amsva_summary['amsva_discount'],
                'coupon_code'               => $amsva_summary['amsva_coupon_code'],
                'shipping_discount_amount'  => (float) $amsva_summary['amsva_shipping_discount'],
                'shipping_tax_amount'       => 0,
                'total_qty_ordered'         => (float) $amsva_summary['amsva_items_qty'],
                'base_currency_code'        => Helper::currency(),
                'order_currency_code'       => Helper::currency(),
                'cart_type'                 => 'default',
                'is_gift'                   => ! empty($amsva_checkout['is_gift']) ? 1 : 0,
                'gift_message'              => (string) ($amsva_checkout['gift_message'] ?? ''),
                'inventory_source_id'       => (int) (Db::value('SELECT `id` FROM `inventory_sources` WHERE `status` = 1 ORDER BY `id` LIMIT 1') ?: 1),
                'created_at'                => Db::now(),
                'updated_at'                => Db::now(),
            ]);

            $amsva_address_ids = [];

            foreach (['billing' => $amsva_billing, 'shipping' => $amsva_shipping] as $amsva_type => $amsva_address) {
                $amsva_address_ids[$amsva_type] = Db::insert('order_addresses', [
                    'order_id'      => $amsva_order_id,
                    'address_type'  => $amsva_type,
                    'first_name'    => (string) ($amsva_address['first_name'] ?? ''),
                    'last_name'     => (string) ($amsva_address['last_name'] ?? ''),
                    'email'         => (string) ($amsva_address['email'] ?? ($amsva_billing['email'] ?? '')),
                    'address1'      => (string) ($amsva_address['address1'] ?? ''),
                    'address2'      => (string) ($amsva_address['address2'] ?? ''),
                    'city'          => (string) ($amsva_address['city'] ?? ''),
                    'state'         => (string) ($amsva_address['state'] ?? ''),
                    'postcode'      => (string) ($amsva_address['postcode'] ?? ''),
                    'country'       => (string) ($amsva_address['country'] ?? ''),
                    'phone'         => (string) ($amsva_address['phone'] ?? ''),
                    'company_name'  => (string) ($amsva_address['company_name'] ?? ''),
                    'created_at'    => Db::now(),
                ]);
            }

            Db::update('orders', [
                'shipping_address_id' => $amsva_address_ids['shipping'],
                'billing_address_id'  => $amsva_address_ids['billing'],
            ], '`id` = ?', [$amsva_order_id]);

            foreach ($amsva_items as $amsva_item) {
                $amsva_qty   = (float) $amsva_item['quantity'];
                $amsva_price = (float) $amsva_item['price'];
                $amsva_tax_percent = (float) $amsva_item['tax_percent'];
                $amsva_tax_amount  = round(($amsva_price * $amsva_qty) * $amsva_tax_percent / 100, 4);

                Db::insert('order_items', [
                    'name'             => (string) $amsva_item['name'],
                    'sku'              => (string) $amsva_item['sku'],
                    'qty'              => $amsva_qty,
                    'price'            => $amsva_price,
                    'total'            => round($amsva_price * $amsva_qty, 4),
                    'tax_percent'      => $amsva_tax_percent,
                    'tax_amount'       => $amsva_tax_amount,
                    'discount_percent' => 0,
                    'discount_amount'  => 0,
                    'product_type'     => (string) ($amsva_item['type'] ?? $amsva_item['product']['type'] ?? 'simple'),
                    'order_id'         => $amsva_order_id,
                    'product_id'       => (int) $amsva_item['product_id'],
                    'parent_id'        => $amsva_item['parent_id'] ?? ($amsva_item['additional']['parent_id'] ?? null),
                    'additional'       => is_array($amsva_item['additional'] ?? null) ? json_encode($amsva_item['additional'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : (string) ($amsva_item['additional'] ?? 'null'),
                    'qty_invoiced'     => 0,
                    'qty_shipped'      => 0,
                    'qty_refunded'     => 0,
                    'created_at'       => Db::now(),
                ]);

                // Decrement stock.
                $amsva_inventory = Db::first(
                    'SELECT * FROM `product_inventories` WHERE `product_id` = ? ORDER BY `id` ASC LIMIT 1',
                    [(int) $amsva_item['product_id']]
                );

                if ($amsva_inventory !== null) {
                    $amsva_new_qty = max(0, (int) $amsva_inventory['qty'] - (int) $amsva_qty);
                    Db::update('product_inventories', ['qty' => $amsva_new_qty], '`id` = ?', [(int) $amsva_inventory['id']]);
                } else {
                    Db::insert('product_inventories', ['qty' => 0, 'product_id' => (int) $amsva_item['product_id'], 'inventory_source_id' => 1]);
                }
            }

            $amsva_payment_method = (string) ($amsva_checkout['payment_method'] ?? 'cod');
            $amsva_payments = (array) Config::get('payments', []);

            Db::insert('order_payments', [
                'method'        => $amsva_payment_method,
                'method_title'  => (string) ($amsva_payments[$amsva_payment_method]['title'] ?? ucfirst($amsva_payment_method)),
                'order_id'      => $amsva_order_id,
                'created_at'    => Db::now(),
            ]);

            Db::insert('order_comments', [
                'order_id'          => $amsva_order_id,
                'customer_notified' => 1,
                'comment'           => 'Order placed successfully.',
                'created_at'        => Db::now(),
            ]);

            // Bump coupon usage.
            if (! empty($amsva_summary['amsva_coupon_code'])) {
                Db::statement(
                    'UPDATE `cart_rule_coupons` SET `times_used` = `times_used` + 1 WHERE UPPER(`code`) = ?',
                    [strtoupper((string) $amsva_summary['amsva_coupon_code'])]
                );
                Db::statement('UPDATE `cart_rules` SET `times_used` = `times_used` + 1 WHERE `id` = ?', [(int) ($amsva_summary['amsva_rule']['id'] ?? 0)]);
            }

            return $amsva_order_id;
        });

        // For prepaid methods the order moves straight to processing.
        if (in_array((string) ($amsva_checkout['payment_method'] ?? ''), ['paypal', 'stripe'], true)) {
            self::addTransaction($amsva_order_id, (string) $amsva_checkout['payment_method'], (float) $amsva_summary['amsva_grand_total']);
            self::updateStatus($amsva_order_id, 'processing');
        }

        Cart::clear();

        return ['ok' => true, 'message' => 'Order placed successfully.', 'order_id' => $amsva_order_id];
    }

    public static function addTransaction(int $amsva_order_id, string $amsva_method, float $amsva_amount): void
    {
        Db::insert('order_transactions', [
            'transaction_id' => strtoupper(substr($amsva_method, 0, 3)) . '-' . date('Ymd') . '-' . str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
            'status'         => 'paid',
            'title'          => ucfirst($amsva_method) . ' sandbox payment',
            'amount'         => $amsva_amount,
            'price'          => $amsva_amount,
            'order_id'       => $amsva_order_id,
            'invoice_id'     => null,
            'created_at'     => Db::now(),
        ]);
    }

    public static function updateStatus(int $amsva_order_id, string $amsva_status): void
    {
        Db::update('orders', ['status' => $amsva_status, 'updated_at' => Db::now()], '`id` = ?', [$amsva_order_id]);

        Db::insert('order_comments', [
            'order_id'          => $amsva_order_id,
            'customer_notified' => 1,
            'comment'           => 'Order status changed to ' . str_replace('_', ' ', ucfirst($amsva_status)) . '.',
            'created_at'        => Db::now(),
        ]);
    }

    public static function addComment(int $amsva_order_id, string $amsva_comment, bool $amsva_notify = true): void
    {
        Db::insert('order_comments', [
            'order_id'          => $amsva_order_id,
            'customer_notified' => $amsva_notify ? 1 : 0,
            'comment'           => $amsva_comment,
            'created_at'        => Db::now(),
        ]);
    }

    /* ---------------------------------------------------------------
     | Invoices / shipments / refunds
     * -------------------------------------------------------------*/
    /** Quantities still available to invoice for each order item. */
    public static function invoiceableQtys(int $amsva_order_id): array
    {
        $amsva_result = [];

        foreach (self::orderItems($amsva_order_id) as $amsva_item) {
            $amsva_remaining = (float) $amsva_item['qty'] - (float) $amsva_item['qty_invoiced'];

            if ($amsva_remaining > 0) {
                $amsva_result[(int) $amsva_item['id']] = $amsva_remaining;
            }
        }

        return $amsva_result;
    }

    public static function shippableQtys(int $amsva_order_id): array
    {
        $amsva_result = [];

        foreach (self::orderItems($amsva_order_id) as $amsva_item) {
            $amsva_remaining = (float) $amsva_item['qty'] - (float) $amsva_item['qty_shipped'];

            if ($amsva_remaining > 0) {
                $amsva_result[(int) $amsva_item['id']] = $amsva_remaining;
            }
        }

        return $amsva_result;
    }

    public static function refundableQtys(int $amsva_order_id): array
    {
        $amsva_result = [];

        foreach (self::orderItems($amsva_order_id) as $amsva_item) {
            $amsva_remaining = (float) $amsva_item['qty_invoiced'] - (float) $amsva_item['qty_refunded'];

            if ($amsva_remaining > 0) {
                $amsva_result[(int) $amsva_item['id']] = $amsva_remaining;
            }
        }

        return $amsva_result;
    }

    /** Create an invoice for the given item quantities (itemId => qty). */
    public static function createInvoice(int $amsva_order_id, array $amsva_item_qtys, string $amsva_state = 'paid'): ?int
    {
        $amsva_items = self::orderItems($amsva_order_id);
        $amsva_available = self::invoiceableQtys($amsva_order_id);
        $amsva_lines = [];

        $amsva_sub_total = 0.0;
        $amsva_tax_total = 0.0;
        $amsva_discount  = 0.0;
        $amsva_total_qty = 0.0;

        foreach ($amsva_items as $amsva_item) {
            $amsva_item_id = (int) $amsva_item['id'];
            $amsva_qty     = (float) ($amsva_item_qtys[$amsva_item_id] ?? $amsva_available[$amsva_item_id] ?? 0);
            $amsva_qty     = min($amsva_qty, (float) ($amsva_available[$amsva_item_id] ?? 0));

            if ($amsva_qty <= 0) {
                continue;
            }

            $amsva_unit_ratio = (float) $amsva_item['qty'] > 0 ? $amsva_qty / (float) $amsva_item['qty'] : 0;
            $amsva_line_total = round((float) $amsva_item['total'] * $amsva_unit_ratio, 4);
            $amsva_line_tax   = round((float) $amsva_item['tax_amount'] * $amsva_unit_ratio, 4);

            $amsva_lines[] = ['item' => $amsva_item, 'qty' => $amsva_qty, 'total' => $amsva_line_total, 'tax' => $amsva_line_tax, 'discount' => round((float) $amsva_item['discount_amount'] * $amsva_unit_ratio, 4)];
            $amsva_sub_total += $amsva_line_total;
            $amsva_tax_total += $amsva_line_tax;
            $amsva_discount  += round((float) $amsva_item['discount_amount'] * $amsva_unit_ratio, 4);
            $amsva_total_qty += $amsva_qty;
        }

        if (count($amsva_lines) === 0) {
            return null;
        }

        $amsva_order = self::orderById($amsva_order_id);

        if ($amsva_order === null) {
            return null;
        }

        $amsva_invoiced_before = (float) Db::value('SELECT COALESCE(SUM(`total_qty`), 0) FROM `order_invoices` WHERE `order_id` = ?', [$amsva_order_id], 0);
        $amsva_order_qty      = (float) $amsva_order['total_qty_ordered'];
        $amsva_shipped_ratio  = $amsva_order_qty > 0 ? min(1, ($amsva_invoiced_before + $amsva_total_qty) / $amsva_order_qty) : 1;
        // Allocate only the remaining share of shipping, not the cumulative
        // share on every partial invoice (which double-counted revenue).
        $amsva_shipping_before = (float) Db::value('SELECT COALESCE(SUM(`shipping_amount`), 0) FROM `order_invoices` WHERE `order_id` = ?', [$amsva_order_id], 0);
        $amsva_shipping_amount = max(0, round((float) $amsva_order['shipping_amount'] * $amsva_shipped_ratio - $amsva_shipping_before, 4));

        $amsva_invoice_id = Db::insert('order_invoices', [
            'order_id'        => $amsva_order_id,
            'total_qty'       => $amsva_total_qty,
            'state'           => $amsva_state,
            'grand_total'     => round($amsva_sub_total + $amsva_tax_total - $amsva_discount + $amsva_shipping_amount, 4),
            'sub_total'       => $amsva_sub_total,
            'tax_amount'      => $amsva_tax_total,
            'discount_amount' => $amsva_discount,
            'shipping_amount' => $amsva_shipping_amount,
            'created_at'      => Db::now(),
        ]);

        foreach ($amsva_lines as $amsva_line) {
            Db::insert('invoice_items', [
                'name'            => (string) $amsva_line['item']['name'],
                'sku'             => (string) $amsva_line['item']['sku'],
                'qty'             => $amsva_line['qty'],
                'price'           => (float) $amsva_line['item']['price'],
                'total'           => $amsva_line['total'],
                'tax_amount'      => $amsva_line['tax'],
                'discount_amount' => $amsva_line['discount'],
                'product_id'      => (int) $amsva_line['item']['product_id'],
                'invoice_id'      => $amsva_invoice_id,
                'order_item_id'   => (int) $amsva_line['item']['id'],
                'created_at'      => Db::now(),
            ]);

            Db::statement(
                'UPDATE `order_items` SET `qty_invoiced` = `qty_invoiced` + ? WHERE `id` = ?',
                [$amsva_line['qty'], (int) $amsva_line['item']['id']]
            );
        }

        self::addComment($amsva_order_id, sprintf('Invoice #%d created.', $amsva_invoice_id), false);

        return $amsva_invoice_id;
    }

    /** Create a shipment for the given item quantities (itemId => qty). */
    public static function createShipment(int $amsva_order_id, array $amsva_item_qtys, string $amsva_carrier = 'Manual', string $amsva_tracking = ''): ?int
    {
        $amsva_items = self::orderItems($amsva_order_id);
        $amsva_available = self::shippableQtys($amsva_order_id);
        $amsva_lines = [];
        $amsva_total_qty = 0.0;

        foreach ($amsva_items as $amsva_item) {
            $amsva_item_id = (int) $amsva_item['id'];
            $amsva_qty = (float) ($amsva_item_qtys[$amsva_item_id] ?? $amsva_available[$amsva_item_id] ?? 0);
            $amsva_qty = min($amsva_qty, (float) ($amsva_available[$amsva_item_id] ?? 0));

            if ($amsva_qty <= 0) {
                continue;
            }

            $amsva_lines[] = ['item' => $amsva_item, 'qty' => $amsva_qty];
            $amsva_total_qty += $amsva_qty;
        }

        if (count($amsva_lines) === 0) {
            return null;
        }

        $amsva_shipment_id = Db::insert('order_shipments', [
            'total_qty'     => $amsva_total_qty,
            'order_id'      => $amsva_order_id,
            'carrier_title' => $amsva_carrier !== '' ? $amsva_carrier : 'Manual',
            'track_number'  => $amsva_tracking,
            'created_at'    => Db::now(),
        ]);

        foreach ($amsva_lines as $amsva_line) {
            Db::insert('shipment_items', [
                'name'          => (string) $amsva_line['item']['name'],
                'sku'           => (string) $amsva_line['item']['sku'],
                'qty'           => $amsva_line['qty'],
                'shipment_id'   => $amsva_shipment_id,
                'product_id'    => (int) $amsva_line['item']['product_id'],
                'order_item_id' => (int) $amsva_line['item']['id'],
                'created_at'    => Db::now(),
            ]);

            Db::statement(
                'UPDATE `order_items` SET `qty_shipped` = `qty_shipped` + ? WHERE `id` = ?',
                [$amsva_line['qty'], (int) $amsva_line['item']['id']]
            );
        }

        $amsva_fully_shipped = Db::value(
            'SELECT COUNT(*) FROM `order_items` WHERE `order_id` = ? AND (`qty` - `qty_shipped`) > 0',
            [$amsva_order_id],
            0
        );

        self::addComment($amsva_order_id, sprintf('Shipment #%d created.', $amsva_shipment_id), true);

        if ((int) $amsva_fully_shipped === 0) {
            self::updateStatus($amsva_order_id, 'completed');
        }

        return $amsva_shipment_id;
    }

    /** Create a credit memo (refund) for the given item quantities (itemId => qty). */
    public static function createRefund(int $amsva_order_id, array $amsva_item_qtys, float $amsva_adjustment_refund = 0.0, float $amsva_adjustment_fee = 0.0): ?int
    {
        $amsva_items = self::orderItems($amsva_order_id);
        $amsva_available = self::refundableQtys($amsva_order_id);
        $amsva_lines = [];

        $amsva_sub_total = 0.0;
        $amsva_tax_total = 0.0;
        $amsva_discount  = 0.0;
        $amsva_total_qty = 0.0;

        foreach ($amsva_items as $amsva_item) {
            $amsva_item_id = (int) $amsva_item['id'];
            $amsva_qty = (float) ($amsva_item_qtys[$amsva_item_id] ?? $amsva_available[$amsva_item_id] ?? 0);
            $amsva_qty = min($amsva_qty, (float) ($amsva_available[$amsva_item_id] ?? 0));

            if ($amsva_qty <= 0) {
                continue;
            }

            $amsva_unit_ratio = (float) $amsva_item['qty'] > 0 ? $amsva_qty / (float) $amsva_item['qty'] : 0;

            $amsva_lines[] = [
                'item'     => $amsva_item,
                'qty'      => $amsva_qty,
                'total'    => round((float) $amsva_item['total'] * $amsva_unit_ratio, 4),
                'tax'      => round((float) $amsva_item['tax_amount'] * $amsva_unit_ratio, 4),
                'discount' => round((float) $amsva_item['discount_amount'] * $amsva_unit_ratio, 4),
            ];

            $amsva_sub_total += round((float) $amsva_item['total'] * $amsva_unit_ratio, 4);
            $amsva_tax_total += round((float) $amsva_item['tax_amount'] * $amsva_unit_ratio, 4);
            $amsva_discount  += round((float) $amsva_item['discount_amount'] * $amsva_unit_ratio, 4);
            $amsva_total_qty += $amsva_qty;
        }

        if (count($amsva_lines) === 0 && $amsva_adjustment_refund <= 0 && $amsva_adjustment_fee <= 0) {
            return null;
        }

        $amsva_refund_id = Db::insert('order_refunds', [
            'order_id'          => $amsva_order_id,
            'total_qty'         => $amsva_total_qty,
            'state'             => 'refunded',
            'adjustment_refund' => $amsva_adjustment_refund,
            'adjustment_fee'    => $amsva_adjustment_fee,
            'sub_total'         => $amsva_sub_total,
            'tax_amount'        => $amsva_tax_total,
            'shipping_amount'   => 0,
            'discount_amount'   => $amsva_discount,
            'grand_total'       => round($amsva_sub_total + $amsva_tax_total - $amsva_discount + $amsva_adjustment_refund - $amsva_adjustment_fee, 4),
            'created_at'        => Db::now(),
        ]);

        foreach ($amsva_lines as $amsva_line) {
            Db::insert('refund_items', [
                'name'          => (string) $amsva_line['item']['name'],
                'sku'           => (string) $amsva_line['item']['sku'],
                'qty'           => $amsva_line['qty'],
                'price'         => (float) $amsva_line['item']['price'],
                'total'         => $amsva_line['total'],
                'product_id'    => (int) $amsva_line['item']['product_id'],
                'refund_id'     => $amsva_refund_id,
                'order_item_id' => (int) $amsva_line['item']['id'],
                'created_at'    => Db::now(),
            ]);

            Db::statement(
                'UPDATE `order_items` SET `qty_refunded` = `qty_refunded` + ? WHERE `id` = ?',
                [$amsva_line['qty'], (int) $amsva_line['item']['id']]
            );

            // Return stock to the inventory.
            $amsva_inventory = Db::first('SELECT * FROM `product_inventories` WHERE `product_id` = ? ORDER BY `id` ASC LIMIT 1', [(int) $amsva_line['item']['product_id']]);

            if ($amsva_inventory !== null) {
                Db::statement('UPDATE `product_inventories` SET `qty` = `qty` + ? WHERE `id` = ?', [$amsva_line['qty'], (int) $amsva_inventory['id']]);
            }
        }

        self::addComment($amsva_order_id, sprintf('Refund #%d created.', $amsva_refund_id), true);

        return $amsva_refund_id;
    }

    /* ---------------------------------------------------------------
     | Customer facing helpers
     * -------------------------------------------------------------*/
    public static function forCustomer(int $amsva_customer_id): array
    {
        return Db::select('SELECT * FROM `orders` WHERE `customer_id` = ? ORDER BY `id` DESC', [$amsva_customer_id]);
    }

    public static function canView(int $amsva_order_id, int $amsva_customer_id): bool
    {
        return Db::count('orders', '`id` = ? AND `customer_id` = ?', [$amsva_order_id, $amsva_customer_id]) > 0;
    }

    /* ---------------------------------------------------------------
     | Reporting
     * -------------------------------------------------------------*/
    public static function dashboardStats(): array
    {
        $amsva_today = date('Y-m-d');

        return [
            'amsva_total_sales'      => (float) Db::value("SELECT COALESCE(SUM(`grand_total`), 0) FROM `orders` WHERE `status` NOT IN ('canceled', 'fraud')", [], 0),
            'amsva_today_sales'      => (float) Db::value("SELECT COALESCE(SUM(`grand_total`), 0) FROM `orders` WHERE DATE(`created_at`) = ? AND `status` NOT IN ('canceled', 'fraud')", [$amsva_today], 0),
            'amsva_total_orders'     => (int) Db::value('SELECT COUNT(*) FROM `orders`', [], 0),
            'amsva_today_orders'     => (int) Db::value('SELECT COUNT(*) FROM `orders` WHERE DATE(`created_at`) = ?', [$amsva_today], 0),
            'amsva_total_customers'  => (int) Db::value('SELECT COUNT(*) FROM `customers`', [], 0),
            'amsva_today_customers'  => (int) Db::value('SELECT COUNT(*) FROM `customers` WHERE DATE(`created_at`) = ?', [$amsva_today], 0),
            'amsva_total_products'   => (int) Db::value('SELECT COUNT(*) FROM `products` WHERE `status` = 1 AND (`parent_id` IS NULL OR `parent_id` = 0)', [], 0),
            'amsva_out_of_stock'     => (int) Db::value(
                'SELECT COUNT(*) FROM `products` p WHERE p.`status` = 1 AND (p.`parent_id` IS NULL OR p.`parent_id` = 0)
                   AND COALESCE((SELECT SUM(`qty`) FROM `product_inventories` WHERE `product_id` = p.`id`), 0) = 0',
                [],
                0
            ),
            'amsva_pending_orders'   => (int) Db::value("SELECT COUNT(*) FROM `orders` WHERE `status` IN ('pending', 'pending_payment')", [], 0),
            'amsva_abandoned_carts'  => (int) Db::value('SELECT COUNT(DISTINCT `cart_id`) FROM `cart_items`', [], 0),
            'amsva_subscribers'      => (int) Db::value('SELECT COUNT(*) FROM `newsletter_subscribers` WHERE `is_subscribed` = 1', [], 0),
            'amsva_avg_order_value'  => (float) Db::value("SELECT COALESCE(AVG(`grand_total`), 0) FROM `orders` WHERE `status` NOT IN ('canceled', 'fraud')", [], 0),
        ];
    }

    /** Sales per day for the last N days, used by the dashboard chart. */
    public static function salesPerDay(int $amsva_days = 14): array
    {
        $amsva_rows = Db::select(
            "SELECT DATE(`created_at`) AS `day`, COALESCE(SUM(`grand_total`), 0) AS `total`, COUNT(*) AS `orders`
               FROM `orders`
              WHERE `status` NOT IN ('canceled', 'fraud')
                AND `created_at` >= ?
              GROUP BY DATE(`created_at`)",
            [date('Y-m-d 00:00:00', strtotime('-' . ($amsva_days - 1) . ' days'))]
        );

        $amsva_by_day = [];

        foreach ($amsva_rows as $amsva_row) {
            $amsva_by_day[(string) $amsva_row['day']] = ['total' => (float) $amsva_row['total'], 'orders' => (int) $amsva_row['orders']];
        }

        $amsva_series = [];

        for ($amsva_i = $amsva_days - 1; $amsva_i >= 0; $amsva_i--) {
            $amsva_day = date('Y-m-d', strtotime('-' . $amsva_i . ' days'));
            $amsva_series[] = [
                'amsva_day'    => $amsva_day,
                'amsva_label'  => date('d M', strtotime($amsva_day)),
                'amsva_total'  => $amsva_by_day[$amsva_day]['total'] ?? 0,
                'amsva_orders' => $amsva_by_day[$amsva_day]['orders'] ?? 0,
            ];
        }

        return $amsva_series;
    }

    /** Top selling products by quantity ordered. */
    public static function topProducts(int $amsva_limit = 5): array
    {
        return Db::select(
            'SELECT oi.`product_id`, oi.`name`, oi.`sku`,
                    SUM(oi.`qty`) AS `amsva_qty`, SUM(oi.`total`) AS `amsva_revenue`,
                    (SELECT `path` FROM `product_images` WHERE `product_id` = oi.`product_id` ORDER BY `id` LIMIT 1) AS `amsva_image`
               FROM `order_items` oi
               INNER JOIN `orders` o ON o.`id` = oi.`order_id`
              WHERE o.`status` NOT IN ("canceled", "fraud")
              GROUP BY oi.`product_id`, oi.`name`, oi.`sku`
              ORDER BY `amsva_qty` DESC
              LIMIT ' . max(1, $amsva_limit)
        );
    }

    /** Recent orders for the dashboard table. */
    public static function recentOrders(int $amsva_limit = 8): array
    {
        return Db::select('SELECT * FROM `orders` ORDER BY `id` DESC LIMIT ' . max(1, $amsva_limit));
    }

    /** Customer group distribution for the dashboard chart. */
    public static function ordersByStatus(): array
    {
        return Db::select('SELECT `status`, COUNT(*) AS `amsva_count`, COALESCE(SUM(`grand_total`), 0) AS `amsva_total` FROM `orders` GROUP BY `status`');
    }
}
