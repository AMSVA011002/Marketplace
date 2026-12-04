<?php
/** Isolated SQLite security regression tests: php tests/security.test.php */
declare(strict_types=1);
require __DIR__ . '/../app/Core/Config.php';
require __DIR__ . '/../app/Core/Db.php';
require __DIR__ . '/../app/Core/Schema.php';
require __DIR__ . '/../app/Core/Http.php';
require __DIR__ . '/../app/Core/Support.php';
require __DIR__ . '/../app/Core/Auth.php';
require __DIR__ . '/../app/Core/PasswordReset.php';
require __DIR__ . '/../app/Core/RateLimit.php';
require __DIR__ . '/../app/Core/Orders.php';
require __DIR__ . '/../app/Core/Cart.php';
function security_check(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
$path = sys_get_temp_dir() . '/amsva-security-' . bin2hex(random_bytes(8));
mkdir($path, 0700);
Config::configure(['db' => ['driver' => 'sqlite', 'sqlite' => ':memory:'], 'paths' => ['storage' => $path], 'security' => ['bcrypt_cost' => 4]]);
try {
    $_SERVER['REQUEST_URI'] = '/safe'; $_SERVER['HTTP_X_REWRITE_URL'] = '/admin/dashboard'; $_GET['_route_'] = '/admin/login';
    security_check(Request::path() === '/safe', 'Client rewrite headers and route parameters must not override the request path');
    unset($_SERVER['HTTP_X_REWRITE_URL'], $_GET['_route_']);
    foreach (Schema::statements('sqlite') as $sql) Db::unprepared($sql);
    foreach (Schema::indexStatements('sqlite') as $sql) Db::unprepared($sql);
    Db::unprepared('DROP TABLE `customer_password_resets`'); // simulate an existing installation
    $mysqlDdl = implode(' ', Schema::passwordResetStatements('mysql'));
    security_check(str_contains($mysqlDdl, 'UNIQUE KEY') && str_contains($mysqlDdl, 'ENGINE=InnoDB'), 'MySQL DDL includes transactional table and unique keys');
    $customer = Db::insert('customers', ['email' => 'person@example.test', 'password' => Helper::hash('originalPass123'), 'status' => 1, 'token' => 'legacy-unsafe-token']);
    security_check(!PasswordReset::valid('legacy-unsafe-token'), 'Legacy arbitrary tokens must not be accepted');
    $legacy = str_repeat('a', 64);
    Db::update('customers', ['token' => $legacy], '`id` = ?', [$customer]);
    security_check(!PasswordReset::valid($legacy), 'Legacy token of valid shape must not be accepted');
    security_check(PasswordReset::issue('nobody@example.test') === null, 'Unknown account should not get token');
    Db::unprepared('DROP INDEX `customer_password_resets_token_hash_unique`');
    try { PasswordReset::ensureSchema(); throw new Exception('Missing unique index accepted'); } catch (RuntimeException $expected) {}
    foreach (Schema::passwordResetStatements('sqlite') as $sql) Db::unprepared($sql);
    PasswordReset::ensureSchema();
    $first = PasswordReset::issue('person@example.test');
    security_check(is_string($first) && preg_match('/^[1-9][0-9]*-[a-f0-9]{64}$/', $first) === 1 && PasswordReset::valid($first), 'Reset token should be valid');
    $row = Db::first('SELECT * FROM `customer_password_resets`');
    security_check($row['token_hash'] !== hash('sha256', $first) && $row['token_hash'] !== $first && strlen($row['token_hash']) === 64, 'Only the token hash should be stored');
    $second = PasswordReset::issue('person@example.test');
    security_check(!PasswordReset::valid($first) && PasswordReset::valid($second), 'New token must invalidate old token');
    security_check(!PasswordReset::consume($second, 'short') && PasswordReset::valid($second), 'Invalid password must not consume the token');
    security_check(Auth::customerAttempt('person@example.test', 'originalPass123'), 'Normal login');
    security_check(PasswordReset::consume($second, 'new-password-123') && !PasswordReset::consume($second, 'other-password-123'), 'Token must be single-use');
    security_check(!Auth::customerCheck(), 'Password reset invalidates existing sessions');
    security_check(!Auth::customerAttempt('person@example.test', 'originalPass123') && Auth::customerAttempt('person@example.test', 'new-password-123'), 'Reset password must be active');
    $stalePassword = PasswordReset::issue('person@example.test');
    Db::update('customers', ['password' => Helper::hash('different-password-123')], '`id` = ?', [$customer]);
    security_check(!PasswordReset::valid($stalePassword) && !PasswordReset::consume($stalePassword, 'another-password-123'), 'Password change invalidates pending recovery');
    $staleEmail = PasswordReset::issue('person@example.test');
    Db::update('customers', ['email' => 'changed@example.test'], '`id` = ?', [$customer]);
    security_check(!PasswordReset::valid($staleEmail) && !PasswordReset::consume($staleEmail, 'another-password-123'), 'Email change invalidates pending recovery');
    security_check(!Auth::customerCheck(), 'Email change invalidates existing customer sessions');
    Db::update('customers', ['email' => 'person@example.test'], '`id` = ?', [$customer]);
    $expired = PasswordReset::issue('person@example.test');
    Db::update('customer_password_resets', ['expires_at' => time() - 1], '`customer_id` = ?', [$customer]);
    security_check(!PasswordReset::valid($expired) && !PasswordReset::consume($expired, 'another-password-123'), 'Expired token rejected');
    $disabled = PasswordReset::issue('person@example.test');
    Db::update('customers', ['status' => 0], '`id` = ?', [$customer]);
    security_check(!PasswordReset::valid($disabled) && !PasswordReset::consume($disabled, 'another-password-123'), 'Disabled customer rejected');
    Db::update('customers', ['status' => 1], '`id` = ?', [$customer]);
    PasswordReset::revoke($disabled);
    security_check(!PasswordReset::valid($disabled), 'Revocation rejects token');
    security_check(Db::mysqlTlsSettings([])['required'] === false, 'MySQL TLS remains opt-in for existing installations');
    foreach ([['tls' => ['required' => 'true']], ['tls' => ['required' => true]], ['tls' => ['required' => true, 'ca_file' => 'relative.pem']], ['tls' => ['required' => true, 'ca_file' => '/nonexistent/ca.pem']], ['socket' => '/tmp/mysql.sock', 'tls' => ['required' => true, 'ca_file' => __FILE__]]] as $invalidTls) {
        try { Db::mysqlTlsSettings($invalidTls); throw new Exception('Invalid TLS settings accepted'); } catch (RuntimeException $expected) {}
    }
    security_check(Db::mysqlTlsSettings(['tls' => ['required' => true, 'ca_file' => __FILE__]])['required'] === true, 'Readable CA required before MySQL TLS connection');
    security_check(Orders::paymentAllowed('cod') && !Orders::paymentAllowed('stripe') && !Orders::paymentAllowed('paypal'), 'Unimplemented online payments are blocked');
    Config::configure(['payments' => ['stripe' => ['enabled' => true]]]);
    security_check(!Orders::paymentAllowed('stripe'), 'Enabling a placeholder must not fake a capture');
    security_check(!Cart::validQuantity(1.5) && !Cart::validQuantity(INF) && Cart::validQuantity(3), 'Inventory quantities must be finite whole units');
    $product = Db::insert('products', ['name' => 'Stock test', 'sku' => 'STOCK-TEST', 'status' => 1]);
    $inventory1 = Db::insert('product_inventories', ['product_id' => $product, 'inventory_source_id' => 1, 'qty' => 2]);
    $inventory2 = Db::insert('product_inventories', ['product_id' => $product, 'inventory_source_id' => 2, 'qty' => 3]);
    Db::transaction(static fn () => Orders::reserveInventory($product, 4));
    security_check((int) Db::value('SELECT SUM(`qty`) FROM `product_inventories` WHERE `product_id` = ?', [$product]) === 1, 'Inventory reserved across sources');
    try { Db::transaction(static fn () => Orders::reserveInventory($product, 2)); throw new RuntimeException('Oversell accepted'); } catch (InsufficientInventory $expected) {}
    security_check((int) Db::value('SELECT SUM(`qty`) FROM `product_inventories` WHERE `product_id` = ?', [$product]) === 1, 'Failed reservation rolls back stock');
    Db::update('products', ['status' => 0], '`id` = ?', [$product]);
    try { Db::transaction(static fn () => Orders::reserveInventory($product, 1)); throw new RuntimeException('Disabled product accepted'); } catch (InsufficientInventory $expected) {}
    Db::update('products', ['status' => 1], '`id` = ?', [$product]);
    $cancelOrder = Db::insert('orders', ['status' => 'pending']);
    Db::insert('order_items', ['order_id' => $cancelOrder, 'product_id' => $product, 'qty' => 1]);
    security_check(Orders::cancelUnfulfilled($cancelOrder), 'Unfulfilled order canceled');
    security_check(!Orders::cancelUnfulfilled($cancelOrder), 'Cancellation cannot restore stock twice');
    security_check((int) Db::value('SELECT SUM(`qty`) FROM `product_inventories` WHERE `product_id` = ?', [$product]) === 2, 'Stock restored exactly once');
    $invoiced = Db::insert('orders', ['status' => 'pending']);
    Db::insert('order_items', ['order_id' => $invoiced, 'product_id' => $product, 'qty' => 1]);
    Db::insert('order_invoices', ['order_id' => $invoiced]);
    security_check(!Orders::cancelUnfulfilled($invoiced), 'Invoiced orders cannot be canceled as unfulfilled');
    $guestOrder = ['id' => 100, 'customer_id' => null];
    $ownedOrder = ['id' => 101, 'customer_id' => 42];
    security_check(!Orders::canViewConfirmation($guestOrder, 0), 'Unrelated session must not view guest order');
    security_check(!Orders::canViewConfirmation($ownedOrder, 0) && !Orders::canViewConfirmation($ownedOrder, 43), 'Non-owner must not view customer order');
    security_check(Orders::canViewConfirmation($ownedOrder, 42), 'Owner can view customer order');
    Orders::rememberGuestConfirmation(100);
    security_check(Orders::canViewConfirmation($guestOrder, 0) && !Orders::canViewConfirmation(['id' => 102, 'customer_id' => null], 0), 'Only the placed guest order is viewable');
    Session::forget('amsva_guest_confirmations');
    security_check(!Orders::canViewConfirmation($guestOrder, 0), 'Guest confirmation must not survive session removal');
    foreach (['=1+1', ' +SUM(A1)', "\t=cmd", '@formula', '-1+2'] as $cell) security_check(Helper::csvSafeCell($cell) === "'" . $cell, 'Unsafe CSV formula neutralized');
    security_check(Helper::csvSafeCell('Normal') === 'Normal' && Helper::csvSafeCell(12) === 12, 'Safe CSV values preserved');
    security_check(!Helper::validNewPassword(str_repeat('a', 73)) && !Helper::validNewPassword("12345678901\0") && Helper::validNewPassword(str_repeat('a', 72)), 'Password byte limits and nulls');
    $role = Db::insert('roles', ['name' => 'Administrator', 'permission_type' => 'all']);
    $admin = Db::insert('core_users', ['name' => 'Test', 'email' => 'admin@example.test', 'password' => Helper::hash('adminPassword123'), 'role_id' => $role, 'status' => 1]);
    security_check(Auth::adminAttempt('admin@example.test', 'adminPassword123') && Auth::adminCheck(), 'Admin login');
    Db::update('core_users', ['password' => Helper::hash('changedPassword123')], '`id` = ?', [$admin]);
    security_check(!Auth::adminCheck(), 'Password change invalidates existing admin sessions');
    security_check(RateLimit::check('login', '192.0.2.1', 2, 60, 100), 'First attempt allowed');
    security_check(RateLimit::check('login', '192.0.2.1', 2, 60, 101), 'Second attempt allowed');
    security_check(!RateLimit::check('login', '192.0.2.1', 2, 60, 102), 'Third attempt blocked');
    security_check(RateLimit::check('login', '192.0.2.2', 2, 60, 102), 'Other IP not blocked');
    security_check(RateLimit::check('recovery', '192.0.2.1', 2, 60, 102), 'Different scope not blocked');
    security_check(RateLimit::check('login', '192.0.2.1', 2, 60, 160), 'Window expiration restores access');
    Config::configure(['security' => ['public_base_url' => 'https://example.test/store/']]);
    security_check(PasswordReset::publicBaseUrl() === 'https://example.test/store', 'Canonical recovery base');
    Config::configure(['security' => ['public_base_url' => 'http://example.test']]);
    security_check(PasswordReset::publicBaseUrl() === null, 'Recovery requires HTTPS');
    echo "Security reset, session and rate-limit tests passed.\n";
} finally {
    foreach (glob($path . '/cache/security-rate-limit/*') ?: [] as $file) @unlink($file);
    @rmdir($path . '/cache/security-rate-limit'); @rmdir($path . '/cache'); @rmdir($path);
}
