<?php
/**
 * AMSVA Marketplace — Customer account sidebar navigation.
 *
 * @var string $amsva_base_url
 * @var string $amsva_page_title
 * @var array  $amsva_customer
 */
$amsva_base_url = $amsva_base_url ?? Helper::url('/');
$amsva_customer = $amsva_customer ?? Auth::customer();
$amsva_current  = trim(Request::path(), '/');

$amsva_items = [
    ['label' => 'Dashboard',     'icon' => 'bi-grid-1x2',     'path' => 'customer/account',                         'match' => 'customer/account', 'exact' => true],
    ['label' => 'My Orders',     'icon' => 'bi-bag-check',    'path' => 'customer/account/orders',                  'match' => 'customer/account/orders'],
    ['label' => 'Address Book',  'icon' => 'bi-geo-alt',      'path' => 'customer/account/addresses',               'match' => 'customer/account/addresses'],
    ['label' => 'My Reviews',    'icon' => 'bi-star',         'path' => 'customer/account/reviews',                 'match' => 'customer/account/reviews'],
    ['label' => 'Wishlist',      'icon' => 'bi-heart',        'path' => 'customer/account/wishlist',                'match' => 'customer/account/wishlist'],
    ['label' => 'Profile',       'icon' => 'bi-person',       'path' => 'customer/account/profile',                 'match' => 'customer/account/profile'],
];
?>
<aside class="amsva-account-nav">
    <div class="amsva-account-user">
        <span class="amsva-avatar amsva-avatar--lg"><?= View::e(Helper::initials((string) ($amsva_customer['first_name'] ?? ''), (string) ($amsva_customer['last_name'] ?? ''))) ?></span>
        <div class="ms-2">
            <div class="fw-semibold" style="color:#060C3B"><?= View::e(trim(($amsva_customer['first_name'] ?? '') . ' ' . ($amsva_customer['last_name'] ?? ''))) ?></div>
            <div class="small text-muted text-truncate"><?= View::e((string) ($amsva_customer['email'] ?? '')) ?></div>
        </div>
    </div>

    <nav class="amsva-side-nav mt-3">
        <?php foreach ($amsva_items as $amsva_item): ?>
            <?php $amsva_is_active = $amsva_current === $amsva_item['match'] || (empty($amsva_item['exact']) && str_starts_with($amsva_current, $amsva_item['match'] . '/')); ?>
            <a class="<?= $amsva_is_active ? 'is-active' : '' ?>" href="<?= View::e($amsva_base_url . $amsva_item['path']) ?>"<?= $amsva_current === $amsva_item['match'] ? ' aria-current="page"' : '' ?>>
                <i class="bi <?= View::e($amsva_item['icon']) ?>"></i> <?= View::e($amsva_item['label']) ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <form method="post" action="<?= View::e($amsva_base_url) ?>customer/logout" class="mt-3">
        <?= Auth::csrfField() ?>
        <button type="submit" class="amsva-side-nav-link"><i class="bi bi-box-arrow-right"></i> Sign Out</button>
    </form>
</aside>
