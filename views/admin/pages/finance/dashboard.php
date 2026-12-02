<?php
/** Management estimates based on invoices, refunds and the manual cash journal. */
$amsva_metrics = [
    'sales' => ['Net invoiced sales', 'bi-receipt', 'is-blue'],
    'estimate' => ['Operating result estimate', 'bi-graph-up-arrow', 'is-green'],
    'tax' => ['Net invoiced tax', 'bi-percent', 'is-amber'],
    'net_cash' => ['Recorded net cash flow', 'bi-wallet2', 'is-navy'],
];
$amsva_period_query = http_build_query(['range' => 'custom', 'from' => $amsva_range['from'], 'to' => $amsva_range['to']]);
?>
<?= View::make('admin/partials/page-head', ['amsva_page_title' => 'Finance overview', 'amsva_page_sub' => 'Review financial activity and compare equal-length periods.', 'amsva_page_actions' => '<a class="amsva-btn amsva-btn-primary" href="' . View::e(Helper::url('/admin/finance/entries')) . '"><i class="bi bi-plus-lg"></i> Record cash entry</a>']) ?>
<div class="amsva-card mb-3"><div class="amsva-card-body">
    <form method="get" action="<?= View::e(Helper::url('/admin/finance')) ?>" class="d-flex flex-wrap align-items-end gap-3">
        <div><label class="amsva-form-label" for="amsvaRange">Period</label><select class="amsva-select" id="amsvaRange" name="range"><option value="today" <?= $amsva_preset === 'today' ? 'selected' : '' ?>>Today</option><option value="7d" <?= $amsva_preset === '7d' ? 'selected' : '' ?>>Last 7 days</option><option value="30d" <?= $amsva_preset === '30d' ? 'selected' : '' ?>>Last 30 days</option><option value="custom" <?= $amsva_preset === 'custom' ? 'selected' : '' ?>>Custom range</option></select></div>
        <div><label class="amsva-form-label" for="amsvaFrom">From</label><input class="amsva-input" type="date" id="amsvaFrom" name="from" value="<?= View::e($amsva_range['from']) ?>"></div>
        <div><label class="amsva-form-label" for="amsvaTo">To</label><input class="amsva-input" type="date" id="amsvaTo" name="to" value="<?= View::e($amsva_range['to']) ?>"></div>
        <button type="submit" class="amsva-btn amsva-btn-outline">Apply</button>
        <a class="amsva-btn amsva-btn-outline" href="<?= View::e(Helper::url('/admin/finance/export') . '?from=' . urlencode($amsva_range['from']) . '&to=' . urlencode($amsva_range['to'])) ?>"><i class="bi bi-download"></i> Export journal</a>
    </form>
    <div class="amsva-hint mt-2">Comparing <?= View::e($amsva_range['from']) ?> – <?= View::e($amsva_range['to']) ?> with <?= View::e($amsva_range['previous_from']) ?> – <?= View::e($amsva_range['previous_to']) ?> · <?= (int) $amsva_range['days'] ?> days · <?= View::e($amsva_currency) ?></div>
</div></div>
<div class="amsva-stat-grid">
    <?php foreach ($amsva_metrics as $amsva_key => $amsva_metric): ?>
    <div class="amsva-stat"><div class="amsva-stat-icon <?= View::e($amsva_metric[2]) ?>"><i class="bi <?= View::e($amsva_metric[1]) ?>"></i></div><div><div class="amsva-stat-label"><?= View::e($amsva_metric[0]) ?></div><div class="amsva-stat-value"><?= View::e(Helper::money($amsva_current_summary[$amsva_key], $amsva_currency)) ?></div><div class="amsva-stat-foot">Previous: <?= View::e(Helper::money($amsva_previous_summary[$amsva_key], $amsva_currency)) ?></div></div></div>
    <?php endforeach; ?>
</div>
<div class="row g-3 mb-3">
    <div class="col-xl-7"><div class="amsva-card h-100"><div class="amsva-card-head"><h2 class="amsva-card-title">Period comparison</h2><span class="amsva-cell-muted">Current vs previous</span></div><div class="amsva-card-body">
        <div class="amsva-chart-legend mb-3"><span class="amsva-key-navy">Current period</span><span class="amsva-key-blue">Previous period</span></div>
        <?php foreach ($amsva_metrics as $amsva_key => $amsva_metric):
            $amsva_a = (float) $amsva_current_summary[$amsva_key]; $amsva_b = (float) $amsva_previous_summary[$amsva_key];
            $amsva_scale = max(abs($amsva_a), abs($amsva_b), 1); ?>
        <div class="amsva-finance-chart-row"><strong><?= View::e($amsva_metric[0]) ?></strong>
            <div class="amsva-finance-chart-line"><span class="amsva-finance-bar" style="width:<?= (int) round(abs($amsva_a) / $amsva_scale * 72) ?>%"></span><span><?= View::e(Helper::money($amsva_a, $amsva_currency)) ?></span></div>
            <div class="amsva-finance-chart-line"><span class="amsva-finance-bar is-previous" style="width:<?= (int) round(abs($amsva_b) / $amsva_scale * 72) ?>%"></span><span><?= View::e(Helper::money($amsva_b, $amsva_currency)) ?></span></div>
        </div><?php endforeach; ?>
        <div class="amsva-hint">Bar lengths represent absolute values; signed figures are shown alongside.</div>
    </div></div></div>
    <div class="col-xl-5"><div class="amsva-card h-100"><div class="amsva-card-head"><h2 class="amsva-card-title">Profit & loss estimate</h2></div><div class="amsva-card-body">
        <dl class="amsva-finance-breakdown">
            <dt>Invoiced sales, excluding tax</dt><dd><?= View::e(Helper::money($amsva_current_summary['invoiced_sales'], $amsva_currency)) ?></dd>
            <dt>Less: credit notes, excluding tax</dt><dd><?= View::e(Helper::money($amsva_current_summary['refunds'], $amsva_currency)) ?></dd>
            <dt>Other recorded income</dt><dd><?= View::e(Helper::money($amsva_current_summary['other_income'], $amsva_currency)) ?></dd>
            <dt>Operating expenses paid</dt><dd><?= View::e(Helper::money($amsva_current_summary['expenses'], $amsva_currency)) ?></dd>
            <dt>Purchases paid</dt><dd><?= View::e(Helper::money($amsva_current_summary['purchases'], $amsva_currency)) ?></dd>
            <dt><strong>Estimated result</strong></dt><dd><strong><?= View::e(Helper::money($amsva_current_summary['estimate'], $amsva_currency)) ?></strong></dd>
        </dl>
        <p class="amsva-hint mb-0">Purchases are treated as period costs, not inventory-adjusted COGS. This mixed-basis estimate is not an audited or statutory P&amp;L.</p>
    </div></div></div>
</div>
<div class="row g-3">
    <div class="col-lg-6"><div class="amsva-card h-100"><div class="amsva-card-head"><h2 class="amsva-card-title">Cash position</h2></div><div class="amsva-card-body"><dl class="amsva-finance-breakdown"><dt>Cash in</dt><dd><?= View::e(Helper::money($amsva_current_summary['cash_in'], $amsva_currency)) ?></dd><dt>Cash out</dt><dd><?= View::e(Helper::money($amsva_current_summary['cash_out'], $amsva_currency)) ?></dd><dt>Journal balance at <?= View::e($amsva_range['to']) ?></dt><dd><strong><?= View::e(Helper::money($amsva_balance, $amsva_currency)) ?></strong></dd></dl><p class="amsva-hint mb-0">Only manually recorded cash entries affect this balance. Record an opening balance and reconcile it with your bank. Orders are not assumed to be paid.</p></div></div></div>
    <div class="col-lg-6"><div class="amsva-card h-100"><div class="amsva-card-head"><h2 class="amsva-card-title">Tax activity</h2><a href="<?= View::e(Helper::url('/admin/finance/taxes')) ?>">Manage taxes</a></div><div class="amsva-card-body"><dl class="amsva-finance-breakdown"><dt>Net invoiced tax</dt><dd><?= View::e(Helper::money($amsva_current_summary['tax'], $amsva_currency)) ?></dd><dt>Tax payments recorded</dt><dd><?= View::e(Helper::money($amsva_current_summary['tax_paid'], $amsva_currency)) ?></dd></dl><p class="amsva-hint mb-0">This is not a tax return or tax payable balance. Input tax, statutory adjustments and filing rules are not calculated. Confirm Sri Lankan VAT/SSCL requirements with your accountant.</p></div></div></div>
</div>
