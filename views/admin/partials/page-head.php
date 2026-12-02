<?php
/**
 * AMSVA Marketplace — Admin page heading with optional breadcrumb + actions.
 *
 * @var string $amsva_page_title
 * @var string $amsva_page_sub
 * @var array  $amsva_breadcrumbs  [['label' => ..., 'url' => ...], ...]  (last item = current page)
 * @var string $amsva_page_actions  pre-rendered HTML for the right-hand buttons
 */
$amsva_page_title  = $amsva_page_title ?? '';
$amsva_page_sub    = $amsva_page_sub ?? '';
$amsva_breadcrumbs = $amsva_breadcrumbs ?? [];
$amsva_page_actions = $amsva_page_actions ?? '';
?>
<div class="amsva-page-head">
    <div>
        <?php if (count($amsva_breadcrumbs) > 0): ?>
            <nav aria-label="Breadcrumb" style="font-size:12.2px;color:var(--amsva-muted);margin-bottom:6px">
                <?php foreach ($amsva_breadcrumbs as $amsva_index => $amsva_crumb): ?>
                    <?php $amsva_is_last = $amsva_index === count($amsva_breadcrumbs) - 1; ?>
                    <?php if ($amsva_is_last || empty($amsva_crumb['url'])): ?>
                        <span><?= View::e($amsva_crumb['label']) ?></span>
                    <?php else: ?>
                        <a href="<?= View::e($amsva_crumb['url']) ?>"><?= View::e($amsva_crumb['label']) ?></a>
                    <?php endif; ?>
                    <?= $amsva_is_last ? '' : '<i class="bi bi-chevron-right" style="font-size:9px;margin:0 7px"></i>' ?>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <h1 class="amsva-page-title"><?= View::e($amsva_page_title) ?></h1>
        <?php if ($amsva_page_sub !== ''): ?><p class="amsva-page-sub"><?= View::e($amsva_page_sub) ?></p><?php endif; ?>
    </div>
    <?php if ($amsva_page_actions !== ''): ?><div class="amsva-page-actions"><?= $amsva_page_actions /* pre-rendered by trusted templates */ ?></div><?php endif; ?>
</div>
