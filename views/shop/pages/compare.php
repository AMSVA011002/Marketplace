<?php
/**
 * AMSVA Marketplace — Product comparison.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_products            each row has amsva_attributes (code => value) + amsva_image
 * @var array  $amsva_attribute_codes     code => human label
 * @var array  $amsva_ratings
 */
$amsva_products = $amsva_products ?? [];
$amsva_attribute_codes = $amsva_attribute_codes ?? [];

$amsva_cell = static function (mixed $amsva_value): string {
    if (is_array($amsva_value)) {
        return $amsva_value === [] ? '—' : View::e(implode(', ', $amsva_value));
    }

    $amsva_value = trim((string) $amsva_value);

    return $amsva_value === '' ? '—' : View::e($amsva_value);
};
?>
<?= View::make('shop/partials/breadcrumbs', [
    'amsva_base_url' => $amsva_base_url,
    'amsva_trail'    => [['name' => 'Compare Products', 'slug' => '']],
]) ?>

<section class="amsva-section amsva-section--tight">
    <div class="amsva-container">
        <div class="d-flex align-items-end justify-content-between gap-3 mb-4 flex-wrap">
            <h1 class="amsva-heading mb-0">Compare Products</h1>
            <span class="text-muted"><?= count($amsva_products) ?> item(s) in comparison</span>
        </div>

        <?php if (count($amsva_products) === 0): ?>
            <div class="amsva-empty">
                <i class="bi bi-arrow-left-right"></i>
                <h3>Your comparison list is empty</h3>
                <p>Add products to compare their features side by side.</p>
                <a class="btn btn-amsva-primary" href="<?= View::e($amsva_base_url) ?>">Browse Products</a>
            </div>
        <?php else: ?>
            <div class="amsva-panel p-0">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle amsva-compare-table mb-0">
                        <tbody>
                            <tr>
                                <th scope="row" class="amsva-compare-label">Product</th>
                                <?php foreach ($amsva_products as $amsva_product): ?>
                                    <td class="amsva-compare-cell">
                                        <form method="post" action="<?= View::e($amsva_base_url) ?>compare/remove/<?= (int) $amsva_product['id'] ?>" class="amsva-compare-remove">
                                            <?= Auth::csrfField() ?>
                                            <button type="submit" class="amsva-remove-btn" aria-label="Remove from compare"><i class="bi bi-x-lg"></i></button>
                                        </form>
                                        <a href="<?= View::e($amsva_base_url . $amsva_product['slug']) ?>">
                                            <img src="<?= View::e(Helper::upload((string) $amsva_product['amsva_image'], 'img/placeholder.png')) ?>"
                                                 alt="<?= View::e($amsva_product['name']) ?>" width="160" height="160" loading="lazy">
                                        </a>
                                        <a class="amsva-compare-name" href="<?= View::e($amsva_base_url . $amsva_product['slug']) ?>"><?= View::e($amsva_product['name']) ?></a>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <th scope="row" class="amsva-compare-label">Price</th>
                                <?php foreach ($amsva_products as $amsva_product): ?>
                                    <td class="amsva-compare-cell">
                                        <span class="amsva-price"><?= View::e(Helper::money(Catalog::finalPrice($amsva_product))) ?></span>
                                        <?php if (Catalog::onSale($amsva_product)): ?>
                                            <span class="amsva-price-old ms-2"><?= View::e(Helper::money((float) $amsva_product['price'])) ?></span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <th scope="row" class="amsva-compare-label">SKU</th>
                                <?php foreach ($amsva_products as $amsva_product): ?>
                                    <td class="amsva-compare-cell"><?= View::e($amsva_product['sku']) ?></td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <th scope="row" class="amsva-compare-label">Rating</th>
                                <?php foreach ($amsva_products as $amsva_product): ?>
                                    <?php $amsva_rating = $amsva_ratings[(int) $amsva_product['id']] ?? ['average' => 0, 'total' => 0]; ?>
                                    <td class="amsva-compare-cell">
                                        <span class="amsva-stars">
                                            <?php for ($amsva_star = 1; $amsva_star <= 5; $amsva_star++): ?>
                                                <i class="bi bi-star-fill" style="<?= $amsva_star <= round((float) $amsva_rating['average']) ? '' : 'color:#D1D5DB' ?>"></i>
                                            <?php endfor; ?>
                                        </span>
                                        <span class="small text-muted">(<?= (int) $amsva_rating['total'] ?>)</span>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <th scope="row" class="amsva-compare-label">Availability</th>
                                <?php foreach ($amsva_products as $amsva_product): ?>
                                    <td class="amsva-compare-cell">
                                        <?php if (Catalog::productQty((int) $amsva_product['id']) > 0): ?>
                                            <span class="text-success">In stock</span>
                                        <?php else: ?>
                                            <span class="text-danger">Out of stock</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <th scope="row" class="amsva-compare-label">Description</th>
                                <?php foreach ($amsva_products as $amsva_product): ?>
                                    <td class="amsva-compare-cell small text-muted"><?= View::e(Helper::limit((string) $amsva_product['short_description'], 160)) ?></td>
                                <?php endforeach; ?>
                            </tr>

                            <?php foreach ($amsva_attribute_codes as $amsva_code => $amsva_label): ?>
                                <tr>
                                    <th scope="row" class="amsva-compare-label"><?= View::e($amsva_label) ?></th>
                                    <?php foreach ($amsva_products as $amsva_product): ?>
                                        <td class="amsva-compare-cell"><?= $amsva_cell($amsva_product['amsva_attributes'][$amsva_code] ?? '') ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>

                            <tr>
                                <th scope="row" class="amsva-compare-label"></th>
                                <?php foreach ($amsva_products as $amsva_product): ?>
                                    <td class="amsva-compare-cell">
                                        <form data-amsva-add-to-cart data-amsva-product-id="<?= (int) $amsva_product['id'] ?>" class="d-inline">
                                            <?= Auth::csrfField() ?>
                                            <?php if (($amsva_product['type'] ?? 'simple') === 'simple'): ?>
                                                <button type="submit" class="btn btn-amsva-primary btn-amsva-sm"><i class="bi bi-bag-plus"></i> Add to Cart</button>
                                            <?php else: ?>
                                                <a class="btn btn-amsva-outline btn-amsva-sm" href="<?= View::e($amsva_base_url . $amsva_product['slug']) ?>"><i class="bi bi-sliders"></i> Select Options</a>
                                            <?php endif; ?>
                                        </form>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
