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
function security_check(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
$path = sys_get_temp_dir() . '/amsva-security-' . bin2hex(random_bytes(8));
mkdir($path, 0700);
Config::configure(['db' => ['driver' => 'sqlite', 'sqlite' => ':memory:'], 'paths' => ['storage' => $path], 'security' => ['bcrypt_cost' => 4]]);
try {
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
    $first = PasswordReset::issue('person@example.test');
    security_check(is_string($first) && strlen($first) === 64 && PasswordReset::valid($first), 'Reset token should be valid');
    $row = Db::first('SELECT * FROM `customer_password_resets`');
    security_check($row['token_hash'] === hash('sha256', $first) && $row['token_hash'] !== $first, 'Only the token hash should be stored');
    $second = PasswordReset::issue('person@example.test');
    security_check(!PasswordReset::valid($first) && PasswordReset::valid($second), 'New token must invalidate old token');
    security_check(!PasswordReset::consume($second, 'short') && PasswordReset::valid($second), 'Invalid password must not consume the token');
    security_check(Auth::customerAttempt('person@example.test', 'originalPass123'), 'Normal login');
    security_check(PasswordReset::consume($second, 'new-password-123') && !PasswordReset::consume($second, 'other-password-123'), 'Token must be single-use');
    security_check(!Auth::customerCheck(), 'Password reset invalidates existing sessions');
    security_check(!Auth::customerAttempt('person@example.test', 'originalPass123') && Auth::customerAttempt('person@example.test', 'new-password-123'), 'Reset password must be active');
    $expired = PasswordReset::issue('person@example.test');
    Db::update('customer_password_resets', ['expires_at' => time() - 1], '`customer_id` = ?', [$customer]);
    security_check(!PasswordReset::valid($expired) && !PasswordReset::consume($expired, 'another-password-123'), 'Expired token rejected');
    $disabled = PasswordReset::issue('person@example.test');
    Db::update('customers', ['status' => 0], '`id` = ?', [$customer]);
    security_check(!PasswordReset::valid($disabled) && !PasswordReset::consume($disabled, 'another-password-123'), 'Disabled customer rejected');
    Db::update('customers', ['status' => 1], '`id` = ?', [$customer]);
    PasswordReset::revoke($disabled);
    security_check(!PasswordReset::valid($disabled), 'Revocation rejects token');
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
