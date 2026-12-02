<?php
/**
 * AMSVA Marketplace — Customer account dashboard.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_customer
 * @var array  $amsva_orders        latest 5 orders
 * @var int    $amsva_orders_total
 * @var array  $amsva_addresses
 * @var int    $amsva_reviews
 * @var array  $amsva_wishlist
 */
$amsva_default_address = null;

foreach (($amsva_addresses ?? []) as $amsva_address) {
    if (! empty($amsva_address['default_address'])) {
        $amsva_default_address = $amsva_address;
        break;
    }
}

$amsva_default_address ??= ($amsva_addresses[0] ?? null);
?>
<?= View::make('shop/partials/breadcrumbs', [
    'amsva_base_url' => $amsva_base_url,
    'amsva_trail'    => [['name' => 'My Account', 'slug' => '']],
]) ?>

<section class="amsva-section amsva-section--tight">
    <div class="amsva-container">
        <div class="amsva-account-head">
            <div>
                <span class="amsva-eyebrow">My Account</span>
                <h1 class="amsva-heading mb-0">Hello, <?= View::e($amsva_customer['first_name']) ?>!</h1>
            </div>
            <a class="btn btn-amsva-outline btn-amsva-sm" href="<?= View::e($amsva_base_url) ?>customer/account/profile">
                <i class="bi bi-pencil me-1"></i> Edit Profile
            </a>
        </div>

        <div class="row g-4">
            <div class="col-lg-3">
                <?= View::make('shop/partials/account-nav', ['amsva_base_url' => $amsva_base_url, 'amsva_customer' => $amsva_customer]) ?>
            </div>

            <div class="col-lg-9">
                <?php if (empty($amsva_customer['email'])): ?>
                <div class="amsva-panel mb-4"><p class="mb-0">Please <a href="<?= View::e($amsva_base_url) ?>customer/account/profile">add your name and contact email</a> to complete your profile.</p></div>
                <?php endif; ?>
                <?php if (array_filter(array_keys(SocialAuth::PROVIDERS), static fn ($provider) => SocialAuth::config($provider) !== null)): ?>
                <section class="amsva-panel mb-4" aria-labelledby="amsvaSocialHeading">
                    <h2 class="amsva-panel-title" id="amsvaSocialHeading">Connected sign-in methods</h2>
                    <p class="small text-muted">Connect an account to use it for future sign-ins. Your password is required to connect or disconnect. <?php if (empty($amsva_customer['password'])): ?><a href="<?= View::e($amsva_base_url) ?>customer/account/profile">Set a password first.</a><?php endif; ?></p>
                    <?php foreach (SocialAuth::PROVIDERS as $amsva_provider => $amsva_label): ?>
                        <?php if (SocialAuth::config($amsva_provider) === null) continue; $amsva_connected = in_array($amsva_provider, $amsva_social_connected ?? [], true); ?>
                        <form class="amsva-connect-form" method="post" action="<?= View::e($amsva_base_url) ?>customer/social/<?= View::e($amsva_provider) ?>/<?= $amsva_connected ? 'unlink' : 'start' ?>">
                            <?= Auth::csrfField() ?>
                            <strong><img class="amsva-provider-icon" src="<?= View::e(Helper::asset('img/social/' . $amsva_provider . '.svg')) ?>" alt="" width="20" height="20"><?= View::e($amsva_label) ?> <small><?= $amsva_connected ? 'Connected' : 'Not connected' ?></small></strong>
                            <label class="visually-hidden" for="password-<?= View::e($amsva_provider) ?>">Account password for <?= View::e($amsva_label) ?></label>
                            <input class="form-amsva-control" id="password-<?= View::e($amsva_provider) ?>" type="password" name="password" placeholder="Account password" autocomplete="current-password" required <?= empty($amsva_customer['password']) ? 'disabled' : '' ?>>
                            <button class="btn btn-amsva-outline btn-amsva-sm" type="submit" <?= empty($amsva_customer['password']) ? 'disabled' : '' ?>><?= $amsva_connected ? 'Disconnect' : 'Connect' ?></button>
                        </form>
                    <?php endforeach; ?>
                </section>
                <?php endif; ?>

                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-3">
                        <a class="amsva-stat" href="<?= View::e($amsva_base_url) ?>customer/account/orders">
                            <i class="bi bi-bag-check"></i>
                            <strong><?= (int) ($amsva_orders_total ?? 0) ?></strong>
                            <span>Orders</span>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a class="amsva-stat" href="<?= View::e($amsva_base_url) ?>customer/account/addresses">
                            <i class="bi bi-geo-alt"></i>
                            <strong><?= count($amsva_addresses ?? []) ?></strong>
                            <span>Addresses</span>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a class="amsva-stat" href="<?= View::e($amsva_base_url) ?>customer/account/reviews">
                            <i class="bi bi-star"></i>
                            <strong><?= (int) ($amsva_reviews ?? 0) ?></strong>
                            <span>Reviews</span>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a class="amsva-stat" href="<?= View::e($amsva_base_url) ?>customer/account/wishlist">
                            <i class="bi bi-heart"></i>
                            <strong><?= count($amsva_wishlist ?? []) ?></strong>
                            <span>Wishlist</span>
                        </a>
                    </div>
                </div>

                <div class="amsva-panel mb-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h2 class="amsva-panel-title mb-0">Recent Orders</h2>
                        <a class="small" href="<?= View::e($amsva_base_url) ?>customer/account/orders">View All</a>
                    </div>
                    <?= View::make('shop/partials/order-table', ['amsva_base_url' => $amsva_base_url, 'amsva_orders' => $amsva_orders ?? []]) ?>
                </div>

                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="amsva-panel h-100">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h2 class="amsva-panel-title mb-0">Account Information</h2>
                                <a class="small" href="<?= View::e($amsva_base_url) ?>customer/account/profile">Edit</a>
                            </div>
                            <div class="small">
                                <div class="mb-2">
                                    <div class="text-muted">Contact Information</div>
                                    <div><?= View::e(trim($amsva_customer['first_name'] . ' ' . $amsva_customer['last_name'])) ?></div>
                                    <div><?= View::e($amsva_customer['email']) ?></div>
                                    <?php if (! empty($amsva_customer['phone'])): ?><div><?= View::e($amsva_customer['phone']) ?></div><?php endif; ?>
                                    <div class="mt-1">
                                        <span class="badge bg-<?= ! empty($amsva_customer['subscribed_to_news_letter']) ? 'success' : 'secondary' ?>">
                                            <?= ! empty($amsva_customer['subscribed_to_news_letter']) ? 'Subscribed to newsletter' : 'Not subscribed' ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="text-muted">Member since <?= View::e(Helper::date($amsva_customer['created_at'] ?? null, 'd M Y')) ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="amsva-panel h-100">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h2 class="amsva-panel-title mb-0">Default Address</h2>
                                <a class="small" href="<?= View::e($amsva_base_url) ?>customer/account/addresses">Manage</a>
                            </div>
                            <?php if ($amsva_default_address === null): ?>
                                <p class="text-muted small mb-2">You have not saved an address yet.</p>
                                <a class="btn btn-amsva-outline btn-amsva-sm" href="<?= View::e($amsva_base_url) ?>customer/account/addresses/create">Add Address</a>
                            <?php else: ?>
                                <div class="small">
                                    <div><?= View::e(trim($amsva_default_address['first_name'] . ' ' . $amsva_default_address['last_name'])) ?></div>
                                    <div><?= View::e($amsva_default_address['address1']) ?></div>
                                    <?php if (! empty($amsva_default_address['address2'])): ?><div><?= View::e($amsva_default_address['address2']) ?></div><?php endif; ?>
                                    <div><?= View::e($amsva_default_address['city']) ?>, <?= View::e($amsva_default_address['country']) ?> <?= View::e($amsva_default_address['postcode']) ?></div>
                                    <?php if (! empty($amsva_default_address['phone'])): ?><div>T: <?= View::e($amsva_default_address['phone']) ?></div><?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
