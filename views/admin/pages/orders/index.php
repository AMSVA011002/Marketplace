<?php
/**
 * AMSVA Marketplace — Admin orders datagrid.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_orders
 * @var int    $amsva_total
 * @var string $amsva_search
 * @var string $amsva_status
 * @var array  $amsva_statuses
 * @var array  $amsva_pagination
 */

$amsva_base_url = $amsva_base_url ?? Helper::url('/');
$amsva_base     = $amsva_base_url . 'admin/sales/orders';
$amsva_statuses = $amsva_statuses ?? Orders::statuses();

$amsva_status_filter = static function (string $amsva_key) use ($amsva_base): string {
    return $amsva_base . '?status=' . $amsva_key;
};
?>
<?= View::make('admin/partials/page-head', [
    'amsva_page_title'  => 'Orders',
    'amsva_page_sub'    => number_format((float) $amsva_total) . ' order(s) found',
    'amsva_page_actions' => '<a class="amsva-btn amsva-btn-outline amsva-btn-sm" href="' . View::e($amsva_base_url . 'admin/export/orders') . '"><i class="bi bi-download"></i> Export CSV</a>',
]) ?>

<div class="amsva-tabs" style="margin-bottom:16px">
    <a class="amsva-tab <?= $amsva_status === '' ? 'is-active' : '' ?>" href="<?= View::e($amsva_base) ?>">All</a>
    <?php foreach ($amsva_statuses as $amsva_key => $amsva_label): ?>
        <?php $amsva_info = Helper::orderStatus($amsva_key); ?>
        <a class="amsva-tab <?= $amsva_status === $amsva_key ? 'is-active' : '' ?>" href="<?= View::e($amsva_status_filter($amsva_key)) ?>">
            <?= View::e($amsva_label) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="amsva-card" data-amsva-live-grid>
    <form class="amsva-datagrid-toolbar" data-amsva-live-form method="get" action="<?= View::e($amsva_base) ?>">
        <label class="amsva-check"><input type="checkbox" data-amsva-select-all aria-label="Select all"> Select all</label>
        <div class="amsva-spacer"></div>
        <?php if ($amsva_status !== ''): ?><input type="hidden" name="status" value="<?= View::e($amsva_status) ?>"><?php endif; ?>
        <label class="visually-hidden" for="amsvaOrderSearch">Search</label>
        <input class="amsva-input" type="search" maxlength="191" id="amsvaOrderSearch" name="search" value="<?= View::e($amsva_search) ?>" placeholder="Search by order #, e-mail or name…">
        <button type="submit" class="amsva-btn amsva-btn-outline amsva-btn-sm"><i class="bi bi-funnel"></i> Filter</button>
        <?php if ($amsva_search !== ''): ?><a class="amsva-btn amsva-btn-outline amsva-btn-sm" data-amsva-live-clear href="<?= View::e($amsva_base . ($amsva_status !== '' ? '?status=' . $amsva_status : '')) ?>"><i class="bi bi-x-lg"></i> Clear</a><?php endif; ?>
    </form>

    <div data-amsva-live-status role="status" aria-live="polite"></div>
    <div data-amsva-live-results>
    <div class="amsva-datagrid-wrap">
        <table class="amsva-datagrid">
            <thead>
                <tr>
                    <th scope="col" style="width:38px"><input type="checkbox" data-amsva-select-all aria-label="Select all orders"></th>
                    <th scope="col">Order #</th>
                    <th scope="col">Date</th>
                    <th scope="col">Customer</th>
                    <th scope="col" class="text-center">Items</th>
                    <th scope="col" class="text-end">Total</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="amsva-cell-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (($amsva_orders ?? []) as $amsva_order): ?>
                    <?php $amsva_status_info = Helper::orderStatus((string) $amsva_order['status']); ?>
                    <tr>
                        <td><input type="checkbox" data-amsva-row-check value="<?= (int) $amsva_order['id'] ?>" aria-label="Select order <?= (int) $amsva_order['id'] ?>"></td>
                        <td><a class="amsva-cell-strong" href="<?= View::e($amsva_base . '/view/' . (int) $amsva_order['id']) ?>">#<?= (int) $amsva_order['id'] ?></a></td>
                        <td class="amsva-cell-muted"><?= View::e(Helper::date($amsva_order['created_at'] ?? null)) ?></td>
                        <td>
                            <?= $amsva_order['customer_id'] ? View::e(trim($amsva_order['customer_first_name'] . ' ' . $amsva_order['customer_last_name'])) : '<span class="amsva-cell-muted">Guest</span>' ?>
                            <div class="amsva-cell-muted"><?= View::e($amsva_order['customer_email']) ?></div>
                        </td>
                        <td class="text-center"><?= (float) $amsva_order['total_qty_ordered'] ?></td>
                        <td class="text-end amsva-cell-money"><?= View::e(Helper::money((float) $amsva_order['grand_total'])) ?></td>
                        <td><span class="amsva-badge amsva-badge--<?= View::e($amsva_status_info['class']) ?>"><?= View::e($amsva_status_info['label']) ?></span></td>
                        <td class="amsva-cell-actions">
                            <a class="amsva-btn amsva-btn-outline amsva-btn-xs" href="<?= View::e($amsva_base . '/view/' . (int) $amsva_order['id']) ?>"><i class="bi bi-eye"></i> View</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($amsva_orders ?? []) === 0): ?>
                    <tr><td colspan="8"><div class="amsva-empty"><i class="bi bi-bag"></i><h4>No orders found</h4><p>Orders placed on the storefront will appear here.</p></div></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="px-3 py-3" style="border-top:1px solid var(--amsva-border)">
        <?= View::make('admin/partials/pagination', ['amsva_pagination' => $amsva_pagination ?? null]) ?>
    </div>
    </div>
</div>
