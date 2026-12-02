<?php
/**
 * AMSVA Marketplace — Admin top bar.
 *
 * @var string $amsva_base_url
 * @var string $amsva_page_title
 * @var string $amsva_admin_name
 * @var array  $amsva_admin
 */
$amsva_base_url    = $amsva_base_url ?? Helper::url('/');
$amsva_page_title  = $amsva_page_title ?? 'Dashboard';
$amsva_admin       = $amsva_admin ?? Auth::admin();
$amsva_admin_name  = $amsva_admin_name ?? ($amsva_admin['name'] ?? 'Admin');
$amsva_initials    = preg_match('#^(\S)\S*\s+(\S)#', $amsva_admin_name, $amsva_matches) ? strtoupper($amsva_matches[1] . $amsva_matches[2]) : strtoupper(substr($amsva_admin_name, 0, 2));
$amsva_pending     = (int) Db::value("SELECT COUNT(*) FROM `orders` WHERE `status` IN ('pending', 'pending_payment')", [], 0);
?>
<header class="amsva-topbar">
    <button class="amsva-topbar-icon amsva-burger" type="button" data-amsva-sidebar-toggle aria-label="Toggle navigation">
        <i class="bi bi-list"></i>
    </button>

    <div class="amsva-topbar-title"><?= View::e($amsva_page_title) ?></div>

    <?php if (! Auth::financeStaff()): ?>
    <form class="amsva-topbar-search" data-amsva-top-search method="get" action="<?= View::e($amsva_base_url) ?>admin/catalog/products" role="search">
        <i class="bi bi-search"></i>
        <label class="visually-hidden" for="amsvaAdminSearch">Search products</label>
        <input type="search" id="amsvaAdminSearch" name="search" maxlength="191" value="<?= View::e(Request::path() === '/admin/catalog/products' ? Request::string('search') : '') ?>" placeholder="Search products by name or SKU…" autocomplete="off">
    </form>
    <?php endif; ?>

    <div class="amsva-topbar-actions">
        <a class="amsva-topbar-icon" href="<?= View::e($amsva_base_url) ?>" target="_blank" rel="noopener" title="View storefront" aria-label="View storefront"><i class="bi bi-shop"></i></a>
        <?php if (! Auth::financeStaff()): ?>
        <a class="amsva-topbar-icon" href="<?= View::e($amsva_base_url) ?>admin/sales/orders?status=pending" title="Pending orders" aria-label="Pending orders">
            <i class="bi bi-bell"></i>
            <?php if ($amsva_pending > 0): ?><span class="amsva-dot"></span><?php endif; ?>
        </a>
        <?php endif; ?>

        <div class="dropdown">
            <button class="amsva-user-menu" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="amsva-user-avatar"><?= View::e($amsva_initials) ?></span>
                <span class="amsva-user-meta">
                    <strong><?= View::e($amsva_admin_name) ?></strong>
                    <small><?= View::e((string) ($amsva_admin['email'] ?? '')) ?></small>
                </span>
                <i class="bi bi-chevron-down" style="font-size:11px;color:#6B7280"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="font-size:13.2px;min-width:200px">
                <li><h6 class="dropdown-header" style="font-size:11px"><?= View::e((string) ($amsva_admin['email'] ?? '')) ?></h6></li>
                <li><a class="dropdown-item" href="<?= View::e($amsva_base_url) ?>admin/user/account"><i class="bi bi-person me-2"></i>My Account</a></li>
                <li><a class="dropdown-item" href="<?= View::e($amsva_base_url) ?>" target="_blank" rel="noopener"><i class="bi bi-shop me-2"></i>View Storefront</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="post" action="<?= View::e($amsva_base_url) ?>admin/logout">
                        <?= Auth::csrfField() ?>
                        <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
