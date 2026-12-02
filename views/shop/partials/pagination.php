<?php
/**
 * AMSVA Marketplace — Pagination partial.
 *
 * @var array $amsva_pagination  built by Helper::paginate()
 */
$amsva_p = $amsva_pagination ?? null;

if ($amsva_p === null || ($amsva_p['amsva_last'] ?? 0) <= 1) {
    return;
}
?>
<nav class="d-flex align-items-center justify-content-between gap-3 flex-wrap mt-4" aria-label="Pagination">
    <div class="text-muted small">
        Showing <?= (int) $amsva_p['amsva_from'] ?>–<?= (int) $amsva_p['amsva_to'] ?>
        of <?= (int) $amsva_p['amsva_total'] ?> results
    </div>
    <ul class="pagination pagination-sm mb-0">
        <li class="page-item <?= $amsva_p['amsva_prev_url'] === null ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= View::e($amsva_p['amsva_prev_url'] ?? '#') ?>" aria-label="Previous">&laquo;</a>
        </li>

        <?php if (($amsva_p['amsva_pages'][0] ?? 1) > 1): ?>
            <li class="page-item"><a class="page-link" href="<?= View::e(($amsva_p['amsva_page_url'])(1)) ?>">1</a></li>
            <?php if (($amsva_p['amsva_pages'][0] ?? 1) > 2): ?>
                <li class="page-item disabled"><span class="page-link">…</span></li>
            <?php endif; ?>
        <?php endif; ?>

        <?php foreach ($amsva_p['amsva_pages'] as $amsva_page_number): ?>
            <li class="page-item <?= $amsva_page_number === $amsva_p['amsva_current'] ? 'active' : '' ?>">
                <a class="page-link" href="<?= View::e(($amsva_p['amsva_page_url'])($amsva_page_number)) ?>"><?= (int) $amsva_page_number ?></a>
            </li>
        <?php endforeach; ?>

        <?php if ((int) end($amsva_p['amsva_pages']) < $amsva_p['amsva_last']): ?>
            <?php if ((int) end($amsva_p['amsva_pages']) < $amsva_p['amsva_last'] - 1): ?>
                <li class="page-item disabled"><span class="page-link">…</span></li>
            <?php endif; ?>
            <li class="page-item"><a class="page-link" href="<?= View::e(($amsva_p['amsva_page_url'])($amsva_p['amsva_last'])) ?>"><?= (int) $amsva_p['amsva_last'] ?></a></li>
        <?php endif; ?>

        <li class="page-item <?= $amsva_p['amsva_next_url'] === null ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= View::e($amsva_p['amsva_next_url'] ?? '#') ?>" aria-label="Next">&raquo;</a>
        </li>
    </ul>
</nav>
