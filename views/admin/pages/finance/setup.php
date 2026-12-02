<?php
/** Finance upgrade for stores installed before this module existed. */
?>
<?= View::make('admin/partials/page-head', ['amsva_page_title' => 'Finance setup', 'amsva_page_sub' => 'A non-destructive upgrade for existing stores.']) ?>
<div class="amsva-card"><div class="amsva-card-body">
    <h2 class="h5">Initialise the finance workspace</h2>
    <p>This adds the cash journal and the Finance Manager, Finance Executive and Finance Assistant roles. Existing orders and settings are not reset.</p>
    <p>Back up your database first. The database user must have permission to create tables and indexes.</p>
    <?php if (! Auth::financeStaff()): ?>
    <form method="post" action="<?= View::e(Helper::url('/admin/finance/setup')) ?>"><?= Auth::csrfField() ?><button class="amsva-btn amsva-btn-primary" type="submit">Initialise finance</button></form>
    <?php else: ?><p>An administrator must complete this step.</p><?php endif; ?>
</div></div>
