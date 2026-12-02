<?php
/**
 * AMSVA Marketplace — Admin sign in.
 *
 * @var string $amsva_base_url
 * @var string $amsva_old_email
 */
$amsva_base_url  = $amsva_base_url ?? Helper::url('/');
$amsva_old_email = $amsva_old_email ?? '';
$amsva_store_name = (string) Config::get('app.name', 'AMSVA Marketplace');
?>
<div class="amsva-login-body">
    <a class="amsva-login-back" href="<?= View::e($amsva_base_url) ?>"><i class="bi bi-arrow-left me-1"></i> Back to store</a>

    <div class="amsva-login-card">
        <div class="amsva-login-brand">
            <span class="amsva-login-brand-mark">AM</span>
            <span class="amsva-login-brand-text"><?= View::e($amsva_store_name) ?><small>Administration</small></span>
        </div>

        <h1 class="amsva-login-title">Sign in to continue</h1>
        <p class="amsva-login-sub">Enter your administrator credentials below.</p>

        <form method="post" action="<?= View::e($amsva_base_url) ?>admin/login" novalidate>
            <?= Auth::csrfField() ?>

            <div class="mb-3">
                <label class="amsva-form-label" for="amsvaAdminEmail">Email <span class="amsva-req">*</span></label>
                <input class="amsva-input" type="email" id="amsvaAdminEmail" name="email" maxlength="191" required autocomplete="username" value="<?= View::e($amsva_old_email) ?>" placeholder="admin@example.com">
            </div>

            <div class="mb-3">
                <label class="amsva-form-label" for="amsvaAdminPassword">Password <span class="amsva-req">*</span></label>
                <input class="amsva-input" type="password" id="amsvaAdminPassword" name="password" required autocomplete="current-password" placeholder="••••••••">
            </div>

            <label class="amsva-check mb-4">
                <input type="checkbox" name="remember" value="1"> Remember me
            </label>

            <button type="submit" class="amsva-btn amsva-btn-primary w-100" style="padding:11px 17px">Sign In</button>
        </form>

        <div class="amsva-login-demo">
            <strong>Demo credentials</strong><br>
            Email <code>admin@amsva.test</code> · Password <code>admin123</code>
        </div>
    </div>
</div>
