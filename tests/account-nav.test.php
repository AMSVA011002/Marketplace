<?php
/** Render the actual account navigation without a database: php tests/account-nav.test.php */
declare(strict_types=1);

final class Request {
    public static string $path = '';
    public static function path(): string { return self::$path; }
}
final class Helper {
    public static function url(string $path): string { return '/store/'; }
    public static function initials(string $first, string $last): string { return substr($first, 0, 1) . substr($last, 0, 1); }
}
final class View { public static function e(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } }
final class Auth {
    public static function customer(): array { return ['first_name' => 'Test', 'last_name' => 'Customer', 'email' => 'test@example.com']; }
    public static function csrfField(): string { return '<input type="hidden" name="_token" value="test">'; }
}
function amsva_render_account_nav(string $path): string {
    Request::$path = $path;
    $amsva_base_url = '/store/';
    ob_start();
    require __DIR__ . '/../views/shop/partials/account-nav.php';
    return (string) ob_get_clean();
}
function amsva_assert_account(bool $condition, string $message): void {
    if (! $condition) { throw new RuntimeException($message); }
}
foreach ([
    '/customer/account' => 'customer/account',
    '/customer/account/' => 'customer/account',
    '/customer/account/orders' => 'customer/account/orders',
    '/customer/account/orders/view/42' => 'customer/account/orders',
    '/customer/account/addresses' => 'customer/account/addresses',
    '/customer/account/addresses/create' => 'customer/account/addresses',
    '/customer/account/addresses/edit/42' => 'customer/account/addresses',
    '/customer/account/reviews' => 'customer/account/reviews',
    '/customer/account/wishlist' => 'customer/account/wishlist',
    '/customer/account/profile' => 'customer/account/profile',
    '/customer/account/orders-other' => null,
    '/customer/accounting' => null,
] as $path => $expected) {
    $html = amsva_render_account_nav($path);
    preg_match_all('/<a\s+class="is-active"\s+href="([^"]+)"/', $html, $matches);
    amsva_assert_account($matches[1] === ($expected === null ? [] : ['/store/' . $expected]), "Wrong account menu selection for {$path}");
    if ($expected !== null && trim($path, '/') === $expected) {
        amsva_assert_account(str_contains($html, 'href="/store/' . $expected . '" aria-current="page"'), "Missing current-page marker for {$path}");
    } else {
        amsva_assert_account(!str_contains($html, 'aria-current="page"'), "Nested or unrelated path should not claim to be the exact page for {$path}");
    }
    amsva_assert_account(str_contains($html, 'action="/store/customer/logout"') && str_contains($html, 'name="_token"'), 'Sign-out form must remain available and protected');
}
echo "Customer account navigation active-page tests passed.\n";
