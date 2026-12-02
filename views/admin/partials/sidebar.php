<?php
/**
 * AMSVA Marketplace — Admin sidebar navigation (Bagisto menu tree).
 *
 * @var string $amsva_base_url
 * @var string $amsva_current   current request path, e.g. /admin/catalog/products
 * @var array  $amsva_admin
 */

$amsva_base_url = $amsva_base_url ?? Helper::url('/');
$amsva_current  = trim((string) ($amsva_current ?? Request::path()), '/');
$amsva_admin    = $amsva_admin ?? Auth::admin();

$amsva_is_active = static function (string $amsva_path, bool $amsva_exact = false) use ($amsva_current): bool {
    $amsva_path = trim($amsva_path, '/');

    return $amsva_current === $amsva_path || (! $amsva_exact && str_starts_with($amsva_current, $amsva_path . '/'));
};

$amsva_has_active = static function (array $amsva_paths) use ($amsva_is_active): bool {
    foreach ($amsva_paths as $amsva_path) {
        if ($amsva_is_active($amsva_path)) { return true; }
    }

    return false;
};

$amsva_menu = [
    ['type' => 'link', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'path' => 'admin/dashboard'],
    ['type' => 'section', 'label' => 'Sales'],
    ['type' => 'group', 'label' => 'Sales', 'icon' => 'bi-bag', 'id' => 'amsvaNavSales', 'paths' => ['admin/sales'], 'items' => [
        ['label' => 'Orders', 'path' => 'admin/sales/orders'],
        ['label' => 'Shipments', 'path' => 'admin/sales/shipments'],
        ['label' => 'Invoices', 'path' => 'admin/sales/invoices'],
        ['label' => 'Refunds', 'path' => 'admin/sales/refunds'],
        ['label' => 'Transactions', 'path' => 'admin/sales/transactions'],
    ]],
    ['type' => 'group', 'label' => 'Catalog', 'icon' => 'bi-box-seam', 'id' => 'amsvaNavCatalog', 'paths' => ['admin/catalog'], 'items' => [
        ['label' => 'Products', 'path' => 'admin/catalog/products'],
        ['label' => 'Categories', 'path' => 'admin/catalog/categories'],
        ['label' => 'Brands', 'path' => 'admin/catalog/brands'],
        ['label' => 'Attributes', 'path' => 'admin/catalog/attributes'],
        ['label' => 'Attribute Families', 'path' => 'admin/catalog/families'],
    ]],
    ['type' => 'group', 'label' => 'Customers', 'icon' => 'bi-people', 'id' => 'amsvaNavCustomers', 'paths' => ['admin/customers'], 'items' => [
        ['label' => 'Customers', 'path' => 'admin/customers/customers'],
        ['label' => 'Groups', 'path' => 'admin/customers/groups'],
        ['label' => 'Reviews', 'path' => 'admin/customers/reviews'],
    ]],
    ['type' => 'group', 'label' => 'Marketing', 'icon' => 'bi-megaphone', 'id' => 'amsvaNavMarketing', 'paths' => ['admin/marketing'], 'items' => [
        ['label' => 'Promotions', 'type' => 'heading'],
        ['label' => 'Catalog Rules', 'path' => 'admin/marketing/promotions/catalog-rules'],
        ['label' => 'Cart Rules', 'path' => 'admin/marketing/promotions/cart-rules'],
        ['label' => 'Communications', 'type' => 'heading'],
        ['label' => 'Email Templates', 'path' => 'admin/marketing/communications/email-templates'],
        ['label' => 'Subscribers', 'path' => 'admin/marketing/communications/subscribers'],
        ['label' => 'Search SEO', 'type' => 'heading'],
        ['label' => 'Search Terms', 'path' => 'admin/marketing/search-seo/search-terms'],
        ['label' => 'Search Synonyms', 'path' => 'admin/marketing/search-seo/search-synonyms'],
    ]],
    ['type' => 'group', 'label' => 'Content', 'icon' => 'bi-file-earmark-text', 'id' => 'amsvaNavContent', 'paths' => ['admin/content'], 'items' => [
        ['label' => 'CMS Pages', 'path' => 'admin/content/cms/pages'],
        ['label' => 'Blocks', 'path' => 'admin/content/cms/blocks'],
    ]],
    ['type' => 'group', 'label' => 'Appearance', 'icon' => 'bi-palette', 'id' => 'amsvaNavAppearance', 'paths' => ['admin/appearance'], 'items' => [
        ['label' => 'Themes', 'path' => 'admin/appearance/themes'],
    ]],
    ['type' => 'group', 'label' => 'Settings', 'icon' => 'bi-gear', 'id' => 'amsvaNavSettings', 'paths' => ['admin/settings', 'admin/user'], 'items' => [
        ['label' => 'Locales', 'path' => 'admin/settings/locales'],
        ['label' => 'Currencies', 'path' => 'admin/settings/currencies'],
        ['label' => 'Exchange Rates', 'path' => 'admin/settings/exchange-rates'],
        ['label' => 'Inventory Sources', 'path' => 'admin/settings/inventory-sources'],
        ['label' => 'Channels', 'path' => 'admin/settings/channels'],
        ['label' => 'Users', 'path' => 'admin/settings/users'],
        ['label' => 'Roles', 'path' => 'admin/settings/roles'],
    ]],
];

if (Auth::financeAccess()) {
    $amsva_finance_menu = [
        ['type' => 'link', 'label' => 'Finance overview', 'icon' => 'bi-graph-up-arrow', 'path' => 'admin/finance', 'exact' => true],
        ['type' => 'link', 'label' => 'Cash & purchases', 'icon' => 'bi-journal-text', 'path' => 'admin/finance/entries'],
        ['type' => 'link', 'label' => 'Taxes', 'icon' => 'bi-percent', 'path' => 'admin/finance/taxes'],
    ];
    $amsva_menu = Auth::financeStaff() ? $amsva_finance_menu : array_merge($amsva_finance_menu, $amsva_menu);
}

$amsva_render_items = static function (array $amsva_items) use ($amsva_base_url, $amsva_is_active): void {
    foreach ($amsva_items as $amsva_item) {
        if (($amsva_item['type'] ?? '') === 'heading') {
            echo '<div class="amsva-nav-sub-heading">' . View::e($amsva_item['label']) . '</div>';
            continue;
        }

        echo '<a class="' . ($amsva_is_active($amsva_item['path']) ? 'is-active' : '') . '" href="' . View::e($amsva_base_url . $amsva_item['path']) . '">' . View::e($amsva_item['label']) . '</a>';
    }
};
?>
<aside class="amsva-sidebar" data-amsva-sidebar>
    <a class="amsva-sidebar-brand" href="<?= View::e($amsva_base_url . (Auth::financeStaff() ? 'admin/finance' : 'admin/dashboard')) ?>" style="text-decoration:none">
        <span class="amsva-sidebar-brand-mark">AM</span>
        <span class="amsva-sidebar-brand-text">AMSVA<small>Marketplace Admin</small></span>
    </a>

    <nav class="amsva-sidebar-nav">
        <?php foreach ($amsva_menu as $amsva_entry): ?>
            <?php if ($amsva_entry['type'] === 'link'): ?>
                <div class="amsva-nav-item">
                    <?php $amsva_active = $amsva_is_active($amsva_entry['path'], $amsva_entry['exact'] ?? false); ?>
                    <a class="amsva-nav-link <?= $amsva_active ? 'is-active' : '' ?>" href="<?= View::e($amsva_base_url . $amsva_entry['path']) ?>"<?= $amsva_active && $amsva_current === trim($amsva_entry['path'], '/') ? ' aria-current="page"' : '' ?>>
                        <i class="bi <?= View::e($amsva_entry['icon']) ?>"></i> <?= View::e($amsva_entry['label']) ?>
                    </a>
                </div>
            <?php elseif ($amsva_entry['type'] === 'group'): ?>
                <div class="amsva-nav-item">
                    <button class="amsva-nav-link" type="button" data-bs-toggle="collapse" data-bs-target="#<?= View::e($amsva_entry['id']) ?>" aria-expanded="false" aria-controls="<?= View::e($amsva_entry['id']) ?>">
                        <i class="bi <?= View::e($amsva_entry['icon']) ?>"></i> <?= View::e($amsva_entry['label']) ?>
                        <i class="bi bi-chevron-down amsva-nav-caret"></i>
                    </button>
                    <div class="collapse amsva-nav-sub" id="<?= View::e($amsva_entry['id']) ?>">
                        <?php $amsva_render_items($amsva_entry['items']); ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <div class="amsva-sidebar-foot">
        <a href="<?= View::e($amsva_base_url) ?>admin/user/account"><i class="bi bi-person-circle"></i> My Account</a>
        <a href="<?= View::e($amsva_base_url) ?>" target="_blank" rel="noopener"><i class="bi bi-shop"></i> View Storefront</a>
        <form method="post" action="<?= View::e($amsva_base_url) ?>admin/logout">
            <?= Auth::csrfField() ?>
            <button type="submit" class="amsva-nav-link" style="width:100%"><i class="bi bi-box-arrow-right"></i> Logout</button>
        </form>
    </div>
</aside>
<div class="amsva-backdrop" data-amsva-backdrop></div>
