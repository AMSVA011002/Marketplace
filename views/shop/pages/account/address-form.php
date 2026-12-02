<?php
/**
 * AMSVA Marketplace — Add / edit customer address.
 *
 * @var string      $amsva_base_url
 * @var array|null  $amsva_address
 * @var array       $amsva_countries
 * @var string      $amsva_form_action
 * @var array       $amsva_customer
 */
$amsva_address = $amsva_address ?? [];
$amsva_old = static fn (string $amsva_key): string => View::e((string) ($amsva_address[$amsva_key] ?? ''));
?>
<?= View::make('shop/partials/breadcrumbs', [
    'amsva_base_url' => $amsva_base_url,
    'amsva_trail'    => [
        ['name' => 'My Account', 'slug' => ''],
        ['name' => 'Address Book', 'slug' => ''],
        ['name' => $amsva_address === [] ? 'Add Address' : 'Edit Address', 'slug' => ''],
    ],
]) ?>

<section class="amsva-section amsva-section--tight">
    <div class="amsva-container">
        <h1 class="amsva-heading mb-4"><?= $amsva_address === [] ? 'Add New Address' : 'Edit Address' ?></h1>

        <div class="row g-4">
            <div class="col-lg-3">
                <?= View::make('shop/partials/account-nav', ['amsva_base_url' => $amsva_base_url, 'amsva_customer' => $amsva_customer ?? Auth::customer()]) ?>
            </div>

            <div class="col-lg-9">
                <form method="post" action="<?= View::e($amsva_form_action ?? ($amsva_base_url . 'customer/account/addresses/create')) ?>" data-amsva-validate>
                    <?= Auth::csrfField() ?>

                    <div class="amsva-panel">
                        <h2 class="amsva-panel-title mb-4">Contact</h2>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaAddrFirst">First Name <span class="text-danger">*</span></label>
                                <input class="form-amsva-control" type="text" id="amsvaAddrFirst" name="first_name" maxlength="100" required value="<?= $amsva_old('first_name') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaAddrLast">Last Name <span class="text-danger">*</span></label>
                                <input class="form-amsva-control" type="text" id="amsvaAddrLast" name="last_name" maxlength="100" required value="<?= $amsva_old('last_name') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaAddrEmail">Email</label>
                                <input class="form-amsva-control" type="email" id="amsvaAddrEmail" name="email" maxlength="191" value="<?= $amsva_old('email') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaAddrPhone">Phone</label>
                                <input class="form-amsva-control" type="tel" id="amsvaAddrPhone" name="phone" maxlength="30" value="<?= $amsva_old('phone') ?>">
                            </div>
                        </div>

                        <h2 class="amsva-panel-title mt-5 mb-4">Address</h2>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaAddrCompany">Company</label>
                                <input class="form-amsva-control" type="text" id="amsvaAddrCompany" name="company_name" maxlength="191" value="<?= $amsva_old('company_name') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaAddrVat">VAT ID</label>
                                <input class="form-amsva-control" type="text" id="amsvaAddrVat" name="vat_id" maxlength="50" value="<?= $amsva_old('vat_id') ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-amsva-label" for="amsvaAddr1">Street Address <span class="text-danger">*</span></label>
                                <input class="form-amsva-control" type="text" id="amsvaAddr1" name="address1" maxlength="191" required value="<?= $amsva_old('address1') ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-amsva-label" for="amsvaAddr2">Apartment, suite, etc.</label>
                                <input class="form-amsva-control" type="text" id="amsvaAddr2" name="address2" maxlength="191" value="<?= $amsva_old('address2') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaAddrCity">City <span class="text-danger">*</span></label>
                                <input class="form-amsva-control" type="text" id="amsvaAddrCity" name="city" maxlength="100" required value="<?= $amsva_old('city') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaAddrState">State / Region</label>
                                <input class="form-amsva-control" type="text" id="amsvaAddrState" name="state" maxlength="100" value="<?= $amsva_old('state') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaAddrPostcode">Zip / Postal Code <span class="text-danger">*</span></label>
                                <input class="form-amsva-control" type="text" id="amsvaAddrPostcode" name="postcode" maxlength="20" required value="<?= $amsva_old('postcode') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaAddrCountry">Country <span class="text-danger">*</span></label>
                                <select class="form-amsva-control" id="amsvaAddrCountry" name="country" required>
                                    <option value="">Select country</option>
                                    <?php foreach ($amsva_countries as $amsva_code => $amsva_name): ?>
                                        <option value="<?= View::e($amsva_code) ?>" <?= ($amsva_address['country'] ?? '') === $amsva_code ? 'selected' : '' ?>><?= View::e($amsva_name) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-amsva-check mt-4">
                            <input class="form-check-input" type="checkbox" id="amsvaAddrDefault" name="default_address" value="1" <?= ! empty($amsva_address['default_address']) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="amsvaAddrDefault">Use as my default address</label>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-amsva-primary">Save Address</button>
                        <a class="btn btn-amsva-outline" href="<?= View::e($amsva_base_url) ?>customer/account/addresses">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
