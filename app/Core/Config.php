<?php
/**
 * AMSVA Marketplace — Configuration accessor.
 */

declare(strict_types=1);

/** Version of Bootstrap vendored in assets/vendor/bootstrap. */
const AMSVA_BOOTSTRAP_VERSION = '5.3.9';

final class Config
{
    /** @var array<string,mixed>|null */
    private static ?array $amsva_items = null;

    /** Load config.php once. */
    public static function all(): array
    {
        if (self::$amsva_items === null) {
            self::$amsva_items = require dirname(__DIR__, 2) . '/config.php';
            // Installed settings are kept outside the tracked defaults so upgrades
            // do not overwrite host-specific credentials and store settings.
            $amsva_path = dirname(__DIR__, 2) . '/storage/config/settings.php';
            if (is_file($amsva_path)) {
                $amsva_saved = require $amsva_path;
                if (! is_array($amsva_saved)) {
                    throw new RuntimeException('Invalid installed configuration.');
                }
                self::$amsva_items = array_replace_recursive(self::$amsva_items, $amsva_saved);
            }
        }

        return self::$amsva_items;
    }

    /** Apply validated installation settings in the current request. */
    public static function configure(array $amsva_overrides): void
    {
        self::$amsva_items = array_replace_recursive(self::all(), $amsva_overrides);
    }

    /** Read a value using dot notation, e.g. Config::get('catalog.products_per_page'). */
    public static function get(string $amsva_key, mixed $amsva_default = null): mixed
    {
        $amsva_config = self::all();

        if (array_key_exists($amsva_key, $amsva_config)) {
            return $amsva_config[$amsva_key];
        }

        foreach (explode('.', $amsva_key) as $amsva_segment) {
            if (! is_array($amsva_config) || ! array_key_exists($amsva_segment, $amsva_config)) {
                return $amsva_default;
            }

            $amsva_config = $amsva_config[$amsva_segment];
        }

        return $amsva_config;
    }

    /** Absolute path to a storage sub-folder, created on demand. */
    public static function storagePath(string $amsva_sub = ''): string
    {
        $amsva_path = rtrim((string) self::get('paths.storage'), '/') . ($amsva_sub !== '' ? '/' . trim($amsva_sub, '/') : '');

        if (! is_dir($amsva_path)) {
            mkdir($amsva_path, 0775, true);
        }

        return $amsva_path;
    }

    /** Absolute path of the project root. */
    public static function rootPath(): string
    {
        return dirname(__DIR__, 2);
    }

    /** Public base URL with no trailing slash. */
    public static function baseUrl(): string
    {
        static $amsva_base = null;

        if ($amsva_base !== null) {
            return $amsva_base;
        }

        $amsva_script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));

        if ($amsva_script === '/' || $amsva_script === '.') {
            $amsva_script = '';
        }

        // When the front controller is reached through a rewrite the script
        // name already points at the project root.
        if (str_ends_with($amsva_script, '/index.php')) {
            $amsva_script = substr($amsva_script, 0, -strlen('/index.php'));
        }

        $amsva_base = rtrim($amsva_script, '/');

        return $amsva_base;
    }

    /** Is the application installed (install marker present)? */
    public static function installed(): bool
    {
        // Plain path arithmetic on purpose: storagePath() would create a
        // directory named "installed" and the marker could never be written.
        return is_file(rtrim((string) self::get('paths.storage'), '/') . '/installed');
    }
}
