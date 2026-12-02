<?php
/** Render the real footer using isolated settings: php tests/footer.test.php */
declare(strict_types=1);
const AMSVA_BOOTSTRAP_VERSION = '5.3.9';
final class Config {
    public static array $values = [];
    public static function get(string $key, mixed $default = null): mixed { return self::$values[$key] ?? $default; }
}
final class View { public static function e(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } }
final class Helper { public static function asset(string $path): string { return '/store/assets/' . $path; } }
function footer_render(): string {
    $amsva_base_url = '/store/';
    $amsva_categories = [['name' => 'Arts & Crafts', 'slug' => 'arts']];
    ob_start();
    require __DIR__ . '/../views/shop/partials/footer.php';
    return (string) ob_get_clean();
}
function footer_expect(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
Config::$values = ['app.name' => 'Example & Co', 'store.contact.address' => '123 Main & First', 'store.contact.phone' => '+94 11 234 5678', 'store.contact.email' => 'hello@example.com'];
$html = footer_render();
foreach (['Shop', 'Help', 'Company'] as $heading) footer_expect(str_contains($html, '<h4>' . $heading . '</h4>'), 'Missing link column: ' . $heading);
foreach (['/category/arts', '/search', '/compare', '/contact-us', '/page/return-policy', '/page/privacy-policy', '/page/terms-conditions', '/page/about-us', '/customer/account', '/customer/account/orders', '/customer/account/addresses', '/customer/account/wishlist', '/admin'] as $href) {
    footer_expect(str_contains($html, 'href="/store' . $href . '"'), 'Missing existing destination ' . $href);
}
footer_expect(str_contains($html, '123 Main &amp; First') && str_contains($html, 'Example &amp; Co'), 'Configured content must be escaped');
footer_expect(str_contains($html, 'href="tel:+94112345678"') && str_contains($html, 'href="mailto:hello@example.com"'), 'Contact links must work');
footer_expect(substr_count($html, 'class="amsva-payment-mark"') === 8 && str_contains($html, 'data-amsva-newsletter'), 'Newsletter and all payment marks must remain present');
Config::$values = ['store.contact.phone' => 'x" onclick="alert(1)', 'store.contact.email' => 'javascript:alert(1)'];
$html = footer_render();
footer_expect(!str_contains($html, 'href="tel:') && !str_contains($html, 'href="mailto:'), 'Invalid contact data must not become links');
footer_expect(str_contains($html, 'x&quot; onclick=&quot;alert(1)'), 'Unsafe contact text must be escaped');
Config::$values = [];
$html = footer_render();
footer_expect(str_contains($html, '<a href="/store/contact-us">Contact Us</a>'), 'Unconfigured contact details must fall back to the contact page');
echo "Storefront footer content and contact tests passed.\n";
