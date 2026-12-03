<?php
/**
 * AMSVA Marketplace — One page checkout (address → shipping → payment → summary).
 *
 * @var string      $amsva_base_url
 * @var array|null  $amsva_billing
 * @var array|null  $amsva_shipping
 * @var array       $amsva_rates
 * @var array|null  $amsva_selected_shipping
 * @var array       $amsva_payments
 * @var string      $amsva_selected_payment
 * @var array       $amsva_summary
 * @var array       $amsva_items
 * @var array       $amsva_saved_addresses
 * @var array|null  $amsva_customer
 * @var array       $amsva_countries
 * @var bool        $amsva_same_as_billing
 */

$amsva_billing  = $amsva_billing ?? null;
$amsva_shipping = $amsva_shipping ?? null;
$amsva_customer = $amsva_customer ?? null;

$amsva_old = static function (string $amsva_key) use ($amsva_billing, $amsva_customer): string {
    $amsva_value = $amsva_billing[$amsva_key] ?? null;

    if ($amsva_value === null || $amsva_value === '') {
        $amsva_map = ['first_name' => 'first_name', 'last_name' => 'last_name', 'email' => 'email', 'phone' => 'phone'];
        $amsva_value = $amsva_customer[$amsva_map[$amsva_key] ?? $amsva_key] ?? '';
    }

    return View::e((string) $amsva_value);
};

$amsva_selected_method = $amsva_selected_shipping['method'] ?? null;
$amsva_has_billing     = ! empty($amsva_billing['address1']);
$amsva_country_selected = (string) ($amsva_billing['country'] ?? ($amsva_shipping['country'] ?? 'US'));
?>
<?= View::make('shop/partials/breadcrumbs', [
    'amsva_base_url' => $amsva_base_url,
    'amsva_trail'    => [['name' => 'Checkout', 'slug' => '']],
]) ?>

<section class="amsva-section amsva-section--tight">
    <div class="amsva-container">
        <div class="d-flex align-items-end justify-content-between gap-3 mb-4 flex-wrap">
            <h1 class="amsva-heading mb-0">Checkout</h1>
            <?php if ($amsva_customer === null): ?>
                <p class="text-muted mb-0">
                    Already have an account? <a href="<?= View::e($amsva_base_url) ?>customer/login">Sign in</a> for a faster checkout.
                </p>
            <?php else: ?>
                <p class="text-muted mb-0">
                    Signed in as <strong><?= View::e($amsva_customer['email'] ?: $amsva_customer['first_name']) ?></strong> ·
                    <a href="<?= View::e($amsva_base_url) ?>customer/account">My Account</a>
                </p>
            <?php endif; ?>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <!-- Step 1: address -->
                <div class="amsva-panel amsva-checkout-step">
                    <div class="amsva-step-head">
                        <span class="amsva-step-num">1</span>
                        <div class="flex-grow-1">
                            <h2 class="amsva-step-title mb-0">Address Information</h2>
                            <p class="amsva-step-sub mb-0">
                                <?= $amsva_has_billing ? 'Billing: ' . View::e($amsva_billing['first_name'] . ' ' . $amsva_billing['last_name'] . ', ' . $amsva_billing['city'] . ', ' . $amsva_billing['country']) : 'Enter your billing and shipping details.' ?>
                            </p>
                        </div>
                        <button class="amsva-step-toggle" type="button" data-amsva-collapse="amsvaStepAddress" aria-expanded="true">
                            <i class="bi bi-chevron-up"></i>
                        </button>
                    </div>

                    <div id="amsvaStepAddress" class="amsva-step-body">
                        <?php if (count($amsva_saved_addresses ?? []) > 0): ?>
                            <div class="amsva-address-picks mb-4">
                                <div class="form-amsva-label mb-2">Use a saved address</div>
                                <div class="row g-2">
                                    <?php foreach ($amsva_saved_addresses as $amsva_saved): ?>
                                        <div class="col-md-6">
                                            <button type="button" class="amsva-address-pick" data-amsva-pick-address='<?= View::e(json_encode($amsva_saved, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>
                                                <strong><?= View::e(trim($amsva_saved['first_name'] . ' ' . $amsva_saved['last_name'])) ?></strong>
                                                <span class="d-block small text-muted">
                                                    <?= View::e($amsva_saved['address1']) ?>, <?= View::e($amsva_saved['city']) ?>, <?= View::e($amsva_saved['country']) ?>
                                                </span>
                                            </button>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="<?= View::e($amsva_base_url) ?>checkout/address" data-amsva-checkout-step data-amsva-validate>
                            <?= Auth::csrfField() ?>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-amsva-label" for="amsvaFirstName">First Name <span class="text-danger">*</span></label>
                                    <input class="form-amsva-control" type="text" id="amsvaFirstName" name="first_name" maxlength="100" required value="<?= $amsva_old('first_name') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-amsva-label" for="amsvaLastName">Last Name <span class="text-danger">*</span></label>
                                    <input class="form-amsva-control" type="text" id="amsvaLastName" name="last_name" maxlength="100" required value="<?= $amsva_old('last_name') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-amsva-label" for="amsvaEmail">Email <span class="text-danger">*</span></label>
                                    <input class="form-amsva-control" type="email" id="amsvaEmail" name="email" maxlength="191" required value="<?= $amsva_old('email') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-amsva-label" for="amsvaPhone">Phone</label>
                                    <input class="form-amsva-control" type="tel" id="amsvaPhone" name="phone" maxlength="30" value="<?= $amsva_old('phone') ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-amsva-label" for="amsvaAddress1">Street Address <span class="text-danger">*</span></label>
                                    <input class="form-amsva-control" type="text" id="amsvaAddress1" name="address1" maxlength="191" required value="<?= $amsva_old('address1') ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-amsva-label" for="amsvaAddress2">Apartment, suite, etc. <span class="text-muted">(optional)</span></label>
                                    <input class="form-amsva-control" type="text" id="amsvaAddress2" name="address2" maxlength="191" value="<?= $amsva_old('address2') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-amsva-label" for="amsvaCity">City <span class="text-danger">*</span></label>
                                    <input class="form-amsva-control" type="text" id="amsvaCity" name="city" maxlength="100" required value="<?= $amsva_old('city') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-amsva-label" for="amsvaState">State / Region</label>
                                    <input class="form-amsva-control" type="text" id="amsvaState" name="state" maxlength="100" value="<?= $amsva_old('state') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-amsva-label" for="amsvaPostcode">Zip / Postal Code <span class="text-danger">*</span></label>
                                    <input class="form-amsva-control" type="text" id="amsvaPostcode" name="postcode" maxlength="20" required value="<?= $amsva_old('postcode') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-amsva-label" for="amsvaCountry">Country <span class="text-danger">*</span></label>
                                    <select class="form-amsva-control" id="amsvaCountry" name="country" required>
                                        <?php foreach ($amsva_countries as $amsva_code => $amsva_name): ?>
                                            <option value="<?= View::e($amsva_code) ?>" <?= $amsva_code === $amsva_country_selected ? 'selected' : '' ?>><?= View::e($amsva_name) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-amsva-label" for="amsvaCompany">Company <span class="text-muted">(optional)</span></label>
                                    <input class="form-amsva-control" type="text" id="amsvaCompany" name="company_name" maxlength="191" value="<?= $amsva_old('company_name') ?>">
                                </div>
                            </div>

                            <div class="form-amsva-check mt-3">
                                <input class="form-check-input" type="checkbox" id="amsvaSameAsBilling" name="ship_to_same_address" value="1" data-amsva-same-as-billing <?= ($amsva_same_as_billing ?? true) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="amsvaSameAsBilling">Ship to this address</label>
                            </div>

                            <div data-amsva-shipping-address class="amsva-shipping-alt mt-4">
                                <h3 class="h6 fw-bold mb-3" style="color:#060C3B">Shipping Address</h3>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-amsva-label" for="amsvaShipFirst">First Name</label>
                                        <input class="form-amsva-control" type="text" id="amsvaShipFirst" name="shipping_first_name" maxlength="100" value="<?= View::e((string) ($amsva_shipping['first_name'] ?? '')) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-amsva-label" for="amsvaShipLast">Last Name</label>
                                        <input class="form-amsva-control" type="text" id="amsvaShipLast" name="shipping_last_name" maxlength="100" value="<?= View::e((string) ($amsva_shipping['last_name'] ?? '')) ?>">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-amsva-label" for="amsvaShipAddress1">Street Address</label>
                                        <input class="form-amsva-control" type="text" id="amsvaShipAddress1" name="shipping_address1" maxlength="191" value="<?= View::e((string) ($amsva_shipping['address1'] ?? '')) ?>">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-amsva-label" for="amsvaShipAddress2">Apartment, suite, etc.</label>
                                        <input class="form-amsva-control" type="text" id="amsvaShipAddress2" name="shipping_address2" maxlength="191" value="<?= View::e((string) ($amsva_shipping['address2'] ?? '')) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-amsva-label" for="amsvaShipCity">City</label>
                                        <input class="form-amsva-control" type="text" id="amsvaShipCity" name="shipping_city" maxlength="100" value="<?= View::e((string) ($amsva_shipping['city'] ?? '')) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-amsva-label" for="amsvaShipState">State / Region</label>
                                        <input class="form-amsva-control" type="text" id="amsvaShipState" name="shipping_state" maxlength="100" value="<?= View::e((string) ($amsva_shipping['state'] ?? '')) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-amsva-label" for="amsvaShipPostcode">Zip / Postal Code</label>
                                        <input class="form-amsva-control" type="text" id="amsvaShipPostcode" name="shipping_postcode" maxlength="20" value="<?= View::e((string) ($amsva_shipping['postcode'] ?? '')) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-amsva-label" for="amsvaShipCountry">Country</label>
                                        <select class="form-amsva-control" id="amsvaShipCountry" name="shipping_country">
                                            <?php foreach ($amsva_countries as $amsva_code => $amsva_name): ?>
                                                <option value="<?= View::e($amsva_code) ?>" <?= $amsva_code === (string) ($amsva_shipping['country'] ?? $amsva_country_selected) ? 'selected' : '' ?>><?= View::e($amsva_name) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-amsva-label" for="amsvaShipPhone">Phone</label>
                                        <input class="form-amsva-control" type="tel" id="amsvaShipPhone" name="shipping_phone" maxlength="30" value="<?= View::e((string) ($amsva_shipping['phone'] ?? '')) ?>">
                                    </div>
                                </div>
                            </div>

                            <?php if ($amsva_customer === null): ?>
                                <div class="form-amsva-check mt-4">
                                    <input class="form-check-input" type="checkbox" id="amsvaCreateAccount" value="1" data-amsva-toggle="#amsvaAccountFields">
                                    <label class="form-check-label" for="amsvaCreateAccount">Create an account for faster checkouts next time</label>
                                </div>
                                <div id="amsvaAccountFields" class="row g-3 mt-1 d-none">
                                    <input type="hidden" name="create_account" value="1">
                                    <div class="col-md-6">
                                        <label class="form-amsva-label" for="amsvaCheckoutPassword">Password</label>
                                        <input class="form-amsva-control" type="password" id="amsvaCheckoutPassword" name="password" minlength="12" maxlength="72" autocomplete="new-password">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-amsva-label" for="amsvaCheckoutSubscribe">Newsletter</label>
                                        <div class="form-amsva-check mt-2">
                                            <input class="form-check-input" type="checkbox" id="amsvaCheckoutSubscribe" name="is_subscribed" value="1">
                                            <label class="form-check-label" for="amsvaCheckoutSubscribe">Subscribe to newsletter</label>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="mt-4">
                                <button type="submit" class="btn btn-amsva-primary">
                                    Save Address <i class="bi bi-arrow-right ms-1"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Step 2: shipping -->
                <div class="amsva-panel amsva-checkout-step">
                    <div class="amsva-step-head">
                        <span class="amsva-step-num">2</span>
                        <div class="flex-grow-1">
                            <h2 class="amsva-step-title mb-0">Shipping Method</h2>
                            <p class="amsva-step-sub mb-0">
                                <?= $amsva_selected_shipping !== null ? View::e($amsva_selected_shipping['carrier_title'] . ' — ' . $amsva_selected_shipping['method_title']) : 'Choose how you would like your order delivered.' ?>
                            </p>
                        </div>
                        <button class="amsva-step-toggle" type="button" data-amsva-collapse="amsvaStepShipping" aria-expanded="true">
                            <i class="bi bi-chevron-up"></i>
                        </button>
                    </div>

                    <div id="amsvaStepShipping" class="amsva-step-body">
                        <form method="post" action="<?= View::e($amsva_base_url) ?>checkout/shipping" data-amsva-checkout-step>
                            <?= Auth::csrfField() ?>

                            <?php if (count($amsva_rates) === 0): ?>
                                <p class="text-muted mb-0">No shipping methods are available for your address yet.</p>
                            <?php else: ?>
                                <div class="amsva-radio-list">
                                    <?php foreach ($amsva_rates as $amsva_rate): ?>
                                        <label class="amsva-radio-card" data-amsva-radio-card>
                                            <input class="form-check-input mt-0" type="radio" name="shipping_method" value="<?= View::e($amsva_rate['method']) ?>"
                                                   <?= ($amsva_selected_method ?? null) === $amsva_rate['method'] ? 'checked' : '' ?>>
                                            <span class="flex-grow-1">
                                                <strong style="color:#060C3B"><?= View::e($amsva_rate['carrier_title']) ?></strong>
                                                <span class="d-block small text-muted"><?= View::e($amsva_rate['method_description']) ?></span>
                                            </span>
                                            <span class="amsva-price"><?= ((float) $amsva_rate['price']) > 0 ? View::e(Helper::money($amsva_rate['price'])) : 'Free' ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>

                                <div class="mt-4">
                                    <button type="submit" class="btn btn-amsva-primary">Save Shipping Method</button>
                                </div>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- Step 3: payment -->
                <div class="amsva-panel amsva-checkout-step">
                    <div class="amsva-step-head">
                        <span class="amsva-step-num">3</span>
                        <div class="flex-grow-1">
                            <h2 class="amsva-step-title mb-0">Payment Method</h2>
                            <p class="amsva-step-sub mb-0">
                                <?= isset($amsva_payments[$amsva_selected_payment]) ? View::e($amsva_payments[$amsva_selected_payment]['title']) : 'Select a payment method.' ?>
                            </p>
                        </div>
                        <button class="amsva-step-toggle" type="button" data-amsva-collapse="amsvaStepPayment" aria-expanded="true">
                            <i class="bi bi-chevron-up"></i>
                        </button>
                    </div>

                    <div id="amsvaStepPayment" class="amsva-step-body">
                        <form method="post" action="<?= View::e($amsva_base_url) ?>checkout/payment" data-amsva-checkout-step>
                            <?= Auth::csrfField() ?>

                            <div class="amsva-radio-list">
                                <?php foreach ($amsva_payments as $amsva_key => $amsva_payment): ?>
                                    <?php if (empty($amsva_payment['enabled'])) { continue; } ?>
                                    <label class="amsva-radio-card" data-amsva-radio-card>
                                        <input class="form-check-input mt-0" type="radio" name="payment_method" value="<?= View::e($amsva_key) ?>"
                                               <?= $amsva_selected_payment === $amsva_key ? 'checked' : '' ?>>
                                        <span class="flex-grow-1">
                                            <strong style="color:#060C3B"><?= View::e($amsva_payment['title']) ?></strong>
                                            <span class="d-block small text-muted"><?= View::e($amsva_payment['description']) ?></span>
                                        </span>
                                        <i class="bi bi-credit-card-2-front text-muted"></i>
                                    </label>
                                <?php endforeach; ?>
                            </div>

                            <div class="mt-4">
                                <button type="submit" class="btn btn-amsva-primary">Save Payment Method</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Step 4: place order -->
                <div class="amsva-panel amsva-checkout-step">
                    <div class="amsva-step-head">
                        <span class="amsva-step-num">4</span>
                        <div class="flex-grow-1">
                            <h2 class="amsva-step-title mb-0">Review &amp; Place Order</h2>
                            <p class="amsva-step-sub mb-0">Check the details on the right, then place your order.</p>
                        </div>
                    </div>

                    <div class="amsva-step-body">
                        <form method="post" action="<?= View::e($amsva_base_url) ?>checkout/place" data-amsva-checkout-step data-amsva-validate>
                            <?= Auth::csrfField() ?>

                            <div class="form-amsva-check">
                                <input class="form-check-input" type="checkbox" id="amsvaIsGift" name="is_gift" value="1">
                                <label class="form-check-label" for="amsvaIsGift">This order is a gift</label>
                            </div>
                            <div class="mt-3 d-none" data-amsva-gift-fields>
                                <label class="form-amsva-label" for="amsvaGiftMessage">Gift message</label>
                                <textarea class="form-amsva-control" id="amsvaGiftMessage" name="gift_message" rows="3" maxlength="1000"></textarea>
                            </div>

                            <div class="form-amsva-check mt-3">
                                <input class="form-check-input" type="checkbox" id="amsvaTerms" required>
                                <label class="form-check-label" for="amsvaTerms">I agree to the <a href="<?= View::e($amsva_base_url) ?>page/terms-conditions">terms &amp; conditions</a></label>
                            </div>

                            <button type="submit" class="btn btn-amsva-primary btn-amsva-lg mt-3" <?= ! $amsva_has_billing ? 'disabled' : '' ?>>
                                <i class="bi bi-lock-fill me-2"></i>Place Order
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Summary -->
            <div class="col-lg-4">
                <div class="amsva-summary amsva-summary--sticky">
                    <h2 class="amsva-summary-title">Order Summary</h2>

                    <div class="amsva-summary-items">
                        <?php foreach ($amsva_items as $amsva_item): ?>
                            <div class="amsva-summary-item">
                                <span class="amsva-summary-thumb">
                                    <img src="<?= View::e(Helper::upload($amsva_item['image'], 'img/placeholder.png')) ?>" alt="" width="56" height="56">
                                    <span class="amsva-summary-qty"><?= (float) $amsva_item['quantity'] ?></span>
                                </span>
                                <span class="flex-grow-1">
                                    <span class="d-block"><?= View::e($amsva_item['name']) ?></span>
                                    <?php if (! empty($amsva_item['additional']['options'])): ?>
                                        <span class="d-block small text-muted"><?= View::e(implode(' / ', (array) $amsva_item['additional']['options'])) ?></span>
                                    <?php endif; ?>
                                </span>
                                <span><?= View::e(Helper::money((float) $amsva_item['price'] * (float) $amsva_item['quantity'])) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="amsva-summary-row">
                        <span>Subtotal</span>
                        <span><?= View::e(Helper::money($amsva_summary['amsva_subtotal'])) ?></span>
                    </div>
                    <div class="amsva-summary-row">
                        <span>Shipping</span>
                        <span><?= ($amsva_summary['amsva_shipping'] ?? 0) > 0 ? View::e(Helper::money($amsva_summary['amsva_shipping'])) : 'Free' ?></span>
                    </div>
                    <?php if (($amsva_summary['amsva_discount'] ?? 0) > 0): ?>
                        <div class="amsva-summary-row">
                            <span>Discount<?= ! empty($amsva_summary['amsva_coupon_code']) ? ' (' . View::e($amsva_summary['amsva_coupon_code']) . ')' : '' ?></span>
                            <span class="text-danger">−<?= View::e(Helper::money($amsva_summary['amsva_discount'])) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="amsva-summary-row">
                        <span>Tax <small class="text-muted">(based on saved destination)</small></span>
                        <span><?= View::e(Helper::money($amsva_summary['amsva_tax'])) ?></span>
                    </div>
                    <div class="amsva-summary-total">
                        <span>Grand Total</span>
                        <span><?= View::e(Helper::money($amsva_summary['amsva_grand_total'])) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
