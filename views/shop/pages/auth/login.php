<?php
/**
 * AMSVA Marketplace — Customer sign in.
 *
 * @var string $amsva_base_url
 * @var string $amsva_old_email
 */
$amsva_old_email = $amsva_old_email ?? '';
?>
<section class="amsva-section amsva-auth">
    <div class="amsva-container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <div class="amsva-auth-card">
                    <h1 class="amsva-heading text-center mb-1">Sign In</h1>
                    <p class="text-center text-muted mb-4">Welcome back! Please enter your details.</p>

                    <form method="post" action="<?= View::e($amsva_base_url) ?>customer/login" data-amsva-validate>
                        <?= Auth::csrfField() ?>

                        <div class="mb-3">
                            <label class="form-amsva-label" for="amsvaLoginEmail">Email <span class="text-danger">*</span></label>
                            <input class="form-amsva-control" type="email" id="amsvaLoginEmail" name="email" maxlength="191" required
                                   autocomplete="email" value="<?= View::e($amsva_old_email) ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-amsva-label d-flex justify-content-between" for="amsvaLoginPassword">
                                <span>Password <span class="text-danger">*</span></span>
                                <a class="small" href="<?= View::e($amsva_base_url) ?>customer/forgot-password">Forgot Password?</a>
                            </label>
                            <div class="amsva-password">
                                <input class="form-amsva-control" type="password" id="amsvaLoginPassword" name="password" required autocomplete="current-password">
                                <button type="button" class="amsva-password-toggle" data-amsva-password-toggle aria-label="Show password"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>

                        <div class="form-amsva-check mb-4">
                            <input class="form-check-input" type="checkbox" id="amsvaRemember" name="remember" value="1">
                            <label class="form-check-label" for="amsvaRemember">Remember me</label>
                        </div>

                        <button type="submit" class="btn btn-amsva-primary w-100 btn-amsva-lg">Sign In</button>
                    </form>

                    <p class="text-center text-muted mt-4 mb-0">
                        New here? <a href="<?= View::e($amsva_base_url) ?>customer/register">Create an account</a>
                    </p>
                </div>

                <div class="amsva-demo-creds">
                    <strong>Demo customer</strong> nimal@example.com · customer123
                </div>
            </div>
        </div>
    </div>
</section>
