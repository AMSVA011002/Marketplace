<?php
/**
 * AMSVA Marketplace — Admin "My Account" page.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_user
 * @var array  $amsva_roles
 */
$amsva_base_url = $amsva_base_url ?? Helper::url('/');
$amsva_user     = $amsva_user ?? Auth::admin() ?? [];
$amsva_role     = null;

foreach (($amsva_roles ?? []) as $amsva_role_row) {
    if ((int) $amsva_role_row['id'] === (int) ($amsva_user['role_id'] ?? 0)) { $amsva_role = $amsva_role_row; break; }
}

$amsva_permissions = json_decode((string) ($amsva_role['permissions'] ?? 'null'), true);
$amsva_permissions = is_array($amsva_permissions) ? $amsva_permissions : [];
$amsva_name_parts  = preg_split('/\s+/', trim((string) ($amsva_user['name'] ?? 'Admin'))) ?: ['Admin'];
$amsva_initials    = Helper::initials($amsva_name_parts[0] ?? 'A', $amsva_name_parts[1] ?? '');
?>
<?= View::make('admin/partials/page-head', [
    'amsva_page_title'  => 'My Account',
    'amsva_page_sub'    => 'Manage your administrator profile and password.',
    'amsva_breadcrumbs' => [['label' => 'Settings', 'url' => ''], ['label' => 'My Account', 'url' => '']],
    'amsva_page_actions' => '<button type="submit" form="amsvaAccountForm" class="amsva-btn amsva-btn-primary amsva-btn-sm"><i class="bi bi-check-lg"></i> Save</button>',
]) ?>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="amsva-card">
            <div class="amsva-card-body">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <span class="amsva-user-avatar" style="width:56px;height:56px;font-size:17px"><?= View::e($amsva_initials) ?></span>
                    <div>
                        <div class="amsva-cell-strong" style="font-size:15px"><?= View::e((string) ($amsva_user['name'] ?? '')) ?></div>
                        <div class="amsva-cell-muted"><?= View::e((string) ($amsva_user['email'] ?? '')) ?></div>
                    </div>
                </div>
                <dl class="amsva-info-list">
                    <div><dt>Role</dt><dd><?= View::e($amsva_role['name'] ?? 'Administrator') ?></dd></div>
                    <div><dt>Permission Type</dt><dd><?= View::e(ucfirst((string) ($amsva_role['permission_type'] ?? 'all'))) ?></dd></div>
                    <div><dt>Status</dt><dd><?= ((int) ($amsva_user['status'] ?? 1)) === 1 ? 'Active' : 'Inactive' ?></dd></div>
                    <div><dt>Last login</dt><dd><?= View::e($amsva_user['last_login_at'] ?? Helper::date($amsva_user['updated_at'] ?? null)) ?></dd></div>
                    <div><dt>Created</dt><dd><?= View::e(Helper::date($amsva_user['created_at'] ?? null, 'd M Y')) ?></dd></div>
                </dl>
                <?php if (count($amsva_permissions) > 0): ?>
                    <div class="amsva-cell-muted mt-4 mb-2" style="text-transform:uppercase;font-size:10.5px;letter-spacing:.6px">Permissions</div>
                    <div class="d-flex flex-wrap gap-1">
                        <?php foreach (array_slice($amsva_permissions, 0, 30) as $amsva_permission): ?>
                            <span class="amsva-badge amsva-badge--secondary" style="font-size:10.5px"><?= View::e((string) $amsva_permission) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <form id="amsvaAccountForm" method="post" action="<?= View::e($amsva_base_url . 'admin/user/account') ?>" novalidate>
            <?= Auth::csrfField() ?>

            <div class="amsva-card mb-3">
                <div class="amsva-card-head"><h2 class="amsva-card-title">Profile</h2></div>
                <div class="amsva-card-body">
                    <div class="amsva-form-grid">
                        <div>
                            <label class="amsva-form-label" for="amsvaAccountName">Name <span class="amsva-req">*</span></label>
                            <input class="amsva-input" type="text" id="amsvaAccountName" name="name" maxlength="191" required value="<?= View::e((string) ($amsva_user['name'] ?? '')) ?>">
                        </div>
                        <div>
                            <label class="amsva-form-label" for="amsvaAccountEmail">Email <span class="amsva-req">*</span></label>
                            <input class="amsva-input" type="email" id="amsvaAccountEmail" name="email" maxlength="191" required value="<?= View::e((string) ($amsva_user['email'] ?? '')) ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="amsva-card">
                <div class="amsva-card-head"><h2 class="amsva-card-title">Change Password</h2><span class="amsva-cell-muted">Leave blank to keep the current password</span></div>
                <div class="amsva-card-body">
                    <div class="amsva-form-grid">
                        <div>
                            <label class="amsva-form-label" for="amsvaAccountCurrentPassword">Current Password</label>
                            <input class="amsva-input" type="password" id="amsvaAccountCurrentPassword" name="current_password" autocomplete="current-password">
                        </div>
                        <div></div>
                        <div>
                            <label class="amsva-form-label" for="amsvaAccountNewPassword">New Password</label>
                            <input class="amsva-input" type="password" id="amsvaAccountNewPassword" name="new_password" minlength="12" maxlength="72" autocomplete="new-password">
                        </div>
                        <div>
                            <label class="amsva-form-label" for="amsvaAccountConfirmPassword">Confirm New Password</label>
                            <input class="amsva-input" type="password" id="amsvaAccountConfirmPassword" name="new_password_confirmation" minlength="12" maxlength="72" autocomplete="new-password">
                        </div>
                    </div>
                </div>
            </div>
        </form>
        <?php if (is_array($amsva_social_diagnostics ?? null)): ?>
        <section class="amsva-card mt-3" aria-labelledby="socialSetupHeading">
            <div class="amsva-card-head"><h2 class="amsva-card-title" id="socialSetupHeading">Customer social sign-in setup</h2></div>
            <div class="amsva-card-body">
                <p>These checks use the web server's PHP settings. They do not verify provider approval, connectivity or a successful login. No credentials are displayed.</p>
                <p>PHP cURL: <strong><?= $amsva_social_diagnostics['curl'] ? 'Available' : 'Missing — enable cURL in your hosting PHP settings' ?></strong><br>
                Canonical HTTPS URL: <strong><?= $amsva_social_diagnostics['base_url'] !== null ? View::e($amsva_social_diagnostics['base_url']) : 'Missing or invalid' ?></strong><br>
                Social database prerequisites: <strong><?= $amsva_social_diagnostics['database_ready'] ? 'Present' : 'Not ready or not readable — see the deployment README' ?></strong></p>
                <?php foreach ($amsva_social_diagnostics['providers'] as $amsva_status): ?>
                    <div class="mb-3">
                        <strong><?= View::e($amsva_status['label']) ?>: <?= $amsva_status['enabled'] ? 'Locally configured' : 'Disabled' ?></strong>
                        <div class="amsva-cell-muted">Credential source: <?= View::e($amsva_status['source']) ?>; <?= $amsva_status['credentials_present'] ? 'client ID and secret present' : 'client ID and/or secret missing' ?>.</div>
                        <?php if ($amsva_status['callback'] !== null): ?><div class="amsva-cell-muted">Callback: <code><?= View::e($amsva_status['callback']) ?></code></div><?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <p class="mb-0">Configure the HTTPS base URL and provider credentials privately on the host. If environment credentials are set, they override the private file as a pair. On an existing installation back up first and run the security schema upgrade if needed; ask a database administrator to inspect existing tables if it fails. See the customer social sign-in section in the deployment README. Instagram consumer sign-in is not supported.</p>
            </div>
        </section>
        <?php endif; ?>
    </div>
</div>
