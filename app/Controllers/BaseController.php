<?php
/**
 * AMSVA Marketplace — Base controller with the helpers every action shares.
 */

declare(strict_types=1);

class BaseController
{
    protected Router $amsva_router;

    public function setRoute(Router $amsva_router): void
    {
        $this->amsva_router = $amsva_router;
    }

    /** Redirect to an application path. */
    protected function redirect(string $amsva_path, int $amsva_status = 302): never
    {
        header('Location: ' . Helper::url($amsva_path), true, $amsva_status);
        exit;
    }

    /** Redirect back to the referring page (or a fallback). */
    protected function back(string $amsva_fallback = '/'): never
    {
        $amsva_referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');

        if ($amsva_referer !== '' && str_contains($amsva_referer, $_SERVER['HTTP_HOST'] ?? '')) {
            header('Location: ' . $amsva_referer, true, 302);
            exit;
        }

        $this->redirect($amsva_fallback);
    }

    /** Send a JSON payload and stop. */
    protected function json(array $amsva_payload, int $amsva_status = 200): never
    {
        http_response_code($amsva_status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($amsva_payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /** Abort with an HTTP status and a rendered error page. */
    public static function abort(int $amsva_status, string $amsva_message = 'Something went wrong.'): never
    {
        http_response_code($amsva_status);

        $amsva_is_admin = str_starts_with(Request::path(), '/admin');

        // Give the layout the same shared data real pages receive (navigation,
        // cart badge, admin identity) so error pages never render a bare shell.
        $amsva_shared = new self();

        $amsva_layout_data = $amsva_is_admin ? $amsva_shared->adminShared() : $amsva_shared->shopShared();

        View::render('errors/error', array_merge($amsva_layout_data, [
            'amsva_status'  => $amsva_status,
            'amsva_message' => $amsva_message,
            'amsva_title'   => $amsva_status . ' Error',
        ]), $amsva_is_admin ? 'admin/layouts/master' : 'shop/layouts/master');

        exit;
    }

    /** Require a signed-in customer, remembering the intended destination. */
    protected function requireCustomer(string $amsva_fallback = '/customer/login'): void
    {
        if (Auth::customerCheck()) {
            return;
        }

        Session::put('amsva_intended', Request::path());
        $this->redirect($amsva_fallback);
    }

    /** Require a signed-in admin user. */
    protected function requireAdmin(): void
    {
        if (Auth::adminCheck()) {
            return;
        }

        Session::put('amsva_admin_intended', Request::path());
        $this->redirect('/admin/login');
    }

    /** Consume the "intended" URL saved before a login redirect. */
    protected function intendedUrl(string $amsva_key, string $amsva_default): string
    {
        $amsva_intended = Session::get($amsva_key);

        Session::forget($amsva_key);

        if (is_string($amsva_intended) && $amsva_intended !== '') {
            return $amsva_intended;
        }

        return $amsva_default;
    }

    /** Redirect with a flash message (Bagisto style toast). */
    protected function flashRedirect(string $amsva_type, string $amsva_message, string $amsva_path): never
    {
        Flash::set($amsva_type, $amsva_message);
        $this->redirect($amsva_path);
    }

    /** Either answer a JSON request or redirect back with a flash message. */
    protected function respond(bool $amsva_ok, string $amsva_message, string $amsva_redirect_path, array $amsva_extra = []): never
    {
        if (Request::ajax()) {
            $this->json(array_merge(['ok' => $amsva_ok, 'message' => $amsva_message], $amsva_extra), $amsva_ok ? 200 : 422);
        }

        $this->flashRedirect($amsva_ok ? 'success' : 'error', $amsva_message, $amsva_redirect_path);
    }

    /** Shared data every storefront view receives. */
    protected function shopShared(): array
    {
        return [
            'amsva_base_url'      => Helper::url('/'),
            'amsva_asset_url'     => Helper::url('/assets'),
            'amsva_customer'      => Auth::customer(),
            'amsva_cart_count'    => Cart::itemsCount(),
            'amsva_cart_total'    => Cart::grandTotal(),
            'amsva_categories'    => Catalog::rootCategories(),
            'amsva_child_map'     => self::childMap(),
            'amsva_currency'      => Helper::currency(),
            'amsva_flash'         => Flash::pull(),
            'amsva_wishlist_ids'  => $this->wishlistIds(),
            'amsva_compare_count' => count($this->compareIds()),
        ];
    }

    /** Shared data every admin view receives. */
    protected function adminShared(): array
    {
        $amsva_admin = Auth::admin();

        return [
            'amsva_base_url'  => Helper::url('/'),
            'amsva_asset_url' => Helper::url('/assets'),
            'amsva_admin'     => $amsva_admin,
            'amsva_admin_name'=> $amsva_admin['name'] ?? 'Admin',
            'amsva_flash'     => Flash::pull(),
            'amsva_current'   => Request::path(),
            'amsva_can'       => static fn (string $amsva_permission): bool => Auth::adminCan($amsva_permission),
        ];
    }

    /** Categories grouped by parent id. */
    protected function childMap(): array
    {
        $amsva_tree = Catalog::categoryTree();

        return $amsva_tree['children'] ?? [];
    }

    protected function wishlistIds(): array
    {
        if (! Auth::customerCheck()) {
            $amsva_guest = Session::get('amsva_guest_wishlist', []);

            return is_array($amsva_guest) ? array_map('intval', $amsva_guest) : [];
        }

        $amsva_ids = [];

        foreach (Db::select('SELECT `product_id` FROM `customer_wishlist` WHERE `customer_id` = ?', [Auth::customerId()]) as $amsva_row) {
            $amsva_ids[] = (int) $amsva_row['product_id'];
        }

        return $amsva_ids;
    }

    protected function compareIds(): array
    {
        if (! Auth::customerCheck()) {
            $amsva_guest = Session::get('amsva_guest_compare', []);

            return is_array($amsva_guest) ? array_map('intval', $amsva_guest) : [];
        }

        $amsva_ids = [];

        foreach (Db::select('SELECT `product_id` FROM `customer_compare` WHERE `customer_id` = ?', [Auth::customerId()]) as $amsva_row) {
            $amsva_ids[] = (int) $amsva_row['product_id'];
        }

        return $amsva_ids;
    }
}
