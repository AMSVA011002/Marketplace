<?php
/**
 * AMSVA Marketplace — Authentication for storefront customers and admin users.
 */

declare(strict_types=1);

final class Auth
{
    /* ---------------------------------------------------------------
     | Customers (storefront)
     * -------------------------------------------------------------*/
    public static function customerAttempt(string $amsva_email, string $amsva_password): bool
    {
        $amsva_customer = Db::first('SELECT * FROM `customers` WHERE `email` = ? LIMIT 1', [strtolower(trim($amsva_email))]);

        if ($amsva_customer === null || (int) $amsva_customer['status'] !== 1) {
            return false;
        }

        if (! password_verify($amsva_password, (string) $amsva_customer['password'])) {
            return false;
        }

        Session::regenerate();
        Session::put('amsva_customer_id', (int) $amsva_customer['id']);
        Session::forget('amsva_recent_social_auth');

        return true;
    }

    public static function customerCheck(): bool
    {
        return self::customerId() > 0;
    }

    public static function customerId(): int
    {
        return (int) Session::get('amsva_customer_id', 0);
    }

    public static function customer(): ?array
    {
        static $amsva_customer = null;
        static $amsva_loaded_for = 0;

        $amsva_id = self::customerId();

        if ($amsva_id === 0) {
            return null;
        }

        if ($amsva_loaded_for !== $amsva_id) {
            $amsva_customer = Db::first('SELECT * FROM `customers` WHERE `id` = ? LIMIT 1', [$amsva_id]);
            $amsva_loaded_for = $amsva_id;
        }

        return $amsva_customer;
    }

    public static function customerLogin(int $amsva_id): void
    {
        Session::regenerate();
        Session::put('amsva_customer_id', $amsva_id);
        Session::forget('amsva_recent_social_auth');
    }

    public static function customerLogout(): void
    {
        Session::forget('amsva_customer_id');
        Session::forget('amsva_recent_social_auth');
        Session::regenerate();
    }

    /** Create a customer account and return its id (or throw on duplicate e-mail). */
    public static function registerCustomer(array $amsva_data): int
    {
        $amsva_email = strtolower(trim((string) ($amsva_data['email'] ?? '')));

        if (Db::count('customers', '`email` = ?', [$amsva_email]) > 0) {
            throw new RuntimeException('An account with this email already exists.');
        }

        $amsva_group_id = (int) (Db::value('SELECT `id` FROM `customer_groups` ORDER BY `id` LIMIT 1') ?: 1);

        $amsva_id = Db::insert('customers', [
            'email'         => $amsva_email,
            'first_name'    => trim((string) ($amsva_data['first_name'] ?? '')),
            'last_name'     => trim((string) ($amsva_data['last_name'] ?? '')),
            'password'      => Helper::hash((string) ($amsva_data['password'] ?? '')),
            'phone'         => trim((string) ($amsva_data['phone'] ?? '')),
            'gender'        => (string) ($amsva_data['gender'] ?? ''),
            'customer_group_id' => $amsva_group_id,
            'status'        => 1,
            'is_verified'   => 1,
            'token'         => Helper::token(40),
            'subscribed_to_news_letter' => ! empty($amsva_data['is_subscribed']) ? 1 : 0,
            'created_at'    => Db::now(),
            'updated_at'    => Db::now(),
        ]);

        self::customerLogin($amsva_id);

        return $amsva_id;
    }

    /** Issue a password-reset token and return it. */
    public static function createResetToken(string $amsva_email): ?string
    {
        $amsva_customer = Db::first('SELECT `id` FROM `customers` WHERE `email` = ?', [strtolower(trim($amsva_email))]);

        if ($amsva_customer === null) {
            return null;
        }

        $amsva_token = Helper::token(40);

        Db::update('customers', ['token' => $amsva_token, 'updated_at' => Db::now()], '`id` = ?', [(int) $amsva_customer['id']]);

        return $amsva_token;
    }

    /* ---------------------------------------------------------------
     | Admin users (back office)
     * -------------------------------------------------------------*/
    public static function adminAttempt(string $amsva_email, string $amsva_password): bool
    {
        $amsva_user = Db::first('SELECT * FROM `core_users` WHERE `email` = ? LIMIT 1', [strtolower(trim($amsva_email))]);

        if ($amsva_user === null || (int) $amsva_user['status'] !== 1) {
            return false;
        }

        if (! password_verify($amsva_password, (string) $amsva_user['password'])) {
            return false;
        }

        Session::regenerate();
        Session::put('amsva_admin_id', (int) $amsva_user['id']);

        return true;
    }

    public static function adminCheck(): bool
    {
        return self::adminId() > 0;
    }

    public static function adminId(): int
    {
        return (int) Session::get('amsva_admin_id', 0);
    }

    public static function admin(): ?array
    {
        static $amsva_admin = null;
        static $amsva_loaded_for = 0;

        $amsva_id = self::adminId();

        if ($amsva_id === 0) {
            return null;
        }

        if ($amsva_loaded_for !== $amsva_id) {
            $amsva_admin = Db::first(
                'SELECT u.*, r.`name` AS `role_name`, r.`permission_type` AS `role_permission_type`
                   FROM `core_users` u
                   LEFT JOIN `roles` r ON r.`id` = u.`role_id`
                  WHERE u.`id` = ? LIMIT 1',
                [$amsva_id]
            );
            $amsva_loaded_for = $amsva_id;
        }

        return $amsva_admin;
    }

    public static function adminLogout(): void
    {
        Session::forget('amsva_admin_id');
        Session::regenerate();
    }

    /** A finance user cannot inherit unrelated admin rights, even on an 'all' role. */
    public static function financeStaff(): bool
    {
        $amsva_user = self::admin();
        return $amsva_user !== null && (int) ($amsva_user['status'] ?? 0) === 1
            && in_array((string) ($amsva_user['role_name'] ?? ''), ['Finance Manager', 'Finance Executive', 'Finance Assistant'], true);
    }

    public static function financeAccess(): bool
    {
        $amsva_user = self::admin();
        return self::financeStaff() || ($amsva_user !== null && (int) ($amsva_user['status'] ?? 0) === 1
            && ($amsva_user['role_name'] ?? '') === 'Administrator' && ($amsva_user['role_permission_type'] ?? '') === 'all');
    }

    /** Does the signed-in admin have access to the given permission key? */
    public static function adminCan(string $amsva_permission): bool
    {
        $amsva_admin = self::admin();

        if ($amsva_admin === null) {
            return false;
        }

        if (($amsva_admin['role_permission_type'] ?? 'all') === 'all') {
            return true;
        }

        $amsva_role_id = (int) $amsva_admin['role_id'];

        return Db::count('user_permissions', '`role_id` = ? AND `permission` = ?', [$amsva_role_id, $amsva_permission]) > 0;
    }

    /* ---------------------------------------------------------------
     | Cross Site Request Forgery
     * -------------------------------------------------------------*/
    public static function csrfToken(): string
    {
        $amsva_token = Session::get('amsva_csrf');

        if (! is_string($amsva_token) || $amsva_token === '') {
            $amsva_token = Helper::token(32);
            Session::put('amsva_csrf', $amsva_token);
        }

        return $amsva_token;
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="_token" value="' . View::e(self::csrfToken()) . '">';
    }

    /** Abort with 419 when the submitted token is missing or wrong. */
    public static function verifyCsrf(): void
    {
        if (Request::method() === 'GET') {
            return;
        }

        $amsva_submitted = (string) (Request::post('_token') ?? Request::header('X-CSRF-TOKEN') ?? '');

        if ($amsva_submitted === '' || ! hash_equals(self::csrfToken(), $amsva_submitted)) {
            http_response_code(419);
            exit('CSRF token mismatch. Please go back, refresh the page and try again.');
        }
    }
}
