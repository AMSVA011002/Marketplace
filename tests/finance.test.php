<?php
/** Run: php tests/finance.test.php. Uses an isolated SQLite in-memory database. */
declare(strict_types=1);
require __DIR__ . '/../app/Core/Config.php';
require __DIR__ . '/../app/Core/Db.php';
require __DIR__ . '/../app/Core/Schema.php';
require __DIR__ . '/../app/Core/Finance.php';
require __DIR__ . '/../app/Core/Orders.php';
Config::configure(['db' => ['driver' => 'sqlite', 'sqlite' => ':memory:']]);
foreach (Schema::statements('sqlite') as $amsva_sql) { Db::unprepared($amsva_sql); }
foreach (Schema::indexStatements('sqlite') as $amsva_sql) { Db::unprepared($amsva_sql); }
Finance::setup(); Finance::setup();
function amsva_expect(bool $amsva_condition, string $amsva_message): void {
    if (! $amsva_condition) { throw new RuntimeException($amsva_message); }
}
amsva_expect(Db::count('roles', '`name` = ?', ['Finance Manager']) === 1 && Finance::ready(), 'Setup must be idempotent');
Db::delete('roles', '`name` = ?', ['Finance Assistant']);
amsva_expect(! Finance::ready(), 'Incomplete setup must be recoverable');
Finance::setup();
amsva_expect(Finance::ready(), 'Setup must restore a missing system role');
$amsva_range = Finance::range('custom', '2024-02-28', '2024-03-01');
amsva_expect($amsva_range['days'] === 3 && $amsva_range['previous_from'] === '2024-02-25' && $amsva_range['previous_to'] === '2024-02-27', 'Leap-year comparison range');
try { Finance::range('custom', '2024-02-30', '2024-03-01'); throw new RuntimeException('Invalid date accepted'); } catch (InvalidArgumentException $amsva_exception) {}
$amsva_order = Db::insert('orders', ['base_currency_code' => 'LKR']);
Db::insert('order_invoices', ['order_id' => $amsva_order, 'grand_total' => 1180, 'tax_amount' => 180, 'created_at' => '2024-03-01 12:00:00']);
Db::insert('order_refunds', ['order_id' => $amsva_order, 'grand_total' => 118, 'tax_amount' => 18, 'created_at' => '2024-03-01 15:00:00']);
$amsva_insert = static function (string $amsva_kind, float $amsva_amount, string $amsva_date, ?int $amsva_reversal = null): int {
    return Db::insert('finance_entries', ['kind' => $amsva_kind, 'amount' => $amsva_amount, 'currency' => 'LKR', 'entry_date' => $amsva_date, 'reversal_of' => $amsva_reversal]);
};
$amsva_initial = Finance::summary('2024-03-01', '2024-03-01', 'LKR');
amsva_expect($amsva_initial['sales'] === 900.0 && $amsva_initial['tax'] === 162.0 && $amsva_initial['net_cash'] === 0.0, 'Invoices must not be treated as cash');
$amsva_insert('opening_balance', 500, '2024-03-01');
$amsva_insert('sale_receipt', 100, '2024-03-01');
$amsva_purchase = $amsva_insert('purchase', 120, '2024-03-01');
$amsva_insert('expense', 30, '2024-03-01');
$amsva_summary = Finance::summary('2024-03-01', '2024-03-01', 'LKR');
amsva_expect($amsva_summary['estimate'] === 750.0 && $amsva_summary['net_cash'] === 450.0 && Finance::balance('2024-03-01', 'LKR') === 450.0, 'Operating estimate and cash calculations');
$amsva_insert('purchase', 120, '2024-03-02', $amsva_purchase);
amsva_expect(Finance::balance('2024-03-01', 'LKR') === 450.0 && Finance::balance('2024-03-02', 'LKR') === 570.0, 'Reversal must only affect its own date onward');
try { $amsva_insert('purchase', 120, '2024-03-02', $amsva_purchase); throw new RuntimeException('Duplicate reversal accepted'); } catch (PDOException $amsva_exception) {}
amsva_expect(Finance::balance('2024-03-02', 'USD') === 0.0, 'Currencies must not mix');
$amsva_partial_order = Db::insert('orders', ['base_currency_code' => 'LKR', 'total_qty_ordered' => 2, 'shipping_amount' => 10]);
$amsva_item = Db::insert('order_items', ['order_id' => $amsva_partial_order, 'name' => 'Item', 'sku' => 'TEST', 'product_id' => 1, 'qty' => 2, 'price' => 100, 'total' => 200]);
Orders::createInvoice($amsva_partial_order, [$amsva_item => 1]);
Orders::createInvoice($amsva_partial_order, [$amsva_item => 1]);
amsva_expect((float) Db::value('SELECT SUM(`shipping_amount`) FROM `order_invoices` WHERE `order_id` = ?', [$amsva_partial_order]) === 10.0, 'Partial invoices must not double-count shipping');
amsva_expect(Orders::createInvoice($amsva_partial_order, [$amsva_item => 1]) === null, 'Cannot invoice the same units twice');
$rollbackOrder = Db::insert('orders', ['status' => 'pending']);
$rollbackItem = Db::insert('order_items', ['order_id' => $rollbackOrder, 'name' => 'Rollback', 'sku' => 'ROLL', 'qty' => 1, 'price' => 20, 'total' => 20]);
Db::unprepared("CREATE TRIGGER reject_invoice_item BEFORE INSERT ON invoice_items BEGIN SELECT RAISE(ABORT, 'test failure'); END");
try { Orders::createInvoice($rollbackOrder, [$rollbackItem => 1]); throw new RuntimeException('Expected document failure'); } catch (PDOException $expected) {}
Db::unprepared('DROP TRIGGER reject_invoice_item');
amsva_expect(Db::count('order_invoices', '`order_id` = ?', [$rollbackOrder]) === 0 && (float) Db::value('SELECT `qty_invoiced` FROM `order_items` WHERE `id` = ?', [$rollbackItem]) === 0.0, 'Document insertion failure rolls back header and quantities');
$docOrder = Db::insert('orders', ['status' => 'pending']);
$docItem = Db::insert('order_items', ['order_id' => $docOrder, 'name' => 'Document', 'sku' => 'DOC', 'product_id' => 1, 'qty' => 2, 'price' => 100, 'total' => 200]);
amsva_expect(Orders::createInvoice($docOrder, []) === null, 'Omitted quantities must not invoice items');
amsva_expect(Orders::createInvoice($docOrder, [$docItem => 1.5]) === null, 'Fractional invoice quantity rejected');
amsva_expect(Orders::createInvoice($docOrder, [$docItem => 3]) === null, 'Excess invoice quantity rejected');
amsva_expect(Orders::createInvoice($docOrder, [$docItem => 1], 'other') === null, 'Unknown invoice state rejected');
amsva_expect(Orders::createInvoice($docOrder, [$docItem => 1]) !== null, 'Valid invoice accepted');
amsva_expect(Orders::createRefund($docOrder, [$docItem => 1], 1000) === null, 'Refund cannot exceed invoices');
amsva_expect(Orders::createRefund($docOrder, [$docItem => 1], -1) === null, 'Negative adjustment rejected');
amsva_expect(Orders::createRefund($docOrder, [$docItem => 1]) !== null, 'Valid refund accepted');
amsva_expect(Orders::createRefund($docOrder, [$docItem => 1]) === null, 'Duplicate refund rejected');
Db::update('orders', ['status' => 'canceled'], '`id` = ?', [$docOrder]);
amsva_expect(Orders::createInvoice($docOrder, [$docItem => 1]) === null && Orders::createShipment($docOrder, [$docItem => 1]) === null && Orders::createRefund($docOrder, [$docItem => 1]) === null, 'Canceled order rejects all documents');
echo "Finance SQLite calculations, dates, setup, reversals and partial invoices passed.\n";
