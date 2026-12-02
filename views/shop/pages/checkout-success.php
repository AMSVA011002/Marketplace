<?php
/**
 * AMSVA Marketplace — Order confirmation.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_order
 * @var int    $amsva_order_id
 * @var array  $amsva_items
 * @var array  $amsva_payment
 * @var array  $amsva_addresses
 * @var array  $amsva_status   ['label' => ..., 'class' => ...]
 */
$amsva_customer = Auth::customer();
?>
<section class="amsva-section amsva-section--tight">
    <div class="amsva-container">
        <div class="amsva-success">
            <div class="amsva-success-icon"><i class="bi bi-check-lg"></i></div>
            <span class="amsva-eyebrow">Thank you<?= $amsva_customer !== null ? ', ' . View::e($amsva_customer['first_name']) : '' ?>!</span>
            <h1 class="amsva-heading">Your order has been placed</h1>
            <p class="text-muted">
                Order <strong>#<?= (int) $amsva_order_id ?></strong> · Status:
                <span class="badge bg-<?= View::e($amsva_status['class']) ?>"><?= View::e($amsva_status['label']) ?></span>
                · A confirmation e-mail has been sent to <strong><?= View::e($amsva_order['customer_email']) ?></strong>.
            </p>
            <div class="d-flex gap-2 justify-content-center flex-wrap mt-3">
                <?php if ($amsva_customer !== null): ?>
                    <a class="btn btn-amsva-primary" href="<?= View::e($amsva_base_url) ?>customer/account/orders/view/<?= (int) $amsva_order_id ?>">View Order</a>
                    <a class="btn btn-amsva-outline" href="<?= View::e($amsva_base_url) ?>customer/account/orders">My Orders</a>
                <?php else: ?>
                    <a class="btn btn-amsva-primary" href="<?= View::e($amsva_base_url) ?>customer/register">Create an account</a>
                <?php endif; ?>
                <a class="btn btn-amsva-outline" href="<?= View::e($amsva_base_url) ?>">Continue Shopping</a>
            </div>
        </div>

        <div class="amsva-panel mt-5">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
                <h2 class="amsva-panel-title mb-0">Order Details</h2>
                <span class="text-muted small">Placed on <?= View::e(Helper::date($amsva_order['created_at'])) ?></span>
            </div>

            <?= View::make('shop/partials/order-details', [
                'amsva_order'     => $amsva_order,
                'amsva_items'     => $amsva_items,
                'amsva_addresses' => $amsva_addresses,
                'amsva_payment'   => $amsva_payment,
                'amsva_base_url'  => $amsva_base_url,
            ]) ?>
        </div>
    </div>
</section>
