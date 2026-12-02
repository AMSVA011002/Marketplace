<?php
/**
 * AMSVA Marketplace — Shopping cart.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_items
 * @var array  $amsva_summary
 * @var array  $amsva_countries
 * @var string $amsva_page_title
 */

$amsva_summary = $amsva_summary ?? [];
$amsva_rule    = $amsva_summary['amsva_rule'] ?? null;
?>
<?= View::make('shop/partials/breadcrumbs', [
    'amsva_base_url' => $amsva_base_url,
    'amsva_trail'    => [['name' => 'Shopping Cart', 'slug' => '']],
]) ?>

<section class="amsva-section amsva-section--tight">
    <div class="amsva-container">
        <div class="d-flex align-items-end justify-content-between gap-3 mb-4 flex-wrap">
            <h1 class="amsva-heading mb-0">Shopping Cart</h1>
            <span class="text-muted"><?= (int) ($amsva_summary['amsva_items_count'] ?? 0) ?> item(s) in your cart</span>
        </div>

        <?php if (count($amsva_items ?? []) === 0): ?>
            <div class="amsva-empty">
                <i class="bi bi-bag"></i>
                <h3>Your cart is empty</h3>
                <p>You have not added any products yet. Browse our catalogue to find something you love.</p>
                <a class="btn btn-amsva-primary" href="<?= View::e($amsva_base_url) ?>">Start Shopping</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="amsva-panel p-0">
                        <table class="amsva-cart-table mb-0">
                            <thead>
                                <tr>
                                    <th scope="col" style="width:46%">Product</th>
                                    <th scope="col">Price</th>
                                    <th scope="col">Quantity</th>
                                    <th scope="col" class="text-end">Subtotal</th>
                                    <th scope="col" class="text-end"><span class="visually-hidden">Action</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($amsva_items as $amsva_item): ?>
                                    <tr>
                                        <td data-amsva-label="Product">
                                            <div class="amsva-cart-prod">
                                                <img src="<?= View::e(Helper::upload($amsva_item['image'], 'img/placeholder.png')) ?>" alt="<?= View::e($amsva_item['name']) ?>">
                                                <div>
                                                    <div class="amsva-cart-prod-name">
                                                        <?php if (! empty($amsva_item['product']['slug'])): ?>
                                                            <a href="<?= View::e($amsva_base_url . $amsva_item['product']['slug']) ?>"><?= View::e($amsva_item['name']) ?></a>
                                                        <?php else: ?>
                                                            <?= View::e($amsva_item['name']) ?>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="amsva-cart-prod-sku"><?= View::e($amsva_item['sku']) ?></div>
                                                    <?php if (! empty($amsva_item['additional']['options'])): ?>
                                                        <div class="amsva-cart-prod-opts">
                                                            <?= View::e(implode(' / ', (array) $amsva_item['additional']['options'])) ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if (! $amsva_item['in_stock']): ?>
                                                        <div class="amsva-stock-out mt-1">Out of stock</div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td data-amsva-label="Price"><?= View::e(Helper::money($amsva_item['price'])) ?></td>
                                        <td data-amsva-label="Quantity">
                                            <div class="amsva-qty is-sm">
                                                <button type="button" data-amsva-step="down" aria-label="Decrease">−</button>
                                                <input type="number" data-amsva-qty value="<?= (float) $amsva_item['quantity'] ?>"
                                                       min="1" max="<?= max(1, (int) $amsva_item['available']) ?>"
                                                       aria-label="Quantity for <?= View::e($amsva_item['name']) ?>">
                                                <button type="button" data-amsva-step="up" aria-label="Increase">+</button>
                                            </div>
                                            <button type="button" class="amsva-remove-btn ms-2"
                                                    data-amsva-update-item="<?= (int) $amsva_item['id'] ?>">Update</button>
                                        </td>
                                        <td data-amsva-label="Subtotal" class="text-end">
                                            <strong class="amsva-price"><?= View::e(Helper::money((float) $amsva_item['price'] * (float) $amsva_item['quantity'])) ?></strong>
                                        </td>
                                        <td class="text-end">
                                            <button type="button" class="amsva-remove-btn" data-amsva-remove-item="<?= (int) $amsva_item['id'] ?>" aria-label="Remove item">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between mt-3 flex-wrap gap-2">
                        <a class="btn btn-amsva-outline btn-amsva-sm" href="<?= View::e($amsva_base_url) ?>">
                            <i class="bi bi-arrow-left me-1"></i> Continue Shopping
                        </a>
                        <form method="post" action="<?= View::e($amsva_base_url) ?>cart/clear" data-amsva-confirm="Remove every item from your cart?">
                            <?= Auth::csrfField() ?>
                            <button type="submit" class="btn btn-amsva-outline btn-amsva-sm">
                                <i class="bi bi-x-circle me-1"></i> Clear Cart
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="amsva-summary">
                        <h2 class="amsva-summary-title">Order Summary</h2>

                        <?php if (! empty($amsva_summary['amsva_coupon_code'])): ?>
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <span class="amsva-pill amsva-pill--success">
                                    <i class="bi bi-tag-fill"></i> <?= View::e($amsva_summary['amsva_coupon_code']) ?>
                                </span>
                                <button type="button" class="amsva-remove-btn" data-amsva-remove-coupon>Remove</button>
                            </div>
                        <?php else: ?>
                            <form class="amsva-coupon mb-3" data-amsva-coupon-form>
                                <label class="visually-hidden" for="amsvaCoupon">Coupon code</label>
                                <input class="form-amsva-control" type="text" id="amsvaCoupon" name="coupon_code"
                                       placeholder="Enter coupon code" autocomplete="off">
                                <button type="submit" class="btn btn-amsva-outline btn-amsva-sm">Apply</button>
                            </form>
                        <?php endif; ?>

                        <div class="amsva-summary-row">
                            <span>Subtotal (<?= (float) ($amsva_summary['amsva_items_qty'] ?? 0) ?> items)</span>
                            <span><?= View::e(Helper::money($amsva_summary['amsva_subtotal'] ?? 0)) ?></span>
                        </div>

                        <?php if (($amsva_summary['amsva_discount'] ?? 0) > 0): ?>
                            <div class="amsva-summary-row">
                                <span>Discount<?= $amsva_rule !== null ? ' (' . View::e($amsva_rule['name']) . ')' : '' ?></span>
                                <span class="text-danger">−<?= View::e(Helper::money($amsva_summary['amsva_discount'])) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="amsva-summary-row">
                            <span>Shipping</span>
                            <span><?= ($amsva_summary['amsva_shipping'] ?? 0) > 0 ? View::e(Helper::money($amsva_summary['amsva_shipping'])) : 'Free' ?></span>
                        </div>

                        <?php if (($amsva_summary['amsva_shipping_discount'] ?? 0) > 0): ?>
                            <div class="amsva-summary-row">
                                <span>Shipping Discount</span>
                                <span class="text-danger">−<?= View::e(Helper::money($amsva_summary['amsva_shipping_discount'])) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="amsva-summary-row">
                            <span>Tax</span>
                            <span><?= View::e(Helper::money($amsva_summary['amsva_tax'] ?? 0)) ?></span>
                        </div>

                        <div class="amsva-summary-total">
                            <span>Grand Total</span>
                            <span><?= View::e(Helper::money($amsva_summary['amsva_grand_total'] ?? 0)) ?></span>
                        </div>

                        <p class="amsva-summary-note">
                            Taxes and shipping are calculated at checkout. Prices shown in <?= View::e(Helper::currency()) ?>.
                        </p>

                        <a class="btn btn-amsva-primary w-100 mt-3" href="<?= View::e($amsva_base_url) ?>checkout">
                            Proceed to Checkout <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>

                    <!-- Estimate shipping -->
                    <div class="amsva-panel mt-4">
                        <h2 class="amsva-panel-title mb-3">Estimate Shipping &amp; Tax</h2>
                        <form data-amsva-shipping-estimate>
                            <label class="form-amsva-label" for="amsvaEstimateCountry">Shipping to</label>
                            <select class="form-amsva-control" id="amsvaEstimateCountry" name="country">
                                <?php foreach (($amsva_countries ?? []) as $amsva_code => $amsva_name): ?>
                                    <option value="<?= View::e($amsva_code) ?>" <?= $amsva_code === 'US' ? 'selected' : '' ?>><?= View::e($amsva_name) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-amsva-outline btn-amsva-sm w-100 mt-3">Get Quotes</button>
                        </form>
                        <div class="mt-3" data-amsva-shipping-estimate-target>
                            <?= View::make('shop/partials/shipping-estimate', [
                                'amsva_rates'    => $amsva_rates ?? [],
                                'amsva_selected' => $amsva_selected_shipping ?? null,
                                'amsva_country'  => 'US',
                            ]) ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
