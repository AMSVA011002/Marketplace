<?php
/** Non-destructive upgrade, CLI only. Back up and test on a copy first. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/Core/Config.php';
require dirname(__DIR__) . '/app/Core/Db.php';
require dirname(__DIR__) . '/app/Core/Schema.php';
if (!Config::installed()) { fwrite(STDERR, "Install the application before running this upgrade.\n"); exit(1); }
try {
    Schema::ensureSecurityTable('customer_password_resets');
    Schema::ensureSecurityTable('customer_social_identities');
    fwrite(STDOUT, "Security tables and required unique indexes are present.\n");
} catch (Throwable $error) {
    fwrite(STDERR, "Security schema upgrade failed. Verify the database permissions and schema.\n");
    exit(1);
}
