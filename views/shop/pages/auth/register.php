<?php
/**
 * AMSVA Marketplace — Customer registration.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_old
 */
$amsva_old = $amsva_old ?? [];

$amsva_value = static fn (string $amsva_key): string => View::e((string) ($amsva_old[$amsva_key] ?? ''));
?>
<section class="amsva-section amsva-auth">
    <div class="amsva-container">
        <div class="row justify-content-center">
            <div class="col-md-10 col-lg-7">
                <div class="amsva-auth-card">
                    <h1 class="amsva-heading text-center mb-1">Create an Account</h1>
                    <p class="text-center text-muted mb-4">Join AMSVA Marketplace to track orders, save addresses and more.</p>

                    <form method="post" action="<?= View::e($amsva_base_url) ?>customer/register" data-amsva-validate>
                        <?= Auth::csrfField() ?>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaRegFirst">First Name <span class="text-danger">*</span></label>
                                <input class="form-amsva-control" type="text" id="amsvaRegFirst" name="first_name" maxlength="100" required value="<?= $amsva_value('first_name') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaRegLast">Last Name <span class="text-danger">*</span></label>
                                <input class="form-amsva-control" type="text" id="amsvaRegLast" name="last_name" maxlength="100" required value="<?= $amsva_value('last_name') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaRegEmail">Email <span class="text-danger">*</span></label>
                                <input class="form-amsva-control" type="email" id="amsvaRegEmail" name="email" maxlength="191" required autocomplete="email" value="<?= $amsva_value('email') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaRegPhone">Phone</label>
                                <input class="form-amsva-control" type="tel" id="amsvaRegPhone" name="phone" maxlength="30" value="<?= $amsva_value('phone') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaRegPassword">Password <span class="text-danger">*</span></label>
                                <div class="amsva-password">
                                    <input class="form-amsva-control" type="password" id="amsvaRegPassword" name="password" minlength="12" maxlength="72" required autocomplete="new-password">
                                    <button type="button" class="amsva-password-toggle" data-amsva-password-toggle aria-label="Show password"><i class="bi bi-eye"></i></button>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaRegConfirm">Confirm Password <span class="text-danger">*</span></label>
                                <input class="form-amsva-control" type="password" id="amsvaRegConfirm" name="password_confirmation" minlength="12" maxlength="72" required autocomplete="new-password">
                            </div>
                            <div class="col-md-6">
                                <label class="form-amsva-label" for="amsvaRegGender">Gender</label>
                                <select class="form-amsva-control" id="amsvaRegGender" name="gender">
                                    <option value="">Prefer not to say</option>
                                    <option value="male" <?= ($amsva_old['gender'] ?? '') === 'male' ? 'selected' : '' ?>>Male</option>
                                    <option value="female" <?= ($amsva_old['gender'] ?? '') === 'female' ? 'selected' : '' ?>>Female</option>
                                    <option value="other" <?= ($amsva_old['gender'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <div class="form-amsva-check">
                                    <input class="form-check-input" type="checkbox" id="amsvaRegSubscribe" name="is_subscribed" value="1" <?= ! empty($amsva_old['is_subscribed']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="amsvaRegSubscribe">Subscribe to the newsletter</label>
                                </div>
                            </div>
                            <div class="col-12 mt-4">
                                <button type="submit" class="btn btn-amsva-primary w-100 btn-amsva-lg">Create Account</button>
                            </div>
                        </div>
                    </form>

                    <p class="text-center text-muted mt-4 mb-0">
                        Already have an account? <a href="<?= View::e($amsva_base_url) ?>customer/login">Sign in</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
