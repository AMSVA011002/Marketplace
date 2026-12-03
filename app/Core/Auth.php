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
        if (strlen($amsva_password) > 72 || str_contains($amsva_password, "\0")) return false;
        $amsva_customer = Db::first('SELECT * FROM `customers` WHERE `email` = ? LIMIT 1', [strtolower(trim($amsva_email))]);

        if ($amsva_customer === null || (int) $amsva_customer['status'] !== 1) {
            return false;
        }

        if (! Helper::verifyPassword($amsva_password, (string) $amsva_customer['password'])) {
            return false;
        }

        self::customerLogin((int) $amsva_customer['id']);

        return true;
    }

    public static function customerCheck(): bool
    {
        return self::customerId() > 0;
    }

    public static function customerId(): int
    {
        $id = (int) Session::get('amsva_customer_id', 0);
        if ($id <= 0) return 0;
        $customer = Db::first('SELECT `email`, `password`, `status` FROM `customers` WHERE `id` = ?', [$id]);
        $fingerprint = Session::get('amsva_customer_auth_fingerprint');
        if ($customer === null || (int) $customer['status'] !== 1 || !is_string($fingerprint)
            || !hash_equals($fingerprint, hash('sha256', (string) ($customer['email'] ?? '') . "\0" . (string) ($customer['password'] ?? '')))) {
            Session::forget('amsva_customer_id');
            Session::forget('amsva_customer_auth_fingerprint');
            Session::forget('amsva_recent_social_auth');
            return 0;
        }
        return $id;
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
        $customer = Db::first('SELECT `email`, `password`, `status` FROM `customers` WHERE `id` = ?', [$amsva_id]);
        if ($customer === null || (int) $customer['status'] !== 1) throw new RuntimeException('Inactive customer');
        Session::regenerate();
        Session::put('amsva_customer_id', $amsva_id);
        Session::put('amsva_customer_auth_fingerprint', hash('sha256', (string) ($customer['email'] ?? '') . "\0" . (string) ($customer['password'] ?? '')));
        Session::forget('amsva_recent_social_auth');
    }

    public static function customerLogout(): void
    {
        Session::forget('amsva_customer_id');
        Session::forget('amsva_customer_auth_fingerprint');
        Session::forget('amsva_recent_social_auth');
        Session::forget('amsva_guest_confirmations');
        Session::regenerate();
    }

    /** Create a customer account and return its id (or throw on duplicate e-mail). */
    public static function registerCustomer(array $amsva_data): int
    {
        if (!Helper::validNewPassword($amsva_data['password'] ?? null)) throw new InvalidArgumentException('Password must contain 12 to 72 bytes.');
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

    /* ---------------------------------------------------------------
     | Admin users (back office)
     * -------------------------------------------------------------*/
    public static function adminAttempt(string $amsva_email, string $amsva_password): bool
    {
        if (strlen($amsva_password) > 72 || str_contains($amsva_password, "\0")) return false;
        $amsva_user = Db::first('SELECT * FROM `core_users` WHERE `email` = ? LIMIT 1', [strtolower(trim($amsva_email))]);

        if ($amsva_user === null || (int) $amsva_user['status'] !== 1) {
            return false;
        }

        if (! Helper::verifyPassword($amsva_password, (string) $amsva_user['password'])) {
            return false;
        }

        Session::regenerate();
        Session::put('amsva_admin_id', (int) $amsva_user['id']);
        Session::put('amsva_admin_auth_fingerprint', hash('sha256', (string) $amsva_user['password']));

        return true;
    }

    public static function adminCheck(): bool
    {
        return self::adminId() > 0;
    }

    public static function adminId(): int
    {
        $id = (int) Session::get('amsva_admin_id', 0);
        if ($id <= 0) return 0;
        $user = Db::first('SELECT `password`, `status` FROM `core_users` WHERE `id` = ?', [$id]);
        $fingerprint = Session::get('amsva_admin_auth_fingerprint');
        if ($user === null || (int) $user['status'] !== 1 || !is_string($fingerprint) || !hash_equals($fingerprint, hash('sha256', (string) $user['password']))) {
            Session::forget('amsva_admin_id');
            Session::forget('amsva_admin_auth_fingerprint');
            return 0;
        }
        return $id;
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
        Session::forget('amsva_admin_auth_fingerprint');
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
