<?php
/** Run with php tests/search.test.php. Uses only an in-memory SQLite database. */
declare(strict_types=1);
require __DIR__ . '/../app/Core/Config.php';
require __DIR__ . '/../app/Core/Db.php';
require __DIR__ . '/../app/Core/Schema.php';
require __DIR__ . '/../app/Core/Catalog.php';
Config::configure(['db' => ['driver' => 'sqlite', 'sqlite' => ':memory:']]);
foreach (Schema::statements('sqlite') as $sql) Db::unprepared($sql);
function search_expect(bool $value, string $message): void { if (!$value) throw new RuntimeException($message); }
for ($i = 1; $i <= 12; $i++) Db::insert('products', ['name' => 'Fixture Product ' . $i, 'sku' => 'FIX-' . $i, 'status' => 1, 'visible_individually' => 1]);
Db::insert('products', ['name' => 'Hidden Fixture', 'sku' => 'HIDDEN-1', 'status' => 1, 'visible_individually' => 0]);
Db::insert('products', ['name' => 'Inactive Fixture', 'sku' => 'INACTIVE-1', 'status' => 0, 'visible_individually' => 1]);
Db::insert('products', ['name' => 'Variant Fixture', 'sku' => 'VARIANT-1', 'status' => 1, 'visible_individually' => 1, 'parent_id' => 1]);
$result = Catalog::queryProducts(['query' => 'Fixture', 'limit' => 8]);
search_expect(count($result['products']) === 8 && $result['total'] === 12, 'Limit and visibility rules must both apply');
search_expect(Catalog::queryProducts(['query' => 'HIDDEN-1'])['total'] === 0, 'Hidden products must not appear');
search_expect(Catalog::queryProducts(['query' => 'INACTIVE-1'])['total'] === 0, 'Inactive products must not appear');
search_expect(Catalog::queryProducts(['query' => 'VARIANT-1'])['total'] === 0, 'Variants must not appear individually');
search_expect(Catalog::queryProducts(['query' => 'FIX-10'])['total'] === 1, 'Search by SKU should work');
search_expect(Catalog::queryProducts(['query' => '%%%'])['total'] === 0, 'SQL wildcards should be treated as literal text');
search_expect(Catalog::queryProducts(['query' => '0'])['total'] === 1, 'Standalone zero must remain searchable');
search_expect(Catalog::queryProducts(['query' => 'Fixture 0'])['total'] === 1, 'Zero-valued search terms must not be dropped');
echo "Search product visibility, matching and result limit passed.\n";
