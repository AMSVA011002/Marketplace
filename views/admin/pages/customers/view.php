<?php
/**
 * AMSVA Marketplace — Admin customer detail.
 *
 * @var string      $amsva_base_url
 * @var array       $amsva_customer
 * @var int         $amsva_customer_id
 * @var array       $amsva_addresses
 * @var array       $amsva_orders
 * @var array       $amsva_reviews
 * @var array       $amsva_wishlist
 * @var array|null  $amsva_group
 */

$amsva_base_url = $amsva_base_url ?? Helper::url('/');
$amsva_base     = $amsva_base_url . 'admin/customers/customers';
$amsva_id       = (int) ($amsva_customer_id ?? $amsva_customer['id']);
$amsva_total_spent = array_sum(array_map(static fn (array $amsva_order): float => (float) $amsva_order['grand_total'], $amsva_orders ?? []));

$amsva_address_html = static function (array $amsva_address): string {
    $amsva_lines = array_filter([
        trim(($amsva_address['first_name'] ?? '') . ' ' . ($amsva_address['last_name'] ?? '')),
        $amsva_address['company_name'] ?? '',
        $amsva_address['address1'] ?? '',
        $amsva_address['address2'] ?? '',
        trim(($amsva_address['city'] ?? '') . (($amsva_address['state'] ?? '') !== '' ? ', ' . $amsva_address['state'] : '')),
        trim(($amsva_address['postcode'] ?? '') . ' ' . ($amsva_address['country'] ?? '')),
        ($amsva_address['phone'] ?? '') !== '' ? 'T: ' . $amsva_address['phone'] : '',
    ], static fn ($amsva_line): bool => trim((string) $amsva_line) !== '');

    return implode('', array_map(static fn ($amsva_line): string => '<div>' . View::e($amsva_line) . '</div>', $amsva_lines));
};
?>
<?= View::make('admin/partials/page-head', [
    'amsva_page_title'  => trim($amsva_customer['first_name'] . ' ' . $amsva_customer['last_name']),
    'amsva_page_sub'    => (string) $amsva_customer['email'] . ' · ' . (string) ($amsva_group['name'] ?? 'General') . ' group',
    'amsva_breadcrumbs' => [
        ['label' => 'Customers', 'url' => ''],
        ['label' => 'Customers', 'url' => $amsva_base],
        ['label' => 'View', 'url' => ''],
    ],
    'amsva_page_actions' => '<a class="amsva-btn amsva-btn-outline amsva-btn-sm" href="' . View::e($amsva_base) . '"><i class="bi bi-arrow-left"></i> Back</a>'
        . '<a class="amsva-btn amsva-btn-primary amsva-btn-sm" href="mailto:' . View::e($amsva_customer['email']) . '"><i class="bi bi-envelope"></i> Send E-mail</a>',
]) ?>

<div class="amsva-stat-grid">
    <div class="amsva-stat"><span class="amsva-stat-icon is-blue"><i class="bi bi-bag-check"></i></span><div><div class="amsva-stat-label">Orders</div><div class="amsva-stat-value"><?= count($amsva_orders ?? []) ?></div><div class="amsva-stat-foot">Lifetime</div></div></div>
    <div class="amsva-stat"><span class="amsva-stat-icon is-green"><i class="bi bi-currency-dollar"></i></span><div><div class="amsva-stat-label">Total Spent</div><div class="amsva-stat-value"><?= View::e(Helper::money($amsva_total_spent)) ?></div><div class="amsva-stat-foot">Across all orders</div></div></div>
    <div class="amsva-stat"><span class="amsva-stat-icon is-amber"><i class="bi bi-star"></i></span><div><div class="amsva-stat-label">Reviews</div><div class="amsva-stat-value"><?= count($amsva_reviews ?? []) ?></div><div class="amsva-stat-foot">Written on products</div></div></div>
    <div class="amsva-stat"><span class="amsva-stat-icon is-pink"><i class="bi bi-heart"></i></span><div><div class="amsva-stat-label">Wishlist</div><div class="amsva-stat-value"><?= count($amsva_wishlist ?? []) ?></div><div class="amsva-stat-foot">Saved products</div></div></div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="amsva-card mb-3">
            <div class="amsva-card-head"><h2 class="amsva-card-title">Recent Orders</h2><span class="amsva-cell-muted"><?= count($amsva_orders ?? []) ?> order(s)</span></div>
            <div class="amsva-datagrid-wrap">
                <table class="amsva-datagrid">
                    <thead><tr><th scope="col">Order #</th><th scope="col">Date</th><th scope="col" class="text-center">Items</th><th scope="col" class="text-end">Total</th><th scope="col">Status</th><th scope="col" class="amsva-cell-actions">Action</th></tr></thead>
                    <tbody>
                        <?php foreach (array_slice($amsva_orders ?? [], 0, 10) as $amsva_order): ?>
                            <?php $amsva_status = Helper::orderStatus((string) $amsva_order['status']); ?>
                            <tr>
                                <td><a class="amsva-cell-strong" href="<?= View::e($amsva_base_url . 'admin/sales/orders/view/' . (int) $amsva_order['id']) ?>">#<?= (int) $amsva_order['id'] ?></a></td>
                                <td class="amsva-cell-muted"><?= View::e(Helper::date($amsva_order['created_at'] ?? null)) ?></td>
                                <td class="text-center"><?= (float) $amsva_order['total_qty_ordered'] ?></td>
                                <td class="text-end amsva-cell-money"><?= View::e(Helper::money((float) $amsva_order['grand_total'])) ?></td>
                                <td><span class="amsva-badge amsva-badge--<?= View::e($amsva_status['class']) ?>"><?= View::e($amsva_status['label']) ?></span></td>
                                <td class="amsva-cell-actions"><a class="amsva-btn amsva-btn-outline amsva-btn-xs" href="<?= View::e($amsva_base_url . 'admin/sales/orders/view/' . (int) $amsva_order['id']) ?>">View</a></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (count($amsva_orders ?? []) === 0): ?><tr><td colspan="6" class="amsva-cell-muted text-center py-4">No orders yet.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="amsva-card mb-3">
            <div class="amsva-card-head"><h2 class="amsva-card-title">Product Reviews</h2></div>
            <div class="amsva-datagrid-wrap">
                <table class="amsva-datagrid">
                    <thead><tr><th scope="col">Product</th><th scope="col">Review</th><th scope="col" class="text-center">Rating</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                        <?php foreach (($amsva_reviews ?? []) as $amsva_review): $amsva_doc = Helper::docStatus((string) $amsva_review['status']); ?>
                            <tr>
                                <td><a class="amsva-cell-strong" target="_blank" rel="noopener" href="<?= View::e($amsva_base_url . ($amsva_review['amsva_product_slug'] ?? '')) ?>"><?= View::e($amsva_review['amsva_product_name'] ?: '—') ?></a></td>
                                <td><div><?= View::e($amsva_review['title']) ?></div><div class="amsva-cell-muted"><?= View::e(Helper::limit((string) $amsva_review['comment'], 80)) ?></div></td>
                                <td class="text-center"><?= (int) $amsva_review['rating'] ?> ★</td>
                                <td><span class="amsva-badge amsva-badge--<?= View::e($amsva_doc['class']) ?>"><?= View::e($amsva_doc['label']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (count($amsva_reviews ?? []) === 0): ?><tr><td colspan="4" class="amsva-cell-muted text-center py-4">No reviews written.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="amsva-card">
            <div class="amsva-card-head"><h2 class="amsva-card-title">Wishlist</h2></div>
            <div class="amsva-card-body amsva-card-body--flush px-3">
                <?php foreach (($amsva_wishlist ?? []) as $amsva_wish): ?>
                    <div class="d-flex align-items-center justify-content-between py-2" style="border-bottom:1px solid var(--amsva-border)">
                        <span class="amsva-cell-strong"><?= View::e($amsva_wish['amsva_product_name'] ?: 'Deleted product') ?></span>
                        <span class="amsva-cell-money"><?= View::e(Helper::money((float) ($amsva_wish['price'] ?? 0))) ?></span>
                    </div>
                <?php endforeach; ?>
                <?php if (count($amsva_wishlist ?? []) === 0): ?><p class="amsva-cell-muted py-3 mb-0">The wishlist is empty.</p><?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="amsva-card mb-3">
            <div class="amsva-card-head"><h2 class="amsva-card-title">Customer Information</h2></div>
            <div class="amsva-card-body">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <span class="amsva-user-avatar" style="width:48px;height:48px;font-size:15px"><?= View::e(Helper::initials((string) $amsva_customer['first_name'], (string) $amsva_customer['last_name'])) ?></span>
                    <div>
                        <div class="amsva-cell-strong"><?= View::e(trim($amsva_customer['first_name'] . ' ' . $amsva_customer['last_name'])) ?></div>
                        <div class="amsva-cell-muted"><?= View::e($amsva_customer['email']) ?></div>
                    </div>
                </div>
                <dl class="amsva-info-list">
                    <div><dt>Customer Group</dt><dd><?= View::e($amsva_group['name'] ?? 'General') ?></dd></div>
                    <div><dt>Status</dt><dd><?= ((int) ($amsva_customer['status'] ?? 1)) === 1 ? 'Active' : 'Inactive' ?></dd></div>
                    <div><dt>Verified</dt><dd><?= ! empty($amsva_customer['is_verified']) ? 'Yes' : 'No' ?></dd></div>
                    <div><dt>Gender</dt><dd><?= View::e(ucfirst((string) ($amsva_customer['gender'] ?? '')) ?: '—') ?></dd></div>
                    <div><dt>Date of Birth</dt><dd><?= View::e($amsva_customer['date_of_birth'] ?: '—') ?></dd></div>
                    <div><dt>Phone</dt><dd><?= View::e((string) ($amsva_customer['phone'] ?: '—')) ?></dd></div>
                    <div><dt>Newsletter</dt><dd><?= ! empty($amsva_customer['subscribed_to_news_letter']) ? 'Subscribed' : 'Not subscribed' ?></dd></div>
                    <div><dt>Registered</dt><dd><?= View::e(Helper::date($amsva_customer['created_at'] ?? null)) ?></dd></div>
                </dl>
            </div>
        </div>

        <div class="amsva-card">
            <div class="amsva-card-head"><h2 class="amsva-card-title">Address Book</h2><span class="amsva-cell-muted"><?= count($amsva_addresses ?? []) ?> address(es)</span></div>
            <div class="amsva-card-body">
                <?php foreach (($amsva_addresses ?? []) as $amsva_address): ?>
                    <div class="amsva-address-block mb-3">
                        <?= ! empty($amsva_address['default_address']) ? '<span class="amsva-badge amsva-badge--success mb-1">Default</span>' : '' ?>
                        <?= $amsva_address_html($amsva_address) /* pre-escaped */ ?>
                    </div>
                <?php endforeach; ?>
                <?php if (count($amsva_addresses ?? []) === 0): ?><p class="amsva-cell-muted mb-0">No saved addresses.</p><?php endif; ?>
            </div>
        </div>
    </div>
</div>
