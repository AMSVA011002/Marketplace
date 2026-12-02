<?php
/**
 * AMSVA Marketplace — Admin categories tree.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_category_tree   flat list with amsva_depth
 * @var array  $amsva_product_counts  category id => product count
 */
$amsva_base_url = $amsva_base_url ?? Helper::url('/');
$amsva_base     = $amsva_base_url . 'admin/catalog/categories';
$amsva_product_counts = $amsva_product_counts ?? [];
?>
<?= View::make('admin/partials/page-head', [
    'amsva_page_title'  => 'Categories',
    'amsva_page_sub'    => count($amsva_category_tree ?? []) . ' categories',
    'amsva_page_actions' => '<a class="amsva-btn amsva-btn-primary amsva-btn-sm" href="' . View::e($amsva_base . '/create') . '"><i class="bi bi-plus-lg"></i> Create Category</a>',
]) ?>

<div class="amsva-card">
    <div class="amsva-datagrid-wrap">
        <table class="amsva-datagrid">
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Category Name</th>
                    <th scope="col">Slug</th>
                    <th scope="col">Display Mode</th>
                    <th scope="col" class="text-center">Products</th>
                    <th scope="col" class="text-center">Position</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="amsva-cell-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (($amsva_category_tree ?? []) as $amsva_category): ?>
                    <tr>
                        <td class="amsva-cell-muted"><?= (int) $amsva_category['id'] ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2" style="padding-left: <?= (int) $amsva_category['amsva_depth'] * 22 ?>px">
                                <?php if ((int) $amsva_category['amsva_depth'] > 0): ?><i class="bi bi-arrow-return-right" style="color:#9CA3AF;font-size:13px"></i><?php endif; ?>
                                <?php if (! empty($amsva_category['image'])): ?>
                                    <img class="amsva-cell-thumb" style="width:34px;height:34px" src="<?= View::e(Helper::upload((string) $amsva_category['image'], 'img/placeholder.png')) ?>" alt="" width="34" height="34">
                                <?php else: ?>
                                    <i class="bi bi-folder2" style="color:#9CA3AF;font-size:17px;width:34px;text-align:center"></i>
                                <?php endif; ?>
                                <a class="amsva-cell-strong" href="<?= View::e($amsva_base . '/edit/' . (int) $amsva_category['id']) ?>"><?= View::e($amsva_category['name']) ?></a>
                            </div>
                        </td>
                        <td class="amsva-code" style="display:inline-block"><?= View::e($amsva_category['slug']) ?></td>
                        <td class="amsva-cell-muted"><?= View::e(ucfirst(str_replace('_', ' ', (string) ($amsva_category['display_mode'] ?? '')))) ?></td>
                        <td class="text-center"><span class="amsva-badge amsva-badge--info"><?= (int) ($amsva_product_counts[(int) $amsva_category['id']] ?? 0) ?></span></td>
                        <td class="text-center amsva-cell-muted"><?= (int) $amsva_category['position'] ?></td>
                        <td>
                            <?php if ((int) $amsva_category['status'] === 1): ?><span class="amsva-badge amsva-badge--success">Enabled</span>
                            <?php else: ?><span class="amsva-badge amsva-badge--secondary">Disabled</span><?php endif; ?>
                        </td>
                        <td class="amsva-cell-actions">
                            <div class="amsva-row-actions">
                                <a class="amsva-row-action" title="Edit" href="<?= View::e($amsva_base . '/edit/' . (int) $amsva_category['id']) ?>"><i class="bi bi-pencil"></i></a>
                                <a class="amsva-row-action" title="View on storefront" target="_blank" rel="noopener" href="<?= View::e($amsva_base_url . 'category/' . $amsva_category['slug']) ?>"><i class="bi bi-eye"></i></a>
                                <form method="post" action="<?= View::e($amsva_base . '/delete/' . (int) $amsva_category['id']) ?>" data-amsva-confirm="Delete category &quot;<?= View::e($amsva_category['name']) ?>&quot;?">
                                    <?= Auth::csrfField() ?>
                                    <button type="submit" class="amsva-row-action is-danger" title="Delete"><i class="bi bi-trash3"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($amsva_category_tree ?? []) === 0): ?>
                    <tr><td colspan="8"><div class="amsva-empty"><i class="bi bi-folder2"></i><h4>No categories yet</h4><p>Create your first category to organise products.</p></div></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
