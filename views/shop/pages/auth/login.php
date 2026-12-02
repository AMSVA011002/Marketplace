<?php
/**
 * AMSVA Marketplace — Customer sign in.
 *
 * @var string $amsva_base_url
 * @var string $amsva_old_email
 */
$amsva_old_email = $amsva_old_email ?? '';
?>
<section class="amsva-section amsva-auth amsva-auth--login">
    <div class="amsva-container">
        <div class="amsva-login-wrap">
                <div class="amsva-auth-card">
                    <h1 class="amsva-heading text-center mb-1">Sign In</h1>
                    <p class="amsva-login-intro">Welcome back! Please enter your details.</p>

                    <form method="post" action="<?= View::e($amsva_base_url) ?>customer/login" data-amsva-validate>
                        <?= Auth::csrfField() ?>

                        <div class="amsva-login-field">
                            <label class="form-amsva-label" for="amsvaLoginEmail">Email <span class="text-danger">*</span></label>
                            <input class="form-amsva-control" type="email" id="amsvaLoginEmail" name="email" maxlength="191" required
                                   autocomplete="email" placeholder="Enter your email" value="<?= View::e($amsva_old_email) ?>">
                        </div>

                        <div class="amsva-login-field">
                            <div class="amsva-login-label-row">
                                <label class="form-amsva-label" for="amsvaLoginPassword">Password <span class="text-danger">*</span></label>
                                <a href="<?= View::e($amsva_base_url) ?>customer/forgot-password">Forgot Password?</a>
                            </div>
                            <div class="amsva-password">
                                <input class="form-amsva-control" type="password" id="amsvaLoginPassword" name="password" required autocomplete="current-password" placeholder="Enter your password">
                                <button type="button" class="amsva-password-toggle" data-amsva-password-toggle aria-label="Show password"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-amsva-primary w-100 btn-amsva-lg">Sign In</button>
                    </form>

                    <div class="amsva-auth-divider"><span>or continue with</span></div>
                    <div class="amsva-social-login">
                        <?php foreach (SocialAuth::PROVIDERS as $amsva_provider => $amsva_label): ?>
                            <?php $amsva_enabled = SocialAuth::config($amsva_provider) !== null; ?>
                            <form method="post" action="<?= View::e($amsva_base_url) ?>customer/social/<?= View::e($amsva_provider) ?>/start">
                                <?= Auth::csrfField() ?>
                                <button class="amsva-social-login-button" type="submit" <?= $amsva_enabled ? '' : 'disabled' ?> aria-label="Continue with <?= View::e($amsva_label) ?><?= $amsva_enabled ? '' : ' (not configured)' ?>">
                                    <img class="amsva-provider-icon" src="<?= View::e(Helper::asset('img/social/' . $amsva_provider . '.svg')) ?>" alt="" width="20" height="20"><span>Continue with <?= View::e($amsva_label) ?></span>
                                </button>
                            </form>
                        <?php endforeach; ?>
                    </div>
                    <p class="amsva-social-help">New here? Your first social sign-in creates an account. To connect a provider to an existing account, sign in first and connect it in My Account. Unavailable options are not configured yet.</p>
                    <p class="text-center text-muted mt-4 mb-0">
                        New here? <a href="<?= View::e($amsva_base_url) ?>customer/register">Create an account</a>
                    </p>
                </div>
        </div>
    </div>
</section>
