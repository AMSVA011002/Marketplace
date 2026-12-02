<?php
/**
 * AMSVA Marketplace — Customer wishlist.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_products
 * @var array  $amsva_ratings
 * @var array  $amsva_wishlist_ids
 * @var array  $amsva_customer
 */
$amsva_products = $amsva_products ?? [];
?>
<?= View::make('shop/partials/breadcrumbs', [
    'amsva_base_url' => $amsva_base_url,
    'amsva_trail'    => [['name' => 'My Account', 'slug' => ''], ['name' => 'Wishlist', 'slug' => '']],
]) ?>

<section class="amsva-section amsva-section--tight">
    <div class="amsva-container">
        <h1 class="amsva-heading mb-4">My Wishlist</h1>

        <div class="row g-4">
            <div class="col-lg-3">
                <?= View::make('shop/partials/account-nav', ['amsva_base_url' => $amsva_base_url, 'amsva_customer' => $amsva_customer ?? Auth::customer()]) ?>
            </div>

            <div class="col-lg-9">
                <?php if (count($amsva_products) === 0): ?>
                    <div class="amsva-panel">
                        <div class="amsva-empty amsva-empty--sm">
                            <i class="bi bi-heart"></i>
                            <h3>Your wishlist is empty</h3>
                            <p>Tap the heart on any product to save it for later.</p>
                            <a class="btn btn-amsva-primary btn-amsva-sm" href="<?= View::e($amsva_base_url) ?>">Browse Products</a>
                        </div>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-3"><?= count($amsva_products) ?> item(s)</p>
                    <div class="row g-3">
                        <?php foreach ($amsva_products as $amsva_product): ?>
                            <div class="col-6 col-md-4 col-xl-3">
                                <?= View::make('shop/partials/product-card', [
                                    'amsva_base_url'     => $amsva_base_url,
                                    'amsva_product'      => $amsva_product,
                                    'amsva_ratings'      => $amsva_ratings ?? [],
                                    'amsva_mode'         => 'grid',
                                    'amsva_wishlist_ids' => $amsva_wishlist_ids ?? [],
                                ]) ?>
                                <form method="post" action="<?= View::e($amsva_base_url . 'wishlist/remove/' . (int) $amsva_product['id']) ?>" class="text-center mt-2" data-amsva-confirm="Remove this product from your wishlist?">
                                    <?= Auth::csrfField() ?>
                                    <button type="submit" class="amsva-remove-btn"><i class="bi bi-trash3"></i> Remove</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
