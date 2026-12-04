<?php
/** Run php tests/social-config.test.php. Uses an isolated temporary settings file. */
declare(strict_types=1);
if (!function_exists('curl_init')) { function curl_init() {} }
require __DIR__ . '/../app/Core/SocialAuth.php';
function social_config_expect(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
$vars = ['AMSVA_SOCIAL_CONFIG_FILE', 'AMSVA_SOCIAL_BASE_URL', 'AMSVA_SOCIAL_GOOGLE_CLIENT_ID', 'AMSVA_SOCIAL_GOOGLE_CLIENT_SECRET', 'AMSVA_SOCIAL_FACEBOOK_CLIENT_ID', 'AMSVA_SOCIAL_FACEBOOK_CLIENT_SECRET', 'AMSVA_SOCIAL_X_CLIENT_ID', 'AMSVA_SOCIAL_X_CLIENT_SECRET'];
$old = [];
foreach ($vars as $var) { $old[$var] = getenv($var); putenv($var); }
$file = tempnam(sys_get_temp_dir(), 'amsva-social-');
if ($file === false) throw new RuntimeException('Cannot create temporary fixture');
try {
    putenv('AMSVA_SOCIAL_CONFIG_FILE=' . $file);
    file_put_contents($file, json_encode(['base_url' => 'https://shop.example.test/store/', 'providers' => [
        'google' => ['client_id' => 'google-id', 'client_secret' => 'google-secret'],
        'facebook' => ['client_id' => 'facebook-id', 'client_secret' => 'facebook-secret'],
        'x' => ['client_id' => 'x-id', 'client_secret' => 'x-secret'],
    ]], JSON_THROW_ON_ERROR));
    foreach (SocialAuth::PROVIDERS as $provider => $label) {
        $config = SocialAuth::config($provider);
        social_config_expect($config !== null && $config['id'] === $provider . '-id' && $config['secret'] === $provider . '-secret', 'File credentials for ' . $provider);
        social_config_expect($config['redirect'] === 'https://shop.example.test/store/customer/social/' . $provider . '/callback', 'Callback URL for ' . $provider);
    }
    social_config_expect(SocialAuth::config('instagram') === null, 'Unsupported providers must not be accepted');
    $diagnostics = SocialAuth::diagnostics();
    foreach (SocialAuth::PROVIDERS as $provider => $label) {
        social_config_expect($diagnostics['providers'][$provider]['enabled'] && $diagnostics['providers'][$provider]['source'] === 'private file', 'Diagnostics show configured provider');
    }
    $encoded = json_encode($diagnostics, JSON_THROW_ON_ERROR);
    social_config_expect(!str_contains($encoded, 'google-id') && !str_contains($encoded, 'google-secret'), 'Diagnostics never reveal credentials');
    putenv('AMSVA_SOCIAL_BASE_URL=https://override.example.test/shop');
    putenv('AMSVA_SOCIAL_GOOGLE_CLIENT_ID=env-id');
    social_config_expect(SocialAuth::config('google') === null, 'Partial environment credentials must not mix with the file');
    $status = SocialAuth::diagnostics()['providers']['google'];
    social_config_expect(!$status['enabled'] && !$status['credentials_present'] && $status['source'] === 'environment', 'Partial environment credentials diagnosed without file mixing');
    putenv('AMSVA_SOCIAL_GOOGLE_CLIENT_SECRET=env-secret');
    $config = SocialAuth::config('google');
    social_config_expect($config !== null && $config['id'] === 'env-id' && $config['secret'] === 'env-secret' && $config['redirect'] === 'https://override.example.test/shop/customer/social/google/callback', 'Environment credentials must override file credentials as a pair');
    putenv('AMSVA_SOCIAL_GOOGLE_CLIENT_ID=');
    social_config_expect(SocialAuth::config('google') === null, 'An explicitly empty environment credential must disable the provider');
    foreach (['http://shop.example.test', 'https://example.test/?token=secret', 'https://user:pass@example.test', 'https://example.test/#fragment', 'https://bad host/'] as $invalid) {
        putenv('AMSVA_SOCIAL_BASE_URL=' . $invalid);
        social_config_expect(SocialAuth::baseUrl() === null && SocialAuth::config('facebook') === null, 'Invalid base URL must fail closed');
    }
    putenv('AMSVA_SOCIAL_BASE_URL=http://shop.example.test');
    social_config_expect(SocialAuth::diagnostics()['base_url'] === null && !SocialAuth::diagnostics()['providers']['facebook']['enabled'], 'Invalid base URL diagnosed as disabled');
    putenv('AMSVA_SOCIAL_BASE_URL');
    file_put_contents($file, '{invalid json');
    social_config_expect(SocialAuth::baseUrl() === null && SocialAuth::config('facebook') === null, 'Invalid JSON must fail closed');
    file_put_contents($file, str_repeat('x', 17000));
    clearstatcache(true, $file);
    social_config_expect(SocialAuth::baseUrl() === null, 'Oversized settings must fail closed');
} finally {
    @unlink($file);
    foreach ($old as $var => $value) { putenv($value === false ? $var : $var . '=' . $value); }
}
echo "Social host configuration tests passed.\n";
