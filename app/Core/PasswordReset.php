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
        foreach (Schema::passwordResetStatements(Db::driver()) as $statement) Db::unprepared($statement);
    }

    public static function issue(string $email): ?string
    {
        $customer = Db::first('SELECT `id` FROM `customers` WHERE `email` = ? AND `status` = 1 LIMIT 1', [strtolower(trim($email))]);
        if ($customer === null) return null;
        self::ensureSchema();
        $token = bin2hex(random_bytes(32));
        Db::transaction(static function () use ($customer, $token): void {
            Db::delete('customer_password_resets', '`customer_id` = ?', [(int) $customer['id']]);
            Db::insert('customer_password_resets', ['customer_id' => (int) $customer['id'], 'token_hash' => hash('sha256', $token), 'expires_at' => time() + 1800]);
        });
        return $token;
    }

    public static function revoke(string $token): void
    {
        if (preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            Db::delete('customer_password_resets', '`token_hash` = ?', [hash('sha256', $token)]);
        }
    }

    public static function valid(string $token): bool
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) return false;
        self::ensureSchema();
        return Db::first('SELECT r.`id` FROM `customer_password_resets` r JOIN `customers` c ON c.`id` = r.`customer_id` WHERE r.`token_hash` = ? AND r.`expires_at` > ? AND c.`status` = 1', [hash('sha256', $token), time()]) !== null;
    }

    /** Atomic deletion makes concurrent redemption and replay fail. */
    public static function consume(string $token, string $password): bool
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token) || strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) return false;
        self::ensureSchema();
        $hash = hash('sha256', $token);
        return Db::transaction(static function () use ($hash, $password): bool {
            $row = Db::first('SELECT r.`customer_id` FROM `customer_password_resets` r JOIN `customers` c ON c.`id` = r.`customer_id` WHERE r.`token_hash` = ? AND r.`expires_at` > ? AND c.`status` = 1', [$hash, time()]);
            if ($row === null || Db::delete('customer_password_resets', '`token_hash` = ? AND `expires_at` > ?', [$hash, time()]) !== 1) return false;
            if (Db::update('customers', ['password' => Helper::hash($password), 'updated_at' => Db::now()], '`id` = ? AND `status` = 1', [(int) $row['customer_id']]) !== 1) throw new RuntimeException('Customer unavailable');
            return true;
        });
    }
}
