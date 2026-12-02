<?php
/**
 * AMSVA Marketplace — Product detail page.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_product
 * @var int    $amsva_product_id
 * @var array  $amsva_images
 * @var array  $amsva_categories
 * @var int    $amsva_qty
 * @var float  $amsva_price
 * @var float  $amsva_regular_price
 * @var int    $amsva_discount_percent
 * @var bool   $amsva_on_sale
 * @var array  $amsva_variants
 * @var array  $amsva_super_attributes
 * @var array  $amsva_review_summary
 * @var array  $amsva_reviews
 * @var array  $amsva_related
 * @var array  $amsva_featured
 * @var array  $amsva_ratings
 * @var bool   $amsva_in_wishlist
 * @var bool   $amsva_in_compare
 * @var bool   $amsva_can_review
 */

$amsva_attribute_values = Catalog::productAttributeValues($amsva_product_id);
$amsva_compare_attributes = [];

foreach (Catalog::attributes() as $amsva_attribute) {
    if (! empty($amsva_attribute['is_visible_on_front']) && isset($amsva_attribute_values[$amsva_attribute['code']])) {
        $amsva_compare_attributes[] = [
            'label' => (string) $amsva_attribute['admin_name'],
            'value' => $amsva_attribute_values[$amsva_attribute['code']],
        ];
    }
}

$amsva_variant_json = [];
foreach (($amsva_variants ?? []) as $amsva_variant) {
    $amsva_variant_json[] = [
        'id'                => (int) $amsva_variant['product']['id'],
        'name'              => (string) $amsva_variant['product']['name'],
        'sku'               => (string) $amsva_variant['product']['sku'],
        'values'            => $amsva_variant['values'],
        'qty'               => (int) $amsva_variant['qty'],
        'in_stock'          => (bool) $amsva_variant['in_stock'],
        'price'             => (float) $amsva_variant['price'],
        'formatted_price'   => Helper::money($amsva_variant['price']),
        'formatted_regular' => Helper::money((float) ($amsva_variant['product']['price'] ?? 0)),
        'discount_percent'  => Catalog::discountPercent($amsva_variant['product']),
        'image'             => (string) $amsva_variant['image'],
    ];
}

$amsva_category = $amsva_categories[0] ?? null;
$amsva_breadcrumbs = [['name' => 'Home', 'slug' => '']];

if ($amsva_category !== null) {
    foreach (Catalog::categoryTrail((int) $amsva_category['id']) as $amsva_crumb) {
        $amsva_breadcrumbs[] = ['name' => (string) $amsva_crumb['name'], 'slug' => (string) $amsva_crumb['slug']];
    }
}

$amsva_breadcrumbs[] = ['name' => (string) $amsva_product['name'], 'slug' => ''];
$amsva_card_args = [
    'amsva_base_url'     => $amsva_base_url,
    'amsva_ratings'      => $amsva_ratings,
    'amsva_wishlist_ids' => $amsva_in_wishlist ? [$amsva_product_id] : [],
    'amsva_compare_ids'  => $amsva_in_compare ? [$amsva_product_id] : [],
];
?>
<?= View::make('shop/partials/breadcrumbs', ['amsva_base_url' => $amsva_base_url, 'amsva_trail' => $amsva_breadcrumbs]) ?>

<section class="amsva-section amsva-section--tight">
    <div class="amsva-container">
        <div class="amsva-pdp">
            <!-- Gallery -->
            <div>
                <div class="amsva-gallery-main">
                    <img data-amsva-gallery-main
                         src="<?= View::e(Helper::upload(Catalog::productMainImage($amsva_product_id), 'img/placeholder.png')) ?>"
                         alt="<?= View::e($amsva_product['name']) ?>" width="800" height="800" id="amsvaMainImage">
                </div>

                <?php if (count($amsva_images) > 1): ?>
                    <div class="amsva-gallery-thumbs">
                        <?php foreach ($amsva_images as $amsva_index => $amsva_image): ?>
                            <button type="button" class="amsva-gallery-thumb <?= $amsva_index === 0 ? 'is-active' : '' ?>"
                                    data-amsva-gallery-thumb="<?= View::e(Helper::upload((string) $amsva_image['path'], 'img/placeholder.png')) ?>"
                                    aria-label="View image <?= $amsva_index + 1 ?>">
                                <img src="<?= View::e(Helper::upload((string) $amsva_image['path'], 'img/placeholder.png')) ?>"
                                     alt="" loading="lazy" width="164" height="164">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Summary -->
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <?php if ($amsva_on_sale): ?>
                        <span class="amsva-badge-sale">Sale<?php if ($amsva_discount_percent > 0): ?> −<?= (int) $amsva_discount_percent ?>%<?php endif; ?></span>
                    <?php elseif (! empty($amsva_product['new'])): ?>
                        <span class="amsva-badge-new">New</span>
                    <?php endif; ?>
                    <?php if (! empty($amsva_product['featured'])): ?>
                        <span class="amsva-badge-new" style="background:#40994A">Featured</span>
                    <?php endif; ?>
                    <span class="amsva-product-sku mb-0">SKU: <?= View::e($amsva_product['sku']) ?></span>
                </div>

                <h1 class="amsva-pdp-name"><?= View::e($amsva_product['name']) ?></h1>
                <?php if (! empty($amsva_brand)): ?><p class="text-muted">Brand: <?= View::e($amsva_brand['name']) ?></p><?php endif; ?>

                <div class="amsva-pdp-meta">
                    <span class="amsva-stars">
                        <?php for ($amsva_star = 1; $amsva_star <= 5; $amsva_star++): ?>
                            <i class="bi bi-star-fill" style="<?= $amsva_star <= round((float) ($amsva_review_summary['average'] ?? 0)) ? '' : 'color:#D1D5DB' ?>"></i>
                        <?php endfor; ?>
                    </span>
                    <a href="#amsva-tab-reviews">
                        <?= View::e(number_format((float) ($amsva_review_summary['average'] ?? 0), 1)) ?>
                        (<?= (int) ($amsva_review_summary['total'] ?? 0) ?> reviews)
                    </a>
                    <?php if ($amsva_category !== null): ?>
                        <span class="amsva-divider-vr">|</span>
                        <span>Category: <a href="<?= View::e($amsva_base_url . 'category/' . $amsva_category['slug']) ?>"><?= View::e($amsva_category['name']) ?></a></span>
                    <?php endif; ?>
                </div>

                <div class="amsva-pdp-price">
                    <span class="amsva-now" data-amsva-price><?= View::e(Helper::money($amsva_price)) ?></span>
                    <?php if ($amsva_on_sale): ?>
                        <span class="amsva-was amsva-price-old" data-amsva-regular-price><?= View::e(Helper::money($amsva_regular_price)) ?></span>
                        <?php if ($amsva_discount_percent > 0): ?>
                            <span class="amsva-off" data-amsva-discount-badge>−<?= (int) $amsva_discount_percent ?>%</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="amsva-was amsva-price-old" data-amsva-regular-price style="display:none"></span>
                    <?php endif; ?>
                </div>

                <p class="amsva-pdp-short"><?= View::e($amsva_product['short_description']) ?></p>

                <!-- Variant selectors -->
                <?php if (count($amsva_super_attributes) > 0): ?>
                    <?php foreach ($amsva_super_attributes as $amsva_attribute): ?>
                        <div class="amsva-option-block">
                            <div class="amsva-option-label">
                                <?= View::e($amsva_attribute['admin_name']) ?>
                                <span data-amsva-chosen="<?= View::e($amsva_attribute['code']) ?>"></span>
                            </div>
                            <div class="amsva-swatches">
                                <?php foreach (($amsva_attribute['amsva_options'] ?? []) as $amsva_option): ?>
                                    <button type="button"
                                            class="amsva-swatch <?= ($amsva_attribute['swatch_type'] ?? '') === 'color' ? 'amsva-swatch--color' : '' ?>"
                                            data-amsva-swatch="<?= View::e($amsva_attribute['code']) ?>"
                                            data-amsva-value="<?= View::e($amsva_option) ?>"
                                            aria-label="<?= View::e($amsva_option) ?>"><?= View::e($amsva_option) ?></button>
                                <?php endforeach; ?>
                            </div>
                            <label class="visually-hidden" for="amsvaOption<?= View::e(ucfirst($amsva_attribute['code'])) ?>">
                                <?= View::e($amsva_attribute['admin_name']) ?>
                            </label>
                            <select class="visually-hidden" id="amsvaOption<?= View::e(ucfirst($amsva_attribute['code'])) ?>"
                                    data-amsva-option="<?= View::e($amsva_attribute['code']) ?>" required>
                                <option value="">Choose <?= View::e($amsva_attribute['admin_name']) ?></option>
                                <?php foreach (($amsva_attribute['amsva_options'] ?? []) as $amsva_option): ?>
                                    <option value="<?= View::e($amsva_option) ?>"><?= View::e($amsva_option) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endforeach; ?>

                    <div class="amsva-stock-note" data-amsva-stock>
                        <i class="bi bi-info-circle"></i> Select all options to see availability
                    </div>
                    <script type="application/json" id="amsva-variants"><?= json_encode($amsva_variant_json, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?></script>
                    <span class="visually-hidden" data-amsva-missing-options></span>
                <?php else: ?>
                    <div class="amsva-stock-note <?= $amsva_qty <= 0 ? 'is-out' : '' ?>" data-amsva-stock>
                        <?php if ($amsva_qty > 0): ?>
                            <i class="bi bi-check-circle-fill"></i> In stock — <?= (int) $amsva_qty ?> available
                        <?php else: ?>
                            <i class="bi bi-x-circle-fill"></i> Out of stock
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Add to cart -->
                <form data-amsva-add-to-cart data-amsva-product-id="<?= $amsva_product_id ?>" data-amsva-validate>
                    <?= Auth::csrfField() ?>

                    <?php if (count($amsva_super_attributes) > 0): ?>
                        <input type="hidden" name="product_id" value="<?= $amsva_product_id ?>">
                    <?php endif; ?>

                    <div class="amsva-pdp-actions">
                        <div class="amsva-qty">
                            <button type="button" data-amsva-step="down" aria-label="Decrease quantity">−</button>
                            <label class="visually-hidden" for="amsvaQty">Quantity</label>
                            <input type="number" id="amsvaQty" name="qty" data-amsva-qty value="1" min="1"
                                   max="<?= max(1, (int) $amsva_qty) ?>" inputmode="numeric">
                            <button type="button" data-amsva-step="up" aria-label="Increase quantity">+</button>
                        </div>

                        <button type="submit" class="btn btn-amsva-primary flex-grow-1" style="max-width:280px" <?= $amsva_qty <= 0 && count($amsva_super_attributes) === 0 ? 'disabled' : '' ?>>
                            <i class="bi bi-bag-plus me-2"></i>Add to Cart
                        </button>

                        <button type="button" class="amsva-icon-btn <?= $amsva_in_wishlist ? 'is-active' : '' ?>"
                                data-amsva-wishlist="<?= $amsva_product_id ?>" aria-label="Add to wishlist" title="Add to wishlist">
                            <i class="bi <?= $amsva_in_wishlist ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
                        </button>
                        <button type="button" class="amsva-icon-btn" data-amsva-compare="<?= $amsva_product_id ?>"
                                aria-label="Add to compare" title="Add to compare">
                            <i class="bi bi-arrow-left-right"></i>
                        </button>
                    </div>
                </form>

                <div class="amsva-pdp-perks">
                    <div class="amsva-perk"><i class="bi bi-truck"></i><span>Free shipping over <?= View::e(Helper::money(Config::get('shipping.free_shipping_subtotal', 0))) ?></span></div>
                    <div class="amsva-perk"><i class="bi bi-arrow-counterclockwise"></i><span>30 day hassle-free returns</span></div>
                    <div class="amsva-perk"><i class="bi bi-shield-check"></i><span>Secure checkout &amp; genuine warranty</span></div>
                    <div class="amsva-perk"><i class="bi bi-headset"></i><span>24/7 customer support</span></div>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="mt-5">
            <div class="amsva-tabs" role="tablist">
                <button class="amsva-tab is-active" type="button" data-amsva-shop-tab="description" data-amsva-shop-pane="description">Description</button>
                <button class="amsva-tab" type="button" data-amsva-shop-tab="reviews" data-amsva-shop-pane="reviews">
                    Reviews (<?= (int) ($amsva_review_summary['total'] ?? 0) ?>)
                </button>
                <button class="amsva-tab" type="button" data-amsva-shop-tab="info" data-amsva-shop-pane="info">Additional Information</button>
                <button class="amsva-tab" type="button" data-amsva-shop-tab="shipping" data-amsva-shop-pane="shipping">Shipping &amp; Returns</button>
            </div>

            <div class="amsva-tab-content">
                <div data-amsva-shop-content="description">
                    <?= (string) $amsva_product['description'] /* trusted CMS-like content */ ?>
                </div>

                <div data-amsva-shop-content="reviews" id="amsva-tab-reviews" hidden>
                    <div class="amsva-review-summary">
                        <div class="amsva-review-big">
                            <div class="amsva-score"><?= View::e(number_format((float) ($amsva_review_summary['average'] ?? 0), 1)) ?></div>
                            <div class="amsva-of">out of 5</div>
                            <div class="amsva-stars mt-1">
                                <?php for ($amsva_star = 1; $amsva_star <= 5; $amsva_star++): ?>
                                    <i class="bi bi-star-fill" style="<?= $amsva_star <= round((float) ($amsva_review_summary['average'] ?? 0)) ? '' : 'color:#D1D5DB' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <div class="amsva-of mt-1">Based on <?= (int) ($amsva_review_summary['total'] ?? 0) ?> reviews</div>
                        </div>

                        <div class="amsva-review-bars">
                            <?php foreach ([5, 4, 3, 2, 1] as $amsva_star): ?>
                                <?php $amsva_count = (int) ($amsva_review_summary['breakdown'][$amsva_star] ?? 0); ?>
                                <?php $amsva_percent = ($amsva_review_summary['total'] ?? 0) > 0 ? ($amsva_count / $amsva_review_summary['total']) * 100 : 0; ?>
                                <div class="amsva-review-bar">
                                    <span style="width:32px"><?= $amsva_star ?> ★</span>
                                    <span class="amsva-track"><span class="amsva-fill" style="width:<?= (int) $amsva_percent ?>%"></span></span>
                                    <span style="width:26px;text-align:right"><?= $amsva_count ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php if ($amsva_can_review): ?>
                        <form method="post" action="<?= View::e($amsva_base_url) ?>review" class="mb-4" data-amsva-validate>
                            <?= Auth::csrfField() ?>
                            <input type="hidden" name="product_id" value="<?= $amsva_product_id ?>">
                            <h4 class="mb-3" style="color:#060C3B">Write a Review</h4>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-amsva-label" for="amsvaReviewRating">Your Rating <span class="text-danger">*</span></label>
                                    <div class="amsva-stars" data-amsva-star-picker style="font-size:20px">
                                        <input type="hidden" name="rating" value="5">
                                        <?php for ($amsva_star = 1; $amsva_star <= 5; $amsva_star++): ?>
                                            <i class="bi bi-star-fill text-warning" data-amsva-star="<?= $amsva_star ?>" role="button" tabindex="0" aria-label="<?= $amsva_star ?> star"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-amsva-label" for="amsvaReviewTitle">Review Title <span class="text-danger">*</span></label>
                                    <input class="form-amsva-control" type="text" id="amsvaReviewTitle" name="title" maxlength="191" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-amsva-label" for="amsvaReviewComment">Your Review <span class="text-danger">*</span></label>
                                    <textarea class="form-amsva-control" id="amsvaReviewComment" name="comment" required></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-amsva-primary btn-amsva-sm">Submit Review</button>
                                </div>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="amsva-alert amsva-alert--info">
                            <a href="<?= View::e($amsva_base_url) ?>customer/login">Sign in</a> to write a review for this product.
                        </div>
                    <?php endif; ?>

                    <?php if (count($amsva_reviews) === 0): ?>
                        <p class="text-muted">No reviews yet. Be the first to review this product.</p>
                    <?php else: ?>
                        <?php foreach ($amsva_reviews as $amsva_review): ?>
                            <div class="amsva-review">
                                <div class="amsva-review-head">
                                    <span class="amsva-avatar"><?= View::e(Helper::initials((string) ($amsva_review['first_name'] ?: substr((string) $amsva_review['name'], 0, 1)))) ?></span>
                                    <div>
                                        <div class="amsva-review-title"><?= View::e($amsva_review['title']) ?></div>
                                        <div class="amsva-review-meta">
                                            By <?= View::e($amsva_review['name']) ?> · <?= View::e(Helper::day($amsva_review['created_at'])) ?>
                                        </div>
                                    </div>
                                    <span class="amsva-stars ms-auto">
                                        <?php for ($amsva_star = 1; $amsva_star <= 5; $amsva_star++): ?>
                                            <i class="bi bi-star-fill" style="<?= $amsva_star <= (int) $amsva_review['rating'] ? '' : 'color:#D1D5DB' ?>"></i>
                                        <?php endfor; ?>
                                    </span>
                                </div>
                                <div class="amsva-review-body"><?= nl2br(View::e($amsva_review['comment'])) ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div data-amsva-shop-content="info" hidden>
                    <table class="table table-sm" style="max-width:640px">
                        <tbody>
                            <tr><th style="width:38%">SKU</th><td><?= View::e($amsva_product['sku']) ?></td></tr>
                            <tr><th>Product Type</th><td><?= View::e(ucfirst(str_replace('_', ' ', (string) $amsva_product['type']))) ?></td></tr>
                            <tr><th>Weight</th><td><?= View::e(rtrim(rtrim(number_format((float) $amsva_product['weight'], 3), '0'), '.')) ?> <?= View::e((string) Config::get('store.weight_unit', 'kg')) ?></td></tr>
                            <?php if ((float) $amsva_product['width'] > 0): ?>
                                <tr><th>Dimensions</th>
                                    <td><?= View::e(number_format((float) $amsva_product['width'], 1)) ?> × <?= View::e(number_format((float) $amsva_product['height'], 1)) ?> × <?= View::e(number_format((float) $amsva_product['depth'], 1)) ?> cm</td></tr>
                            <?php endif; ?>
                            <tr><th>Availability</th>
                                <td><?= $amsva_qty > 0 ? '<span class="text-success">In stock (' . (int) $amsva_qty . ')</span>' : '<span class="text-danger">Out of stock</span>' ?></td></tr>
                            <?php foreach ($amsva_compare_attributes as $amsva_attribute_row): ?>
                                <tr>
                                    <th><?= View::e($amsva_attribute_row['label']) ?></th>
                                    <td><?= View::e(is_array($amsva_attribute_row['value']) ? implode(', ', $amsva_attribute_row['value']) : $amsva_attribute_row['value']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($amsva_category !== null): ?>
                                <tr><th>Categories</th>
                                    <td>
                                        <?php foreach ($amsva_categories as $amsva_index => $amsva_cat): ?>
                                            <a href="<?= View::e($amsva_base_url . 'category/' . $amsva_cat['slug']) ?>"><?= View::e($amsva_cat['name']) ?></a><?= $amsva_index < count($amsva_categories) - 1 ? ', ' : '' ?>
                                        <?php endforeach; ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div data-amsva-shop-content="shipping" hidden>
                    <h4>Shipping</h4>
                    <p>
                        Free shipping on all orders above <?= View::e(Helper::money(Config::get('shipping.free_shipping_subtotal', 0))) ?>.
                        A flat rate of <?= View::e(Helper::money(Config::get('shipping.flat_rate_price', 10))) ?> applies to orders below that value.
                        Orders are dispatched within 1–2 business days.
                    </p>
                    <h4>Returns</h4>
                    <p>
                        You may return most items within 30 days of delivery for a full refund. Items must be unused and in their
                        original packaging. See our <a href="<?= View::e($amsva_base_url) ?>page/return-policy">return policy</a> for details.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Related products -->
<?php if (count($amsva_related ?? []) > 0): ?>
<section class="amsva-section amsva-section--light">
    <div class="amsva-container">
        <div class="d-flex align-items-end justify-content-between gap-3 mb-4 flex-wrap">
            <div>
                <span class="amsva-eyebrow">You may also like</span>
                <h2 class="amsva-heading mb-0">Related Products</h2>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="amsva-icon-btn" data-amsva-scroll="prev" data-amsva-target="amsvaRelated" aria-label="Previous"><i class="bi bi-chevron-left"></i></button>
                <button type="button" class="amsva-icon-btn" data-amsva-scroll="next" data-amsva-target="amsvaRelated" aria-label="Next"><i class="bi bi-chevron-right"></i></button>
            </div>
        </div>
        <div class="amsva-carousel" id="amsvaRelated">
            <div class="amsva-carousel-track">
                <?php foreach ($amsva_related as $amsva_product): ?>
                    <?= View::make('shop/partials/product-card', array_merge($amsva_card_args, ['amsva_product' => $amsva_product, 'amsva_mode' => 'grid'])) ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Up-sells -->
<?php if (count($amsva_featured ?? []) > 0): ?>
<section class="amsva-section">
    <div class="amsva-container">
        <div class="d-flex align-items-end justify-content-between gap-3 mb-4 flex-wrap">
            <div>
                <span class="amsva-eyebrow">Editor's choice</span>
                <h2 class="amsva-heading mb-0">Featured Products</h2>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="amsva-icon-btn" data-amsva-scroll="prev" data-amsva-target="amsvaUpsell" aria-label="Previous"><i class="bi bi-chevron-left"></i></button>
                <button type="button" class="amsva-icon-btn" data-amsva-scroll="next" data-amsva-target="amsvaUpsell" aria-label="Next"><i class="bi bi-chevron-right"></i></button>
            </div>
        </div>
        <div class="amsva-carousel" id="amsvaUpsell">
            <div class="amsva-carousel-track">
                <?php foreach ($amsva_featured as $amsva_product): ?>
                    <?= View::make('shop/partials/product-card', array_merge($amsva_card_args, ['amsva_product' => $amsva_product, 'amsva_mode' => 'grid'])) ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>
