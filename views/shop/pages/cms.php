<?php
/**
 * AMSVA Marketplace — CMS page.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_cms_page
 */
$amsva_cms_page = $amsva_cms_page ?? [];
$amsva_other_pages = array_values(array_filter(
    Db::select('SELECT * FROM `cms_pages` ORDER BY `id` ASC'),
    static fn (array $amsva_page): bool => ($amsva_page['url_key'] ?? '') !== ($amsva_cms_page['url_key'] ?? '')
));
?>
<?= View::make('shop/partials/breadcrumbs', [
    'amsva_base_url' => $amsva_base_url,
    'amsva_trail'    => [['name' => (string) ($amsva_cms_page['page_title'] ?? 'Page'), 'slug' => '']],
]) ?>

<section class="amsva-section amsva-section--tight">
    <div class="amsva-container">
        <div class="row g-4">
            <aside class="col-lg-3 d-none d-lg-block">
                <div class="amsva-filters">
                    <div class="amsva-filter-title">Information</div>
                    <nav class="amsva-side-nav">
                        <?php foreach (array_merge([$amsva_cms_page], $amsva_other_pages) as $amsva_page): ?>
                            <a class="<?= ($amsva_page['url_key'] ?? '') === ($amsva_cms_page['url_key'] ?? '') ? 'is-active' : '' ?>"
                               href="<?= View::e($amsva_base_url . 'page/' . ($amsva_page['url_key'] ?? '')) ?>">
                                <?= View::e($amsva_page['page_title'] ?? '') ?>
                            </a>
                        <?php endforeach; ?>
                        <a href="<?= View::e($amsva_base_url) ?>contact-us">Contact Us</a>
                    </nav>
                </div>
            </aside>

            <div class="col-lg-9">
                <div class="amsva-panel amsva-cms">
                    <h1 class="amsva-heading mb-4"><?= View::e($amsva_cms_page['page_title'] ?? '') ?></h1>
                    <?= (string) ($amsva_cms_page['html_content'] ?: $amsva_cms_page['content'] ?? '') /* trusted CMS content */ ?>
                </div>
            </div>
        </div>
    </div>
</section>
