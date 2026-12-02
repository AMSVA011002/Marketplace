<?php
/**
 * AMSVA Marketplace — Breadcrumbs partial.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_trail   list of categories (name + slug), root first
 */
$amsva_trail = $amsva_trail ?? [];
?>
<nav class="amsva-container" aria-label="Breadcrumb">
    <ol class="amsva-breadcrumb list-unstyled mb-0">
        <li><a href="<?= View::e($amsva_base_url) ?>"><i class="bi bi-house-door"></i> Home</a></li>
        <?php foreach ($amsva_trail as $amsva_index => $amsva_crumb): ?>
            <li aria-hidden="true"><i class="bi bi-chevron-right"></i></li>
            <?php $amsva_is_last = $amsva_index === count($amsva_trail) - 1; ?>
            <li>
                <?php if ($amsva_is_last || empty($amsva_crumb['slug'])): ?>
                    <span class="amsva-current"><?= View::e($amsva_crumb['name']) ?></span>
                <?php else: ?>
                    <a href="<?= View::e($amsva_base_url . 'category/' . $amsva_crumb['slug']) ?>"><?= View::e($amsva_crumb['name']) ?></a>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
