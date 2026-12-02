<?php
/**
 * AMSVA Marketplace — Admin dashboard.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_stats
 * @var array  $amsva_sales
 * @var array  $amsva_top_products
 * @var array  $amsva_recent_orders
 * @var array  $amsva_status_breakdown
 * @var array  $amsva_low_stock
 * @var array  $amsva_latest_customers
 */

$amsva_base_url = $amsva_base_url ?? Helper::url('/');
$amsva_stats    = $amsva_stats ?? [];

$amsva_chart_sales = array_map(static fn (array $amsva_point): array => [
    'label'  => (string) ($amsva_point['amsva_label'] ?? $amsva_point['label'] ?? ''),
    'total'  => (float) ($amsva_point['amsva_total'] ?? $amsva_point['total'] ?? 0),
    'orders' => (int) ($amsva_point['amsva_orders'] ?? $amsva_point['orders'] ?? 0),
], $amsva_sales ?? []);

$amsva_chart_status = array_map(static fn (array $amsva_row): array => [
    'label' => Helper::orderStatus((string) $amsva_row['status'])['label'],
    'count' => (int) $amsva_row['amsva_count'],
], $amsva_status_breakdown ?? []);

$amsva_chart_groups = array_map(static fn (array $amsva_row): array => [
    'label' => (string) ($amsva_row['name'] ?: 'Guest'),
    'value' => (int) $amsva_row['amsva_count'],
], Db::select(
    'SELECT COALESCE(g.`name`, "") AS `name`, COUNT(c.`id`) AS `amsva_count`
       FROM `customers` c LEFT JOIN `customer_groups` g ON g.`id` = c.`customer_group_id`
      GROUP BY g.`name` ORDER BY `amsva_count` DESC'
));

$amsva_encode = static fn (array $amsva_data): string => View::e(json_encode($amsva_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]');

$amsva_stat_cards = [
    ['label' => 'Total Sales',      'value' => Helper::money((float) ($amsva_stats['amsva_total_sales'] ?? 0)),      'foot' => 'Today: ' . Helper::money((float) ($amsva_stats['amsva_today_sales'] ?? 0)),   'icon' => 'bi-currency-dollar', 'tone' => 'is-blue'],
    ['label' => 'Total Orders',     'value' => number_format((float) ($amsva_stats['amsva_total_orders'] ?? 0)),      'foot' => 'Today: ' . (int) ($amsva_stats['amsva_today_orders'] ?? 0) . ' · Pending: ' . (int) ($amsva_stats['amsva_pending_orders'] ?? 0), 'icon' => 'bi-bag-check', 'tone' => 'is-green'],
    ['label' => 'Average Order Value', 'value' => Helper::money((float) ($amsva_stats['amsva_avg_order_value'] ?? 0)), 'foot' => 'Across all non-canceled orders', 'icon' => 'bi-graph-up-arrow', 'tone' => 'is-navy'],
    ['label' => 'Customers',        'value' => number_format((float) ($amsva_stats['amsva_total_customers'] ?? 0)),    'foot' => 'New today: ' . (int) ($amsva_stats['amsva_today_customers'] ?? 0) . ' · Subscribers: ' . (int) ($amsva_stats['amsva_subscribers'] ?? 0), 'icon' => 'bi-people', 'tone' => 'is-pink'],
    ['label' => 'Products',         'value' => number_format((float) ($amsva_stats['amsva_total_products'] ?? 0)),     'foot' => 'Out of stock: ' . (int) ($amsva_stats['amsva_out_of_stock'] ?? 0), 'icon' => 'bi-box-seam', 'tone' => 'is-amber'],
    ['label' => 'Abandoned Carts',  'value' => number_format((float) ($amsva_stats['amsva_abandoned_carts'] ?? 0)),   'foot' => 'Carts with items but no order', 'icon' => 'bi-cart-x', 'tone' => 'is-blue'],
];
?>
<?= View::make('admin/partials/page-head', [
    'amsva_page_title'  => 'Dashboard',
    'amsva_page_sub'    => 'Overview of your store performance for the last 14 days.',
    'amsva_page_actions' => '<a class="amsva-btn amsva-btn-outline amsva-btn-sm" href="' . View::e($amsva_base_url . 'admin/catalog/products/create') . '"><i class="bi bi-plus-lg"></i> Add Product</a>'
        . '<a class="amsva-btn amsva-btn-primary amsva-btn-sm" href="' . View::e($amsva_base_url . 'admin/sales/orders') . '"><i class="bi bi-bag"></i> View Orders</a>',
]) ?>

<div class="amsva-stat-grid">
    <?php foreach ($amsva_stat_cards as $amsva_card): ?>
        <div class="amsva-stat">
            <span class="amsva-stat-icon <?= View::e($amsva_card['tone']) ?>"><i class="bi <?= View::e($amsva_card['icon']) ?>"></i></span>
            <div>
                <div class="amsva-stat-label"><?= View::e($amsva_card['label']) ?></div>
                <div class="amsva-stat-value"><?= View::e($amsva_card['value']) ?></div>
                <div class="amsva-stat-foot"><?= View::e($amsva_card['foot']) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-8">
        <div class="amsva-card h-100">
            <div class="amsva-card-head">
                <h2 class="amsva-card-title">Sales Overview</h2>
                <div class="amsva-chart-legend">
                    <span class="amsva-key-navy">Revenue</span>
                    <span class="amsva-key-green">Orders</span>
                </div>
            </div>
            <div class="amsva-card-body">
                <div class="amsva-chart-wrap">
                    <canvas data-amsva-chart="sales" data-amsva-chart-data="<?= $amsva_encode($amsva_chart_sales) ?>" aria-label="Sales per day chart" role="img"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="amsva-card h-100">
            <div class="amsva-card-head">
                <h2 class="amsva-card-title">Customer Groups</h2>
                <span class="amsva-cell-muted"><?= (int) ($amsva_stats['amsva_total_customers'] ?? 0) ?> customers</span>
            </div>
            <div class="amsva-card-body">
                <div class="amsva-chart-wrap amsva-chart-wrap--sm">
                    <canvas data-amsva-chart="doughnut" data-amsva-chart-data="<?= $amsva_encode($amsva_chart_groups) ?>" aria-label="Customer group distribution" role="img"></canvas>
                </div>
                <div class="amsva-chart-legend mt-3">
                    <?php foreach (array_slice($amsva_chart_groups, 0, 6) as $amsva_index => $amsva_slice): ?>
                        <span class="amsva-key-<?= ['navy', 'blue', 'green', 'pink', 'amber'][$amsva_index] ?? 'navy' ?>"><?= View::e($amsva_slice['label']) ?> · <?= (int) $amsva_slice['value'] ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-8">
        <div class="amsva-card h-100">
            <div class="amsva-card-head">
                <h2 class="amsva-card-title">Recent Orders</h2>
                <a class="amsva-btn amsva-btn-outline amsva-btn-xs" href="<?= View::e($amsva_base_url . 'admin/sales/orders') ?>">View All</a>
            </div>
            <div class="amsva-datagrid-wrap">
                <table class="amsva-datagrid">
                    <thead>
                        <tr>
                            <th scope="col">Order</th>
                            <th scope="col">Customer</th>
                            <th scope="col">Date</th>
                            <th scope="col" class="text-end">Total</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="amsva-cell-actions">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($amsva_recent_orders ?? []) as $amsva_order): ?>
                            <?php $amsva_status = Helper::orderStatus((string) $amsva_order['status']); ?>
                            <tr>
                                <td class="amsva-cell-strong">#<?= (int) $amsva_order['id'] ?></td>
                                <td>
                                    <?= View::e(trim(($amsva_order['customer_first_name'] ?? '') . ' ' . ($amsva_order['customer_last_name'] ?? ''))) ?>
                                    <div class="amsva-cell-muted"><?= View::e($amsva_order['customer_email']) ?></div>
                                </td>
                                <td class="amsva-cell-muted"><?= View::e(Helper::date($amsva_order['created_at'] ?? null)) ?></td>
                                <td class="text-end amsva-cell-money"><?= View::e(Helper::money((float) $amsva_order['grand_total'])) ?></td>
                                <td><span class="amsva-badge amsva-badge--<?= View::e($amsva_status['class']) ?>"><?= View::e($amsva_status['label']) ?></span></td>
                                <td class="amsva-cell-actions">
                                    <a class="amsva-btn amsva-btn-outline amsva-btn-xs" href="<?= View::e($amsva_base_url . 'admin/sales/orders/view/' . (int) $amsva_order['id']) ?>">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (count($amsva_recent_orders ?? []) === 0): ?>
                            <tr><td colspan="6" class="amsva-cell-muted text-center py-4">No orders yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="amsva-card h-100">
            <div class="amsva-card-head">
                <h2 class="amsva-card-title">Orders by Status</h2>
                <span class="amsva-cell-muted"><?= (int) ($amsva_stats['amsva_total_orders'] ?? 0) ?> total</span>
            </div>
            <div class="amsva-card-body">
                <div class="amsva-chart-wrap amsva-chart-wrap--sm">
                    <canvas data-amsva-chart="status" data-amsva-chart-data="<?= $amsva_encode($amsva_chart_status) ?>" aria-label="Orders by status" role="img"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-4">
        <div class="amsva-card h-100">
            <div class="amsva-card-head"><h2 class="amsva-card-title">Top Selling Products</h2></div>
            <div class="amsva-card-body amsva-card-body--flush">
                <?php foreach (($amsva_top_products ?? []) as $amsva_product): ?>
                    <div class="d-flex align-items-center gap-3 px-3 py-3" style="border-bottom:1px solid var(--amsva-border)">
                        <img class="amsva-cell-thumb" src="<?= View::e(Helper::upload((string) ($amsva_product['amsva_image'] ?? ''), 'img/placeholder.png')) ?>" alt="" width="44" height="44">
                        <div class="flex-grow-1" style="min-width:0">
                            <div class="amsva-cell-strong text-truncate"><?= View::e($amsva_product['name']) ?></div>
                            <div class="amsva-cell-muted"><?= View::e($amsva_product['sku']) ?> · <?= (float) $amsva_product['amsva_qty'] ?> sold</div>
                        </div>
                        <div class="amsva-cell-money"><?= View::e(Helper::money((float) $amsva_product['amsva_revenue'])) ?></div>
                    </div>
                <?php endforeach; ?>
                <?php if (count($amsva_top_products ?? []) === 0): ?><div class="amsva-empty"><p>No sales recorded yet.</p></div><?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="amsva-card h-100">
            <div class="amsva-card-head">
                <h2 class="amsva-card-title">Low Stock Products</h2>
                <span class="amsva-badge amsva-badge--warning"><?= count($amsva_low_stock ?? []) ?> items</span>
            </div>
            <div class="amsva-card-body amsva-card-body--flush">
                <?php foreach (($amsva_low_stock ?? []) as $amsva_product): ?>
                    <div class="d-flex align-items-center gap-3 px-3 py-3" style="border-bottom:1px solid var(--amsva-border)">
                        <div class="flex-grow-1" style="min-width:0">
                            <a class="amsva-cell-strong d-block text-truncate" href="<?= View::e($amsva_base_url . 'admin/catalog/products/edit/' . (int) $amsva_product['id']) ?>"><?= View::e($amsva_product['name']) ?></a>
                            <div class="amsva-cell-muted"><?= View::e($amsva_product['sku']) ?></div>
                        </div>
                        <span class="amsva-badge <?= (int) $amsva_product['amsva_qty'] === 0 ? 'amsva-badge--danger' : 'amsva-badge--warning' ?>"><?= (int) $amsva_product['amsva_qty'] ?> in stock</span>
                    </div>
                <?php endforeach; ?>
                <?php if (count($amsva_low_stock ?? []) === 0): ?><div class="amsva-empty"><p>All products are well stocked.</p></div><?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="amsva-card h-100">
            <div class="amsva-card-head">
                <h2 class="amsva-card-title">Latest Customers</h2>
                <a class="amsva-btn amsva-btn-outline amsva-btn-xs" href="<?= View::e($amsva_base_url . 'admin/customers/customers') ?>">View All</a>
            </div>
            <div class="amsva-card-body amsva-card-body--flush">
                <?php foreach (($amsva_latest_customers ?? []) as $amsva_customer): ?>
                    <div class="d-flex align-items-center gap-3 px-3 py-3" style="border-bottom:1px solid var(--amsva-border)">
                        <span class="amsva-user-avatar"><?= View::e(Helper::initials((string) $amsva_customer['first_name'], (string) $amsva_customer['last_name'])) ?></span>
                        <div class="flex-grow-1" style="min-width:0">
                            <a class="amsva-cell-strong d-block text-truncate" href="<?= View::e($amsva_base_url . 'admin/customers/customers/view/' . (int) $amsva_customer['id']) ?>"><?= View::e(trim($amsva_customer['first_name'] . ' ' . $amsva_customer['last_name'])) ?></a>
                            <div class="amsva-cell-muted text-truncate"><?= View::e($amsva_customer['email']) ?></div>
                        </div>
                        <div class="amsva-cell-muted text-end"><?= View::e(Helper::date($amsva_customer['created_at'] ?? null, 'd M Y')) ?></div>
                    </div>
                <?php endforeach; ?>
                <?php if (count($amsva_latest_customers ?? []) === 0): ?><div class="amsva-empty"><p>No customers yet.</p></div><?php endif; ?>
            </div>
        </div>
    </div>
</div>
