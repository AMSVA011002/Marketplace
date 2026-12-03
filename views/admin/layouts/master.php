<?php
/**
 * AMSVA Marketplace — Admin master layout (sidebar + topbar shell).
 *
 * @var string $amsva_content  rendered page markup
 * @var array  $amsva_flash    queued flash messages
 * @var string $amsva_page_title
 */

$amsva_store_name = (string) Config::get('app.name', 'AMSVA Marketplace');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script src="<?= View::e(Helper::asset('js/context-menu.js') . '?v=' . (string) @filemtime(Config::rootPath() . '/assets/js/context-menu.js')) ?>"></script>
    <title><?= View::e($amsva_page_title ?? 'Admin') ?> · <?= View::e($amsva_store_name) ?> Admin</title>
    <meta name="amsva-csrf-token" content="<?= View::e(Auth::csrfToken()) ?>">
    <meta name="amsva-base-url" content="<?= View::e($amsva_base_url ?? Helper::url('/')) ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= View::e(Helper::asset('vendor/bootstrap/css/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= View::e(Helper::asset('vendor/bootstrap-icons/css/bootstrap-icons.min.css?v=1.13.2-amsva1')) ?>">
    <link rel="stylesheet" href="<?= View::e(Helper::asset('css/admin.css') . '?v=' . (string) @filemtime(Config::rootPath() . '/assets/css/admin.css')) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= View::e(Helper::asset('img/favicon.svg')) ?>">
</head>
<body class="admin-body">

<?= View::make('admin/partials/sidebar', [
    'amsva_base_url' => $amsva_base_url ?? Helper::url('/'),
    'amsva_current'  => $amsva_current ?? Request::path(),
    'amsva_admin'    => $amsva_admin ?? null,
]) ?>

<div class="amsva-main">
    <?= View::make('admin/partials/topbar', [
        'amsva_base_url'   => $amsva_base_url ?? Helper::url('/'),
        'amsva_page_title' => $amsva_page_title ?? 'Dashboard',
        'amsva_admin'      => $amsva_admin ?? null,
        'amsva_admin_name' => $amsva_admin_name ?? null,
    ]) ?>

    <main class="amsva-content">
        <?= $amsva_content /* page markup is rendered by trusted templates */ ?>
    </main>
</div>

<?= View::make('shop/partials/flash', ['amsva_flash' => $amsva_flash ?? []]) ?>

<div data-amsva-toast-stack class="amsva-toast-stack"></div>
<script src="<?= View::e(Helper::asset('vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= View::e(Helper::asset('js/admin.js') . '?v=' . (string) @filemtime(Config::rootPath() . '/assets/js/admin.js')) ?>"></script>
</body>
</html>
