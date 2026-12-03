<?php
/** Short-lived, single-use password recovery. Raw reset tokens are never stored. */
declare(strict_types=1);

final class PasswordReset
{
    /** Never derive recovery links from an untrusted Host header. */
    public static function publicBaseUrl(): ?string
    {
        $env = getenv('AMSVA_PUBLIC_BASE_URL');
        $value = $env === false ? Config::get('security.public_base_url', '') : $env;
        if (!is_string($value)) return null;
        $base = rtrim(trim($value), '/');
        $parts = parse_url($base);
        if (filter_var($base, FILTER_VALIDATE_URL) === false || !is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['query']) || isset($parts['fragment']) || isset($parts['user']) || isset($parts['pass'])) return null;
        return $base;
    }

    public static function ensureSchema(): void
    {
        Schema::ensureSecurityTable('customer_password_resets');
    }

    /** The public selector is not a secret. The 32 random bytes are the secret. */
    private static function customerId(string $token): int
    {
        if (!preg_match('/\A([1-9][0-9]{0,18})-[a-f0-9]{64}\z/', $token, $m)) return 0;
        $id = (int) $m[1];
        return $id > 0 && (string) $id === $m[1] ? $id : 0;
    }

    /** Bind the stored hash to the email and password hash at issuance. */
    private static function digest(string $token, array $customer): string
    {
        return hash('sha256', $token . "\0" . (string) ($customer['email'] ?? '') . "\0" . (string) ($customer['password'] ?? ''));
    }

    public static function issue(string $email): ?string
    {
        self::ensureSchema();
        return Db::transaction(static function () use ($email): ?string {
            // Serialize with profile changes on MySQL. SQLite write conflicts
            // abort safely instead of issuing a token for stale credentials.
            $lock = Db::driver() === 'mysql' ? ' FOR UPDATE' : '';
            $customer = Db::first('SELECT `id`, `email`, `password` FROM `customers` WHERE `email` = ? AND `status` = 1 LIMIT 1' . $lock, [strtolower(trim($email))]);
            if ($customer === null) return null;
            $token = (int) $customer['id'] . '-' . bin2hex(random_bytes(32));
            Db::delete('customer_password_resets', '`customer_id` = ?', [(int) $customer['id']]);
            Db::insert('customer_password_resets', ['customer_id' => (int) $customer['id'], 'token_hash' => self::digest($token, $customer), 'expires_at' => time() + 1800]);
            return $token;
        });
    }

    private static function match(string $token): ?array
    {
        $id = self::customerId($token);
        if ($id === 0) return null;
        $row = Db::first('SELECT r.`token_hash`, c.`id`, c.`email`, c.`password` FROM `customer_password_resets` r JOIN `customers` c ON c.`id` = r.`customer_id` WHERE r.`customer_id` = ? AND r.`expires_at` > ? AND c.`status` = 1', [$id, time()]);
        return $row !== null && is_string($row['token_hash']) && hash_equals($row['token_hash'], self::digest($token, $row)) ? $row : null;
    }

    public static function revoke(string $token): void
    {
        $row = self::match($token);
        if ($row !== null) Db::delete('customer_password_resets', '`customer_id` = ? AND `token_hash` = ?', [(int) $row['id'], $row['token_hash']]);
    }

    public static function valid(string $token): bool
    {
        if (self::customerId($token) === 0) return false;
        self::ensureSchema();
        return self::match($token) !== null;
    }

    /** Atomic delete and conditional credential update prevent replay and stale account state. */
    public static function consume(string $token, string $password): bool
    {
        if (self::customerId($token) === 0 || !Helper::validNewPassword($password)) return false;
        self::ensureSchema();
        return Db::transaction(static function () use ($token, $password): bool {
            $row = self::match($token);
            if ($row === null || Db::delete('customer_password_resets', '`customer_id` = ? AND `token_hash` = ? AND `expires_at` > ?', [(int) $row['id'], $row['token_hash'], time()]) !== 1) return false;
            $where = Db::driver() === 'mysql'
                ? '`id` = ? AND `status` = 1 AND BINARY COALESCE(`email`, \'\') = BINARY ? AND BINARY COALESCE(`password`, \'\') = BINARY ?'
                : '`id` = ? AND `status` = 1 AND COALESCE(`email`, \'\') = ? AND COALESCE(`password`, \'\') = ?';
            if (Db::update('customers', ['password' => Helper::hash($password), 'updated_at' => Db::now()], $where, [(int) $row['id'], (string) ($row['email'] ?? ''), (string) ($row['password'] ?? '')]) !== 1) throw new RuntimeException('Customer credentials changed');
            return true;
        });
    }
}
