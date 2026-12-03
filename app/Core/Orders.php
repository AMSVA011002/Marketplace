<?php
/**
 * AMSVA Marketplace — Orders: checkout, documents and reporting.
 */

declare(strict_types=1);

final class InsufficientInventory extends RuntimeException {}
final class CheckoutChanged extends RuntimeException {}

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

    /** Guest confirmations are accessible only in the session that placed them. */
    public static function rememberGuestConfirmation(int $orderId): void
    {
        if ($orderId <= 0) return;
        $ids = Session::get('amsva_guest_confirmations', []);
        $ids = is_array($ids) ? array_values(array_filter($ids, 'is_int')) : [];
        $ids[] = $orderId;
        Session::put('amsva_guest_confirmations', array_slice(array_values(array_unique($ids)), -20));
    }

    public static function canViewConfirmation(array $order, int $customerId): bool
    {
        $owner = (int) ($order['customer_id'] ?? 0);
        if ($owner > 0) return $customerId > 0 && $owner === $customerId;
        $ids = Session::get('amsva_guest_confirmations', []);
        return is_array($ids) && in_array((int) ($order['id'] ?? 0), $ids, true) && (int) ($order['id'] ?? 0) > 0;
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
    /** Only offline methods are implemented; never fake a prepaid capture. */
    public static function paymentAllowed(string $method): bool
    {
        $payments = (array) Config::get('payments', []);
        return in_array($method, ['cod', 'transfer'], true) && !empty($payments[$method]['enabled']);
    }

    /** Reserve whole units across inventory sources inside the order transaction. */
    public static function reserveInventory(int $productId, float $quantity): void
    {
        if (!Db::pdo()->inTransaction()) throw new LogicException('Inventory reservation requires a transaction');
        if (!Cart::validQuantity($quantity)) throw new InsufficientInventory('Invalid quantity.');
        $lock = Db::driver() === 'mysql' ? ' FOR UPDATE' : '';
        $product = Db::first('SELECT `status` FROM `products` WHERE `id` = ?' . $lock, [$productId]);
        if ($product === null || (int) $product['status'] !== 1) throw new InsufficientInventory('A product is no longer available.');
        $remaining = (int) $quantity;
        $inventories = Db::select('SELECT `id`, `qty` FROM `product_inventories` WHERE `product_id` = ? ORDER BY `id` ASC' . $lock, [$productId]);
        foreach ($inventories as $inventory) {
            $take = min($remaining, max(0, (int) $inventory['qty']));
            if ($take === 0) continue;
            $statement = Db::pdo()->prepare('UPDATE `product_inventories` SET `qty` = `qty` - ? WHERE `id` = ? AND `qty` >= ?');
            $statement->execute([$take, (int) $inventory['id'], $take]);
            if ($statement->rowCount() !== 1) throw new InsufficientInventory('Stock changed. Please review your cart.');
            $remaining -= $take;
            if ($remaining === 0) return;
        }
        throw new InsufficientInventory('Insufficient stock. Please review your cart.');
    }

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
        if (!self::paymentAllowed((string) ($amsva_checkout['payment_method'] ?? 'cod'))) return ['ok' => false, 'message' => 'This payment method is unavailable.'];
        $amsva_items = Cart::items();

        if (count($amsva_items) === 0) {
            return ['ok' => false, 'message' => 'Your cart is empty.'];
        }

        foreach ($amsva_items as $amsva_item) {
            $amsva_available = Catalog::productQty((int) $amsva_item['product_id']);

            if (!Cart::validQuantity((float) $amsva_item['quantity']) || (float) $amsva_item['quantity'] > $amsva_available) {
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
        $amsva_cart_id = Cart::id();

        try {
            $amsva_order_id = Db::transaction(static function () use ($amsva_checkout, $amsva_items, $amsva_summary, $amsva_shipping_rate, $amsva_billing, $amsva_shipping, $amsva_cart_id): int {
                // Claim the exact cart lines transactionally. A second submission of
                // the same snapshot cannot create an order once the first commits.
                if (Db::count('cart_items', '`cart_id` = ?', [$amsva_cart_id]) !== count($amsva_items)) throw new CheckoutChanged();
                foreach ($amsva_items as $item) {
                    if (Db::delete('cart_items', '`id` = ? AND `cart_id` = ? AND `product_id` = ? AND `quantity` = ? AND `price` = ? AND `tax_percent` = ?', [(int) $item['id'], $amsva_cart_id, (int) $item['product_id'], $item['quantity'], $item['price'], $item['tax_percent']]) !== 1) throw new CheckoutChanged();
                }
                // Lock products in a stable order to reduce multi-item deadlocks.
                $inventoryItems = $amsva_items;
                usort($inventoryItems, static fn (array $a, array $b): int => (int) $a['product_id'] <=> (int) $b['product_id']);
                foreach ($inventoryItems as $item) self::reserveInventory((int) $item['product_id'], (float) $item['quantity']);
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
        } catch (InsufficientInventory $error) {
            return ['ok' => false, 'message' => $error->getMessage()];
        } catch (CheckoutChanged $error) {
            return ['ok' => false, 'message' => 'Your cart changed. Please review it before placing an order.'];
        }

        Cart::clear();

        return ['ok' => true, 'message' => 'Order placed successfully.', 'order_id' => $amsva_order_id];
    }

    /** Cancel an unfulfilled order once, atomically returning whole units. */
    public static function cancelUnfulfilled(int $orderId): bool
    {
        try {
            return Db::transaction(static function () use ($orderId): bool {
                $lock = Db::driver() === 'mysql' ? ' FOR UPDATE' : '';
                $order = Db::first('SELECT `id`, `status` FROM `orders` WHERE `id` = ?' . $lock, [$orderId]);
                if ($order === null || !in_array((string) $order['status'], ['pending', 'pending_payment', 'processing', 'holded'], true)) return false;
                if (Db::count('order_invoices', '`order_id` = ?', [$orderId]) || Db::count('order_shipments', '`order_id` = ?', [$orderId]) || Db::count('order_refunds', '`order_id` = ?', [$orderId]) || Db::count('order_transactions', '`order_id` = ?', [$orderId])) return false;
                $items = self::orderItems($orderId);
                if ($items === []) return false;
                if (Db::update('orders', ['status' => 'canceled', 'updated_at' => Db::now()], '`id` = ? AND `status` = ?', [$orderId, $order['status']]) !== 1) return false;
                foreach ($items as $item) {
                    $quantity = (float) $item['qty'];
                    if (!Cart::validQuantity($quantity)) throw new CheckoutChanged('Invalid order quantity');
                    $inventory = Db::first('SELECT `id` FROM `product_inventories` WHERE `product_id` = ? ORDER BY `id` LIMIT 1' . $lock, [(int) $item['product_id']]);
                    if ($inventory === null) throw new CheckoutChanged('Missing inventory');
                    $statement = Db::pdo()->prepare('UPDATE `product_inventories` SET `qty` = `qty` + ? WHERE `id` = ?');
                    $statement->execute([(int) $quantity, (int) $inventory['id']]);
                    if ($statement->rowCount() !== 1) throw new CheckoutChanged('Inventory could not be restored');
                }
                self::addComment($orderId, 'Order canceled and stock restored.');
                return true;
            });
        } catch (CheckoutChanged $error) {
            return false;
        }
    }

    public static function updateStatus(int $amsva_order_id, string $amsva_status): void
    {
        if (Db::update('orders', ['status' => $amsva_status, 'updated_at' => Db::now()], '`id` = ? AND `status` NOT IN (?, ?)', [$amsva_order_id, 'canceled', 'closed']) !== 1) return;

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

    /** Serialize document creation and cancellation on a single order row. */
    private static function lockForDocuments(int $orderId): bool
    {
        $lock = Db::driver() === 'mysql' ? ' FOR UPDATE' : '';
        $order = Db::first('SELECT `id`, `status` FROM `orders` WHERE `id` = ?' . $lock, [$orderId]);
        return $order !== null && !in_array((string) ($order['status'] ?? ''), ['canceled', 'closed'], true);
    }

    /** Reject malformed, fractional, negative or excessive document quantities. */
    private static function documentQuantity(mixed $value, float $available): ?float
    {
        if ((!is_string($value) && !is_int($value) && !is_float($value)) || !is_numeric($value)) return null;
        $quantity = (float) $value;
        if ($quantity === 0.0) return 0.0;
        if (!is_finite($quantity) || $quantity < 1 || $quantity > 1000000 || floor($quantity) !== $quantity || $quantity > $available) return null;
        return $quantity;
    }

    /** Create an invoice for the given item quantities (itemId => qty). */
    public static function createInvoice(int $amsva_order_id, array $amsva_item_qtys, string $amsva_state = 'paid'): ?int
    {
        return Db::transaction(static function () use ($amsva_order_id, $amsva_item_qtys, $amsva_state): ?int {
            if (!self::lockForDocuments($amsva_order_id)) return null;
            return self::createInvoiceLocked($amsva_order_id, $amsva_item_qtys, $amsva_state);
        });
    }

    private static function createInvoiceLocked(int $amsva_order_id, array $amsva_item_qtys, string $amsva_state = 'paid'): ?int
    {
        if (!in_array($amsva_state, ['paid', 'pending'], true)) return null;
        $amsva_items = self::orderItems($amsva_order_id);
        $amsva_available = self::invoiceableQtys($amsva_order_id);
        $amsva_lines = [];

        $amsva_sub_total = 0.0;
        $amsva_tax_total = 0.0;
        $amsva_discount  = 0.0;
        $amsva_total_qty = 0.0;

        foreach ($amsva_items as $amsva_item) {
            $amsva_item_id = (int) $amsva_item['id'];
            $amsva_qty = self::documentQuantity($amsva_item_qtys[$amsva_item_id] ?? 0, (float) ($amsva_available[$amsva_item_id] ?? 0));
            if ($amsva_qty === null) return null;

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
        return Db::transaction(static function () use ($amsva_order_id, $amsva_item_qtys, $amsva_carrier, $amsva_tracking): ?int {
            if (!self::lockForDocuments($amsva_order_id)) return null;
            return self::createShipmentLocked($amsva_order_id, $amsva_item_qtys, $amsva_carrier, $amsva_tracking);
        });
    }

    private static function createShipmentLocked(int $amsva_order_id, array $amsva_item_qtys, string $amsva_carrier = 'Manual', string $amsva_tracking = ''): ?int
    {
        $amsva_items = self::orderItems($amsva_order_id);
        $amsva_available = self::shippableQtys($amsva_order_id);
        $amsva_lines = [];
        $amsva_total_qty = 0.0;

        foreach ($amsva_items as $amsva_item) {
            $amsva_item_id = (int) $amsva_item['id'];
            $amsva_qty = self::documentQuantity($amsva_item_qtys[$amsva_item_id] ?? 0, (float) ($amsva_available[$amsva_item_id] ?? 0));
            if ($amsva_qty === null) return null;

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
        return Db::transaction(static function () use ($amsva_order_id, $amsva_item_qtys, $amsva_adjustment_refund, $amsva_adjustment_fee): ?int {
            if (!self::lockForDocuments($amsva_order_id)) return null;
            return self::createRefundLocked($amsva_order_id, $amsva_item_qtys, $amsva_adjustment_refund, $amsva_adjustment_fee);
        });
    }

    private static function createRefundLocked(int $amsva_order_id, array $amsva_item_qtys, float $amsva_adjustment_refund = 0.0, float $amsva_adjustment_fee = 0.0): ?int
    {
        if (!is_finite($amsva_adjustment_refund) || !is_finite($amsva_adjustment_fee) || $amsva_adjustment_refund < 0 || $amsva_adjustment_fee < 0) return null;
        $amsva_items = self::orderItems($amsva_order_id);
        $amsva_available = self::refundableQtys($amsva_order_id);
        $amsva_lines = [];

        $amsva_sub_total = 0.0;
        $amsva_tax_total = 0.0;
        $amsva_discount  = 0.0;
        $amsva_total_qty = 0.0;

        foreach ($amsva_items as $amsva_item) {
            $amsva_item_id = (int) $amsva_item['id'];
            $amsva_qty = self::documentQuantity($amsva_item_qtys[$amsva_item_id] ?? 0, (float) ($amsva_available[$amsva_item_id] ?? 0));
            if ($amsva_qty === null) return null;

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

        // A manual adjustment must not refund more than recorded invoices.
        $amsva_refund_total = round($amsva_sub_total + $amsva_tax_total - $amsva_discount + $amsva_adjustment_refund - $amsva_adjustment_fee, 4);
        $amsva_invoiced_total = (float) Db::value('SELECT COALESCE(SUM(`grand_total`), 0) FROM `order_invoices` WHERE `order_id` = ?', [$amsva_order_id], 0);
        $amsva_refunded_total = (float) Db::value('SELECT COALESCE(SUM(`grand_total`), 0) FROM `order_refunds` WHERE `order_id` = ?', [$amsva_order_id], 0);
        if ($amsva_refund_total < 0 || $amsva_refund_total > round($amsva_invoiced_total - $amsva_refunded_total, 4) + 0.00001) return null;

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
            'grand_total'       => $amsva_refund_total,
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
