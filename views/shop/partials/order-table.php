<?php
/**
 * AMSVA Marketplace — Customer order list table.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_orders
 */
$amsva_orders = $amsva_orders ?? [];
?>
<?php if (count($amsva_orders) === 0): ?>
    <div class="amsva-empty amsva-empty--sm">
        <i class="bi bi-bag"></i>
        <h3>No orders yet</h3>
        <p>When you place an order it will show up here.</p>
        <a class="btn btn-amsva-primary btn-amsva-sm" href="<?= View::e($amsva_base_url) ?>">Start Shopping</a>
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="amsva-datagrid amsva-datagrid--shop mb-0">
            <thead>
                <tr>
                    <th scope="col">Order #</th>
                    <th scope="col">Date</th>
                    <th scope="col">Ship To</th>
                    <th scope="col" class="text-center">Total</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($amsva_orders as $amsva_order): ?>
                    <?php $amsva_status = Helper::orderStatus((string) $amsva_order['status']); ?>
                    <tr>
                        <td data-amsva-label="Order #"><strong>#<?= (int) $amsva_order['id'] ?></strong></td>
                        <td data-amsva-label="Date"><?= View::e(Helper::date($amsva_order['created_at'] ?? null)) ?></td>
                        <td data-amsva-label="Ship To"><?= View::e(trim(($amsva_order['customer_first_name'] ?? '') . ' ' . ($amsva_order['customer_last_name'] ?? ''))) ?></td>
                        <td data-amsva-label="Total" class="text-center"><?= View::e(Helper::money((float) $amsva_order['grand_total'])) ?></td>
                        <td data-amsva-label="Status"><span class="badge bg-<?= View::e($amsva_status['class']) ?>"><?= View::e($amsva_status['label']) ?></span></td>
                        <td class="text-end">
                            <a class="btn btn-amsva-outline btn-amsva-sm" href="<?= View::e($amsva_base_url . 'customer/account/orders/view/' . (int) $amsva_order['id']) ?>">View Order</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
