<?php
/**
 * AMSVA Marketplace — Customer profile.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_customer
 */
$amsva_customer = $amsva_customer ?? [];
?>
<?= View::make('shop/partials/breadcrumbs', [
    'amsva_base_url' => $amsva_base_url,
    'amsva_trail'    => [['name' => 'My Account', 'slug' => ''], ['name' => 'Profile', 'slug' => '']],
]) ?>

<section class="amsva-section amsva-section--tight">
    <div class="amsva-container">
        <h1 class="amsva-heading mb-4">My Account</h1>

        <div class="row g-4">
            <div class="col-lg-3">
                <?= View::make('shop/partials/account-nav', ['amsva_base_url' => $amsva_base_url, 'amsva_customer' => $amsva_customer]) ?>
            </div>

            <div class="col-lg-9">
                <form method="post" action="<?= View::e($amsva_base_url) ?>customer/account/profile" data-amsva-validate>
                    <?= Auth::csrfField() ?>

                    <div class="amsva-panel mb-4">
                        <h2 class="amsva-panel-title mb-4">Account Information</h2>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaProfileFirst">First Name <span class="text-danger">*</span></label>
                                <input class="form-amsva-control" type="text" id="amsvaProfileFirst" name="first_name" maxlength="100" required value="<?= View::e($amsva_customer['first_name']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaProfileLast">Last Name <span class="text-danger">*</span></label>
                                <input class="form-amsva-control" type="text" id="amsvaProfileLast" name="last_name" maxlength="100" required value="<?= View::e($amsva_customer['last_name']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaProfileEmail">Email <span class="text-danger">*</span></label>
                                <input class="form-amsva-control" type="email" id="amsvaProfileEmail" name="email" maxlength="191" required value="<?= View::e($amsva_customer['email']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaProfilePhone">Phone</label>
                                <input class="form-amsva-control" type="tel" id="amsvaProfilePhone" name="phone" maxlength="30" value="<?= View::e((string) ($amsva_customer['phone'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaProfileGender">Gender</label>
                                <select class="form-amsva-control" id="amsvaProfileGender" name="gender">
                                    <option value="">Prefer not to say</option>
                                    <option value="male" <?= ($amsva_customer['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                                    <option value="female" <?= ($amsva_customer['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                                    <option value="other" <?= ($amsva_customer['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                                </select>
                            </div>
                            <div class="col-md-6 d-flex align-items-end pb-1">
                                <div class="form-amsva-check">
                                    <input class="form-check-input" type="checkbox" id="amsvaProfileNewsletter" name="subscribed_to_news_letter" value="1" <?= ! empty($amsva_customer['subscribed_to_news_letter']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="amsvaProfileNewsletter">Subscribe to the newsletter</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="amsva-panel mb-4">
                        <h2 class="amsva-panel-title mb-1"><?= empty($amsva_customer['password']) ? 'Set Password' : 'Change Password' ?></h2>
                        <p class="text-muted small mb-4"><?= empty($amsva_customer['password']) ? 'Optional: set a password within 10 minutes of signing in with your social account to enable password login and manage connected providers.' : 'Leave blank to keep your current password.' ?></p>
                        <div class="row g-3">
                            <?php if (! empty($amsva_customer['password'])): ?>
                            <div class="col-md-4">
                                <label class="form-amsva-label" for="amsvaProfileCurrent">Current Password (required to change email or password)</label>
                                <input class="form-amsva-control" type="password" id="amsvaProfileCurrent" name="current_password" autocomplete="current-password">
                            </div>
                            <?php endif; ?>
                            <div class="col-md-4">
                                <label class="form-amsva-label" for="amsvaProfileNew">New Password</label>
                                <div class="amsva-password">
                                    <input class="form-amsva-control" type="password" id="amsvaProfileNew" name="new_password" minlength="12" maxlength="72" autocomplete="new-password">
                                    <button type="button" class="amsva-password-toggle" data-amsva-password-toggle aria-label="Show password"><i class="bi bi-eye"></i></button>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-amsva-label" for="amsvaProfileConfirm">Confirm New Password</label>
                                <input class="form-amsva-control" type="password" id="amsvaProfileConfirm" name="new_password_confirmation" minlength="12" maxlength="72" autocomplete="new-password">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-amsva-primary">Save Changes</button>
                </form>
            </div>
        </div>
    </div>
</section>
