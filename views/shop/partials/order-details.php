<?php
/**
 * AMSVA Marketplace — Order details partial (items, totals, addresses, payment).
 *
 * @var array      $amsva_order
 * @var array      $amsva_items
 * @var array      $amsva_addresses   ['billing' => row|null, 'shipping' => row|null]
 * @var array|null $amsva_payment
 * @var string     $amsva_base_url
 */

$amsva_addresses = $amsva_addresses ?? ['billing' => null, 'shipping' => null];
$amsva_billing   = $amsva_addresses['billing'] ?? null;
$amsva_shipping  = $amsva_addresses['shipping'] ?? $amsva_billing;

$amsva_render_address = static function (?array $amsva_address): string {
    if ($amsva_address === null) {
        return '<span class="text-muted">—</span>';
    }

    $amsva_lines = [
        trim(($amsva_address['first_name'] ?? '') . ' ' . ($amsva_address['last_name'] ?? '')),
        $amsva_address['company_name'] ?? '',
        $amsva_address['address1'] ?? '',
        $amsva_address['address2'] ?? '',
        trim(($amsva_address['city'] ?? '') . ($amsva_address['state'] ?? '' ? ', ' . $amsva_address['state'] : '')),
        trim(($amsva_address['postcode'] ?? '') . ' ' . ($amsva_address['country'] ?? '')),
        $amsva_address['phone'] ?? '',
        $amsva_address['email'] ?? '',
    ];

    $amsva_html = '';

    foreach ($amsva_lines as $amsva_line) {
        if (trim((string) $amsva_line) !== '') {
            $amsva_html .= '<span class="d-block">' . View::e($amsva_line) . '</span>';
        }
    }

    return $amsva_html;
};
?>
<div class="amsva-order-items">
    <table class="amsva-cart-table mb-0">
        <thead>
            <tr>
                <th scope="col">Product</th>
                <th scope="col">SKU</th>
                <th scope="col" class="text-center">Price</th>
                <th scope="col" class="text-center">Qty</th>
                <th scope="col" class="text-end">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($amsva_items as $amsva_item): ?>
                <?php $amsva_additional = json_decode((string) ($amsva_item['additional'] ?? 'null'), true) ?: []; ?>
                <tr>
                    <td data-amsva-label="Product">
                        <div class="fw-medium" style="color:#060C3B"><?= View::e($amsva_item['name']) ?></div>
                        <?php if (! empty($amsva_additional['options'])): ?>
                            <div class="small text-muted"><?= View::e(implode(' / ', (array) $amsva_additional['options'])) ?></div>
                        <?php endif; ?>
                    </td>
                    <td data-amsva-label="SKU" class="text-muted"><?= View::e($amsva_item['sku']) ?></td>
                    <td data-amsva-label="Price" class="text-center"><?= View::e(Helper::money((float) $amsva_item['price'])) ?></td>
                    <td data-amsva-label="Qty" class="text-center"><?= (float) $amsva_item['qty'] ?></td>
                    <td data-amsva-label="Total" class="text-end"><strong><?= View::e(Helper::money((float) $amsva_item['total'])) ?></strong></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="row g-4 mt-1">
    <div class="col-md-7">
        <div class="row g-4">
            <div class="col-sm-6">
                <h3 class="amsva-mini-title">Billing Address</h3>
                <div class="small"><?= $amsva_render_address($amsva_billing) ?></div>
            </div>
            <div class="col-sm-6">
                <h3 class="amsva-mini-title">Shipping Address</h3>
                <div class="small"><?= $amsva_render_address($amsva_shipping) ?></div>
            </div>
            <div class="col-sm-6">
                <h3 class="amsva-mini-title">Shipping Method</h3>
                <div class="small">
                    <strong style="color:#060C3B"><?= View::e($amsva_order['shipping_title'] ?? '—') ?></strong>
                    <?php if (! empty($amsva_order['shipping_description'])): ?>
                        <span class="d-block text-muted"><?= View::e($amsva_order['shipping_description']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-sm-6">
                <h3 class="amsva-mini-title">Payment Method</h3>
                <div class="small">
                    <strong style="color:#060C3B"><?= View::e($amsva_payment['method_title'] ?? ucfirst(str_replace('_', ' ', (string) ($amsva_payment['method'] ?? 'cod')))) ?></strong>
                    <span class="d-block text-muted">Placed on <?= View::e(Helper::date($amsva_order['created_at'] ?? null)) ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-5">
        <div class="amsva-summary amsva-summary--compact">
            <div class="amsva-summary-row">
                <span>Subtotal</span>
                <span><?= View::e(Helper::money((float) $amsva_order['sub_total'])) ?></span>
            </div>
            <?php if ((float) $amsva_order['shipping_amount'] > 0 || (float) $amsva_order['shipping_discount_amount'] > 0): ?>
                <div class="amsva-summary-row">
                    <span>Shipping</span>
                    <span><?= View::e(Helper::money((float) $amsva_order['shipping_amount'])) ?></span>
                </div>
            <?php endif; ?>
            <?php if ((float) $amsva_order['shipping_discount_amount'] > 0): ?>
                <div class="amsva-summary-row">
                    <span>Shipping Discount</span>
                    <span class="text-danger">−<?= View::e(Helper::money((float) $amsva_order['shipping_discount_amount'])) ?></span>
                </div>
            <?php endif; ?>
            <?php if ((float) $amsva_order['discount_amount'] > 0): ?>
                <div class="amsva-summary-row">
                    <span>Discount<?= ! empty($amsva_order['coupon_code']) ? ' (' . View::e($amsva_order['coupon_code']) . ')' : '' ?></span>
                    <span class="text-danger">−<?= View::e(Helper::money((float) $amsva_order['discount_amount'])) ?></span>
                </div>
            <?php endif; ?>
            <div class="amsva-summary-row">
                <span>Tax</span>
                <span><?= View::e(Helper::money((float) $amsva_order['tax_amount'])) ?></span>
            </div>
            <div class="amsva-summary-total">
                <span>Grand Total</span>
                <span><?= View::e(Helper::money((float) $amsva_order['grand_total'])) ?></span>
            </div>
        </div>
    </div>
</div>
