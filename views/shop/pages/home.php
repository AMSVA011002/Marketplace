<?php
/**
 * AMSVA Marketplace — Home page.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_slides       hero slides
 * @var array  $amsva_featured
 * @var array  $amsva_new
 * @var array  $amsva_categories   root categories (with amsva_children)
 * @var array  $amsva_ratings
 * @var array|null $amsva_block
 * @var array  $amsva_wishlist_ids
 */

$amsva_card_args = [
    'amsva_base_url'     => $amsva_base_url,
    'amsva_ratings'      => $amsva_ratings,
    'amsva_wishlist_ids' => $amsva_wishlist_ids ?? [],
    'amsva_compare_ids'  => [],
];
?>

<!-- Hero image carousel -->
<?php if (count($amsva_slides ?? []) > 0): ?>
<section class="amsva-hero">
    <div id="amsvaHeroCarousel" class="carousel slide" data-bs-ride="carousel">
        <div class="carousel-indicators">
            <?php foreach (array_values($amsva_slides) as $amsva_index => $amsva_slide): ?>
                <button type="button" data-bs-target="#amsvaHeroCarousel" data-bs-slide-to="<?= $amsva_index ?>"
                        class="<?= $amsva_index === 0 ? 'active' : '' ?>" <?= $amsva_index === 0 ? 'aria-current="true"' : '' ?>
                        aria-label="Slide <?= $amsva_index + 1 ?>"></button>
            <?php endforeach; ?>
        </div>

        <div class="carousel-inner">
            <?php foreach (array_values($amsva_slides) as $amsva_index => $amsva_slide): ?>
                <div class="carousel-item <?= $amsva_index === 0 ? 'active' : '' ?>">
                    <img src="<?= View::e(Helper::upload((string) ($amsva_slide['image'] ?? ''), 'img/placeholder.png')) ?>"
                         alt="<?= View::e($amsva_slide['title'] ?? '') ?>" width="1600" height="520">
                    <div class="amsva-hero-copy">
                        <h2 class="amsva-hero-title"><?= View::e($amsva_slide['title'] ?? '') ?></h2>
                        <p class="amsva-hero-sub"><?= View::e($amsva_slide['subtitle'] ?? '') ?></p>
                        <div>
                            <a class="btn btn-amsva-primary" href="<?= View::e($amsva_base_url . ltrim((string) ($amsva_slide['button_link'] ?? '/'), '/')) ?>">
                                <?= View::e($amsva_slide['button_text'] ?? 'Shop Now') ?>
                                <i class="bi bi-arrow-right ms-2"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <button class="carousel-control-prev" type="button" data-bs-target="#amsvaHeroCarousel" data-bs-slide="prev" aria-label="Previous slide">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#amsvaHeroCarousel" data-bs-slide="next" aria-label="Next slide">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
        </button>
    </div>
</section>
<?php endif; ?>

<!-- Trust strip -->
<div class="amsva-strip">
    <div class="amsva-strip-item">
        <i class="bi bi-truck"></i>
        <div><strong>Free Shipping</strong><small>On all orders over <?= View::e(Helper::money(Config::get('shipping.free_shipping_subtotal', 0))) ?></small></div>
    </div>
    <div class="amsva-strip-item">
        <i class="bi bi-arrow-counterclockwise"></i>
        <div><strong>30 Day Returns</strong><small>No questions asked money back guarantee</small></div>
    </div>
    <div class="amsva-strip-item">
        <i class="bi bi-shield-check"></i>
        <div><strong>Secure Checkout</strong><small>100% protected payment processing</small></div>
    </div>
    <div class="amsva-strip-item">
        <i class="bi bi-headset"></i>
        <div><strong>24/7 Support</strong><small>Dedicated customer care team</small></div>
    </div>
</div>

<!-- Shop by category -->
<section class="amsva-section">
    <div class="amsva-container">
        <div class="d-flex align-items-end justify-content-between gap-3 mb-4 flex-wrap">
            <div>
                <span class="amsva-eyebrow">Browse the catalogue</span>
                <h2 class="amsva-heading mb-0">Shop by Category</h2>
            </div>
            <a class="btn btn-amsva-outline btn-amsva-sm" href="<?= View::e($amsva_base_url) ?>search">View all products</a>
        </div>

        <div class="amsva-cat-grid">
            <?php foreach (($amsva_categories ?? []) as $amsva_category): ?>
                <a class="amsva-cat-card" href="<?= View::e($amsva_base_url . 'category/' . $amsva_category['slug']) ?>">
                    <span class="amsva-cat-card-media">
                        <img src="<?= View::e(Helper::upload((string) ($amsva_category['image'] ?? ''), 'img/placeholder.png')) ?>"
                             alt="<?= View::e($amsva_category['name']) ?>" loading="lazy" width="600" height="400">
                    </span>
                    <div class="amsva-cat-card-body">
                        <div class="amsva-cat-card-title"><?= View::e($amsva_category['name']) ?></div>
                        <div class="amsva-cat-card-sub">
                            <?= count($amsva_category['amsva_children'] ?? []) ?> sub-categories
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured products -->
<?php if (count($amsva_featured ?? []) > 0): ?>
<section class="amsva-section amsva-section--light">
    <div class="amsva-container">
        <div class="d-flex align-items-end justify-content-between gap-3 mb-4 flex-wrap">
            <div>
                <span class="amsva-eyebrow">Hand picked</span>
                <h2 class="amsva-heading mb-0">Featured Products</h2>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="amsva-icon-btn" data-amsva-scroll="prev" data-amsva-target="amsvaFeatured" aria-label="Previous products"><i class="bi bi-chevron-left"></i></button>
                <button type="button" class="amsva-icon-btn" data-amsva-scroll="next" data-amsva-target="amsvaFeatured" aria-label="Next products"><i class="bi bi-chevron-right"></i></button>
            </div>
        </div>

        <div class="amsva-carousel" id="amsvaFeatured">
            <div class="amsva-carousel-track">
                <?php foreach ($amsva_featured as $amsva_product): ?>
                    <?= View::make('shop/partials/product-card', array_merge($amsva_card_args, ['amsva_product' => $amsva_product, 'amsva_mode' => 'grid'])) ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- New arrivals -->
<?php if (count($amsva_new ?? []) > 0): ?>
<section class="amsva-section">
    <div class="amsva-container">
        <div class="d-flex align-items-end justify-content-between gap-3 mb-4 flex-wrap">
            <div>
                <span class="amsva-eyebrow">Just landed</span>
                <h2 class="amsva-heading mb-0">New Arrivals</h2>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="amsva-icon-btn" data-amsva-scroll="prev" data-amsva-target="amsvaNew" aria-label="Previous products"><i class="bi bi-chevron-left"></i></button>
                <button type="button" class="amsva-icon-btn" data-amsva-scroll="next" data-amsva-target="amsvaNew" aria-label="Next products"><i class="bi bi-chevron-right"></i></button>
            </div>
        </div>

        <div class="amsva-carousel" id="amsvaNew">
            <div class="amsva-carousel-track">
                <?php foreach ($amsva_new as $amsva_product): ?>
                    <?= View::make('shop/partials/product-card', array_merge($amsva_card_args, ['amsva_product' => $amsva_product, 'amsva_mode' => 'grid'])) ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Static content block -->
<?php if (! empty($amsva_block['html_content'])): ?>
<section class="amsva-section amsva-section--tight amsva-section--light">
    <div class="amsva-container">
        <div class="text-center amsva-prose mb-0"><?= $amsva_block['html_content'] /* trusted CMS content */ ?></div>
    </div>
</section>
<?php endif; ?>
