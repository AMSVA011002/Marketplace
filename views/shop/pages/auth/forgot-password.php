<?php
/**
 * AMSVA Marketplace — Forgot password.
 *
 * @var string $amsva_base_url
 */
?>
<section class="amsva-section amsva-auth">
    <div class="amsva-container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <div class="amsva-auth-card">
                    <div class="amsva-auth-icon"><i class="bi bi-key"></i></div>
                    <h1 class="amsva-heading text-center mb-1">Forgot Password</h1>
                    <p class="text-center text-muted mb-4">Enter the e-mail address associated with your account and we will send you a reset link.</p>

                    <form method="post" action="<?= View::e($amsva_base_url) ?>customer/forgot-password" data-amsva-validate>
                        <?= Auth::csrfField() ?>

                        <div class="mb-4">
                            <label class="form-amsva-label" for="amsvaForgotEmail">Email <span class="text-danger">*</span></label>
                            <input class="form-amsva-control" type="email" id="amsvaForgotEmail" name="email" maxlength="191" required autocomplete="email">
                        </div>

                        <button type="submit" class="btn btn-amsva-primary w-100 btn-amsva-lg">Send Reset Link</button>
                    </form>

                    <p class="text-center text-muted mt-4 mb-0">
                        <a href="<?= View::e($amsva_base_url) ?>customer/login">Back to sign in</a>
                    </p>
                </div>

            </div>
        </div>
    </div>
</section>
