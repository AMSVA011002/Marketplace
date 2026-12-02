<?php
/** Render the real sidebar without a database: php tests/admin-sidebar.test.php */
declare(strict_types=1);

final class Helper { public static function url(string $path): string { return '/'; } }
final class Request { public static function path(): string { return '/admin/dashboard'; } }
final class View { public static function e(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } }
final class Auth {
    public static bool $finance = true;
    public static bool $staff = false;
    public static function admin(): array { return []; }
    public static function financeAccess(): bool { return self::$finance; }
    public static function financeStaff(): bool { return self::$staff; }
    public static function csrfField(): string { return ''; }
}
function amsva_sidebar(string $path): string {
    $amsva_current = $path;
    $amsva_base_url = '/';
    $amsva_admin = [];
    ob_start();
    require __DIR__ . '/../views/admin/partials/sidebar.php';
    return (string) ob_get_clean();
}
function amsva_assert(bool $condition, string $message): void {
    if (! $condition) { throw new RuntimeException($message); }
}
function amsva_active_links(string $html): array {
    preg_match_all('/<a\s+class="[^"]*\bis-active\b[^"]*"\s+href="([^"]+)"/', $html, $matches);
    return $matches[1];
}
foreach ([
    '/admin/finance' => ['/admin/finance'],
    '/admin/finance/' => ['/admin/finance'],
    '/admin/finance/entries' => ['/admin/finance/entries'],
    '/admin/finance/entries/42/edit' => ['/admin/finance/entries'],
    '/admin/finance/taxes' => ['/admin/finance/taxes'],
    '/admin/finance/taxes/rate/42' => ['/admin/finance/taxes'],
    '/admin/finance/taxess' => [],
    '/admin/dashboard' => ['/admin/dashboard'],
    '/admin/catalog/products/42/edit' => ['/admin/catalog/products'],
] as $path => $expected) {
    $html = amsva_sidebar($path);
    amsva_assert(amsva_active_links($html) === $expected, "Incorrect sidebar selection for {$path}");
    if (count($expected) === 1 && rtrim($path, '/') === $expected[0]) {
        amsva_assert(str_contains($html, 'href="' . $expected[0] . '" aria-current="page"'), "Missing current-page marker for {$path}");
    }
}
Auth::$staff = true;
$html = amsva_sidebar('/admin/finance/taxes');
amsva_assert(amsva_active_links($html) === ['/admin/finance/taxes'], 'Finance staff must see only Taxes highlighted');
amsva_assert(! str_contains($html, 'href="/admin/dashboard"'), 'Finance staff must not see the admin dashboard link');
Auth::$staff = false;
Auth::$finance = false;
$html = amsva_sidebar('/admin/dashboard');
amsva_assert(amsva_active_links($html) === ['/admin/dashboard'] && ! str_contains($html, 'href="/admin/finance"'), 'Users without finance access must not see finance links');
echo "Admin sidebar active-page tests passed.\n";
