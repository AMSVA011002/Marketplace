<?php
/**
 * AMSVA Marketplace — Customer order detail.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_order
 * @var int    $amsva_order_id
 * @var array  $amsva_items
 * @var array  $amsva_addresses
 * @var array  $amsva_payment
 * @var array  $amsva_invoices
 * @var array  $amsva_shipments
 * @var array  $amsva_refunds
 * @var array  $amsva_comments
 * @var array  $amsva_status
 */
$amsva_invoices = $amsva_invoices ?? [];
$amsva_shipments = $amsva_shipments ?? [];
$amsva_refunds = $amsva_refunds ?? [];
$amsva_comments = $amsva_comments ?? [];
$amsva_timeline = [];

foreach ($amsva_comments as $amsva_comment) {
    $amsva_timeline[] = ['date' => $amsva_comment['created_at'] ?? '', 'title' => 'Order note', 'body' => (string) $amsva_comment['comment'], 'icon' => 'bi-chat-left-text'];
}
foreach ($amsva_invoices as $amsva_invoice) {
    $amsva_state = Helper::docStatus((string) $amsva_invoice['state']);
    $amsva_timeline[] = ['date' => $amsva_invoice['created_at'] ?? '', 'title' => 'Invoice #' . (int) $amsva_invoice['id'] . ' · ' . $amsva_state['label'], 'body' => Helper::money((float) $amsva_invoice['grand_total']), 'icon' => 'bi-receipt'];
}
foreach ($amsva_shipments as $amsva_shipment) {
    $amsva_timeline[] = [
        'date'  => $amsva_shipment['created_at'] ?? '',
        'title' => 'Shipment #' . (int) $amsva_shipment['id'] . ' · ' . ($amsva_shipment['carrier_title'] ?: 'Shipped'),
        'body'  => ! empty($amsva_shipment['track_number']) ? 'Tracking: ' . $amsva_shipment['track_number'] : (float) $amsva_shipment['total_qty'] . ' item(s)',
        'icon'  => 'bi-truck',
    ];
}
foreach ($amsva_refunds as $amsva_refund) {
    $amsva_state = Helper::docStatus((string) $amsva_refund['state']);
    $amsva_timeline[] = ['date' => $amsva_refund['created_at'] ?? '', 'title' => 'Refund #' . (int) $amsva_refund['id'] . ' · ' . $amsva_state['label'], 'body' => Helper::money((float) $amsva_refund['grand_total']), 'icon' => 'bi-arrow-counterclockwise'];
}

usort($amsva_timeline, static fn (array $amsva_a, array $amsva_b): int => strcmp((string) $amsva_b['date'], (string) $amsva_a['date']));
?>
<?= View::make('shop/partials/breadcrumbs', [
    'amsva_base_url' => $amsva_base_url,
    'amsva_trail'    => [
        ['name' => 'My Account', 'slug' => ''],
        ['name' => 'My Orders', 'slug' => ''],
        ['name' => 'Order #' . (int) $amsva_order_id, 'slug' => ''],
    ],
]) ?>

<section class="amsva-section amsva-section--tight">
    <div class="amsva-container">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
            <h1 class="amsva-heading mb-0">Order #<?= (int) $amsva_order_id ?></h1>
            <span class="badge bg-<?= View::e($amsva_status['class']) ?> fs-6"><?= View::e($amsva_status['label']) ?></span>
        </div>

        <div class="row g-4">
            <div class="col-lg-3">
                <?= View::make('shop/partials/account-nav', ['amsva_base_url' => $amsva_base_url]) ?>
            </div>

            <div class="col-lg-9">
                <div class="amsva-panel mb-4">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
                        <h2 class="amsva-panel-title mb-0">Order Details</h2>
                        <span class="text-muted small">Placed on <?= View::e(Helper::date($amsva_order['created_at'] ?? null)) ?></span>
                    </div>

                    <?= View::make('shop/partials/order-details', [
                        'amsva_order'     => $amsva_order,
                        'amsva_items'     => $amsva_items,
                        'amsva_addresses' => $amsva_addresses,
                        'amsva_payment'   => $amsva_payment,
                        'amsva_base_url'  => $amsva_base_url,
                    ]) ?>

                    <?php if (! empty($amsva_order['is_gift'])): ?>
                        <div class="amsva-alert amsva-alert--info mt-4 mb-0">
                            <strong><i class="bi bi-gift me-1"></i>Gift order:</strong> <?= View::e((string) $amsva_order['gift_message']) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="row g-4">
                    <div class="col-md-7">
                        <div class="amsva-panel h-100">
                            <h2 class="amsva-panel-title mb-4">Order Progress</h2>
                            <?php if (count($amsva_timeline) === 0): ?>
                                <p class="text-muted small mb-0">No activity recorded yet.</p>
                            <?php else: ?>
                                <ol class="amsva-timeline">
                                    <li class="amsva-timeline-item">
                                        <span class="amsva-timeline-icon"><i class="bi bi-cart-check"></i></span>
                                        <div>
                                            <div class="amsva-timeline-title">Order placed</div>
                                            <div class="amsva-timeline-date"><?= View::e(Helper::date($amsva_order['created_at'] ?? null)) ?></div>
                                        </div>
                                    </li>
                                    <?php foreach ($amsva_timeline as $amsva_event): ?>
                                        <li class="amsva-timeline-item">
                                            <span class="amsva-timeline-icon"><i class="bi <?= View::e($amsva_event['icon']) ?>"></i></span>
                                            <div>
                                                <div class="amsva-timeline-title"><?= View::e($amsva_event['title']) ?></div>
                                                <div class="amsva-timeline-body"><?= nl2br(View::e($amsva_event['body'])) ?></div>
                                                <div class="amsva-timeline-date"><?= View::e(Helper::date($amsva_event['date'])) ?></div>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-md-5">
                        <div class="amsva-panel h-100">
                            <h2 class="amsva-panel-title mb-4">Documents</h2>

                            <h3 class="amsva-mini-title">Invoices</h3>
                            <?php if (count($amsva_invoices) === 0): ?>
                                <p class="text-muted small">No invoices yet.</p>
                            <?php else: ?>
                                <?php foreach ($amsva_invoices as $amsva_invoice): ?>
                                    <?php $amsva_doc = Helper::docStatus((string) $amsva_invoice['state']); ?>
                                    <div class="amsva-doc-row">
                                        <span>#<?= (int) $amsva_invoice['id'] ?> · <?= View::e(Helper::money((float) $amsva_invoice['grand_total'])) ?></span>
                                        <span class="badge bg-<?= View::e($amsva_doc['class']) ?>"><?= View::e($amsva_doc['label']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>

                            <h3 class="amsva-mini-title mt-4">Shipments</h3>
                            <?php if (count($amsva_shipments) === 0): ?>
                                <p class="text-muted small">Not shipped yet.</p>
                            <?php else: ?>
                                <?php foreach ($amsva_shipments as $amsva_shipment): ?>
                                    <div class="amsva-doc-row">
                                        <span>#<?= (int) $amsva_shipment['id'] ?> · <?= View::e($amsva_shipment['carrier_title'] ?: 'Shipped') ?><?= ! empty($amsva_shipment['track_number']) ? ' · ' . View::e($amsva_shipment['track_number']) : '' ?></span>
                                        <span class="text-muted small"><?= (float) $amsva_shipment['total_qty'] ?> item(s)</span>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>

                            <h3 class="amsva-mini-title mt-4">Refunds</h3>
                            <?php if (count($amsva_refunds) === 0): ?>
                                <p class="text-muted small mb-0">No refunds.</p>
                            <?php else: ?>
                                <?php foreach ($amsva_refunds as $amsva_refund): ?>
                                    <?php $amsva_doc = Helper::docStatus((string) $amsva_refund['state']); ?>
                                    <div class="amsva-doc-row">
                                        <span>#<?= (int) $amsva_refund['id'] ?> · <?= View::e(Helper::money((float) $amsva_refund['grand_total'])) ?></span>
                                        <span class="badge bg-<?= View::e($amsva_doc['class']) ?>"><?= View::e($amsva_doc['label']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <a class="btn btn-amsva-outline btn-amsva-sm" href="<?= View::e($amsva_base_url) ?>customer/account/orders"><i class="bi bi-arrow-left me-1"></i> Back to My Orders</a>
                </div>
            </div>
        </div>
    </div>
</section>
