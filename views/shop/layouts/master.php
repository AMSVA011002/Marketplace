<?php
/**
 * AMSVA Marketplace — Storefront master layout.
 *
 * @var string $amsva_content  rendered page markup
 * @var array  $amsva_flash    queued flash messages
 */

$amsva_meta_title       = $amsva_meta_title ?? ($amsva_page_title ?? 'Home');
$amsva_meta_description = $amsva_meta_description ?? '';
$amsva_store_name       = (string) Config::get('app.name', 'AMSVA Marketplace');
$amsva_current_path     = Request::path();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script src="<?= View::e(Helper::asset('js/context-menu.js') . '?v=' . (string) @filemtime(Config::rootPath() . '/assets/js/context-menu.js')) ?>"></script>
    <title><?= View::e($amsva_meta_title) ?> · <?= View::e($amsva_store_name) ?></title>
    <meta name="description" content="<?= View::e($amsva_meta_description) ?>">
    <meta name="amsva-csrf-token" content="<?= View::e(Auth::csrfToken()) ?>">
    <meta name="amsva-base-url" content="<?= View::e($amsva_base_url ?? Helper::url('/')) ?>">
    <meta name="amsva-currency-symbol" content="<?= View::e(Helper::currencySymbol(Helper::currency())) ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= View::e(Helper::asset('vendor/bootstrap/css/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= View::e(Helper::asset('vendor/bootstrap-icons/css/bootstrap-icons.min.css?v=1.13.2-amsva1')) ?>">
    <link rel="stylesheet" href="<?= View::e(Helper::asset('css/shop.css') . '?v=' . (string) @filemtime(Config::rootPath() . '/assets/css/shop.css')) ?>">
    <noscript><style>@media (min-width: 1200px) { .amsva-header-inner { flex-wrap: wrap; } .amsva-header-inner .amsva-nav { order: 3; flex: 1 0 100%; flex-wrap: wrap; } }</style></noscript>
    <link rel="icon" type="image/svg+xml" href="<?= View::e(Helper::asset('img/favicon.svg')) ?>">
</head>
<body class="shop-body">

<?= View::make('shop/partials/header', [
    'amsva_base_url'   => $amsva_base_url ?? Helper::url('/'),
    'amsva_categories' => $amsva_categories ?? [],
    'amsva_child_map'  => $amsva_child_map ?? [],
    'amsva_customer'   => $amsva_customer ?? null,
    'amsva_cart_count' => $amsva_cart_count ?? 0,
    'amsva_cart_total' => $amsva_cart_total ?? 0,
    'amsva_compare_count' => $amsva_compare_count ?? 0,
    'amsva_current_path'  => $amsva_current_path,
]) ?>

<main id="amsva-main">
<?= $amsva_content /* page markup is rendered by trusted templates */ ?>
</main>

<?= View::make('shop/partials/footer', [
    'amsva_base_url'   => $amsva_base_url ?? Helper::url('/'),
    'amsva_categories' => $amsva_categories ?? [],
    'amsva_child_map'  => $amsva_child_map ?? [],
]) ?>

<?= View::make('shop/partials/flash', ['amsva_flash' => $amsva_flash ?? []]) ?>

<script src="<?= View::e(Helper::asset('vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= View::e(Helper::asset('js/shop.js') . '?v=' . (string) @filemtime(Config::rootPath() . '/assets/js/shop.js')) ?>"></script>
</body>
</html>
