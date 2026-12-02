<?php
declare(strict_types=1);

/** Catalog schema upgrade, generated SKUs and safe public image storage. */
final class CatalogAdmin
{
    public const AMSVA_IMAGE_LIMIT = 2097152; // strictly below 2 MiB
    public const AMSVA_PRODUCT_IMAGES = 20;

    public static function ready(): bool
    {
        if (Db::driver() === 'mysql') {
            $amsva_tables = (int) Db::value("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('brands','product_brands')", [], 0);
            $amsva_index = (int) Db::value("SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'products' AND index_name = 'products_sku_unique' AND non_unique = 0", [], 0);
        } else {
            $amsva_tables = (int) Db::value("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name IN ('brands','product_brands')", [], 0);
            $amsva_index = (int) Db::value("SELECT COUNT(*) FROM sqlite_master WHERE type = 'index' AND name = 'products_sku_unique'", [], 0);
        }
        return $amsva_tables === 2 && $amsva_index > 0;
    }

    public static function setup(): void
    {
        $amsva_duplicates = Db::select('SELECT UPPER(`sku`) AS `amsva_sku`, COUNT(*) AS `amsva_count` FROM `products` GROUP BY UPPER(`sku`) HAVING COUNT(*) > 1');
        if ($amsva_duplicates) {
            throw new RuntimeException('Existing duplicate SKUs must be resolved before upgrading. Back up the database and ask an administrator to correct them.');
        }
        foreach (Schema::catalogStatements(Db::driver()) as $amsva_sql) { Db::unprepared($amsva_sql); }
        if (Db::driver() === 'mysql') {
            $amsva_exists = (int) Db::value("SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'products' AND index_name = 'products_sku_unique' AND non_unique = 0", [], 0);
            if (! $amsva_exists) { Db::unprepared('CREATE UNIQUE INDEX `products_sku_unique` ON `products` (`sku`)'); }
        }
    }

    public static function sku(): string
    {
        do { $amsva_sku = 'AMSVA-' . strtoupper(bin2hex(random_bytes(8))); }
        while (Db::count('products', 'UPPER(`sku`) = ?', [$amsva_sku]) > 0);
        return $amsva_sku;
    }

    /** Preserve letters and numbers from brand names while making a safe filename. */
    public static function brandSlug(string $amsva_name): string
    {
        $amsva_lower = function_exists('mb_strtolower') ? mb_strtolower(trim($amsva_name), 'UTF-8') : strtolower(trim($amsva_name));
        return trim((string) preg_replace('/[^\p{L}\p{N}\p{M}]+/u', '-', $amsva_lower), '-');
    }

    /** Validate every file before changing any rows or moving any images. */
    public static function validateImages(array $amsva_files, int $amsva_remaining): void
    {
        if (count($amsva_files) > $amsva_remaining) { throw new InvalidArgumentException('A product may have at most 20 images in total.'); }
        foreach ($amsva_files as $amsva_file) {
            if (! is_array($amsva_file) || ! empty($amsva_file['is_bundle']) || (int) ($amsva_file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new InvalidArgumentException('Image upload failed. Check the server upload limits and try again.');
            }
            $amsva_tmp = (string) ($amsva_file['tmp_name'] ?? '');
            if (! is_uploaded_file($amsva_tmp) || (int) ($amsva_file['size'] ?? 0) <= 0 || (int) ($amsva_file['size'] ?? 0) >= self::AMSVA_IMAGE_LIMIT || filesize($amsva_tmp) >= self::AMSVA_IMAGE_LIMIT) {
                throw new InvalidArgumentException('Each image must be smaller than 2 MB.');
            }
            $amsva_info = @getimagesize($amsva_tmp);
            if (! $amsva_info || ! in_array($amsva_info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) {
                throw new InvalidArgumentException('Images must be valid JPEG, PNG, GIF or WEBP files.');
            }
        }
    }

    /** The returned path is relative to the document root, distinguished from legacy storage paths. */
    public static function storeImage(array $amsva_file, string $amsva_group, string $amsva_key, bool $amsva_named = false): string
    {
        if (! in_array($amsva_group, ['products', 'categories', 'brands'], true) || ! preg_match('/\A[A-Za-z0-9][A-Za-z0-9_-]{0,190}\z/', $amsva_key)) {
            throw new RuntimeException('The SKU or slug cannot be used safely as an image folder.');
        }
        $amsva_info = getimagesize((string) $amsva_file['tmp_name']);
        $amsva_types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
        $amsva_directory = Config::rootPath() . '/assets/img/' . $amsva_group . ($amsva_named ? '' : '/' . $amsva_key);
        if (! is_dir($amsva_directory) && ! @mkdir($amsva_directory, 0775, true) && ! is_dir($amsva_directory)) { throw new RuntimeException('The image directory is not writable.'); }
        $amsva_filename = ($amsva_named ? $amsva_key : bin2hex(random_bytes(12))) . '.' . $amsva_types[$amsva_info[2]];
        $amsva_relative = 'assets/img/' . $amsva_group . ($amsva_named ? '/' : '/' . $amsva_key . '/') . $amsva_filename;
        if (file_exists(Config::rootPath() . '/' . $amsva_relative) || ! move_uploaded_file((string) $amsva_file['tmp_name'], Config::rootPath() . '/' . $amsva_relative)) {
            throw new RuntimeException('Could not save the image. Check directory permissions or an existing filename.');
        }
        return $amsva_relative;
    }

    /** Copy a catalog image when a category slug changes; legacy shared images stay untouched. */
    public static function copyCategoryImage(string $amsva_path, string $amsva_slug): string
    {
        if (! preg_match('#\Aassets/img/categories/[A-Za-z0-9_-]+/[a-f0-9]{24}\.(jpg|png|gif|webp)\z#', $amsva_path, $amsva_match)) { return $amsva_path; }
        if (! preg_match('/\A[a-z0-9][a-z0-9-]{0,190}\z/', $amsva_slug)) { throw new RuntimeException('Invalid category slug.'); }
        $amsva_directory = Config::rootPath() . '/assets/img/categories/' . $amsva_slug;
        if (! is_dir($amsva_directory) && ! @mkdir($amsva_directory, 0775, true) && ! is_dir($amsva_directory)) { throw new RuntimeException('The category image directory is not writable.'); }
        $amsva_new = 'assets/img/categories/' . $amsva_slug . '/' . bin2hex(random_bytes(12)) . '.' . $amsva_match[1];
        if (! @copy(Config::rootPath() . '/' . $amsva_path, Config::rootPath() . '/' . $amsva_new)) { throw new RuntimeException('Could not move the category image.'); }
        return $amsva_new;
    }

    /** Stage a brand image; preserve an existing same-name file until the DB update succeeds. */
    public static function brandImage(array $amsva_file, string $amsva_slug, string $amsva_old): array
    {
        if (! preg_match('/\A[\p{L}\p{N}][\p{L}\p{N}\p{M}-]*\z/u', $amsva_slug)) { throw new RuntimeException('Invalid brand name.'); }
        $amsva_info = getimagesize((string) $amsva_file['tmp_name']);
        $amsva_types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
        $amsva_dir = Config::rootPath() . '/assets/img/brands';
        if (! is_dir($amsva_dir) && ! @mkdir($amsva_dir, 0775, true) && ! is_dir($amsva_dir)) { throw new RuntimeException('The brand image directory is not writable.'); }
        $amsva_path = 'assets/img/brands/' . $amsva_slug . '.' . $amsva_types[$amsva_info[2]];
        $amsva_target = Config::rootPath() . '/' . $amsva_path;
        $amsva_stage = $amsva_dir . '/.' . bin2hex(random_bytes(16)) . '.tmp';
        if (! move_uploaded_file((string) $amsva_file['tmp_name'], $amsva_stage)) { throw new RuntimeException('Could not save the brand image.'); }
        $amsva_backup = '';
        if (file_exists($amsva_target)) {
            if ($amsva_old !== $amsva_path) { @unlink($amsva_stage); throw new RuntimeException('A brand image with that name already exists.'); }
            $amsva_backup = $amsva_dir . '/.' . bin2hex(random_bytes(16)) . '.bak';
            if (! @rename($amsva_target, $amsva_backup)) { @unlink($amsva_stage); throw new RuntimeException('Could not replace the brand image.'); }
        }
        if (! @rename($amsva_stage, $amsva_target)) {
            if ($amsva_backup !== '') { @rename($amsva_backup, $amsva_target); }
            @unlink($amsva_stage);
            throw new RuntimeException('Could not save the brand image.');
        }
        return [$amsva_path, $amsva_backup];
    }

    public static function copyBrandImage(string $amsva_path, string $amsva_slug): string
    {
        if (! preg_match('#\Aassets/img/brands/[\p{L}\p{N}\p{M}-]+\.(jpg|png|gif|webp)\z#u', $amsva_path, $amsva_match) || ! preg_match('/\A[\p{L}\p{N}][\p{L}\p{N}\p{M}-]*\z/u', $amsva_slug)) { throw new RuntimeException('Cannot safely rename this brand image.'); }
        $amsva_new = 'assets/img/brands/' . $amsva_slug . '.' . $amsva_match[1];
        if (file_exists(Config::rootPath() . '/' . $amsva_new) || ! @copy(Config::rootPath() . '/' . $amsva_path, Config::rootPath() . '/' . $amsva_new)) { throw new RuntimeException('Could not rename the brand image.'); }
        return $amsva_new;
    }

    /** Delete only files belonging to the new catalog image directories, never legacy shared seed images. */
    public static function removeImage(string $amsva_path): void
    {
        if (preg_match('#\Aassets/img/(?:products|categories)/[A-Za-z0-9_-]+/[a-f0-9]{24}\.(?:jpg|png|gif|webp)\z#', $amsva_path)
            || preg_match('#\Aassets/img/brands/[\p{L}\p{N}\p{M}-]+\.(?:jpg|png|gif|webp)\z#u', $amsva_path)) {
            @unlink(Config::rootPath() . '/' . $amsva_path);
        }
    }
}
