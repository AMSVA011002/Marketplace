<?php
/** Disposable in-memory database and temporary upload directory only. */
declare(strict_types=1);
require __DIR__ . '/../app/Core/Config.php';
require __DIR__ . '/../app/Core/Db.php';
require __DIR__ . '/../app/Core/Schema.php';
require __DIR__ . '/../app/Core/Support.php';
require __DIR__ . '/../database/Seed.php';
$path = sys_get_temp_dir() . '/amsva-seed-security-' . bin2hex(random_bytes(8));
Config::configure(['db' => ['driver' => 'sqlite', 'sqlite' => ':memory:'], 'paths' => ['storage' => $path]]);
try {
    foreach (Schema::statements('sqlite') as $sql) Db::unprepared($sql);
    foreach (Schema::indexStatements('sqlite') as $sql) Db::unprepared($sql);
    Seed::run(['name' => 'Test Admin', 'email' => 'admin@example.test', 'password' => 'strong-admin-pass123']);
    $rows = Db::select('SELECT `password`, `status`, `is_verified` FROM `customers`');
    if (count($rows) !== 5) throw new RuntimeException('Expected five disabled sample customers');
    foreach ($rows as $row) {
        if ((int) $row['status'] !== 0 || (int) $row['is_verified'] !== 0 || password_verify('customer123', $row['password'])) throw new RuntimeException('Unsafe demo account');
    }
    echo "Fresh demo customers are disabled and do not use known credentials.\n";
} finally {
    if (is_dir($path)) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) { if ($file->isDir()) rmdir($file->getPathname()); else unlink($file->getPathname()); }
        rmdir($path);
    }
}
