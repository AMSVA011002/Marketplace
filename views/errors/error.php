<?php
/**
 * AMSVA Marketplace — Error page (404 / 403 / 500 …). Rendered inside the shop
 * or admin master layout depending on the request path.
 *
 * @var int    $amsva_status
 * @var string $amsva_message
 * @var string $amsva_title
 */
$amsva_status  = (int) ($amsva_status ?? 500);
$amsva_message = (string) ($amsva_message ?? 'Something went wrong.');
$amsva_is_admin = str_starts_with(Request::path(), '/admin');
$amsva_base_url = Helper::url('/');
$amsva_icon = match (true) {
    $amsva_status === 404 => 'bi-compass',
    $amsva_status === 403 => 'bi-shield-lock',
    default               => 'bi-exclamation-triangle',
};
?>
<?php if ($amsva_is_admin): ?>
<div class="amsva-card">
    <div class="amsva-card-body">
        <div class="amsva-empty">
            <i class="bi <?= View::e($amsva_icon) ?>"></i>
            <h4><?= (int) $amsva_status ?> · <?= View::e($amsva_title ?? 'Error') ?></h4>
            <p><?= View::e($amsva_message) ?></p>
            <a class="amsva-btn amsva-btn-primary amsva-btn-sm mt-3" href="<?= View::e($amsva_base_url . 'admin/dashboard') ?>"><i class="bi bi-house"></i> Back to Dashboard</a>
        </div>
    </div>
</div>
<?php else: ?>
<section class="amsva-section amsva-section--tight">
    <div class="amsva-container">
        <div class="amsva-empty">
            <i class="bi <?= View::e($amsva_icon) ?>"></i>
            <h3><?= (int) $amsva_status ?> · <?= View::e($amsva_title ?? 'Error') ?></h3>
            <p><?= View::e($amsva_message) ?></p>
            <div class="d-flex gap-2 justify-content-center flex-wrap mt-2">
                <a class="btn btn-amsva-primary btn-amsva-sm" href="<?= View::e($amsva_base_url) ?>"><i class="bi bi-house me-1"></i> Back to Home</a>
                <a class="btn btn-amsva-outline btn-amsva-sm" href="<?= View::e($amsva_base_url) ?>contact-us">Contact Support</a>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>
