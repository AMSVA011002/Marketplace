<?php
/**
 * AMSVA Marketplace — Admin customers datagrid.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_customers
 * @var int    $amsva_total
 * @var string $amsva_search
 * @var int    $amsva_group
 * @var array  $amsva_groups
 * @var array  $amsva_pagination
 */

$amsva_base_url = $amsva_base_url ?? Helper::url('/');
$amsva_base     = $amsva_base_url . 'admin/customers/customers';
?>
<?= View::make('admin/partials/page-head', [
    'amsva_page_title'  => 'Customers',
    'amsva_page_sub'    => number_format((float) $amsva_total) . ' customer(s) found',
    'amsva_page_actions' => '<a class="amsva-btn amsva-btn-outline amsva-btn-sm" href="' . View::e($amsva_base_url . 'admin/export/customers') . '"><i class="bi bi-download"></i> Export CSV</a>',
]) ?>

<div class="amsva-card" data-amsva-live-grid>
    <form class="amsva-datagrid-toolbar" data-amsva-live-form method="get" action="<?= View::e($amsva_base) ?>">
        <label class="amsva-check"><input type="checkbox" data-amsva-select-all aria-label="Select all"> Select all</label>
        <div class="amsva-spacer"></div>
        <label class="visually-hidden" for="amsvaCustomerSearch">Search</label>
        <input class="amsva-input" type="search" maxlength="191" id="amsvaCustomerSearch" name="search" value="<?= View::e($amsva_search) ?>" placeholder="Search by name or e-mail…">
        <label class="visually-hidden" for="amsvaCustomerGroup">Group</label>
        <select class="amsva-select" id="amsvaCustomerGroup" name="group">
            <option value="0">All groups</option>
            <?php foreach (($amsva_groups ?? []) as $amsva_group_row): ?>
                <option value="<?= (int) $amsva_group_row['id'] ?>" <?= (int) $amsva_group === (int) $amsva_group_row['id'] ? 'selected' : '' ?>><?= View::e($amsva_group_row['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="amsva-btn amsva-btn-outline amsva-btn-sm"><i class="bi bi-funnel"></i> Filter</button>
        <?php if ($amsva_search !== '' || (int) $amsva_group > 0): ?><a class="amsva-btn amsva-btn-outline amsva-btn-sm" data-amsva-live-clear href="<?= View::e($amsva_base) ?>"><i class="bi bi-x-lg"></i> Clear</a><?php endif; ?>
    </form>

    <div data-amsva-live-status role="status" aria-live="polite"></div>
    <div data-amsva-live-results>
    <div class="amsva-datagrid-wrap">
        <table class="amsva-datagrid">
            <thead>
                <tr>
                    <th scope="col" style="width:38px"><input type="checkbox" data-amsva-select-all aria-label="Select all customers"></th>
                    <th scope="col">ID</th>
                    <th scope="col">Customer</th>
                    <th scope="col">Group</th>
                    <th scope="col">Phone</th>
                    <th scope="col" class="text-center">Orders</th>
                    <th scope="col" class="text-end">Total Spent</th>
                    <th scope="col">Registered</th>
                    <th scope="col" class="amsva-cell-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (($amsva_customers ?? []) as $amsva_customer): ?>
                    <tr>
                        <td><input type="checkbox" data-amsva-row-check value="<?= (int) $amsva_customer['id'] ?>" aria-label="Select customer <?= (int) $amsva_customer['id'] ?>"></td>
                        <td class="amsva-cell-muted"><?= (int) $amsva_customer['id'] ?></td>
                        <td>
                            <div class="amsva-cell-product">
                                <span class="amsva-user-avatar"><?= View::e(Helper::initials((string) $amsva_customer['first_name'], (string) $amsva_customer['last_name'])) ?></span>
                                <div style="min-width:0">
                                    <a class="amsva-cell-strong d-block text-truncate" href="<?= View::e($amsva_base . '/view/' . (int) $amsva_customer['id']) ?>"><?= View::e(trim($amsva_customer['first_name'] . ' ' . $amsva_customer['last_name'])) ?></a>
                                    <span class="amsva-cell-muted"><?= View::e($amsva_customer['email']) ?></span>
                                </div>
                            </div>
                        </td>
                        <td><span class="amsva-badge amsva-badge--info"><?= View::e($amsva_customer['amsva_group_name'] ?? 'General') ?></span></td>
                        <td class="amsva-cell-muted"><?= View::e((string) ($amsva_customer['phone'] ?? '')) ?></td>
                        <td class="text-center"><?= (int) $amsva_customer['amsva_orders_count'] ?></td>
                        <td class="text-end amsva-cell-money"><?= View::e(Helper::money((float) $amsva_customer['amsva_total_spent'])) ?></td>
                        <td class="amsva-cell-muted"><?= View::e(Helper::date($amsva_customer['created_at'] ?? null, 'd M Y')) ?></td>
                        <td class="amsva-cell-actions">
                            <div class="amsva-row-actions">
                                <a class="amsva-row-action" title="View" href="<?= View::e($amsva_base . '/view/' . (int) $amsva_customer['id']) ?>"><i class="bi bi-eye"></i></a>
                                <a class="amsva-row-action" title="Send e-mail" href="mailto:<?= View::e($amsva_customer['email']) ?>"><i class="bi bi-envelope"></i></a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($amsva_customers ?? []) === 0): ?>
                    <tr><td colspan="9"><div class="amsva-empty"><i class="bi bi-people"></i><h4>No customers found</h4><p>Registered customers will appear here.</p></div></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="px-3 py-3" style="border-top:1px solid var(--amsva-border)">
        <?= View::make('admin/partials/pagination', ['amsva_pagination' => $amsva_pagination ?? null]) ?>
    </div>
    </div>
</div>
