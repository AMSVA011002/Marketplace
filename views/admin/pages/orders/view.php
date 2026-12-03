<?php
/**
 * AMSVA Marketplace — Admin order detail.
 *
 * @var string      $amsva_base_url
 * @var array       $amsva_order
 * @var int         $amsva_order_id
 * @var array|null  $amsva_customer
 * @var array       $amsva_items
 * @var array       $amsva_addresses
 * @var array|null  $amsva_payment
 * @var array       $amsva_invoices
 * @var array       $amsva_shipments
 * @var array       $amsva_refunds
 * @var array       $amsva_comments
 * @var array       $amsva_transactions
 * @var array       $amsva_statuses
 * @var array       $amsva_status
 * @var array       $amsva_invoiceable   item id => qty
 * @var array       $amsva_shippable
 * @var array       $amsva_refundable
 */

$amsva_base_url = $amsva_base_url ?? Helper::url('/');
$amsva_base     = $amsva_base_url . 'admin/sales/orders';
$amsva_id       = (int) $amsva_order_id;
$amsva_billing  = $amsva_addresses['billing'] ?? null;
$amsva_shipping = $amsva_addresses['shipping'] ?? $amsva_billing;
$amsva_statuses = $amsva_statuses ?? Orders::statuses();
$amsva_can_invoice = count($amsva_invoiceable ?? []) > 0 && ! in_array($amsva_order['status'], ['canceled', 'closed', 'fraud'], true);
$amsva_can_ship    = count($amsva_shippable ?? []) > 0 && ! in_array($amsva_order['status'], ['canceled', 'closed', 'fraud'], true);
$amsva_can_refund  = count($amsva_refundable ?? []) > 0;
$amsva_can_cancel  = in_array($amsva_order['status'], ['pending', 'pending_payment', 'processing', 'holded'], true) && empty($amsva_invoices) && empty($amsva_shipments) && empty($amsva_refunds) && empty($amsva_transactions);

$amsva_render_address = static function (?array $amsva_address): string {
    if ($amsva_address === null) { return '<span class="amsva-cell-muted">—</span>'; }

    $amsva_lines = [
        trim(($amsva_address['first_name'] ?? '') . ' ' . ($amsva_address['last_name'] ?? '')),
        $amsva_address['company_name'] ?? '',
        $amsva_address['address1'] ?? '',
        $amsva_address['address2'] ?? '',
        trim(($amsva_address['city'] ?? '') . (($amsva_address['state'] ?? '') !== '' ? ', ' . $amsva_address['state'] : '')),
        trim(($amsva_address['postcode'] ?? '') . ' ' . ($amsva_address['country'] ?? '')),
        ($amsva_address['phone'] ?? '') !== '' ? 'T: ' . $amsva_address['phone'] : '',
        $amsva_address['email'] ?? '',
    ];
    $amsva_html = '';

    foreach ($amsva_lines as $amsva_line) {
        if (trim((string) $amsva_line) !== '') { $amsva_html .= '<div>' . View::e($amsva_line) . '</div>'; }
    }

    return $amsva_html;
};

$amsva_qty_inputs = static function (array $amsva_qtys, string $amsva_default = '1') use ($amsva_items): string {
    $amsva_html = '';

    foreach ($amsva_items as $amsva_item) {
        $amsva_item_id = (int) $amsva_item['id'];

        if (! isset($amsva_qtys[$amsva_item_id])) { continue; }

        $amsva_html .= '<div class="d-flex align-items-center justify-content-between gap-3 py-2" style="border-bottom:1px dashed var(--amsva-border)">'
            . '<div style="min-width:0"><div class="amsva-cell-strong text-truncate">' . View::e($amsva_item['name']) . '</div><div class="amsva-cell-muted">' . View::e($amsva_item['sku']) . ' · max ' . (float) $amsva_qtys[$amsva_item_id] . '</div></div>'
            . '<input class="amsva-qty-input" type="number" name="qty[' . $amsva_item_id . ']" min="0" max="' . (float) $amsva_qtys[$amsva_item_id] . '" step="1" value="' . View::e($amsva_default) . '" aria-label="Qty for ' . View::e($amsva_item['name']) . '">'
            . '</div>';
    }

    return $amsva_html;
};
?>
<?= View::make('admin/partials/page-head', [
    'amsva_page_title'  => 'Order #' . $amsva_id,
    'amsva_page_sub'    => 'Placed on ' . Helper::date($amsva_order['created_at'] ?? null),
    'amsva_breadcrumbs' => [
        ['label' => 'Sales', 'url' => ''],
        ['label' => 'Orders', 'url' => $amsva_base],
        ['label' => '#' . $amsva_id, 'url' => ''],
    ],
    'amsva_page_actions' => '<a class="amsva-btn amsva-btn-outline amsva-btn-sm" href="' . View::e($amsva_base) . '"><i class="bi bi-arrow-left"></i> Back</a>'
        . ($amsva_can_invoice ? '<button type="button" class="amsva-btn amsva-btn-outline amsva-btn-sm" data-bs-toggle="modal" data-bs-target="#amsvaInvoiceModal"><i class="bi bi-receipt"></i> Invoice</button>' : '')
        . ($amsva_can_ship ? '<button type="button" class="amsva-btn amsva-btn-outline amsva-btn-sm" data-bs-toggle="modal" data-bs-target="#amsvaShipModal"><i class="bi bi-truck"></i> Ship</button>' : '')
        . ($amsva_can_refund ? '<button type="button" class="amsva-btn amsva-btn-outline amsva-btn-sm" data-bs-toggle="modal" data-bs-target="#amsvaRefundModal"><i class="bi bi-arrow-counterclockwise"></i> Refund</button>' : '')
        . ($amsva_can_cancel ? '<form method="post" action="' . View::e($amsva_base_url . 'admin/sales/orders/cancel/' . $amsva_id) . '" data-amsva-confirm="Cancel this order? Stock will be restored." style="display:inline">' . Auth::csrfField() . '<button type="submit" class="amsva-btn amsva-btn-danger amsva-btn-sm"><i class="bi bi-x-circle"></i> Cancel Order</button></form>' : ''),
]) ?>

<div class="amsva-order-head">
    <div>
        <span class="amsva-badge amsva-badge--<?= View::e($amsva_status['class']) ?>" style="font-size:12.5px;padding:5px 13px"><?= View::e($amsva_status['label']) ?></span>
    </div>
    <div class="amsva-order-head-meta">
        <div><small>Customer</small><strong><?= View::e(trim($amsva_order['customer_first_name'] . ' ' . $amsva_order['customer_last_name'])) ?></strong></div>
        <div><small>Email</small><strong><?= View::e($amsva_order['customer_email']) ?></strong></div>
        <div><small>Items</small><strong><?= (float) $amsva_order['total_qty_ordered'] ?></strong></div>
        <div><small>Grand Total</small><strong><?= View::e(Helper::money((float) $amsva_order['grand_total'])) ?></strong></div>
        <?php if (! empty($amsva_order['is_gift'])): ?><div><small>Gift</small><strong>Yes</strong></div><?php endif; ?>
    </div>
    <div class="ms-auto">
        <form method="post" action="<?= View::e($amsva_base_url . 'admin/sales/orders/status/' . $amsva_id) ?>" class="d-flex align-items-center gap-2">
            <?= Auth::csrfField() ?>
            <label class="visually-hidden" for="amsvaOrderStatus">Order status</label>
            <select class="amsva-select" id="amsvaOrderStatus" name="status" style="width:auto;min-width:170px">
                <?php foreach ($amsva_statuses as $amsva_key => $amsva_label): ?>
                    <?php if ($amsva_key === 'canceled' && $amsva_order['status'] !== 'canceled') continue; ?>
                    <option value="<?= View::e($amsva_key) ?>" <?= (string) $amsva_order['status'] === $amsva_key ? 'selected' : '' ?>><?= View::e($amsva_label) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="amsva-btn amsva-btn-primary amsva-btn-sm">Update Status</button>
        </form>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="amsva-card mb-3">
            <div class="amsva-card-head"><h2 class="amsva-card-title">Items Ordered</h2></div>
            <div class="amsva-datagrid-wrap">
                <table class="amsva-datagrid">
                    <thead>
                        <tr>
                            <th scope="col">Product</th>
                            <th scope="col" class="text-center">Price</th>
                            <th scope="col" class="text-center">Qty</th>
                            <th scope="col" class="text-center">Invoiced</th>
                            <th scope="col" class="text-center">Shipped</th>
                            <th scope="col" class="text-center">Refunded</th>
                            <th scope="col" class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($amsva_items ?? []) as $amsva_item): ?>
                            <?php $amsva_additional = json_decode((string) ($amsva_item['additional'] ?? 'null'), true) ?: []; ?>
                            <tr>
                                <td>
                                    <div class="amsva-cell-strong"><?= View::e($amsva_item['name']) ?></div>
                                    <div class="amsva-cell-muted">SKU: <?= View::e($amsva_item['sku']) ?></div>
                                    <?php if (! empty($amsva_additional['options'])): ?><div class="amsva-cell-muted"><?= View::e(implode(' / ', (array) $amsva_additional['options'])) ?></div><?php endif; ?>
                                    <?php if ((float) $amsva_item['tax_percent'] > 0): ?><div class="amsva-cell-muted">Tax <?= View::e(rtrim(rtrim(number_format((float) $amsva_item['tax_percent'], 2, '.', ''), '0'), '.')) ?>% · <?= View::e(Helper::money((float) $amsva_item['tax_amount'])) ?></div><?php endif; ?>
                                    <?php if ((float) $amsva_item['discount_amount'] > 0): ?><div class="amsva-cell-muted">Discount −<?= View::e(Helper::money((float) $amsva_item['discount_amount'])) ?></div><?php endif; ?>
                                </td>
                                <td class="text-center amsva-cell-money"><?= View::e(Helper::money((float) $amsva_item['price'])) ?></td>
                                <td class="text-center"><?= (float) $amsva_item['qty'] ?></td>
                                <td class="text-center amsva-cell-muted"><?= (float) $amsva_item['qty_invoiced'] ?></td>
                                <td class="text-center amsva-cell-muted"><?= (float) $amsva_item['qty_shipped'] ?></td>
                                <td class="text-center amsva-cell-muted"><?= (float) $amsva_item['qty_refunded'] ?></td>
                                <td class="text-end amsva-cell-money"><?= View::e(Helper::money((float) $amsva_item['total'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="amsva-tabs" role="tablist">
            <button type="button" class="amsva-tab" data-amsva-tab="invoices" data-amsva-tab-group="order"><i class="bi bi-receipt"></i> Invoices <span class="badge bg-light text-dark ms-1"><?= count($amsva_invoices ?? []) ?></span></button>
            <button type="button" class="amsva-tab" data-amsva-tab="shipments" data-amsva-tab-group="order"><i class="bi bi-truck"></i> Shipments <span class="badge bg-light text-dark ms-1"><?= count($amsva_shipments ?? []) ?></span></button>
            <button type="button" class="amsva-tab" data-amsva-tab="refunds" data-amsva-tab-group="order"><i class="bi bi-arrow-counterclockwise"></i> Refunds <span class="badge bg-light text-dark ms-1"><?= count($amsva_refunds ?? []) ?></span></button>
            <button type="button" class="amsva-tab" data-amsva-tab="transactions" data-amsva-tab-group="order"><i class="bi bi-credit-card"></i> Transactions <span class="badge bg-light text-dark ms-1"><?= count($amsva_transactions ?? []) ?></span></button>
            <button type="button" class="amsva-tab" data-amsva-tab="history" data-amsva-tab-group="order"><i class="bi bi-clock-history"></i> History <span class="badge bg-light text-dark ms-1"><?= count($amsva_comments ?? []) ?></span></button>
        </div>

        <div class="amsva-card">
            <div class="amsva-tab-pane" data-amsva-tab-pane="order" data-amsva-tab-id="invoices">
                <div class="amsva-card-body">
                    <?php if (count($amsva_invoices ?? []) === 0): ?><p class="amsva-cell-muted mb-0">No invoices have been created for this order yet.</p>
                    <?php else: foreach ($amsva_invoices as $amsva_invoice): $amsva_doc = Helper::docStatus((string) $amsva_invoice['state']); ?>
                        <div class="d-flex align-items-center justify-content-between py-2" style="border-bottom:1px solid var(--amsva-border)">
                            <div><span class="amsva-cell-strong">Invoice #<?= (int) $amsva_invoice['id'] ?></span><span class="amsva-cell-muted ms-2"><?= View::e(Helper::date($amsva_invoice['created_at'] ?? null)) ?></span></div>
                            <div class="d-flex align-items-center gap-3"><span class="amsva-cell-muted"><?= (float) $amsva_invoice['total_qty'] ?> item(s)</span><span class="amsva-cell-money"><?= View::e(Helper::money((float) $amsva_invoice['grand_total'])) ?></span><span class="amsva-badge amsva-badge--<?= View::e($amsva_doc['class']) ?>"><?= View::e($amsva_doc['label']) ?></span></div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <div class="amsva-tab-pane" data-amsva-tab-pane="order" data-amsva-tab-id="shipments">
                <div class="amsva-card-body">
                    <?php if (count($amsva_shipments ?? []) === 0): ?><p class="amsva-cell-muted mb-0">No shipments have been created for this order yet.</p>
                    <?php else: foreach ($amsva_shipments as $amsva_shipment): ?>
                        <div class="d-flex align-items-center justify-content-between py-2" style="border-bottom:1px solid var(--amsva-border)">
                            <div><span class="amsva-cell-strong">Shipment #<?= (int) $amsva_shipment['id'] ?></span><span class="amsva-cell-muted ms-2"><?= View::e($amsva_shipment['carrier_title'] ?: 'Manual') ?><?= ! empty($amsva_shipment['track_number']) ? ' · ' . View::e($amsva_shipment['track_number']) : '' ?></span></div>
                            <div class="amsva-cell-muted"><?= (float) $amsva_shipment['total_qty'] ?> item(s) · <?= View::e(Helper::date($amsva_shipment['created_at'] ?? null)) ?></div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <div class="amsva-tab-pane" data-amsva-tab-pane="order" data-amsva-tab-id="refunds">
                <div class="amsva-card-body">
                    <?php if (count($amsva_refunds ?? []) === 0): ?><p class="amsva-cell-muted mb-0">No refunds have been issued for this order.</p>
                    <?php else: foreach ($amsva_refunds as $amsva_refund): $amsva_doc = Helper::docStatus((string) $amsva_refund['state']); ?>
                        <div class="d-flex align-items-center justify-content-between py-2" style="border-bottom:1px solid var(--amsva-border)">
                            <div><span class="amsva-cell-strong">Refund #<?= (int) $amsva_refund['id'] ?></span><span class="amsva-cell-muted ms-2"><?= View::e(Helper::date($amsva_refund['created_at'] ?? null)) ?></span></div>
                            <div class="d-flex align-items-center gap-3"><span class="amsva-cell-muted"><?= (float) $amsva_refund['total_qty'] ?> item(s)</span><span class="amsva-cell-money"><?= View::e(Helper::money((float) $amsva_refund['grand_total'])) ?></span><span class="amsva-badge amsva-badge--<?= View::e($amsva_doc['class']) ?>"><?= View::e($amsva_doc['label']) ?></span></div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <div class="amsva-tab-pane" data-amsva-tab-pane="order" data-amsva-tab-id="transactions">
                <div class="amsva-card-body">
                    <?php if (count($amsva_transactions ?? []) === 0): ?><p class="amsva-cell-muted mb-0">No payment transactions recorded.</p>
                    <?php else: ?>
                        <div class="amsva-datagrid-wrap">
                            <table class="amsva-datagrid">
                                <thead><tr><th scope="col">Transaction ID</th><th scope="col">Status</th><th scope="col">Title</th><th scope="col" class="text-end">Amount</th><th scope="col">Date</th></tr></thead>
                                <tbody>
                                    <?php foreach ($amsva_transactions as $amsva_transaction): $amsva_doc = Helper::docStatus((string) $amsva_transaction['status']); ?>
                                        <tr>
                                            <td class="amsva-code"><?= View::e($amsva_transaction['transaction_id']) ?></td>
                                            <td><span class="amsva-badge amsva-badge--<?= View::e($amsva_doc['class']) ?>"><?= View::e($amsva_doc['label']) ?></span></td>
                                            <td><?= View::e($amsva_transaction['title']) ?></td>
                                            <td class="text-end amsva-cell-money"><?= View::e(Helper::money((float) $amsva_transaction['amount'])) ?></td>
                                            <td class="amsva-cell-muted"><?= View::e(Helper::date($amsva_transaction['created_at'] ?? null)) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="amsva-tab-pane" data-amsva-tab-pane="order" data-amsva-tab-id="history">
                <div class="amsva-card-body">
                    <form method="post" action="<?= View::e($amsva_base_url . 'admin/sales/orders/comment/' . $amsva_id) ?>" class="mb-4">
                        <?= Auth::csrfField() ?>
                        <label class="amsva-form-label" for="amsvaOrderComment">Add a comment</label>
                        <textarea class="amsva-textarea" id="amsvaOrderComment" name="comment" rows="3" required style="min-height:80px" placeholder="Write a note about this order…"></textarea>
                        <div class="d-flex align-items-center gap-3 mt-2">
                            <label class="amsva-check"><input type="checkbox" name="customer_notified" value="1" checked> Notify customer by e-mail</label>
                            <div class="ms-auto"><button type="submit" class="amsva-btn amsva-btn-primary amsva-btn-sm"><i class="bi bi-send"></i> Submit Comment</button></div>
                        </div>
                    </form>

                    <ol class="amsva-timeline">
                        <li class="amsva-timeline-item is-done">
                            <div class="amsva-timeline-title">Order placed</div>
                            <div class="amsva-timeline-meta"><?= View::e(Helper::date($amsva_order['created_at'] ?? null)) ?> · <?= View::e($amsva_payment['method_title'] ?? ucfirst(str_replace('_', ' ', (string) ($amsva_payment['method'] ?? 'cod')))) ?></div>
                        </li>
                        <?php foreach (array_reverse($amsva_comments ?? []) as $amsva_comment): ?>
                            <li class="amsva-timeline-item">
                                <div class="amsva-timeline-title"><?= nl2br(View::e($amsva_comment['comment'])) ?></div>
                                <div class="amsva-timeline-meta"><?= View::e(Helper::date($amsva_comment['created_at'] ?? null)) ?><?= ! empty($amsva_comment['customer_notified']) ? ' · Customer notified' : '' ?></div>
                            </li>
                        <?php endforeach; ?>
                        <li class="amsva-timeline-item is-current">
                            <div class="amsva-timeline-title">Status: <?= View::e($amsva_status['label']) ?></div>
                            <div class="amsva-timeline-meta">Last updated <?= View::e(Helper::date($amsva_order['updated_at'] ?? $amsva_order['created_at'] ?? null)) ?></div>
                        </li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="amsva-card mb-3">
            <div class="amsva-card-head"><h2 class="amsva-card-title">Account Information</h2></div>
            <div class="amsva-card-body">
                <?php if ($amsva_customer !== null): ?>
                    <div class="amsva-cell-strong"><a href="<?= View::e($amsva_base_url . 'admin/customers/customers/view/' . (int) $amsva_customer['id']) ?>"><?= View::e(trim($amsva_customer['first_name'] . ' ' . $amsva_customer['last_name'])) ?></a></div>
                    <div class="amsva-cell-muted"><?= View::e($amsva_customer['email']) ?></div>
                    <div class="amsva-cell-muted">Customer since <?= View::e(Helper::date($amsva_customer['created_at'] ?? null, 'd M Y')) ?></div>
                <?php else: ?>
                    <div class="amsva-cell-strong">Guest checkout</div>
                    <div class="amsva-cell-muted"><?= View::e($amsva_order['customer_email']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="amsva-card mb-3">
            <div class="amsva-card-head"><h2 class="amsva-card-title">Addresses</h2></div>
            <div class="amsva-card-body">
                <div class="row g-3">
                    <div class="col-sm-6"><div class="amsva-cell-muted mb-1" style="text-transform:uppercase;font-size:10.5px;letter-spacing:.6px">Billing</div><div class="amsva-address-block"><?= $amsva_render_address($amsva_billing) ?></div></div>
                    <div class="col-sm-6"><div class="amsva-cell-muted mb-1" style="text-transform:uppercase;font-size:10.5px;letter-spacing:.6px">Shipping</div><div class="amsva-address-block"><?= $amsva_render_address($amsva_shipping) ?></div></div>
                </div>
            </div>
        </div>

        <div class="amsva-card mb-3">
            <div class="amsva-card-head"><h2 class="amsva-card-title">Payment &amp; Shipping</h2></div>
            <div class="amsva-card-body">
                <dl class="amsva-info-list mb-0">
                    <div><dt>Payment Method</dt><dd><?= View::e($amsva_payment['method_title'] ?? ucfirst(str_replace('_', ' ', (string) ($amsva_payment['method'] ?? 'cod')))) ?></dd></div>
                    <div><dt>Shipping Method</dt><dd><?= View::e($amsva_order['shipping_title'] ?: '—') ?></dd></div>
                    <?php if (! empty($amsva_order['shipping_description'])): ?><div><dt>Description</dt><dd><?= View::e($amsva_order['shipping_description']) ?></dd></div><?php endif; ?>
                    <?php if (! empty($amsva_order['coupon_code'])): ?><div><dt>Coupon Code</dt><dd><?= View::e($amsva_order['coupon_code']) ?></dd></div><?php endif; ?>
                    <?php if (! empty($amsva_order['is_gift'])): ?><div><dt>Gift Message</dt><dd><?= View::e($amsva_order['gift_message']) ?></dd></div><?php endif; ?>
                </dl>
            </div>
        </div>

        <div class="amsva-card">
            <div class="amsva-card-head"><h2 class="amsva-card-title">Order Totals</h2></div>
            <div class="amsva-card-body">
                <dl class="amsva-info-list mb-0">
                    <div><dt>Subtotal</dt><dd><?= View::e(Helper::money((float) $amsva_order['sub_total'])) ?></dd></div>
                    <?php if ((float) $amsva_order['shipping_amount'] > 0): ?><div><dt>Shipping</dt><dd><?= View::e(Helper::money((float) $amsva_order['shipping_amount'])) ?></dd></div><?php endif; ?>
                    <?php if ((float) $amsva_order['shipping_discount_amount'] > 0): ?><div><dt>Shipping Discount</dt><dd>−<?= View::e(Helper::money((float) $amsva_order['shipping_discount_amount'])) ?></dd></div><?php endif; ?>
                    <?php if ((float) $amsva_order['discount_amount'] > 0): ?><div><dt>Discount</dt><dd>−<?= View::e(Helper::money((float) $amsva_order['discount_amount'])) ?></dd></div><?php endif; ?>
                    <div><dt>Tax</dt><dd><?= View::e(Helper::money((float) $amsva_order['tax_amount'])) ?></dd></div>
                    <div class="amsva-total-row"><dt>Grand Total</dt><dd><?= View::e(Helper::money((float) $amsva_order['grand_total'])) ?></dd></div>
                </dl>
            </div>
        </div>
    </div>
</div>

<?php if ($amsva_can_invoice): ?>
<div class="modal fade" id="amsvaInvoiceModal" tabindex="-1" aria-labelledby="amsvaInvoiceModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form class="modal-content" method="post" action="<?= View::e($amsva_base_url . 'admin/sales/invoices/create/' . $amsva_id) ?>">
            <?= Auth::csrfField() ?>
            <div class="modal-header"><h5 class="modal-title" id="amsvaInvoiceModalTitle">Create Invoice</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <?= $amsva_qty_inputs($amsva_invoiceable) /* pre-escaped */ ?>
                <div class="amsva-form-grid mt-3">
                    <div>
                        <label class="amsva-form-label" for="amsvaInvoiceState">Invoice State</label>
                        <select class="amsva-select" id="amsvaInvoiceState" name="state">
                            <option value="paid">Paid</option><option value="pending">Pending</option>
                        </select>
                    </div>
                    <div>
                        <label class="amsva-form-label" for="amsvaInvoicePayment">Record Manual Payment (not provider verified)</label>
                        <select class="amsva-select" id="amsvaInvoicePayment" name="payment_transaction">
                            <option value="">Do not record</option>
                            <option value="cod">Cash On Delivery</option><option value="transfer">Money Transfer</option><option value="paypal">PayPal</option><option value="stripe">Stripe</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="amsva-btn amsva-btn-outline amsva-btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="amsva-btn amsva-btn-primary amsva-btn-sm"><i class="bi bi-receipt"></i> Create Invoice</button></div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($amsva_can_ship): ?>
<div class="modal fade" id="amsvaShipModal" tabindex="-1" aria-labelledby="amsvaShipModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form class="modal-content" method="post" action="<?= View::e($amsva_base_url . 'admin/sales/shipments/create/' . $amsva_id) ?>">
            <?= Auth::csrfField() ?>
            <div class="modal-header"><h5 class="modal-title" id="amsvaShipModalTitle">Create Shipment</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <?= $amsva_qty_inputs($amsva_shippable) /* pre-escaped */ ?>
                <div class="amsva-form-grid mt-3">
                    <div>
                        <label class="amsva-form-label" for="amsvaShipCarrier">Carrier Title</label>
                        <input class="amsva-input" type="text" id="amsvaShipCarrier" name="carrier_title" value="Manual" maxlength="100">
                    </div>
                    <div>
                        <label class="amsva-form-label" for="amsvaShipTracking">Tracking Number</label>
                        <input class="amsva-input" type="text" id="amsvaShipTracking" name="track_number" maxlength="100">
                    </div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="amsva-btn amsva-btn-outline amsva-btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="amsva-btn amsva-btn-primary amsva-btn-sm"><i class="bi bi-truck"></i> Create Shipment</button></div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($amsva_can_refund): ?>
<div class="modal fade" id="amsvaRefundModal" tabindex="-1" aria-labelledby="amsvaRefundModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form class="modal-content" method="post" action="<?= View::e($amsva_base_url . 'admin/sales/refunds/create/' . $amsva_id) ?>">
            <?= Auth::csrfField() ?>
            <div class="modal-header"><h5 class="modal-title" id="amsvaRefundModalTitle">Create Refund</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <?= $amsva_qty_inputs($amsva_refundable) /* pre-escaped */ ?>
                <div class="amsva-form-grid mt-3">
                    <div>
                        <label class="amsva-form-label" for="amsvaRefundAdjustment">Adjustment Refund</label>
                        <input class="amsva-input" type="number" step="0.01" min="0" id="amsvaRefundAdjustment" name="adjustment_refund" value="0">
                    </div>
                    <div>
                        <label class="amsva-form-label" for="amsvaRefundFee">Adjustment Fee</label>
                        <input class="amsva-input" type="number" step="0.01" min="0" id="amsvaRefundFee" name="adjustment_fee" value="0">
                    </div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="amsva-btn amsva-btn-outline amsva-btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="amsva-btn amsva-btn-danger amsva-btn-sm"><i class="bi bi-arrow-counterclockwise"></i> Create Refund</button></div>
        </form>
    </div>
</div>
<?php endif; ?>
