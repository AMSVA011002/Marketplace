<?php
/**
 * AMSVA Marketplace — Customer order history.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_orders
 * @var array  $amsva_customer
 */
?>
<?= View::make('shop/partials/breadcrumbs', [
    'amsva_base_url' => $amsva_base_url,
    'amsva_trail'    => [['name' => 'My Account', 'slug' => ''], ['name' => 'My Orders', 'slug' => '']],
]) ?>

<section class="amsva-section amsva-section--tight">
    <div class="amsva-container">
        <h1 class="amsva-heading mb-4">My Orders</h1>

        <div class="row g-4">
            <div class="col-lg-3">
                <?= View::make('shop/partials/account-nav', ['amsva_base_url' => $amsva_base_url, 'amsva_customer' => $amsva_customer ?? Auth::customer()]) ?>
            </div>

            <div class="col-lg-9">
                <div class="amsva-panel">
                    <h2 class="amsva-panel-title mb-3">Order History</h2>
                    <?= View::make('shop/partials/order-table', ['amsva_base_url' => $amsva_base_url, 'amsva_orders' => $amsva_orders ?? []]) ?>
                </div>
            </div>
        </div>
    </div>
</section>
