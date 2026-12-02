<?php
/**
 * AMSVA Marketplace — Generic admin datagrid for resource definitions.
 *
 * @var string $amsva_base_url       site base URL (used by the layout)
 * @var string $amsva_resource_url   admin base path of this resource, e.g. /admin/catalog/attributes
 * @var array  $amsva_definition
 * @var array  $amsva_rows
 * @var int    $amsva_total
 * @var string $amsva_search
 * @var bool   $amsva_creatable
 * @var bool   $amsva_read_only
 * @var array  $amsva_pagination
 * @var string $amsva_page_title
 */

$amsva_base_url     = $amsva_base_url ?? Helper::url('/');
$amsva_resource_url = $amsva_resource_url ?? $amsva_base_url;
$amsva_definition   = $amsva_definition ?? [];
$amsva_columns      = (array) ($amsva_definition['columns'] ?? []);
$amsva_booleans     = array_map('strval', (array) ($amsva_definition['booleans'] ?? []));
$amsva_money        = array_map('strval', (array) ($amsva_definition['money'] ?? []));
$amsva_badges       = (array) ($amsva_definition['badges'] ?? []);
$amsva_protect      = array_map('intval', (array) ($amsva_definition['protect'] ?? []));
$amsva_links        = (array) ($amsva_definition['link'] ?? []);
$amsva_links_external = ! empty($amsva_links['external']);
unset($amsva_links['external']);
$amsva_can_edit     = ($amsva_creatable ?? false) && ! ($amsva_read_only ?? false);
$amsva_searchable   = ! empty($amsva_definition['search']);

$amsva_cell = static function (string $amsva_column, mixed $amsva_value, array $amsva_row) use ($amsva_money, $amsva_badges): string {
    if ($amsva_value === null || $amsva_value === '') { return '<span class="amsva-cell-muted">—</span>'; }

    if (in_array($amsva_column, $amsva_money, true)) { return '<span class="amsva-cell-money">' . View::e(Helper::money((float) $amsva_value)) . '</span>'; }

    if (isset($amsva_badges[$amsva_column])) {
        $amsva_info = $amsva_badges[$amsva_column] === 'order_status' ? Helper::orderStatus((string) $amsva_value) : Helper::docStatus((string) $amsva_value);

        return '<span class="amsva-badge amsva-badge--' . View::e($amsva_info['class']) . '">' . View::e($amsva_info['label']) . '</span>';
    }

    if (preg_match('/_at$/', $amsva_column) && preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $amsva_value)) {
        return '<span class="amsva-cell-muted">' . View::e(Helper::date((string) $amsva_value)) . '</span>';
    }

    if (is_array($amsva_value)) { $amsva_value = implode(', ', $amsva_value); }

    $amsva_text = trim((string) $amsva_value);

    if (strlen($amsva_text) > 60) { $amsva_text = View::e($amsva_text); return '<span title="' . $amsva_text . '">' . substr($amsva_text, 0, 57) . '…</span>'; }

    return View::e($amsva_text);
};
?>
<?= View::make('admin/partials/page-head', [
    'amsva_page_title'  => (string) ($amsva_definition['title'] ?? $amsva_page_title ?? 'Records'),
    'amsva_page_sub'    => number_format((float) ($amsva_total ?? 0)) . ' record(s) found' . (($amsva_read_only ?? false) ? ' · read only' : ''),
    'amsva_page_actions' => ($amsva_can_edit ? '<a class="amsva-btn amsva-btn-primary amsva-btn-sm" href="' . View::e($amsva_resource_url . '/create') . '"><i class="bi bi-plus-lg"></i> Create</a>' : ''),
]) ?>

<div class="amsva-card" data-amsva-live-grid>
    <?php if ($amsva_searchable): ?>
    <form class="amsva-datagrid-toolbar" data-amsva-live-form method="get" action="<?= View::e($amsva_resource_url) ?>">
        <div class="amsva-spacer"></div>
        <label class="visually-hidden" for="amsvaResourceSearch">Search</label>
        <input class="amsva-input" type="search" maxlength="191" id="amsvaResourceSearch" name="search" value="<?= View::e((string) ($amsva_search ?? '')) ?>" placeholder="Search…">
        <button type="submit" class="amsva-btn amsva-btn-outline amsva-btn-sm"><i class="bi bi-funnel"></i> Filter</button>
        <?php if (($amsva_search ?? '') !== ''): ?><a class="amsva-btn amsva-btn-outline amsva-btn-sm" data-amsva-live-clear href="<?= View::e($amsva_resource_url) ?>"><i class="bi bi-x-lg"></i> Clear</a><?php endif; ?>
    </form>
    <?php endif; ?>

    <div data-amsva-live-status role="status" aria-live="polite"></div>
    <div data-amsva-live-results>
    <div class="amsva-datagrid-wrap">
        <table class="amsva-datagrid">
            <thead>
                <tr>
                    <?php foreach ($amsva_columns as $amsva_column => $amsva_label): ?>
                        <th scope="col" class="<?= in_array($amsva_column, $amsva_money, true) ? 'text-end' : '' ?>"><?= View::e($amsva_label) ?></th>
                    <?php endforeach; ?>
                    <th scope="col" class="amsva-cell-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (($amsva_rows ?? []) as $amsva_row): ?>
                    <?php $amsva_row_id = (int) ($amsva_row['id'] ?? 0); ?>
                    <tr>
                        <?php foreach ($amsva_columns as $amsva_column => $amsva_label): ?>
                            <td class="<?= $amsva_column === 'id' ? 'amsva-cell-muted' : '' ?> <?= in_array($amsva_column, $amsva_money, true) ? 'text-end' : '' ?>">
                                <?php if (in_array($amsva_column, $amsva_booleans, true)): ?>
                                    <?php if ($amsva_can_edit): ?>
                                        <form method="post" action="<?= View::e($amsva_resource_url . '/toggle/' . $amsva_row_id) ?>" style="display:inline">
                                            <?= Auth::csrfField() ?>
                                            <input type="hidden" name="column" value="<?= View::e($amsva_column) ?>">
                                            <button type="submit" class="amsva-toggle <?= ((int) ($amsva_row[$amsva_column] ?? 0)) === 1 ? 'is-on' : '' ?>" title="Toggle <?= View::e($amsva_label) ?>" aria-label="Toggle <?= View::e($amsva_label) ?>"></button>
                                        </form>
                                    <?php else: ?>
                                        <span class="amsva-badge <?= ((int) ($amsva_row[$amsva_column] ?? 0)) === 1 ? 'amsva-badge--success' : 'amsva-badge--secondary' ?>"><?= ((int) ($amsva_row[$amsva_column] ?? 0)) === 1 ? 'Yes' : 'No' ?></span>
                                    <?php endif; ?>
                                <?php elseif (isset($amsva_links[$amsva_column])): ?>
                                    <?php
                                    $amsva_href = (string) $amsva_links[$amsva_column];
                                    foreach ($amsva_row as $amsva_key => $amsva_value) { $amsva_href = str_replace('{' . $amsva_key . '}', (string) $amsva_value, $amsva_href); }
                                    $amsva_href = ($amsva_links_external ? rtrim($amsva_base_url, '/') : '') . $amsva_href;
                                    ?>
                                    <a href="<?= View::e($amsva_href) ?>" <?= $amsva_links_external ? 'target="_blank" rel="noopener"' : '' ?>><?= $amsva_cell($amsva_column, $amsva_row[$amsva_column] ?? null, $amsva_row) /* pre-escaped */ ?></a>
                                <?php else: ?>
                                    <?= $amsva_cell($amsva_column, $amsva_row[$amsva_column] ?? null, $amsva_row) /* pre-escaped */ ?>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                        <td class="amsva-cell-actions">
                            <div class="amsva-row-actions">
                                <?php if ($amsva_can_edit): ?>
                                    <a class="amsva-row-action" title="Edit" href="<?= View::e($amsva_resource_url . '/edit/' . $amsva_row_id) ?>"><i class="bi bi-pencil"></i></a>
                                    <?php if (! in_array($amsva_row_id, $amsva_protect, true)): ?>
                                        <form method="post" action="<?= View::e($amsva_resource_url . '/delete/' . $amsva_row_id) ?>" data-amsva-confirm="Delete this record? This cannot be undone.">
                                            <?= Auth::csrfField() ?>
                                            <button type="submit" class="amsva-row-action is-danger" title="Delete"><i class="bi bi-trash3"></i></button>
                                        </form>
                                    <?php else: ?>
                                        <span class="amsva-row-action" title="Protected record" style="opacity:.4;cursor:not-allowed"><i class="bi bi-lock"></i></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="amsva-row-action" title="Read only"><i class="bi bi-eye-slash"></i></span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($amsva_rows ?? []) === 0): ?>
                    <tr><td colspan="<?= count($amsva_columns) + 1 ?>"><div class="amsva-empty"><i class="bi bi-inbox"></i><h4>No records found</h4><p><?= $amsva_can_edit ? 'Create a new record to get started.' : 'Nothing to show here yet.' ?></p></div></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="px-3 py-3" style="border-top:1px solid var(--amsva-border)">
        <?= View::make('admin/partials/pagination', ['amsva_pagination' => $amsva_pagination ?? null]) ?>
    </div>
    </div>
</div>
