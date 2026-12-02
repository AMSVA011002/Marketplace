<?php
/** Deterministic provider exchange tests with a fake HTTP transport. */
declare(strict_types=1);
require __DIR__ . '/../app/Core/SocialAuth.php';
function check_mock(bool $ok, string $why): void { if (!$ok) throw new RuntimeException($why); }
$config = ['id' => 'client', 'secret' => 'secret', 'redirect' => 'https://shop.example/callback'];
foreach (['google', 'x', 'facebook'] as $provider) {
    $GLOBALS['mock_requests'] = [];
    $GLOBALS['mock_responses'] = $provider === 'facebook'
        ? [['access_token' => 'test-token'], ['data' => ['is_valid' => true, 'app_id' => 'client', 'user_id' => 'subject', 'expires_at' => time() + 100]], ['id' => 'subject']]
        : [['access_token' => 'test-token'], $provider === 'google' ? ['sub' => 'subject'] : ['data' => ['id' => 'subject']]];
    $mock = static function ($url, $post = null, $headers = []) {
        $GLOBALS['mock_requests'][] = (object) ['url' => $url, 'post' => $post, 'headers' => $headers];
        return array_shift($GLOBALS['mock_responses']);
    };
    check_mock(SocialAuth::subject($provider, $config, 'code', 'verifier', $mock) === 'subject', 'Wrong subject');
    $requests = $GLOBALS['mock_requests'];
    if ($provider !== 'facebook') check_mock(($requests[0]->post['code_verifier'] ?? '') === 'verifier', 'Missing PKCE verifier');
    else check_mock(str_contains($requests[2]->url, 'appsecret_proof='), 'Missing Facebook app secret proof');
}
$GLOBALS['mock_responses'] = [['access_token' => 'test-token'], ['data' => ['is_valid' => true, 'app_id' => 'client', 'user_id' => 'subject', 'expires_at' => 0]], ['id' => 'subject']];
check_mock(SocialAuth::subject('facebook', $config, 'code', 'verifier', $mock) === 'subject', 'Valid non-expiring Facebook token must be accepted');
foreach ([null, -1, time() - 1] as $invalidExpiry) {
    $GLOBALS['mock_responses'] = [['access_token' => 'test-token'], ['data' => ['is_valid' => true, 'app_id' => 'client', 'user_id' => 'subject', 'expires_at' => $invalidExpiry]]];
    try { SocialAuth::subject('facebook', $config, 'code', 'verifier', $mock); throw new Exception('Invalid Facebook token expiry accepted'); } catch (RuntimeException $e) {}
}
$GLOBALS['mock_responses'] = [['access_token' => 'test-token'], ['data' => ['is_valid' => true, 'app_id' => 'other', 'user_id' => 'subject', 'expires_at' => time() + 100]]];
try { SocialAuth::subject('facebook', $config, 'code', 'verifier', $mock); throw new Exception('Wrong app ID accepted'); } catch (RuntimeException $e) {}
$GLOBALS['mock_responses'] = [['access_token' => 'test-token'], []];
try { SocialAuth::subject('google', $config, 'code', 'verifier', $mock); throw new Exception('Missing subject accepted'); } catch (RuntimeException $e) {}
echo "Mock provider exchanges and identity checks passed.\n";
