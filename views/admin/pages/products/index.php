<?php
/**
 * AMSVA Marketplace — Admin products datagrid.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_products
 * @var int    $amsva_total
 * @var string $amsva_search
 * @var string $amsva_type
 * @var string $amsva_status
 * @var array  $amsva_pagination
 */

$amsva_base_url = $amsva_base_url ?? Helper::url('/');
$amsva_base     = $amsva_base_url . 'admin/catalog/products';
$amsva_types    = ['simple' => 'Simple', 'configurable' => 'Configurable', 'virtual' => 'Virtual', 'downloadable' => 'Downloadable', 'grouped' => 'Grouped', 'bundle' => 'Bundle'];
?>
<?= View::make('admin/partials/page-head', [
    'amsva_page_title'  => 'Products',
    'amsva_page_sub'    => number_format((float) $amsva_total) . ' product(s) found',
    'amsva_page_actions' => '<a class="amsva-btn amsva-btn-outline amsva-btn-sm" href="' . View::e($amsva_base_url . 'admin/export/products') . '"><i class="bi bi-download"></i> Export CSV</a>'
        . '<a class="amsva-btn amsva-btn-primary amsva-btn-sm" href="' . View::e($amsva_base . '/create') . '"><i class="bi bi-plus-lg"></i> Create Product</a>',
]) ?>

<div class="amsva-card" data-amsva-live-grid>
    <form class="amsva-datagrid-toolbar" data-amsva-live-form method="get" action="<?= View::e($amsva_base) ?>">
        <label class="amsva-check"><input type="checkbox" data-amsva-select-all aria-label="Select all"> Select all</label>
        <div class="amsva-spacer"></div>
        <label class="visually-hidden" for="amsvaProductSearch">Search</label>
        <input class="amsva-input" type="search" maxlength="191" id="amsvaProductSearch" name="search" value="<?= View::e($amsva_search) ?>" placeholder="Search by name or SKU…">
        <label class="visually-hidden" for="amsvaProductType">Type</label>
        <select class="amsva-select" id="amsvaProductType" name="type">
            <option value="">All types</option>
            <?php foreach ($amsva_types as $amsva_key => $amsva_label): ?>
                <option value="<?= View::e($amsva_key) ?>" <?= $amsva_type === $amsva_key ? 'selected' : '' ?>><?= View::e($amsva_label) ?></option>
            <?php endforeach; ?>
        </select>
        <label class="visually-hidden" for="amsvaProductStatus">Status</label>
        <select class="amsva-select" id="amsvaProductStatus" name="status">
            <option value="">All statuses</option>
            <option value="1" <?= $amsva_status === '1' ? 'selected' : '' ?>>Enabled</option>
            <option value="0" <?= $amsva_status === '0' ? 'selected' : '' ?>>Disabled</option>
        </select>
        <button type="submit" class="amsva-btn amsva-btn-outline amsva-btn-sm"><i class="bi bi-funnel"></i> Filter</button>
        <?php if ($amsva_search !== '' || $amsva_type !== '' || $amsva_status !== ''): ?>
            <a class="amsva-btn amsva-btn-outline amsva-btn-sm" data-amsva-live-clear href="<?= View::e($amsva_base) ?>"><i class="bi bi-x-lg"></i> Clear</a>
        <?php endif; ?>
    </form>

    <div data-amsva-live-status role="status" aria-live="polite"></div>
    <div data-amsva-live-results>
    <div class="amsva-datagrid-wrap">
        <table class="amsva-datagrid">
            <thead>
                <tr>
                    <th scope="col" style="width:38px"><input type="checkbox" data-amsva-select-all aria-label="Select all products"></th>
                    <th scope="col">ID</th>
                    <th scope="col">Product</th>
                    <th scope="col">SKU</th>
                    <th scope="col" class="text-end">Price</th>
                    <th scope="col" class="text-center">Qty</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="amsva-cell-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (($amsva_products ?? []) as $amsva_product): ?>
                    <tr>
                        <td><input type="checkbox" data-amsva-row-check value="<?= (int) $amsva_product['id'] ?>" aria-label="Select product <?= (int) $amsva_product['id'] ?>"></td>
                        <td class="amsva-cell-muted"><?= (int) $amsva_product['id'] ?></td>
                        <td>
                            <div class="amsva-cell-product">
                                <img class="amsva-cell-thumb" src="<?= View::e(Helper::upload((string) ($amsva_product['amsva_image'] ?? ''), 'img/placeholder.png')) ?>" alt="" width="44" height="44">
                                <div style="min-width:0">
                                    <a class="amsva-cell-strong d-block text-truncate" href="<?= View::e($amsva_base . '/edit/' . (int) $amsva_product['id']) ?>"><?= View::e($amsva_product['name']) ?></a>
                                    <span class="amsva-cell-muted"><?= View::e($amsva_types[$amsva_product['type']] ?? ucfirst((string) $amsva_product['type'])) ?></span>
                                    <?php if (! empty($amsva_product['featured'])): ?><span class="badge bg-success ms-1" style="font-size:10px">Featured</span><?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td class="amsva-code" style="display:inline-block"><?= View::e($amsva_product['sku']) ?></td>
                        <td class="text-end amsva-cell-money">
                            <?= View::e(Helper::money((float) $amsva_product['price'])) ?>
                            <?php if ($amsva_product['special_price'] !== null): ?>
                                <div class="amsva-cell-muted">Special: <?= View::e(Helper::money((float) $amsva_product['special_price'])) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php $amsva_qty = (int) $amsva_product['amsva_qty']; ?>
                            <span class="amsva-badge <?= $amsva_qty === 0 ? 'amsva-badge--danger' : ($amsva_qty <= 10 ? 'amsva-badge--warning' : 'amsva-badge--success') ?>"><?= $amsva_qty ?></span>
                        </td>
                        <td>
                            <?php if ((int) $amsva_product['status'] === 1): ?>
                                <span class="amsva-badge amsva-badge--success">Enabled</span>
                            <?php else: ?>
                                <span class="amsva-badge amsva-badge--secondary">Disabled</span>
                            <?php endif; ?>
                        </td>
                        <td class="amsva-cell-actions">
                            <div class="amsva-row-actions">
                                <a class="amsva-row-action" title="Edit" href="<?= View::e($amsva_base . '/edit/' . (int) $amsva_product['id']) ?>"><i class="bi bi-pencil"></i></a>
                                <a class="amsva-row-action" title="View on storefront" target="_blank" rel="noopener" href="<?= View::e($amsva_base_url . $amsva_product['slug']) ?>"><i class="bi bi-eye"></i></a>
                                <form method="post" action="<?= View::e($amsva_base . '/delete/' . (int) $amsva_product['id']) ?>" data-amsva-confirm="Delete product &quot;<?= View::e($amsva_product['name']) ?>&quot;? This cannot be undone.">
                                    <?= Auth::csrfField() ?>
                                    <button type="submit" class="amsva-row-action is-danger" title="Delete"><i class="bi bi-trash3"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($amsva_products ?? []) === 0): ?>
                    <tr><td colspan="8"><div class="amsva-empty"><i class="bi bi-box-seam"></i><h4>No products found</h4><p>Try a different search or create a new product.</p></div></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="d-flex align-items-center gap-3 flex-wrap px-3 py-3" style="border-top:1px solid var(--amsva-border)">
        <button type="button" class="amsva-btn amsva-btn-outline amsva-btn-sm" data-amsva-bulk><i class="bi bi-check2-square"></i> Bulk Actions</button>
        <?= View::make('admin/partials/pagination', ['amsva_pagination' => $amsva_pagination ?? null]) ?>
    </div>
    </div>
</div>
