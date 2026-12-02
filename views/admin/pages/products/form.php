<?php
/**
 * AMSVA Marketplace — Admin product create / edit form.
 *
 * @var string      $amsva_base_url
 * @var array|null  $amsva_product
 * @var int         $amsva_product_id
 * @var array       $amsva_images
 * @var array       $amsva_attributes
 * @var array       $amsva_attribute_values  code => ['attribute' => row, 'options' => [], 'value' => mixed]
 * @var array       $amsva_inventories       inventory sources
 * @var array       $amsva_product_inventories  source id => qty
 * @var array       $amsva_selected_categories
 * @var array       $amsva_super_attribute_ids
 * @var array       $amsva_variants
 * @var array       $amsva_category_tree
 * @var array       $amsva_families
 * @var array       $amsva_tax_categories
 * @var array       $amsva_old
 */

$amsva_base_url = $amsva_base_url ?? Helper::url('/');
$amsva_product  = $amsva_product ?? null;
$amsva_old      = is_array($amsva_old ?? null) ? $amsva_old : [];
$amsva_is_edit  = $amsva_product !== null;
$amsva_action   = $amsva_is_edit
    ? $amsva_base_url . 'admin/catalog/products/edit/' . (int) $amsva_product['id']
    : $amsva_base_url . 'admin/catalog/products/create';

$amsva_value = static function (string $amsva_key, mixed $amsva_default = '') use ($amsva_product, $amsva_old): mixed {
    if (array_key_exists($amsva_key, $amsva_old)) { return $amsva_old[$amsva_key]; }
    if ($amsva_product !== null && array_key_exists($amsva_key, $amsva_product)) { return $amsva_product[$amsva_key]; }

    return $amsva_default;
};

$amsva_checked = static function (string $amsva_key, bool $amsva_default = false) use ($amsva_value): bool {
    $amsva_raw = $amsva_value($amsva_key, $amsva_default ? 1 : 0);

    return in_array($amsva_raw, [1, '1', true, 'on', 'true'], true);
};

$amsva_types = ['simple' => 'Simple', 'configurable' => 'Configurable', 'virtual' => 'Virtual', 'downloadable' => 'Downloadable', 'grouped' => 'Grouped', 'bundle' => 'Bundle'];
$amsva_selected_categories = array_map('intval', (array) ($amsva_old['categories'] ?? $amsva_selected_categories ?? []));
$amsva_super_attribute_ids = array_map('intval', (array) ($amsva_old['super_attributes'] ?? $amsva_super_attribute_ids ?? []));
$amsva_old_inventories = (array) ($amsva_old['inventories'] ?? $amsva_product_inventories ?? []);

$amsva_render_attribute = static function (string $amsva_code, array $amsva_entry) use ($amsva_value, $amsva_old): string {
    $amsva_attribute = $amsva_entry['attribute'];
    $amsva_id = (int) $amsva_attribute['id'];
    $amsva_type = (string) ($amsva_attribute['type'] ?? 'text');
    $amsva_current = $amsva_old['attributes'][$amsva_id] ?? $amsva_entry['value'];
    $amsva_name = 'attributes[' . $amsva_id . ']' . (in_array($amsva_type, ['multiselect', 'checkbox'], true) ? '[]' : '');
    $amsva_label = View::e($amsva_attribute['admin_name']);
    $amsva_required = ! empty($amsva_attribute['is_required']);
    $amsva_req = $amsva_required ? '<span class="amsva-req">*</span>' : '';
    $amsva_control = '';

    switch ($amsva_type) {
        case 'textarea':
            $amsva_control = '<textarea class="amsva-textarea" name="' . $amsva_name . '" rows="4">' . View::e(is_array($amsva_current) ? implode(', ', $amsva_current) : (string) $amsva_current) . '</textarea>';
            break;

        case 'select':
            $amsva_control = '<select class="amsva-select" name="' . $amsva_name . '"><option value="">— Select —</option>';
            foreach (($amsva_entry['options'] ?? []) as $amsva_option) {
                $amsva_control .= '<option value="' . View::e($amsva_option['label']) . '" ' . ((string) $amsva_current === (string) $amsva_option['label'] ? 'selected' : '') . '>' . View::e($amsva_option['label']) . '</option>';
            }
            $amsva_control .= '</select>';
            break;

        case 'multiselect':
            $amsva_selected = is_array($amsva_current) ? $amsva_current : array_filter(array_map('trim', explode(',', (string) $amsva_current)));
            $amsva_control = '<select class="amsva-select" name="' . $amsva_name . '" multiple size="5">';
            foreach (($amsva_entry['options'] ?? []) as $amsva_option) {
                $amsva_control .= '<option value="' . View::e($amsva_option['label']) . '" ' . (in_array($amsva_option['label'], $amsva_selected, true) ? 'selected' : '') . '>' . View::e($amsva_option['label']) . '</option>';
            }
            $amsva_control .= '</select><div class="amsva-hint">Hold Ctrl/Cmd to select multiple values.</div>';
            break;

        case 'boolean':
        case 'checkbox':
            $amsva_on = is_array($amsva_current) ? in_array('1', $amsva_current, true) : in_array($amsva_current, [1, '1', true, 'on', 'Yes'], true);
            $amsva_control = '<label class="amsva-check"><input type="checkbox" name="' . $amsva_name . '" value="1" ' . ($amsva_on ? 'checked' : '') . '> Yes</label>';
            break;

        case 'integer':
        case 'float':
            $amsva_control = '<input class="amsva-input" type="number" step="' . ($amsva_type === 'float' ? '0.01' : '1') . '" name="' . $amsva_name . '" value="' . View::e((string) $amsva_current) . '">';
            break;

        case 'date':
            $amsva_control = '<input class="amsva-input" type="date" name="' . $amsva_name . '" value="' . View::e((string) $amsva_current) . '">';
            break;

        case 'datetime':
            $amsva_control = '<input class="amsva-input" type="datetime-local" name="' . $amsva_name . '" value="' . View::e((string) $amsva_current) . '">';
            break;

        case 'json':
            $amsva_control = '<textarea class="amsva-textarea amsva-code" name="' . $amsva_name . '" rows="3">' . View::e(is_string($amsva_current) ? $amsva_current : json_encode($amsva_current, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) . '</textarea>';
            break;

        default:
            $amsva_control = '<input class="amsva-input" type="text" name="' . $amsva_name . '" value="' . View::e(is_array($amsva_current) ? implode(', ', $amsva_current) : (string) $amsva_current) . '">';
    }

    return '<div><label class="amsva-form-label">' . $amsva_label . $amsva_req . ' <span class="amsva-cell-muted" style="font-weight:400">(' . View::e($amsva_code) . ')</span></label>' . $amsva_control . '</div>';
};

$amsva_tabs = [
    ['id' => 'general',    'label' => 'General',    'icon' => 'bi-info-circle'],
    ['id' => 'description','label' => 'Description','icon' => 'bi-text-paragraph'],
    ['id' => 'price',      'label' => 'Price',      'icon' => 'bi-tag'],
    ['id' => 'images',     'label' => 'Images',     'icon' => 'bi-image'],
    ['id' => 'variants',   'label' => 'Variants',   'icon' => 'bi-diagram-3', 'show' => ($amsva_value('type', 'simple') === 'configurable')],
    ['id' => 'settings',   'label' => 'Settings',   'icon' => 'bi-sliders'],
];
?>
<?= View::make('admin/partials/page-head', [
    'amsva_page_title'  => $amsva_is_edit ? 'Edit Product' : 'Create Product',
    'amsva_page_sub'    => $amsva_is_edit ? (string) $amsva_product['name'] : 'Add a new product to your catalogue',
    'amsva_breadcrumbs' => [
        ['label' => 'Catalog', 'url' => ''],
        ['label' => 'Products', 'url' => $amsva_base_url . 'admin/catalog/products'],
        ['label' => $amsva_is_edit ? 'Edit' : 'Create', 'url' => ''],
    ],
    'amsva_page_actions' => '<a class="amsva-btn amsva-btn-outline amsva-btn-sm" href="' . View::e($amsva_base_url . 'admin/catalog/products') . '"><i class="bi bi-arrow-left"></i> Back</a>'
        . ($amsva_is_edit ? '<a class="amsva-btn amsva-btn-outline amsva-btn-sm" target="_blank" rel="noopener" href="' . View::e($amsva_base_url . $amsva_product['slug']) . '"><i class="bi bi-eye"></i> Preview</a>' : '')
        . '<button type="submit" form="amsvaProductForm" class="amsva-btn amsva-btn-primary amsva-btn-sm"><i class="bi bi-check-lg"></i> Save Product</button>',
]) ?>

<form id="amsvaProductForm" method="post" action="<?= View::e($amsva_action) ?>" enctype="multipart/form-data" novalidate>
    <?= Auth::csrfField() ?>

    <div class="amsva-tabs" role="tablist">
        <?php foreach ($amsva_tabs as $amsva_tab): ?>
            <?php if (empty($amsva_tab['show']) && isset($amsva_tab['show'])) { continue; } ?>
            <button type="button" class="amsva-tab" data-amsva-tab="<?= View::e($amsva_tab['id']) ?>" data-amsva-tab-group="product">
                <i class="bi <?= View::e($amsva_tab['icon']) ?>"></i> <?= View::e($amsva_tab['label']) ?>
            </button>
        <?php endforeach; ?>
    </div>

    <!-- ------------------------------------------------------ General -->
    <div class="amsva-tab-pane" data-amsva-tab-pane="product" data-amsva-tab-id="general">
        <div class="amsva-card mb-3">
            <div class="amsva-card-head"><h2 class="amsva-card-title">Product Details</h2></div>
            <div class="amsva-card-body">
                <div class="amsva-form-grid">
                    <div>
                        <label class="amsva-form-label" for="amsvaProductType">Product Type <span class="amsva-req">*</span></label>
                        <select class="amsva-select" id="amsvaProductType" name="type">
                            <?php foreach ($amsva_types as $amsva_key => $amsva_label): ?>
                                <option value="<?= View::e($amsva_key) ?>" <?= (string) $amsva_value('type', 'simple') === $amsva_key ? 'selected' : '' ?>><?= View::e($amsva_label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="amsva-form-label" for="amsvaProductFamily">Attribute Family <span class="amsva-req">*</span></label>
                        <select class="amsva-select" id="amsvaProductFamily" name="attribute_family_id">
                            <?php foreach (($amsva_families ?? []) as $amsva_family): ?>
                                <option value="<?= (int) $amsva_family['id'] ?>" <?= (int) $amsva_value('attribute_family_id', 1) === (int) $amsva_family['id'] ? 'selected' : '' ?>><?= View::e($amsva_family['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="amsva-form-label" for="amsvaProductSku">SKU</label>
                        <input class="amsva-input" type="text" id="amsvaProductSku" readonly value="<?= View::e($amsva_is_edit ? (string) $amsva_product['sku'] : 'Generated automatically on save') ?>">
                        <div class="amsva-hint">Unique and generated automatically; existing SKUs remain unchanged.</div>
                    </div>
                    <div><label class="amsva-form-label" for="amsvaBrand">Brand</label><select class="amsva-select" id="amsvaBrand" name="brand_id"><option value="0">— No brand —</option><?php foreach (($amsva_brands ?? []) as $amsva_brand): ?><option value="<?= (int) $amsva_brand['id'] ?>" <?= (int) ($amsva_old['brand_id'] ?? $amsva_brand_id ?? 0) === (int) $amsva_brand['id'] ? 'selected' : '' ?>><?= View::e($amsva_brand['name']) ?></option><?php endforeach; ?></select><div class="amsva-hint"><a href="<?= View::e($amsva_base_url) ?>admin/catalog/brands">Manage brands</a></div></div>
                    <div class="is-full">
                        <label class="amsva-form-label">Categories</label>
                        <div class="amsva-category-picker">
                            <?php foreach (($amsva_category_tree ?? []) as $amsva_category): ?>
                                <label style="padding-left: <?= (int) $amsva_category['amsva_depth'] * 16 ?>px">
                                    <input type="checkbox" name="categories[]" value="<?= (int) $amsva_category['id'] ?>" <?= in_array((int) $amsva_category['id'], $amsva_selected_categories, true) ? 'checked' : '' ?>>
                                    <?= View::e($amsva_category['name']) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="amsva-card">
            <div class="amsva-card-head"><h2 class="amsva-card-title">Attributes</h2><span class="amsva-cell-muted">Values shown on the product page and used for filtering</span></div>
            <div class="amsva-card-body">
                <div class="amsva-form-grid">
                    <?php foreach (($amsva_attribute_values ?? []) as $amsva_code => $amsva_entry): ?>
                        <?php if (in_array($amsva_code, ['name', 'sku', 'price', 'special_price', 'description', 'short_description', 'status', 'url_key', 'meta_title', 'meta_description', 'meta_keywords', 'weight', 'width', 'height', 'depth', 'tax_category_id', 'new', 'featured', 'visible_individually', 'guest_checkout'], true)) { continue; } ?>
                        <?= $amsva_render_attribute($amsva_code, $amsva_entry) /* pre-escaped by the renderer */ ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ------------------------------------------------------ Description -->
    <div class="amsva-tab-pane" data-amsva-tab-pane="product" data-amsva-tab-id="description">
        <div class="amsva-card">
            <div class="amsva-card-head"><h2 class="amsva-card-title">Description</h2></div>
            <div class="amsva-card-body">
                <div class="amsva-form-grid">
                    <div class="is-full">
                        <label class="amsva-form-label" for="amsvaProductName">Name <span class="amsva-req">*</span></label>
                        <input class="amsva-input" type="text" id="amsvaProductName" name="name" maxlength="191" required value="<?= View::e((string) $amsva_value('name')) ?>">
                    </div>
                    <div class="is-full">
                        <label class="amsva-form-label" for="amsvaProductShort">Short Description</label>
                        <textarea class="amsva-textarea" id="amsvaProductShort" name="short_description" rows="3"><?= View::e((string) $amsva_value('short_description')) ?></textarea>
                    </div>
                    <div class="is-full">
                        <label class="amsva-form-label" for="amsvaProductDescription">Description</label>
                        <textarea class="amsva-textarea" id="amsvaProductDescription" name="description" rows="12" style="min-height:220px"><?= View::e((string) $amsva_value('description')) ?></textarea>
                        <div class="amsva-hint">HTML is allowed.</div>
                    </div>
                    <div>
                        <label class="amsva-form-label" for="amsvaProductUrlKey">URL Key</label>
                        <input class="amsva-input" type="text" id="amsvaProductUrlKey" name="url_key" value="<?= View::e((string) $amsva_value('url_key')) ?>" data-amsva-slug-from="#amsvaProductName" placeholder="auto-generated-from-name">
                    </div>
                    <div>
                        <label class="amsva-form-label" for="amsvaProductMetaTitle">Meta Title</label>
                        <input class="amsva-input" type="text" id="amsvaProductMetaTitle" name="meta_title" maxlength="191" value="<?= View::e((string) $amsva_value('meta_title')) ?>">
                    </div>
                    <div>
                        <label class="amsva-form-label" for="amsvaProductMetaKeywords">Meta Keywords</label>
                        <input class="amsva-input" type="text" id="amsvaProductMetaKeywords" name="meta_keywords" value="<?= View::e((string) $amsva_value('meta_keywords')) ?>">
                    </div>
                    <div>
                        <label class="amsva-form-label" for="amsvaProductMetaDescription">Meta Description</label>
                        <textarea class="amsva-textarea" id="amsvaProductMetaDescription" name="meta_description" rows="3" style="min-height:74px"><?= View::e((string) $amsva_value('meta_description')) ?></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ------------------------------------------------------ Price -->
    <div class="amsva-tab-pane" data-amsva-tab-pane="product" data-amsva-tab-id="price">
        <div class="amsva-card mb-3">
            <div class="amsva-card-head"><h2 class="amsva-card-title">Pricing</h2></div>
            <div class="amsva-card-body">
                <div class="amsva-form-grid">
                    <div>
                        <label class="amsva-form-label" for="amsvaProductPrice">Price <span class="amsva-req">*</span></label>
                        <input class="amsva-input" type="number" step="0.01" min="0" id="amsvaProductPrice" name="price" required value="<?= View::e((string) ($amsva_value('price') === '' || $amsva_value('price') === null ? '' : rtrim(rtrim(number_format((float) $amsva_value('price'), 4, '.', ''), '0'), '.'))) ?>">
                    </div>
                    <div>
                        <label class="amsva-form-label" for="amsvaProductSpecial">Special Price</label>
                        <input class="amsva-input" type="number" step="0.01" min="0" id="amsvaProductSpecial" name="special_price" value="<?= View::e((string) ($amsva_value('special_price') === null ? '' : rtrim(rtrim(number_format((float) $amsva_value('special_price'), 4, '.', ''), '0'), '.'))) ?>">
                    </div>
                    <div>
                        <label class="amsva-form-label" for="amsvaProductSpecialFrom">Special Price From</label>
                        <input class="amsva-input" type="date" id="amsvaProductSpecialFrom" name="special_price_from" value="<?= View::e(substr((string) ($amsva_value('special_price_from') ?? ''), 0, 10)) ?>">
                    </div>
                    <div>
                        <label class="amsva-form-label" for="amsvaProductSpecialTo">Special Price To</label>
                        <input class="amsva-input" type="date" id="amsvaProductSpecialTo" name="special_price_to" value="<?= View::e(substr((string) ($amsva_value('special_price_to') ?? ''), 0, 10)) ?>">
                    </div>
                    <div>
                        <label class="amsva-form-label" for="amsvaProductTax">Tax Category</label>
                        <select class="amsva-select" id="amsvaProductTax" name="tax_category_id">
                            <option value="0">None</option>
                            <?php foreach (($amsva_tax_categories ?? []) as $amsva_tax): ?>
                                <option value="<?= (int) $amsva_tax['id'] ?>" <?= (int) $amsva_value('tax_category_id', 0) === (int) $amsva_tax['id'] ? 'selected' : '' ?>><?= View::e($amsva_tax['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="amsva-card">
            <div class="amsva-card-head"><h2 class="amsva-card-title">Inventory</h2><span class="amsva-cell-muted">Quantity per inventory source</span></div>
            <div class="amsva-card-body">
                <?php foreach (($amsva_inventories ?? []) as $amsva_source): ?>
                    <?php $amsva_source_id = (int) $amsva_source['id']; ?>
                    <div class="amsva-inventory-row">
                        <div>
                            <div class="amsva-cell-strong"><?= View::e($amsva_source['name']) ?> <span class="amsva-code ms-1"><?= View::e($amsva_source['code']) ?></span></div>
                            <div class="amsva-cell-muted"><?= View::e(trim(($amsva_source['city'] ?? '') . ', ' . ($amsva_source['country'] ?? ''), ', ')) ?></div>
                        </div>
                        <div>
                            <label class="amsva-form-label" for="amsvaInv<?= $amsva_source_id ?>">Qty</label>
                            <input class="amsva-input" type="number" min="0" step="1" id="amsvaInv<?= $amsva_source_id ?>" name="inventories[<?= $amsva_source_id ?>]" value="<?= View::e((string) ($amsva_old_inventories[$amsva_source_id] ?? 0)) ?>">
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (count($amsva_inventories ?? []) === 0): ?><p class="amsva-cell-muted mb-0">No inventory sources configured.</p><?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ------------------------------------------------------ Images -->
    <div class="amsva-tab-pane" data-amsva-tab-pane="product" data-amsva-tab-id="images">
        <div class="amsva-card">
            <div class="amsva-card-head"><h2 class="amsva-card-title">Images</h2></div>
            <div class="amsva-card-body">
                <label class="amsva-dropzone d-block" data-amsva-dropzone>
                    <i class="bi bi-cloud-arrow-up"></i>
                    <span data-amsva-dropzone-label data-amsva-default="Choose images (JPEG, PNG, GIF, WEBP)">Choose images (JPEG, PNG, GIF, WEBP)</span>
                    <input type="file" name="images[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple data-amsva-image-limit="<?= max(0, 20 - count($amsva_images ?? [])) ?>">
                </label><div class="amsva-hint">Up to 20 images total; each must be smaller than 2 MB. <?= count($amsva_images ?? []) ?> currently saved.</div>

                <?php if (count($amsva_images ?? []) > 0): ?>
                    <div class="amsva-image-grid mt-4">
                        <?php foreach ($amsva_images as $amsva_image): ?>
                            <div class="amsva-image-tile">
                                <img src="<?= View::e(Helper::upload((string) $amsva_image['path'], 'img/placeholder.png')) ?>" alt="" loading="lazy">
                                <span class="amsva-image-tile-tag"><?= View::e($amsva_image['type']) ?></span>
                                <div class="amsva-image-tile-actions">
                                    <button type="submit" form="amsvaDeleteImage<?= (int) $amsva_image['id'] ?>" class="is-danger" title="Remove"><i class="bi bi-trash3"></i></button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="amsva-cell-muted mt-3 mb-0">No images uploaded yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ------------------------------------------------------ Variants -->
    <?php if (($amsva_value('type', 'simple')) === 'configurable'): ?>
    <div class="amsva-tab-pane" data-amsva-tab-pane="product" data-amsva-tab-id="variants">
        <div class="amsva-card mb-3">
            <div class="amsva-card-head"><h2 class="amsva-card-title">Super Attributes</h2><span class="amsva-cell-muted">Attributes that define the variants of this product</span></div>
            <div class="amsva-card-body">
                <?php $amsva_configurable = array_values(array_filter($amsva_attributes ?? [], static fn (array $amsva_attribute): bool => ! empty($amsva_attribute['is_configurable']))); ?>
                <?php if (count($amsva_configurable) === 0): ?>
                    <p class="amsva-cell-muted mb-0">No configurable attributes exist. Mark attributes as configurable under Catalog → Attributes.</p>
                <?php else: ?>
                    <div class="d-flex flex-wrap gap-4">
                        <?php foreach ($amsva_configurable as $amsva_attribute): ?>
                            <label class="amsva-check">
                                <input type="checkbox" name="super_attributes[]" value="<?= (int) $amsva_attribute['id'] ?>" <?= in_array((int) $amsva_attribute['id'], $amsva_super_attribute_ids, true) ? 'checked' : '' ?>>
                                <?= View::e($amsva_attribute['admin_name']) ?> <span class="amsva-cell-muted">(<?= View::e($amsva_attribute['code']) ?>)</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="amsva-card">
            <div class="amsva-card-head">
                <h2 class="amsva-card-title">Variants</h2>
                <span class="amsva-badge amsva-badge--info"><?= count($amsva_variants ?? []) ?> variant(s)</span>
            </div>
            <div class="amsva-card-body amsva-card-body--flush px-3">
                <?php foreach (($amsva_variants ?? []) as $amsva_variant): ?>
                    <div class="amsva-variant-row">
                        <div class="d-flex align-items-center gap-2" style="min-width:0">
                            <img class="amsva-cell-thumb" src="<?= View::e(Helper::upload((string) $amsva_variant['image'], 'img/placeholder.png')) ?>" alt="" width="36" height="36">
                            <div style="min-width:0">
                                <a class="amsva-cell-strong d-block text-truncate" href="<?= View::e($amsva_base_url . 'admin/catalog/products/edit/' . (int) $amsva_variant['product']['id']) ?>"><?= View::e($amsva_variant['product']['name']) ?></a>
                                <span class="amsva-cell-muted"><?= View::e(implode(' / ', array_filter(array_map(static fn ($amsva_v): string => is_array($amsva_v) ? implode(',', $amsva_v) : (string) $amsva_v, (array) $amsva_variant['values']), static fn (string $amsva_v): bool => $amsva_v !== ''))) ?></span>
                            </div>
                        </div>
                        <span class="amsva-code"><?= View::e($amsva_variant['product']['sku']) ?></span>
                        <span class="amsva-cell-money"><?= View::e(Helper::money((float) $amsva_variant['price'])) ?></span>
                        <span class="amsva-badge <?= $amsva_variant['in_stock'] ? 'amsva-badge--success' : 'amsva-badge--danger' ?>"><?= (int) $amsva_variant['qty'] ?> in stock</span>
                    </div>
                <?php endforeach; ?>
                <?php if (count($amsva_variants ?? []) === 0): ?>
                    <p class="amsva-cell-muted py-3 mb-0">No variants yet. Create child products with this product set as their parent to generate variants.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ------------------------------------------------------ Settings -->
    <div class="amsva-tab-pane" data-amsva-tab-pane="product" data-amsva-tab-id="settings">
        <div class="amsva-card mb-3">
            <div class="amsva-card-head"><h2 class="amsva-card-title">Visibility</h2></div>
            <div class="amsva-card-body">
                <div class="d-flex flex-wrap gap-4">
                    <label class="amsva-check"><input type="checkbox" name="status" value="1" <?= $amsva_checked('status', true) ? 'checked' : '' ?>> Enabled</label>
                    <label class="amsva-check"><input type="checkbox" name="visible_individually" value="1" <?= $amsva_checked('visible_individually', true) ? 'checked' : '' ?>> Visible Individually</label>
                    <label class="amsva-check"><input type="checkbox" name="guest_checkout" value="1" <?= $amsva_checked('guest_checkout', true) ? 'checked' : '' ?>> Guest Checkout</label>
                    <label class="amsva-check"><input type="checkbox" name="new" value="1" <?= $amsva_checked('new') ? 'checked' : '' ?>> Mark as New</label>
                    <label class="amsva-check"><input type="checkbox" name="featured" value="1" <?= $amsva_checked('featured') ? 'checked' : '' ?>> Featured</label>
                </div>
            </div>
        </div>

        <div class="amsva-card">
            <div class="amsva-card-head"><h2 class="amsva-card-title">Shipping Dimensions</h2></div>
            <div class="amsva-card-body">
                <div class="amsva-form-grid">
                    <div>
                        <label class="amsva-form-label" for="amsvaProductWeight">Weight (<?= View::e((string) Config::get('store.weight_unit', 'kg')) ?>)</label>
                        <input class="amsva-input" type="number" step="0.001" min="0" id="amsvaProductWeight" name="weight" value="<?= View::e(rtrim(rtrim(number_format((float) $amsva_value('weight', 0), 3, '.', ''), '0'), '.')) ?>">
                    </div>
                    <div></div>
                    <div>
                        <label class="amsva-form-label" for="amsvaProductWidth">Width (cm)</label>
                        <input class="amsva-input" type="number" step="0.1" min="0" id="amsvaProductWidth" name="width" value="<?= View::e(rtrim(rtrim(number_format((float) $amsva_value('width', 0), 2, '.', ''), '0'), '.')) ?>">
                    </div>
                    <div>
                        <label class="amsva-form-label" for="amsvaProductHeight">Height (cm)</label>
                        <input class="amsva-input" type="number" step="0.1" min="0" id="amsvaProductHeight" name="height" value="<?= View::e(rtrim(rtrim(number_format((float) $amsva_value('height', 0), 2, '.', ''), '0'), '.')) ?>">
                    </div>
                    <div>
                        <label class="amsva-form-label" for="amsvaProductDepth">Depth (cm)</label>
                        <input class="amsva-input" type="number" step="0.1" min="0" id="amsvaProductDepth" name="depth" value="<?= View::e(rtrim(rtrim(number_format((float) $amsva_value('depth', 0), 2, '.', ''), '0'), '.')) ?>">
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php foreach (($amsva_images ?? []) as $amsva_image): ?>
<form id="amsvaDeleteImage<?= (int) $amsva_image['id'] ?>" method="post" action="<?= View::e($amsva_base_url . 'admin/catalog/products/delete-image/' . (int) $amsva_image['id']) ?>" data-amsva-confirm="Remove this image?"><?= Auth::csrfField() ?></form>
<?php endforeach; ?>
