<?php
/**
 * AMSVA Marketplace — Generic admin create / edit form for resource definitions.
 *
 * @var string      $amsva_base_url       site base URL (used by the layout)
 * @var string      $amsva_resource_url   admin base path of this resource
 * @var array       $amsva_definition
 * @var array       $amsva_fields         code => field spec (label, type, options, default, rules, hint, rows, step)
 * @var array|null  $amsva_row
 * @var array       $amsva_old
 * @var array       $amsva_countries
 * @var string      $amsva_page_title
 */

$amsva_base_url     = $amsva_base_url ?? Helper::url('/');
$amsva_resource_url = $amsva_resource_url ?? $amsva_base_url;
$amsva_definition   = $amsva_definition ?? [];
$amsva_fields       = (array) ($amsva_fields ?? []);
$amsva_row          = $amsva_row ?? null;
$amsva_old          = is_array($amsva_old ?? null) ? $amsva_old : [];
$amsva_is_edit      = $amsva_row !== null;
$amsva_action       = $amsva_is_edit ? $amsva_resource_url . '/edit/' . (int) $amsva_row['id'] : $amsva_resource_url . '/create';
$amsva_title        = (string) ($amsva_definition['title'] ?? 'Record');
$amsva_singular     = rtrim($amsva_title, 's');

$amsva_value = static function (string $amsva_code, mixed $amsva_default = '') use ($amsva_row, $amsva_old): mixed {
    if (array_key_exists($amsva_code, $amsva_old)) { return $amsva_old[$amsva_code]; }
    if ($amsva_row !== null && array_key_exists($amsva_code, $amsva_row)) { return $amsva_row[$amsva_code]; }

    return $amsva_default;
};

$amsva_render_field = static function (string $amsva_code, array $amsva_field) use ($amsva_value, $amsva_is_edit): string {
    $amsva_type    = (string) ($amsva_field['type'] ?? 'text');
    $amsva_label   = View::e((string) ($amsva_field['label'] ?? ucfirst(str_replace('_', ' ', $amsva_code))));
    $amsva_rules   = (string) ($amsva_field['rules'] ?? '');
    $amsva_required = str_contains($amsva_rules, 'required') && ! ($amsva_is_edit && $amsva_type === 'password');
    $amsva_current = $amsva_value($amsva_code, $amsva_field['default'] ?? '');
    $amsva_id      = 'amsvaField' . preg_replace('/[^A-Za-z0-9]/', '', $amsva_code);
    $amsva_hint    = trim((string) ($amsva_field['hint'] ?? ''));
    $amsva_control = '';
    $amsva_attrs   = 'id="' . $amsva_id . '" name="' . View::e($amsva_code) . '"';

    switch ($amsva_type) {
        case 'textarea':
            $amsva_rows = (int) ($amsva_field['rows'] ?? 5);
            $amsva_control = '<textarea class="amsva-textarea" ' . $amsva_attrs . ' rows="' . $amsva_rows . '" style="min-height:' . max(74, $amsva_rows * 22) . 'px">' . View::e(is_array($amsva_current) ? implode(', ', $amsva_current) : (string) ($amsva_current ?? '')) . '</textarea>';
            break;

        case 'select':
            $amsva_control = '<select class="amsva-select" ' . $amsva_attrs . '>';
            foreach ((array) ($amsva_field['options'] ?? []) as $amsva_key => $amsva_option_label) {
                $amsva_control .= '<option value="' . View::e((string) $amsva_key) . '" ' . ((string) $amsva_current === (string) $amsva_key ? 'selected' : '') . '>' . View::e((string) $amsva_option_label) . '</option>';
            }
            $amsva_control .= '</select>';
            break;

        case 'boolean':
            $amsva_on = in_array($amsva_current, [1, '1', true, 'on', 'true'], true);
            $amsva_control = '<label class="amsva-check" style="margin-top:8px"><input type="checkbox" ' . $amsva_attrs . ' value="1" ' . ($amsva_on ? 'checked' : '') . '> ' . $amsva_label . '</label>';
            break;

        case 'number':
            $amsva_step = (string) ($amsva_field['step'] ?? '1');
            $amsva_control = '<input class="amsva-input" type="number" step="' . View::e($amsva_step) . '" ' . $amsva_attrs . ' value="' . View::e((string) ($amsva_current ?? '')) . '">';
            break;

        case 'password':
            $amsva_control = '<input class="amsva-input" type="password" ' . $amsva_attrs . ' autocomplete="new-password" placeholder="' . ($amsva_is_edit ? 'Leave blank to keep current' : '') . '">';
            break;

        case 'email':
            $amsva_control = '<input class="amsva-input" type="email" ' . $amsva_attrs . ' value="' . View::e((string) ($amsva_current ?? '')) . '">';
            break;

        case 'date':
            $amsva_control = '<input class="amsva-input" type="date" ' . $amsva_attrs . ' value="' . View::e(substr((string) ($amsva_current ?? ''), 0, 10)) . '">';
            break;

        case 'json':
            $amsva_json = is_string($amsva_current) ? $amsva_current : json_encode($amsva_current, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            $amsva_control = '<textarea class="amsva-textarea amsva-code" ' . $amsva_attrs . ' rows="4">' . View::e((string) ($amsva_json ?? '')) . '</textarea>';
            break;

        default:
            $amsva_control = '<input class="amsva-input" type="text" ' . $amsva_attrs . ' value="' . View::e(is_array($amsva_current) ? implode(', ', $amsva_current) : (string) ($amsva_current ?? '')) . '">';
    }

    $amsva_html = $amsva_type === 'boolean' ? $amsva_control : '<label class="amsva-form-label" for="' . $amsva_id . '">' . $amsva_label . ($amsva_required ? ' <span class="amsva-req">*</span>' : '') . '</label>' . $amsva_control;

    if ($amsva_hint !== '') { $amsva_html .= '<div class="amsva-hint">' . View::e($amsva_hint) . '</div>'; }

    return $amsva_html;
};
?>
<?= View::make('admin/partials/page-head', [
    'amsva_page_title'  => $amsva_is_edit ? 'Edit ' . $amsva_singular : 'Create ' . $amsva_singular,
    'amsva_page_sub'    => $amsva_is_edit ? 'Record #' . (int) $amsva_row['id'] . ' · ' . $amsva_title : 'Add a new record to ' . $amsva_title,
    'amsva_breadcrumbs' => [
        ['label' => $amsva_title, 'url' => $amsva_resource_url],
        ['label' => $amsva_is_edit ? 'Edit' : 'Create', 'url' => ''],
    ],
    'amsva_page_actions' => '<a class="amsva-btn amsva-btn-outline amsva-btn-sm" href="' . View::e($amsva_resource_url) . '"><i class="bi bi-arrow-left"></i> Back</a>'
        . '<button type="submit" form="amsvaResourceForm" class="amsva-btn amsva-btn-primary amsva-btn-sm"><i class="bi bi-check-lg"></i> Save</button>',
]) ?>

<form id="amsvaResourceForm" method="post" action="<?= View::e($amsva_action) ?>" novalidate>
    <?= Auth::csrfField() ?>

    <div class="amsva-card">
        <div class="amsva-card-head"><h2 class="amsva-card-title"><?= View::e($amsva_singular) ?> Details</h2></div>
        <div class="amsva-card-body">
            <div class="amsva-form-grid">
                <?php foreach ($amsva_fields as $amsva_code => $amsva_field): ?>
                    <?php $amsva_is_wide = in_array((string) ($amsva_field['type'] ?? 'text'), ['textarea', 'json'], true); ?>
                    <div class="<?= $amsva_is_wide ? 'is-full' : '' ?>">
                        <?= $amsva_render_field((string) $amsva_code, (array) $amsva_field) /* pre-escaped */ ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</form>
