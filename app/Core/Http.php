<?php
/**
 * AMSVA Marketplace — Request, Session and Flash messaging.
 */

declare(strict_types=1);

final class Request
{
    /** Path of the incoming request, normalised to start with "/". */
    public static function path(): string
    {
        // HTTP headers are client-controlled. Do not allow a forged rewrite
        // header or query parameter to bypass proxy path-based access controls.
        // Only enable this compatibility mode behind a proxy that overwrites
        // the header and independently enforces authorization on routed paths.
        $amsva_rewrite = Config::get('security.trust_rewrite_header', false) ? ($_SERVER['HTTP_X_REWRITE_URL'] ?? null) : null;
        if (is_string($amsva_rewrite) && $amsva_rewrite !== '') {
            $amsva_path = (string) parse_url($amsva_rewrite, PHP_URL_PATH);
        } else {
            $amsva_path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        }

        $amsva_base = Config::baseUrl();

        if ($amsva_base !== '' && ($amsva_path === $amsva_base || str_starts_with($amsva_path, $amsva_base . '/'))) {
            $amsva_path = substr($amsva_path, strlen($amsva_base));
        }

        if (str_ends_with($amsva_path, '/index.php')) {
            $amsva_path = substr($amsva_path, 0, -strlen('/index.php'));
        }

        $amsva_path = '/' . trim($amsva_path, '/');

        return $amsva_path === '/' ? '/' : $amsva_path;
    }

    /** HTTP verb, upper-cased. */
    public static function method(): string
    {
        $amsva_method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

        $amsva_override = self::post('_method');

        if ($amsva_method === 'POST' && is_string($amsva_override) && in_array(strtoupper($amsva_override), ['PUT', 'PATCH', 'DELETE'], true)) {
            return strtoupper($amsva_override);
        }

        return $amsva_method;
    }

    /** All input merged (query string overwrites nothing in the body). */
    public static function all(): array
    {
        return array_merge($_GET, $_POST);
    }

    /** Single input value from the query string or body. */
    public static function input(string $amsva_key, mixed $amsva_default = null): mixed
    {
        $amsva_value = $_POST[$amsva_key] ?? $_GET[$amsva_key] ?? $amsva_default;

        return $amsva_value;
    }

    /** Single value from the query string only. */
    public static function query(string $amsva_key, mixed $amsva_default = null): mixed
    {
        return $_GET[$amsva_key] ?? $amsva_default;
    }

    /** Single value from the request body only. */
    public static function post(string $amsva_key, mixed $amsva_default = null): mixed
    {
        return $_POST[$amsva_key] ?? $amsva_default;
    }

    /** Single input value cast to string. */
    public static function string(string $amsva_key, string $amsva_default = ''): string
    {
        $amsva_value = self::input($amsva_key, $amsva_default);

        return is_scalar($amsva_value) ? trim((string) $amsva_value) : $amsva_default;
    }

    /** Single input value cast to int. */
    public static function integer(string $amsva_key, int $amsva_default = 0): int
    {
        return (int) self::input($amsva_key, $amsva_default);
    }

    /** Single input value cast to float. */
    public static function float(string $amsva_key, float $amsva_default = 0.0): float
    {
        return (float) self::input($amsva_key, $amsva_default);
    }

    /** Single input value cast to bool. */
    public static function boolean(string $amsva_key): bool
    {
        $amsva_value = self::input($amsva_key);

        return in_array($amsva_value, [1, '1', true, 'true', 'on', 'yes'], true);
    }

    /** Uploaded file descriptor (or null). */
    public static function file(string $amsva_key): ?array
    {
        if (! isset($_FILES[$amsva_key]) || ! is_array($_FILES[$amsva_key])) {
            return null;
        }

        $amsva_file = $_FILES[$amsva_key];

        // Normalise the multi-file "multiple" upload shape.
        if (is_array($amsva_file['name'] ?? null)) {
            $amsva_files = [];

            foreach (array_keys($amsva_file['name']) as $amsva_index) {
                if (($amsva_file['error'][$amsva_index] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    continue;
                }

                $amsva_files[] = [
                    'name'     => $amsva_file['name'][$amsva_index],
                    'type'     => $amsva_file['type'][$amsva_index] ?? '',
                    'tmp_name' => $amsva_file['tmp_name'][$amsva_index],
                    'error'    => $amsva_file['error'][$amsva_index],
                    'size'     => $amsva_file['size'][$amsva_index] ?? 0,
                ];
            }

            return ['name' => 'bundle', 'is_bundle' => true, 'files' => $amsva_files];
        }

        if (($amsva_file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return $amsva_file;
    }

    /** Every file in a "multiple" upload (empty array when none). */
    public static function files(string $amsva_key): array
    {
        $amsva_file = self::file($amsva_key);

        if ($amsva_file === null) {
            return [];
        }

        return ! empty($amsva_file['is_bundle']) ? $amsva_file['files'] : [$amsva_file];
    }

    /** Does the request expect a JSON response? */
    public static function wantsJson(): bool
    {
        return str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
            || strtolower((string) self::header('X-Requested-With')) === 'xmlhttprequest';
    }

    /** Single request header value. */
    public static function header(string $amsva_name): ?string
    {
        $amsva_key = 'HTTP_' . strtoupper(str_replace('-', '_', $amsva_name));

        $amsva_value = $_SERVER[$amsva_key] ?? null;

        return is_string($amsva_value) ? $amsva_value : null;
    }

    /** Client IP address. */
    public static function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    /** Raw request body. */
    public static function body(): string
    {
        static $amsva_body = null;

        if ($amsva_body === null) {
            $amsva_body = (string) file_get_contents('php://input');
        }

        return $amsva_body;
    }

    /** Is this an AJAX (fetch/XHR) call? */
    public static function ajax(): bool
    {
        return self::wantsJson();
    }
}

final class Session
{
    private static bool $amsva_started = false;

    public static function start(): void
    {
        if (self::$amsva_started || PHP_SAPI === 'cli') {
            return;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            self::$amsva_started = true;

            return;
        }

        $amsva_name = (string) Config::get('security.session_name', 'amsva_session');
        $amsva_path = Config::get('security.session_path', 'storage');

        /* Persist sessions inside the project (portable across hosts); set the
           option to '' to fall back to the system default save path. */
        if (is_string($amsva_path) && $amsva_path !== '') {
            session_save_path($amsva_path === 'storage' ? Config::storagePath('sessions') : $amsva_path);
        }

        session_name($amsva_name);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            // Social sign-in requires HTTPS; never transmit its session cookie over HTTP.
            'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (class_exists('SocialAuth', false) && SocialAuth::baseUrl() !== null)
                || (class_exists('PasswordReset', false) && PasswordReset::publicBaseUrl() !== null),
            'samesite' => 'Lax',
        ]);

        // Never adopt a client-supplied id that has no server-side session
        // (session-fixation hardening; a stale cookie simply starts fresh).
        ini_set('session.use_strict_mode', '1');

        session_start();

        self::$amsva_started = true;
    }

    public static function get(string $amsva_key, mixed $amsva_default = null): mixed
    {
        self::start();

        return $_SESSION[$amsva_key] ?? $amsva_default;
    }

    public static function put(string $amsva_key, mixed $amsva_value): void
    {
        self::start();

        $_SESSION[$amsva_key] = $amsva_value;
    }

    public static function forget(string $amsva_key): void
    {
        self::start();

        unset($_SESSION[$amsva_key]);
    }

    public static function has(string $amsva_key): bool
    {
        self::start();

        return isset($_SESSION[$amsva_key]);
    }

    public static function id(): string
    {
        self::start();

        return session_id() ?: '';
    }

    /** Rotate the session id (login/logout) while keeping the visitor's cart attached. */
    public static function regenerate(): void
    {
        self::start();

        if (PHP_SAPI === 'cli') {
            return;
        }

        $amsva_old_id = session_id() ?: '';
        $amsva_old_csrf = $_SESSION['amsva_csrf'] ?? null;

        session_regenerate_id(true);

        // Keep the CSRF token stable across the rotation so open tabs keep working.
        if (is_string($amsva_old_csrf) && ! isset($_SESSION['amsva_csrf'])) {
            $_SESSION['amsva_csrf'] = $amsva_old_csrf;
        }

        $amsva_new_id = session_id() ?: '';

        if ($amsva_old_id !== '' && $amsva_new_id !== '' && $amsva_old_id !== $amsva_new_id) {
            Db::statement('UPDATE `carts` SET `session_id` = ? WHERE `session_id` = ?', [$amsva_new_id, $amsva_old_id]);
        }
    }

    /** Wipe every key from the session. */
    public static function flush(): void
    {
        self::start();

        $_SESSION = [];
    }
}

final class Flash
{
    /** Queue a flash message. $amsva_type: success | error | warning | info */
    public static function set(string $amsva_type, string $amsva_message): void
    {
        Session::start();

        $amsva_bag = $_SESSION['amsva_flash'] ?? [];

        if (! is_array($amsva_bag)) {
            $amsva_bag = [];
        }

        $amsva_bag[] = ['type' => $amsva_type, 'message' => $amsva_message];

        $_SESSION['amsva_flash'] = $amsva_bag;
    }

    public static function success(string $amsva_message): void
    {
        self::set('success', $amsva_message);
    }

    public static function error(string $amsva_message): void
    {
        self::set('error', $amsva_message);
    }

    public static function warning(string $amsva_message): void
    {
        self::set('warning', $amsva_message);
    }

    public static function info(string $amsva_message): void
    {
        self::set('info', $amsva_message);
    }

    /** Pull and clear every queued flash message. */
    public static function pull(): array
    {
        Session::start();

        $amsva_bag = $_SESSION['amsva_flash'] ?? [];
        unset($_SESSION['amsva_flash']);

        return is_array($amsva_bag) ? $amsva_bag : [];
    }
}
