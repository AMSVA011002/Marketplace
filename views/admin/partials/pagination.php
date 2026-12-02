<?php
/**
 * AMSVA Marketplace — Admin pagination partial.
 *
 * @var array $amsva_pagination  built by Helper::paginate()
 */
$amsva_p = $amsva_pagination ?? null;

if ($amsva_p === null || ($amsva_p['amsva_last'] ?? 0) <= 1) {
    return;
}
?>
<nav class="d-flex align-items-center gap-3 flex-wrap" aria-label="Pagination">
    <div class="amsva-pagination-meta">
        Showing <?= (int) $amsva_p['amsva_from'] ?>–<?= (int) $amsva_p['amsva_to'] ?> of <?= (int) $amsva_p['amsva_total'] ?> results
    </div>
    <div class="amsva-pagination ms-auto">
        <a class="amsva-page-link <?= $amsva_p['amsva_prev_url'] === null ? 'is-disabled' : '' ?>" href="<?= View::e($amsva_p['amsva_prev_url'] ?? '#') ?>" aria-label="Previous"><i class="bi bi-chevron-left"></i></a>

        <?php if (($amsva_p['amsva_pages'][0] ?? 1) > 1): ?>
            <a class="amsva-page-link" href="<?= View::e(($amsva_p['amsva_page_url'])(1)) ?>">1</a>
            <?php if (($amsva_p['amsva_pages'][0] ?? 1) > 2): ?><span class="amsva-page-link is-disabled">…</span><?php endif; ?>
        <?php endif; ?>

        <?php foreach ($amsva_p['amsva_pages'] as $amsva_page_number): ?>
            <a class="amsva-page-link <?= $amsva_page_number === $amsva_p['amsva_current'] ? 'is-active' : '' ?>" href="<?= View::e(($amsva_p['amsva_page_url'])($amsva_page_number)) ?>"><?= (int) $amsva_page_number ?></a>
        <?php endforeach; ?>

        <?php if ((int) end($amsva_p['amsva_pages']) < $amsva_p['amsva_last']): ?>
            <?php if ((int) end($amsva_p['amsva_pages']) < $amsva_p['amsva_last'] - 1): ?><span class="amsva-page-link is-disabled">…</span><?php endif; ?>
            <a class="amsva-page-link" href="<?= View::e(($amsva_p['amsva_page_url'])($amsva_p['amsva_last'])) ?>"><?= (int) $amsva_p['amsva_last'] ?></a>
        <?php endif; ?>

        <a class="amsva-page-link <?= $amsva_p['amsva_next_url'] === null ? 'is-disabled' : '' ?>" href="<?= View::e($amsva_p['amsva_next_url'] ?? '#') ?>" aria-label="Next"><i class="bi bi-chevron-right"></i></a>
    </div>
</nav>
