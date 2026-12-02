<?php
/**
 * AMSVA Marketplace — Product card (grid + list).
 *
 * @var array    $amsva_product
 * @var array    $amsva_ratings        ratings keyed by product id
 * @var string   $amsva_mode           "grid" or "list"
 * @var array    $amsva_wishlist_ids
 * @var array    $amsva_compare_ids
 * @var string   $amsva_base_url
 */

$amsva_product_id = (int) $amsva_product['id'];
$amsva_mode       = $amsva_mode ?? 'grid';
$amsva_rating     = $amsva_ratings[$amsva_product_id] ?? ['average' => 0, 'total' => 0];
$amsva_image      = Catalog::productMainImage($amsva_product_id);
$amsva_final      = Catalog::finalPrice($amsva_product);
$amsva_regular    = (float) ($amsva_product['price'] ?? 0);
$amsva_on_sale    = Catalog::onSale($amsva_product);
$amsva_discount   = Catalog::discountPercent($amsva_product);
$amsva_qty        = Catalog::productQty($amsva_product_id);
$amsva_url        = ($amsva_base_url ?? Helper::url('/')) . ltrim('/' . $amsva_product['slug'], '/');
$amsva_is_simple  = ($amsva_product['type'] ?? 'simple') === 'simple';
$amsva_compare_ids = $amsva_compare_ids ?? [];
$amsva_wishlist_ids = $amsva_wishlist_ids ?? [];
?>
<article class="amsva-product-card <?= $amsva_mode === 'list' ? 'is-list' : '' ?>">
    <div class="amsva-product-media">
        <a class="amsva-product-image" href="<?= View::e($amsva_url) ?>" aria-label="<?= View::e($amsva_product['name']) ?>">
            <img src="<?= View::e(Helper::upload($amsva_image, 'img/placeholder.png')) ?>"
                 alt="<?= View::e($amsva_product['name']) ?>" loading="lazy" width="600" height="600">
        </a>

        <div class="amsva-product-media-details">
            <div class="amsva-product-badges">
                <?php if ($amsva_on_sale): ?>
                    <span class="amsva-badge-sale">Sale<?php if ($amsva_discount > 0): ?> −<?= (int) $amsva_discount ?>%<?php endif; ?></span>
                <?php elseif (! empty($amsva_product['new'])): ?>
                    <span class="amsva-badge-new">New</span>
                <?php endif; ?>

                <?php if (! empty($amsva_product['featured'])): ?>
                    <span class="amsva-badge-new amsva-badge-featured">Featured</span>
                <?php endif; ?>
            </div>

            <div class="amsva-product-actions">
                <button type="button" class="amsva-icon-btn <?= in_array($amsva_product_id, $amsva_wishlist_ids, true) ? 'is-active' : '' ?>"
                        data-amsva-wishlist="<?= $amsva_product_id ?>" aria-label="Add to wishlist">
                    <i class="bi <?= in_array($amsva_product_id, $amsva_wishlist_ids, true) ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
                </button>
                <button type="button" class="amsva-icon-btn" data-amsva-compare="<?= $amsva_product_id ?>" aria-label="Add to compare">
                    <i class="bi bi-arrow-left-right"></i>
                </button>
                <button type="button" class="amsva-icon-btn" aria-label="Quick view" onclick="window.location.href='<?= View::e($amsva_url) ?>'">
                    <i class="bi bi-eye"></i>
                </button>
            </div>

        </div>
    </div>

    <div class="amsva-product-body">
        <?php if (($amsva_rating['total'] ?? 0) > 0): ?>
            <span class="amsva-product-rating">
                <i class="bi bi-star-fill" style="color:#F5B301"></i>
                <?= View::e(number_format((float) $amsva_rating['average'], 1)) ?>
                <span class="text-muted">(<?= (int) $amsva_rating['total'] ?>)</span>
            </span>
        <?php else: ?>
            <span class="amsva-product-rating amsva-card-placeholder" aria-hidden="true">&nbsp;</span>
        <?php endif; ?>
        <div class="amsva-product-sku"><?= View::e($amsva_product['sku']) ?></div>
        <h3 class="amsva-product-name">
            <a href="<?= View::e($amsva_url) ?>"><?= View::e($amsva_product['name']) ?></a>
        </h3>

        <?php if ($amsva_mode === 'list'): ?>
            <p class="amsva-product-desc"><?= View::e(Helper::limit((string) ($amsva_product['short_description'] ?? ''), 150)) ?></p>
        <?php endif; ?>

        <?php if ($amsva_qty <= 0): ?>
            <div class="amsva-stock-out">Out of stock</div>
        <?php else: ?>
            <div class="amsva-stock-out amsva-card-placeholder" aria-hidden="true">&nbsp;</div>
        <?php endif; ?>

        <div class="amsva-product-price">
            <span class="amsva-now"><?= View::e(Helper::money($amsva_final)) ?></span>
            <?php if ($amsva_on_sale && $amsva_regular > $amsva_final): ?>
                <span class="amsva-was amsva-price-old"><?= View::e(Helper::money($amsva_regular)) ?></span>
            <?php endif; ?>
        </div>

        <?php if ($amsva_is_simple && $amsva_qty > 0): ?>
            <form class="mt-2" data-amsva-add-to-cart data-amsva-product-id="<?= $amsva_product_id ?>">
                <?= Auth::csrfField() ?>
                <button type="submit" class="btn btn-amsva-outline btn-amsva-sm w-100">
                    <i class="bi bi-bag-plus"></i> Add to Cart
                </button>
            </form>
        <?php elseif ($amsva_qty > 0): ?>
            <a href="<?= View::e($amsva_url) ?>" class="btn btn-amsva-outline btn-amsva-sm w-100 mt-2">
                <i class="bi bi-sliders"></i> Select Options
            </a>
        <?php else: ?>
            <a href="<?= View::e($amsva_url) ?>" class="btn btn-amsva-outline btn-amsva-sm w-100 mt-2 disabled">Unavailable</a>
        <?php endif; ?>
    </div>
</article>
