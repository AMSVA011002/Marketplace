<?php
/** Run with php tests/catalog.test.php; only an in-memory database is used. */
declare(strict_types=1);
require __DIR__ . '/../app/Core/Config.php';
require __DIR__ . '/../app/Core/Db.php';
require __DIR__ . '/../app/Core/Schema.php';
require __DIR__ . '/../app/Core/CatalogAdmin.php';
Config::configure(['db' => ['driver' => 'sqlite', 'sqlite' => ':memory:']]);
foreach (Schema::statements('sqlite') as $amsva_sql) {
    if (! str_contains($amsva_sql, '`brands`') && ! str_contains($amsva_sql, '`product_brands`')) { Db::unprepared($amsva_sql); }
}
Db::insert('products', ['sku' => 'DUPLICATE']);
Db::insert('products', ['sku' => 'duplicate']);
function amsva_expect_catalog(bool $amsva_value, string $amsva_message): void { if (! $amsva_value) { throw new RuntimeException($amsva_message); } }
try { CatalogAdmin::setup(); throw new Exception('Duplicate SKUs accepted'); } catch (RuntimeException $amsva_exception) { amsva_expect_catalog(str_contains($amsva_exception->getMessage(), 'duplicate'), 'Upgrade must report duplicate SKUs'); }
Db::delete('products', '`sku` = ?', ['duplicate']);
CatalogAdmin::setup(); CatalogAdmin::setup();
amsva_expect_catalog(CatalogAdmin::ready(), 'Catalog upgrade should be ready and idempotent');
try { Db::insert('products', ['sku' => 'duplicate']); throw new Exception('Case-insensitive duplicate accepted'); } catch (PDOException $amsva_exception) {}
$amsva_generated = [];
for ($amsva_i = 0; $amsva_i < 100; $amsva_i++) {
    $amsva_sku = CatalogAdmin::sku();
    amsva_expect_catalog(! isset($amsva_generated[$amsva_sku]) && preg_match('/\AAMSVA-[A-F0-9]{16}\z/', $amsva_sku) === 1, 'SKU must be unique and safe');
    $amsva_generated[$amsva_sku] = true;
    Db::insert('products', ['sku' => $amsva_sku]);
}
try { CatalogAdmin::validateImages(array_fill(0, 21, []), 20); throw new Exception('Too many images accepted'); } catch (InvalidArgumentException $amsva_exception) {}
try { CatalogAdmin::validateImages([['error' => UPLOAD_ERR_INI_SIZE]], 1); throw new Exception('Failed upload accepted'); } catch (InvalidArgumentException $amsva_exception) {}
echo "Catalog upgrade, SKU uniqueness and upload validation passed.\n";
