<?php
/**
 * AMSVA Marketplace — Admin category create / edit form.
 *
 * @var string      $amsva_base_url
 * @var array|null  $amsva_category
 * @var array       $amsva_category_tree   flat list with amsva_depth
 * @var array       $amsva_old
 */

$amsva_base_url = $amsva_base_url ?? Helper::url('/');
$amsva_category = $amsva_category ?? null;
$amsva_old      = is_array($amsva_old ?? null) ? $amsva_old : [];
$amsva_is_edit  = $amsva_category !== null;
$amsva_action   = $amsva_is_edit
    ? $amsva_base_url . 'admin/catalog/categories/edit/' . (int) $amsva_category['id']
    : $amsva_base_url . 'admin/catalog/categories/create';

$amsva_value = static function (string $amsva_key, string $amsva_default = '') use ($amsva_category, $amsva_old): string {
    if (array_key_exists($amsva_key, $amsva_old)) { return (string) $amsva_old[$amsva_key]; }
    if ($amsva_category !== null && isset($amsva_category[$amsva_key])) { return (string) $amsva_category[$amsva_key]; }

    return $amsva_default;
};

$amsva_display_modes = [
    'products_and_description' => 'Products & Description',
    'products_only'            => 'Products Only',
    'description_only'         => 'Description Only',
    'static_page'              => 'Static Page (CMS block)',
];
?>
<?= View::make('admin/partials/page-head', [
    'amsva_page_title'  => $amsva_is_edit ? 'Edit Category' : 'Create Category',
    'amsva_page_sub'    => $amsva_is_edit ? (string) $amsva_category['name'] : 'Add a new category to the catalogue tree',
    'amsva_breadcrumbs' => [
        ['label' => 'Catalog', 'url' => ''],
        ['label' => 'Categories', 'url' => $amsva_base_url . 'admin/catalog/categories'],
        ['label' => $amsva_is_edit ? 'Edit' : 'Create', 'url' => ''],
    ],
    'amsva_page_actions' => '<a class="amsva-btn amsva-btn-outline amsva-btn-sm" href="' . View::e($amsva_base_url . 'admin/catalog/categories') . '"><i class="bi bi-arrow-left"></i> Back</a>'
        . '<button type="submit" form="amsvaCategoryForm" class="amsva-btn amsva-btn-primary amsva-btn-sm"><i class="bi bi-check-lg"></i> Save Category</button>',
]) ?>

<form id="amsvaCategoryForm" method="post" action="<?= View::e($amsva_action) ?>" enctype="multipart/form-data" novalidate>
    <?= Auth::csrfField() ?>

    <div class="amsva-tabs" role="tablist">
        <button type="button" class="amsva-tab" data-amsva-tab="general" data-amsva-tab-group="category"><i class="bi bi-info-circle"></i> General</button>
        <button type="button" class="amsva-tab" data-amsva-tab="description" data-amsva-tab-group="category"><i class="bi bi-text-paragraph"></i> Description &amp; SEO</button>
        <button type="button" class="amsva-tab" data-amsva-tab="image" data-amsva-tab-group="category"><i class="bi bi-image"></i> Image</button>
    </div>

    <div class="amsva-tab-pane" data-amsva-tab-pane="category" data-amsva-tab-id="general">
        <div class="amsva-card">
            <div class="amsva-card-body">
                <div class="amsva-form-grid">
                    <div>
                        <label class="amsva-form-label" for="amsvaCategoryName">Name <span class="amsva-req">*</span></label>
                        <input class="amsva-input" type="text" id="amsvaCategoryName" name="name" maxlength="191" required value="<?= View::e($amsva_value('name')) ?>">
                    </div>
                    <div>
                        <label class="amsva-form-label" for="amsvaCategorySlug">Slug</label>
                        <input class="amsva-input" type="text" id="amsvaCategorySlug" name="slug" value="<?= View::e($amsva_value('slug')) ?>" data-amsva-slug-from="#amsvaCategoryName" placeholder="auto-generated-from-name">
                    </div>
                    <div>
                        <label class="amsva-form-label" for="amsvaCategoryParent">Parent Category</label>
                        <select class="amsva-select" id="amsvaCategoryParent" name="parent_id">
                            <option value="0">— Root —</option>
                            <?php foreach (($amsva_category_tree ?? []) as $amsva_node): ?>
                                <?php if ($amsva_is_edit && (int) $amsva_node['id'] === (int) $amsva_category['id']) { continue; } ?>
                                <option value="<?= (int) $amsva_node['id'] ?>" <?= (int) $amsva_value('parent_id', '0') === (int) $amsva_node['id'] ? 'selected' : '' ?>><?= View::e($amsva_node['amsva_label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="amsva-form-label" for="amsvaCategoryPosition">Position</label>
                        <input class="amsva-input" type="number" min="0" id="amsvaCategoryPosition" name="position" value="<?= View::e($amsva_value('position', '0')) ?>">
                    </div>
                    <div>
                        <label class="amsva-form-label" for="amsvaCategoryDisplayMode">Display Mode</label>
                        <select class="amsva-select" id="amsvaCategoryDisplayMode" name="display_mode">
                            <?php foreach ($amsva_display_modes as $amsva_key => $amsva_label): ?>
                                <option value="<?= View::e($amsva_key) ?>" <?= $amsva_value('display_mode', 'products_and_description') === $amsva_key ? 'selected' : '' ?>><?= View::e($amsva_label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="d-flex align-items-center">
                        <label class="amsva-check"><input type="checkbox" name="status" value="1" <?= $amsva_value('status', '1') === '1' ? 'checked' : '' ?>> Enabled</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="amsva-tab-pane" data-amsva-tab-pane="category" data-amsva-tab-id="description">
        <div class="amsva-card">
            <div class="amsva-card-body">
                <div class="amsva-form-grid">
                    <div class="is-full">
                        <label class="amsva-form-label" for="amsvaCategoryDescription">Description</label>
                        <textarea class="amsva-textarea" id="amsvaCategoryDescription" name="description" rows="8" style="min-height:160px"><?= View::e($amsva_value('description')) ?></textarea>
                        <div class="amsva-hint">Shown at the top of the category page when the display mode includes a description. HTML is allowed.</div>
                    </div>
                    <div>
                        <label class="amsva-form-label" for="amsvaCategoryMetaTitle">Meta Title</label>
                        <input class="amsva-input" type="text" id="amsvaCategoryMetaTitle" name="meta_title" maxlength="191" value="<?= View::e($amsva_value('meta_title')) ?>">
                    </div>
                    <div>
                        <label class="amsva-form-label" for="amsvaCategoryMetaKeywords">Meta Keywords</label>
                        <input class="amsva-input" type="text" id="amsvaCategoryMetaKeywords" name="meta_keywords" value="<?= View::e($amsva_value('meta_keywords')) ?>">
                    </div>
                    <div class="is-full">
                        <label class="amsva-form-label" for="amsvaCategoryMetaDescription">Meta Description</label>
                        <textarea class="amsva-textarea" id="amsvaCategoryMetaDescription" name="meta_description" rows="3" style="min-height:74px"><?= View::e($amsva_value('meta_description')) ?></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="amsva-tab-pane" data-amsva-tab-pane="category" data-amsva-tab-id="image">
        <div class="amsva-card">
            <div class="amsva-card-body">
                <?php if ($amsva_is_edit && ! empty($amsva_category['image'])): ?>
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <img class="amsva-cell-thumb" style="width:72px;height:72px" src="<?= View::e(Helper::upload((string) $amsva_category['image'], 'img/placeholder.png')) ?>" alt="" width="72" height="72">
                        <div>
                            <div class="amsva-cell-strong">Current image</div>
                            <div class="amsva-cell-muted"><?= View::e($amsva_category['image']) ?></div>
                        </div>
                    </div>
                <?php endif; ?>

                <label class="amsva-form-label" for="amsvaCategoryImage">Upload a new image</label>
                <label class="amsva-dropzone d-block" data-amsva-dropzone>
                    <i class="bi bi-cloud-arrow-up"></i>
                    <span data-amsva-dropzone-label data-amsva-default="Drop an image here or click to browse">Drop an image here or click to browse</span>
                    <input type="file" id="amsvaCategoryImage" name="image" accept="image/jpeg,image/png,image/gif,image/webp" data-amsva-image-limit="1">
                </label>
                <div class="amsva-hint">Used for the category tile on the storefront home page and the category menu. One JPEG, PNG, GIF or WEBP image, smaller than 2 MB. Recommended 800×800 px.</div>
            </div>
        </div>
    </div>
</form>
