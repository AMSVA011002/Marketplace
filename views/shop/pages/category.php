<?php
/**
 * AMSVA Marketplace — Category listing / search results.
 *
 * @var string      $amsva_base_url
 * @var array|null  $amsva_category
 * @var array       $amsva_trail
 * @var array       $amsva_products
 * @var int         $amsva_total
 * @var array       $amsva_ratings
 * @var array       $amsva_pagination
 * @var string      $amsva_sort
 * @var string      $amsva_mode
 * @var int         $amsva_per_page
 * @var array       $amsva_per_page_options
 * @var array       $amsva_filters
 * @var array       $amsva_filter_options
 * @var string      $amsva_price_from
 * @var string      $amsva_price_to
 * @var array       $amsva_query_params
 * @var string      $amsva_search_query
 * @var string      $amsva_page_title
 */

$amsva_query_params = $amsva_query_params ?? [];
$amsva_search_query = $amsva_search_query ?? '';
$amsva_sort_options = [
    'newest'     => 'Newest First',
    'oldest'     => 'Oldest First',
    'name_asc'   => 'From A-Z',
    'name_desc'  => 'From Z-A',
    'price_asc'  => 'Cheapest First',
    'price_desc' => 'Expensive First',
];

$amsva_build_url = static function (array $amsva_overrides) use ($amsva_query_params): string {
    $amsva_merged = array_merge($amsva_query_params, $amsva_overrides);
    $amsva_merged = array_filter($amsva_merged, static fn ($amsva_value) => $amsva_value !== '' && $amsva_value !== null);
    unset($amsva_merged['page']);

    return Helper::url(Request::path()) . ($amsva_merged ? '?' . http_build_query($amsva_merged) : '');
};
?>
<?= View::make('shop/partials/breadcrumbs', ['amsva_base_url' => $amsva_base_url, 'amsva_trail' => $amsva_trail ?? []]) ?>

<section class="amsva-section amsva-section--tight">
    <div class="amsva-container">
        <div class="row g-4">
            <!-- Sidebar filters -->
            <aside class="col-lg-3 d-none d-lg-block">
                <div class="amsva-filters">
                    <form method="get" action="<?= View::e(Helper::url(Request::path())) ?>" id="amsvaFilterForm">
                        <?php foreach ($amsva_query_params as $amsva_key => $amsva_value): ?>
                            <?php if (is_array($amsva_value)): foreach ($amsva_value as $amsva_sub_value): ?>
                                <input type="hidden" name="<?= View::e($amsva_key) ?>[]" value="<?= View::e($amsva_sub_value) ?>">
                            <?php endforeach; else: ?>
                                <input type="hidden" name="<?= View::e($amsva_key) ?>" value="<?= View::e($amsva_value) ?>">
                            <?php endif; ?>
                        <?php endforeach; ?>

                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h2 class="h6 fw-bold mb-0" style="color:#060C3B">Filter Products</h2>
                            <a class="small" href="<?= View::e($amsva_build_url(['price_from' => '', 'price_to' => ''])) ?>">Clear All</a>
                        </div>

                        <div class="amsva-filter-group">
                            <div class="amsva-filter-title">Price</div>
                            <div class="amsva-range-inputs">
                                <label class="visually-hidden" for="amsvaPriceFrom">Minimum price</label>
                                <input type="number" id="amsvaPriceFrom" name="price_from" min="0" step="1"
                                       value="<?= View::e($amsva_price_from) ?>" placeholder="Min">
                                <span class="text-muted">–</span>
                                <label class="visually-hidden" for="amsvaPriceTo">Maximum price</label>
                                <input type="number" id="amsvaPriceTo" name="price_to" min="0" step="1"
                                       value="<?= View::e($amsva_price_to) ?>" placeholder="Max">
                            </div>
                        </div>

                        <?php foreach (($amsva_filter_options ?? []) as $amsva_filter_group): ?>
                            <div class="amsva-filter-group">
                                <div class="amsva-filter-title">
                                    <?= View::e($amsva_filter_group['label']) ?>
                                    <i class="bi bi-chevron-down"></i>
                                </div>
                                <?php foreach ($amsva_filter_group['options'] as $amsva_option): ?>
                                    <?php $amsva_is_checked = in_array((string) $amsva_option['label'], (array) ($amsva_filters[$amsva_filter_group['code']] ?? []), true); ?>
                                    <label class="amsva-filter-option">
                                        <input type="checkbox"
                                               name="amsva_filter_<?= View::e($amsva_filter_group['code']) ?>[]"
                                               value="<?= View::e($amsva_option['label']) ?>"
                                               <?= $amsva_is_checked ? 'checked' : '' ?>>
                                        <span><?= View::e($amsva_option['label']) ?></span>
                                        <span class="amsva-count">(<?= (int) $amsva_option['count'] ?>)</span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>

                        <div class="pt-3 d-grid gap-2">
                            <button type="submit" class="btn btn-amsva-primary btn-amsva-sm">Apply Filters</button>
                        </div>
                    </form>
                </div>

                <?php if (! empty($amsva_category) && trim((string) ($amsva_category['description'] ?? '')) !== ''): ?>
                    <div class="amsva-filters mt-4">
                        <div class="amsva-filter-title">About this category</div>
                        <p class="small text-muted mb-0"><?= View::e($amsva_category['description']) ?></p>
                    </div>
                <?php endif; ?>
            </aside>

            <!-- Product listing -->
            <div class="col-lg-9">
                <div class="mb-4">
                    <h1 class="amsva-heading mb-1"><?= View::e($amsva_page_title) ?></h1>
                    <p class="text-muted mb-0">
                        <?= (int) $amsva_total ?> product<?= $amsva_total === 1 ? '' : 's' ?> found
                        <?php if ($amsva_search_query !== ''): ?> for &ldquo;<?= View::e($amsva_search_query) ?>&rdquo;<?php endif; ?>
                    </p>
                </div>

                <div class="amsva-toolbar">
                    <div class="amsva-toolbar-group">
                        <label class="amsva-toolbar-label" for="amsvaSort">Sort By</label>
                        <select id="amsvaSort" onchange="window.location.href=this.value;">
                            <?php foreach ($amsva_sort_options as $amsva_value => $amsva_label): ?>
                                <option value="<?= View::e($amsva_build_url(['sort' => $amsva_value])) ?>" <?= $amsva_sort === $amsva_value ? 'selected' : '' ?>>
                                    <?= View::e($amsva_label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label class="amsva-toolbar-label" for="amsvaPerPage">Show</label>
                        <select id="amsvaPerPage" onchange="window.location.href=this.value;">
                            <?php foreach (($amsva_per_page_options ?? [12, 24, 36]) as $amsva_option): ?>
                                <option value="<?= View::e($amsva_build_url(['per_page' => $amsva_option])) ?>" <?= (int) $amsva_per_page === (int) $amsva_option ? 'selected' : '' ?>>
                                    <?= (int) $amsva_option ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="amsva-toolbar-group">
                        <span class="amsva-toolbar-label d-none d-sm-inline">View as</span>
                        <div class="amsva-view-toggle">
                            <a href="<?= View::e($amsva_build_url(['mode' => 'grid'])) ?>" class="<?= ($amsva_mode ?? 'grid') === 'grid' ? 'is-active' : '' ?>" title="Grid view" aria-label="Grid view">
                                <i class="bi bi-grid"></i>
                            </a>
                            <a href="<?= View::e($amsva_build_url(['mode' => 'list'])) ?>" class="<?= ($amsva_mode ?? 'grid') === 'list' ? 'is-active' : '' ?>" title="List view" aria-label="List view">
                                <i class="bi bi-list-ul"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <?php if (count($amsva_products ?? []) === 0): ?>
                    <div class="amsva-empty">
                        <i class="bi bi-search"></i>
                        <h3>No products found</h3>
                        <p>Try adjusting your filters or search for something else.</p>
                        <a class="btn btn-amsva-primary btn-amsva-sm" href="<?= View::e($amsva_base_url) ?>">Back to Home</a>
                    </div>
                <?php else: ?>
                    <div class="amsva-product-grid <?= ($amsva_mode ?? 'grid') === 'list' ? 'is-list' : '' ?>">
                        <?php foreach ($amsva_products as $amsva_product): ?>
                            <?= View::make('shop/partials/product-card', [
                                'amsva_base_url'     => $amsva_base_url,
                                'amsva_product'      => $amsva_product,
                                'amsva_ratings'      => $amsva_ratings ?? [],
                                'amsva_mode'         => $amsva_mode ?? 'grid',
                                'amsva_wishlist_ids' => $amsva_wishlist_ids ?? [],
                                'amsva_compare_ids'  => $amsva_compare_ids ?? [],
                            ]) ?>
                        <?php endforeach; ?>
                    </div>

                    <?= View::make('shop/partials/pagination', ['amsva_pagination' => $amsva_pagination]) ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
