<?php
/** Local host configuration check. This intentionally prints no credentials. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../app/Core/SocialAuth.php';

$base = SocialAuth::baseUrl();
echo 'PHP cURL: ' . (function_exists('curl_init') ? 'available' : 'missing') . PHP_EOL;
echo 'Canonical HTTPS URL: ' . ($base ?? 'missing or invalid') . PHP_EOL;
foreach (SocialAuth::PROVIDERS as $provider => $label) {
    echo $label . ': ' . (SocialAuth::config($provider) !== null ? 'configured' : 'not configured or PHP cURL/HTTPS URL missing') . PHP_EOL;
    if ($base !== null) echo '  Callback: ' . $base . '/customer/social/' . $provider . '/callback' . PHP_EOL;
}
echo "Configured means local settings are present, not that provider approval or end-to-end sign-in has been verified.\n";
