<?php
/** Server-side authorization-code flows. Provider subjects are never matched by email. */
declare(strict_types=1);

/** Sanitized transport failures; never include provider URLs, tokens or response bodies. */
final class SocialAuthTransportException extends RuntimeException {}

final class SocialAuth
{
    public const PROVIDERS = ['google' => 'Google', 'facebook' => 'Facebook', 'x' => 'X'];

    /** Read optional host-local settings. Never expose these values to a view. */
    private static function fileSettings(): array
    {
        $configured = getenv('AMSVA_SOCIAL_CONFIG_FILE');
        $path = $configured === false ? dirname(__DIR__, 2) . '/storage/config/social.json' : trim($configured);
        if ($path === '' || !is_file($path) || !is_readable($path)) return [];
        $size = @filesize($path);
        if (!is_int($size) || $size > 16384) return [];
        $json = @file_get_contents($path);
        $settings = is_string($json) ? json_decode($json, true) : null;
        return is_array($settings) ? $settings : [];
    }

    /** Canonical HTTPS base, used for both OAuth callbacks and secure cookies. */
    public static function baseUrl(): ?string
    {
        $env = getenv('AMSVA_SOCIAL_BASE_URL');
        $file = self::fileSettings();
        $value = $env === false ? ($file['base_url'] ?? '') : $env;
        if (!is_string($value)) return null;
        $base = rtrim(trim($value), '/');
        $parts = parse_url($base);
        if (filter_var($base, FILTER_VALIDATE_URL) === false || !is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['query']) || isset($parts['fragment']) || isset($parts['user']) || isset($parts['pass'])) return null;
        return $base;
    }

    public static function config(string $provider): ?array
    {
        if (!isset(self::PROVIDERS[$provider]) || !function_exists('curl_init')) return null;
        $prefix = 'AMSVA_SOCIAL_' . strtoupper($provider) . '_';
        $envId = getenv($prefix . 'CLIENT_ID');
        $envSecret = getenv($prefix . 'CLIENT_SECRET');
        $file = self::fileSettings();
        $providers = $file['providers'] ?? [];
        $providerSettings = is_array($providers) && is_array($providers[$provider] ?? null) ? $providers[$provider] : [];
        // Treat environment credentials as a pair; never mix two different apps.
        $fromEnv = $envId !== false || $envSecret !== false;
        $id = $fromEnv ? $envId : ($providerSettings['client_id'] ?? '');
        $secret = $fromEnv ? $envSecret : ($providerSettings['client_secret'] ?? '');
        if (!is_string($id) || !is_string($secret)) return null;
        $id = trim($id);
        $secret = trim($secret);
        $base = self::baseUrl();
        if ($id === '' || $secret === '' || $base === null) return null;
        return ['id' => $id, 'secret' => $secret, 'redirect' => $base . '/customer/social/' . $provider . '/callback'];
    }

    /** Safe host diagnostics: no credential values, file paths, or provider responses. */
    public static function diagnostics(): array
    {
        $file = self::fileSettings();
        $base = self::baseUrl();
        $curl = function_exists('curl_init');
        $result = ['curl' => $curl, 'base_url' => $base, 'providers' => []];
        foreach (self::PROVIDERS as $provider => $label) {
            $prefix = 'AMSVA_SOCIAL_' . strtoupper($provider) . '_';
            $envId = getenv($prefix . 'CLIENT_ID');
            $envSecret = getenv($prefix . 'CLIENT_SECRET');
            $env = $envId !== false || $envSecret !== false;
            $providers = $file['providers'] ?? [];
            $settings = is_array($providers) && is_array($providers[$provider] ?? null) ? $providers[$provider] : [];
            $id = $env ? $envId : ($settings['client_id'] ?? '');
            $secret = $env ? $envSecret : ($settings['client_secret'] ?? '');
            $credentialsPresent = is_string($id) && trim($id) !== '' && is_string($secret) && trim($secret) !== '';
            $result['providers'][$provider] = [
                'label' => $label,
                'source' => $env ? 'environment' : 'private file',
                'credentials_present' => $credentialsPresent,
                'enabled' => $curl && $base !== null && $credentialsPresent,
                'callback' => $base === null ? null : $base . '/customer/social/' . $provider . '/callback',
            ];
        }
        return $result;
    }

    /** Check database prerequisites without modifying schema or customer data. */
    public static function databaseReady(): bool
    {
        try {
            Schema::ensureSecurityTable('customer_social_identities', false);
            $driver = Db::driver();
            if ($driver === 'mysql') {
                $rows = Db::select("SELECT COLUMN_NAME AS name, IS_NULLABLE AS nullable FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'customers' AND COLUMN_NAME IN ('email', 'password')");
                $nullable = [];
                foreach ($rows as $row) $nullable[(string) $row['name']] = strtoupper((string) $row['nullable']) === 'YES';
            } else {
                $rows = Db::select('PRAGMA table_info(`customers`)');
                $nullable = [];
                foreach ($rows as $row) {
                    if (in_array($row['name'], ['email', 'password'], true)) $nullable[(string) $row['name']] = (int) $row['notnull'] === 0;
                }
            }
            return ($nullable['email'] ?? false) && ($nullable['password'] ?? false);
        } catch (Throwable $error) {
            return false;
        }
    }

    public static function ensureSchema(): void
    {
        Schema::ensureSecurityTable('customer_social_identities');
    }

    /** Create an email-free account only after a provider identity has been verified. */
    public static function createCustomer(string $provider, string $subjectHash): int
    {
        if (!isset(self::PROVIDERS[$provider]) || !preg_match('/\A[a-f0-9]{64}\z/', $subjectHash)) throw new InvalidArgumentException('Invalid identity');
        return Db::transaction(static function () use ($provider, $subjectHash): int {
            $existing = Db::first('SELECT `customer_id` FROM `customer_social_identities` WHERE `provider` = ? AND `subject_hash` = ?', [$provider, $subjectHash]);
            if ($existing !== null) return (int) $existing['customer_id'];
            $id = Db::insert('customers', [
                'email' => null, 'first_name' => 'Customer', 'last_name' => '', 'password' => null,
                'phone' => '', 'gender' => '', 'customer_group_id' => (int) (Db::value('SELECT `id` FROM `customer_groups` ORDER BY `id` LIMIT 1') ?: 1),
                'status' => 1, 'is_verified' => 0, 'token' => bin2hex(random_bytes(20)),
                'subscribed_to_news_letter' => 0, 'created_at' => Db::now(), 'updated_at' => Db::now(),
            ]);
            Db::insert('customer_social_identities', ['provider' => $provider, 'subject_hash' => $subjectHash, 'customer_id' => $id, 'created_at' => Db::now()]);
            return $id;
        });
    }

    public static function authorizationUrl(string $provider, array $config, string $state, string $verifier): string
    {
        $endpoints = ['google' => 'https://accounts.google.com/o/oauth2/v2/auth', 'facebook' => 'https://www.facebook.com/v25.0/dialog/oauth', 'x' => 'https://x.com/i/oauth2/authorize'];
        $params = ['client_id' => $config['id'], 'redirect_uri' => $config['redirect'], 'response_type' => 'code', 'state' => $state];
        $params['scope'] = match ($provider) { 'google' => 'openid', 'facebook' => 'public_profile', 'x' => 'users.read tweet.read' };
        if ($provider !== 'facebook') {
            $params['code_challenge'] = self::base64url(hash('sha256', $verifier, true));
            $params['code_challenge_method'] = 'S256';
        }
        return $endpoints[$provider] . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    public static function base64url(string $value): string { return rtrim(strtr(base64_encode($value), '+/', '-_'), '='); }

    /** The subject is retrieved directly over verified TLS using the freshly exchanged token. */
    public static function subject(string $provider, array $config, string $code, string $verifier, ?callable $transport = null): string
    {
        $request = $transport ?? [self::class, 'request'];
        $params = ['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => $config['redirect'], 'client_id' => $config['id']];
        if ($provider === 'facebook') {
            $params = ['client_id' => $config['id'], 'client_secret' => $config['secret'], 'redirect_uri' => $config['redirect'], 'code' => $code];
            $token = $request('https://graph.facebook.com/v25.0/oauth/access_token?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986));
        } else {
            $params['code_verifier'] = $verifier;
            $headers = [];
            if ($provider === 'google') $params['client_secret'] = $config['secret'];
            else $headers[] = 'Authorization: Basic ' . base64_encode(rawurlencode($config['id']) . ':' . rawurlencode($config['secret']));
            $token = $request($provider === 'google' ? 'https://oauth2.googleapis.com/token' : 'https://api.x.com/2/oauth2/token', $params, $headers);
        }
        $access = $token['access_token'] ?? null;
        if (!is_string($access) || $access === '' || strlen($access) > 8192) throw new RuntimeException('Invalid provider response');
        if ($provider === 'facebook') {
            $proof = hash_hmac('sha256', $access, $config['secret']);
            $debug = $request('https://graph.facebook.com/v25.0/debug_token?' . http_build_query(['input_token' => $access, 'access_token' => $config['id'] . '|' . $config['secret']], '', '&', PHP_QUERY_RFC3986));
            $d = $debug['data'] ?? [];
            $expires = $d['expires_at'] ?? null;
            // Facebook uses zero for tokens without an expiry; validity must still be confirmed.
            if (empty($d['is_valid']) || (string) ($d['app_id'] ?? '') !== $config['id'] || !is_numeric($expires) || (int) $expires < 0 || ((int) $expires !== 0 && (int) $expires <= time())) throw new RuntimeException('Invalid provider token');
            $user = $request('https://graph.facebook.com/v25.0/me?' . http_build_query(['fields' => 'id', 'appsecret_proof' => $proof], '', '&', PHP_QUERY_RFC3986), null, ['Authorization: Bearer ' . $access]);
            $subject = $user['id'] ?? null;
            if (!is_string($subject) || !hash_equals((string) ($d['user_id'] ?? ''), $subject)) throw new RuntimeException('Invalid provider identity');
        } elseif ($provider === 'google') {
            $user = $request('https://openidconnect.googleapis.com/v1/userinfo', null, ['Authorization: Bearer ' . $access]);
            $subject = $user['sub'] ?? null;
        } else {
            $user = $request('https://api.x.com/2/users/me', null, ['Authorization: Bearer ' . $access]);
            $subject = $user['data']['id'] ?? null;
        }
        if (!is_string($subject) || $subject === '' || strlen($subject) > 255) throw new RuntimeException('Invalid provider identity');
        return $subject;
    }

    private static function request(string $url, ?array $post = null, array $headers = []): array
    {
        $ch = curl_init($url);
        if ($ch === false) throw new SocialAuthTransportException('Could not initialize cURL');
        $headers[] = 'Accept: application/json';
        $body = '';
        $tooLarge = false;
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => false, CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_HTTPHEADER => $headers,
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body, &$tooLarge): int {
                if (strlen($body) + strlen($chunk) > 65536) { $tooLarge = true; return 0; }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        if ($post !== null) { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post, '', '&', PHP_QUERY_RFC3986)); }
        $success = curl_exec($ch);
        $error = curl_errno($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($tooLarge) throw new SocialAuthTransportException('Provider response exceeded size limit');
        if ($success === false) throw new SocialAuthTransportException('Provider connection failed (cURL error ' . (int) $error . ')');
        if ($status < 200 || $status >= 300) throw new SocialAuthTransportException('Provider returned HTTP ' . $status);
        $result = json_decode($body, true);
        if (!is_array($result)) throw new SocialAuthTransportException('Provider response was not valid JSON');
        return $result;
    }
}
