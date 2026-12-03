<?php
/**
 * AMSVA Marketplace — Reset password.
 *
 * @var string $amsva_base_url
 * @var string $amsva_token
 */
$amsva_token = $amsva_token ?? '';
?>
<section class="amsva-section amsva-auth">
    <div class="amsva-container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <div class="amsva-auth-card">
                    <div class="amsva-auth-icon"><i class="bi bi-shield-lock"></i></div>
                    <h1 class="amsva-heading text-center mb-1">Reset Password</h1>
                    <p class="text-center text-muted mb-4">Choose a new password for your account.</p>

                    <form method="post" action="<?= View::e($amsva_base_url) ?>customer/reset-password" data-amsva-validate>
                        <?= Auth::csrfField() ?>
                        <input type="hidden" name="token" value="<?= View::e($amsva_token) ?>">

                        <div class="mb-3">
                            <label class="form-amsva-label" for="amsvaResetPassword">New Password <span class="text-danger">*</span></label>
                            <div class="amsva-password">
                                <input class="form-amsva-control" type="password" id="amsvaResetPassword" name="password" minlength="12" maxlength="72" required autocomplete="new-password">
                                <button type="button" class="amsva-password-toggle" data-amsva-password-toggle aria-label="Show password"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-amsva-label" for="amsvaResetConfirm">Confirm New Password <span class="text-danger">*</span></label>
                            <input class="form-amsva-control" type="password" id="amsvaResetConfirm" name="password_confirmation" minlength="12" maxlength="72" required autocomplete="new-password">
                        </div>

                        <button type="submit" class="btn btn-amsva-primary w-100 btn-amsva-lg">Reset Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
