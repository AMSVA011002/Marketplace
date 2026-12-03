<?php
/**
 * AMSVA Marketplace — Front controller.
 *
 * Every request that is not a real file on disk lands here, is matched against
 * the route table below and dispatched to a controller action.
 */

declare(strict_types=1);

if (PHP_VERSION_ID < 80100) {
    http_response_code(500);
    exit('AMSVA Marketplace requires PHP 8.1 or newer. Select a newer PHP version in your hosting control panel.');
}

define('AMSVA_START', microtime(true));

require __DIR__ . '/app/Core/Config.php';
require __DIR__ . '/app/Core/Db.php';
require __DIR__ . '/app/Core/Schema.php';
require __DIR__ . '/app/Core/Finance.php';
require __DIR__ . '/app/Core/CatalogAdmin.php';
require __DIR__ . '/app/Core/Http.php';
require __DIR__ . '/app/Core/Router.php';
require __DIR__ . '/app/Core/Support.php';
require __DIR__ . '/app/Core/Auth.php';
require __DIR__ . '/app/Core/PasswordReset.php';
require __DIR__ . '/app/Core/RateLimit.php';
require __DIR__ . '/app/Core/SocialAuth.php';
require __DIR__ . '/app/Core/Catalog.php';
require __DIR__ . '/app/Core/Cart.php';
require __DIR__ . '/app/Core/Orders.php';
require __DIR__ . '/app/Controllers/BaseController.php';
require __DIR__ . '/app/Controllers/ShopController.php';
require __DIR__ . '/app/Controllers/SocialAuthController.php';
require __DIR__ . '/app/Controllers/AdminController.php';
require __DIR__ . '/app/Controllers/ResourceController.php';
require __DIR__ . '/app/Controllers/FinanceController.php';

// A fresh deployment has no tables yet. Guide the owner to setup instead of
// connecting to an uninitialised database and showing a generic 500 error.
if (! Config::installed()) {
    header('Cache-Control: no-store');
    header('Location: ' . Helper::url('/install.php'), true, 302);
    exit;
}

// A fresh deployment has no tables yet. Guide the owner to setup instead of
// connecting to an uninitialised database and showing a generic 500 error.
if (! Config::installed()) {
    header('Cache-Control: no-store');
    header('Location: ' . Helper::url('/install.php'), true, 302);
    exit;
}

$amsva_config = Config::get('app');

if (! empty($amsva_config['debug'])) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

date_default_timezone_set((string) Config::get('app.timezone', 'UTC'));

Session::start();

// Authenticated and recovery pages must not be retained in shared/browser caches.
$amsva_sensitive_path = Request::path();
if (str_starts_with($amsva_sensitive_path, '/admin') || str_starts_with($amsva_sensitive_path, '/customer') || str_starts_with($amsva_sensitive_path, '/checkout') || str_starts_with($amsva_sensitive_path, '/cart')) {
    header('Cache-Control: no-store, private');
}
if (str_starts_with($amsva_sensitive_path, '/customer/reset-password')) header('Referrer-Policy: no-referrer');

// ---------------------------------------------------------------------
// Route table
// ---------------------------------------------------------------------
$amsva_router = new Router();

/* ---------------------------- Storefront -------------------------- */
$amsva_router->get('/', [ShopController::class, 'home']);
$amsva_router->get('/category/{slug}', [ShopController::class, 'category']);
$amsva_router->get('/search', [ShopController::class, 'search']);
$amsva_router->get('/search/suggestions', [ShopController::class, 'searchSuggestions']);
$amsva_router->get('/product/{slug}', [ShopController::class, 'product']);
$amsva_router->post('/review', [ShopController::class, 'addReview']);

$amsva_router->get('/cart', [ShopController::class, 'cart']);
$amsva_router->post('/cart/add', [ShopController::class, 'addToCart']);
$amsva_router->post('/cart/update', [ShopController::class, 'updateCart']);
$amsva_router->post('/cart/remove', [ShopController::class, 'removeFromCart']);
$amsva_router->post('/cart/clear', [ShopController::class, 'clearCart']);
$amsva_router->post('/cart/coupon', [ShopController::class, 'applyCoupon']);
$amsva_router->post('/cart/coupon/remove', [ShopController::class, 'removeCoupon']);
$amsva_router->post('/cart/estimate-shipping', [ShopController::class, 'estimateShipping']);

$amsva_router->get('/checkout', [ShopController::class, 'checkout']);
$amsva_router->post('/checkout/address', [ShopController::class, 'checkoutAddress']);
$amsva_router->post('/checkout/shipping', [ShopController::class, 'checkoutShipping']);
$amsva_router->post('/checkout/payment', [ShopController::class, 'checkoutPayment']);
$amsva_router->post('/checkout/place', [ShopController::class, 'placeOrder']);
$amsva_router->get('/checkout/success/{id}', [ShopController::class, 'checkoutSuccess']);

$amsva_router->get('/customer/login', [ShopController::class, 'login']);
$amsva_router->post('/customer/login', [ShopController::class, 'loginPost']);
$amsva_router->post('/customer/social/{provider}/start', [SocialAuthController::class, 'start']);
$amsva_router->get('/customer/social/{provider}/callback', [SocialAuthController::class, 'callback']);
$amsva_router->post('/customer/social/{provider}/unlink', [SocialAuthController::class, 'unlink']);
$amsva_router->get('/customer/register', [ShopController::class, 'register']);
$amsva_router->post('/customer/register', [ShopController::class, 'registerPost']);
$amsva_router->post('/customer/logout', [ShopController::class, 'logout']);
$amsva_router->get('/customer/forgot-password', [ShopController::class, 'forgotPassword']);
$amsva_router->post('/customer/forgot-password', [ShopController::class, 'forgotPasswordPost']);
$amsva_router->get('/customer/reset-password/{token}', [ShopController::class, 'resetPassword']);
$amsva_router->post('/customer/reset-password', [ShopController::class, 'resetPasswordPost']);

$amsva_router->get('/customer/account', [ShopController::class, 'account']);
$amsva_router->get('/customer/account/profile', [ShopController::class, 'profile']);
$amsva_router->post('/customer/account/profile', [ShopController::class, 'profilePost']);
$amsva_router->get('/customer/account/orders', [ShopController::class, 'orders']);
$amsva_router->get('/customer/account/orders/view/{id}', [ShopController::class, 'orderView']);
$amsva_router->get('/customer/account/addresses', [ShopController::class, 'addresses']);
$amsva_router->get('/customer/account/addresses/create', [ShopController::class, 'addressCreate']);
$amsva_router->post('/customer/account/addresses/create', [ShopController::class, 'addressStore']);
$amsva_router->get('/customer/account/addresses/edit/{id}', [ShopController::class, 'addressEdit']);
$amsva_router->post('/customer/account/addresses/edit/{id}', [ShopController::class, 'addressUpdate']);
$amsva_router->post('/customer/account/addresses/delete/{id}', [ShopController::class, 'addressDelete']);
$amsva_router->get('/customer/account/reviews', [ShopController::class, 'reviews']);
$amsva_router->post('/customer/account/reviews/delete/{id}', [ShopController::class, 'reviewDelete']);
$amsva_router->get('/customer/account/wishlist', [ShopController::class, 'wishlist']);
$amsva_router->post('/wishlist/add', [ShopController::class, 'wishlistAdd']);
$amsva_router->post('/wishlist/remove/{id}', [ShopController::class, 'wishlistRemove']);

$amsva_router->post('/compare/add', [ShopController::class, 'compareAdd']);
$amsva_router->post('/compare/remove/{id}', [ShopController::class, 'compareRemove']);
$amsva_router->get('/compare', [ShopController::class, 'compare']);

$amsva_router->get('/page/{slug}', [ShopController::class, 'cms']);
$amsva_router->get('/contact-us', [ShopController::class, 'contact']);
$amsva_router->post('/contact-us', [ShopController::class, 'contactPost']);
$amsva_router->post('/newsletter/subscribe', [ShopController::class, 'newsletterSubscribe']);

/* ------------------------------ Admin ----------------------------- */
$amsva_router->get('/admin', [AdminController::class, 'index']);
$amsva_router->get('/admin/login', [AdminController::class, 'login']);
$amsva_router->post('/admin/login', [AdminController::class, 'loginPost']);
$amsva_router->post('/admin/logout', [AdminController::class, 'logout']);
$amsva_router->get('/admin/dashboard', [AdminController::class, 'dashboard']);

$amsva_router->get('/admin/finance', [FinanceController::class, 'dashboard']);
$amsva_router->post('/admin/finance/setup', [FinanceController::class, 'setup']);
$amsva_router->get('/admin/finance/entries', [FinanceController::class, 'entries']);
$amsva_router->post('/admin/finance/entries', [FinanceController::class, 'storeEntry']);
$amsva_router->post('/admin/finance/reverse/{id}', [FinanceController::class, 'reverseEntry']);
$amsva_router->get('/admin/finance/taxes', [FinanceController::class, 'taxes']);
$amsva_router->post('/admin/finance/taxes/category', [FinanceController::class, 'storeCategory']);
$amsva_router->post('/admin/finance/taxes/rate', [FinanceController::class, 'storeRate']);
$amsva_router->post('/admin/finance/taxes/rate/{id}', [FinanceController::class, 'updateRate']);
$amsva_router->post('/admin/finance/taxes/delete/{id}', [FinanceController::class, 'deleteRate']);
$amsva_router->post('/admin/finance/taxes/category/delete/{id}', [FinanceController::class, 'deleteCategory']);
$amsva_router->get('/admin/finance/export', [FinanceController::class, 'export']);

$amsva_router->get('/admin/catalog/brands', [AdminController::class, 'brands']);
$amsva_router->post('/admin/catalog/setup', [AdminController::class, 'catalogSetup']);
$amsva_router->get('/admin/catalog/brands/create', [AdminController::class, 'brandCreate']);
$amsva_router->post('/admin/catalog/brands/create', [AdminController::class, 'brandStore']);
$amsva_router->get('/admin/catalog/brands/edit/{id}', [AdminController::class, 'brandEdit']);
$amsva_router->post('/admin/catalog/brands/edit/{id}', [AdminController::class, 'brandUpdate']);
$amsva_router->post('/admin/catalog/brands/delete/{id}', [AdminController::class, 'brandDelete']);

$amsva_router->get('/admin/catalog/products', [AdminController::class, 'products']);
$amsva_router->get('/admin/catalog/products/create', [AdminController::class, 'productCreate']);
$amsva_router->post('/admin/catalog/products/create', [AdminController::class, 'productStore']);
$amsva_router->get('/admin/catalog/products/edit/{id}', [AdminController::class, 'productEdit']);
$amsva_router->post('/admin/catalog/products/edit/{id}', [AdminController::class, 'productUpdate']);
$amsva_router->post('/admin/catalog/products/delete/{id}', [AdminController::class, 'productDelete']);
$amsva_router->post('/admin/catalog/products/delete-image/{id}', [AdminController::class, 'productImageDelete']);

$amsva_router->get('/admin/catalog/categories', [AdminController::class, 'categories']);
$amsva_router->get('/admin/catalog/categories/create', [AdminController::class, 'categoryCreate']);
$amsva_router->post('/admin/catalog/categories/create', [AdminController::class, 'categoryStore']);
$amsva_router->get('/admin/catalog/categories/edit/{id}', [AdminController::class, 'categoryEdit']);
$amsva_router->post('/admin/catalog/categories/edit/{id}', [AdminController::class, 'categoryUpdate']);
$amsva_router->post('/admin/catalog/categories/delete/{id}', [AdminController::class, 'categoryDelete']);

$amsva_router->get('/admin/sales/orders', [AdminController::class, 'orders']);
$amsva_router->get('/admin/sales/orders/view/{id}', [AdminController::class, 'orderView']);
$amsva_router->post('/admin/sales/orders/status/{id}', [AdminController::class, 'orderStatus']);
$amsva_router->post('/admin/sales/orders/comment/{id}', [AdminController::class, 'orderComment']);
$amsva_router->post('/admin/sales/orders/cancel/{id}', [AdminController::class, 'orderCancel']);
$amsva_router->post('/admin/sales/invoices/create/{id}', [AdminController::class, 'invoiceCreate']);
$amsva_router->post('/admin/sales/shipments/create/{id}', [AdminController::class, 'shipmentCreate']);
$amsva_router->post('/admin/sales/refunds/create/{id}', [AdminController::class, 'refundCreate']);

$amsva_router->get('/admin/customers/customers', [AdminController::class, 'customers']);
$amsva_router->get('/admin/customers/customers/view/{id}', [AdminController::class, 'customerView']);
$amsva_router->get('/admin/user/account', [AdminController::class, 'account']);
$amsva_router->post('/admin/user/account', [AdminController::class, 'accountPost']);

$amsva_router->get('/admin/export/{type}', [AdminController::class, 'export']);

/* --------------------- Generic resource CRUD ---------------------- */
foreach (ResourceController::definitions() as $amsva_resource_key => $amsva_resource_definition) {
    $amsva_resource_base = '/admin/' . $amsva_resource_key;

    $amsva_router->get($amsva_resource_base, [ResourceController::class, 'index']);
    $amsva_router->post($amsva_resource_base . '/toggle/{id}', [ResourceController::class, 'toggle']);

    if (! empty($amsva_resource_definition['creatable'])) {
        $amsva_router->get($amsva_resource_base . '/create', [ResourceController::class, 'create']);
        $amsva_router->post($amsva_resource_base . '/create', [ResourceController::class, 'store']);
        $amsva_router->get($amsva_resource_base . '/edit/{id}', [ResourceController::class, 'edit']);
        $amsva_router->post($amsva_resource_base . '/edit/{id}', [ResourceController::class, 'update']);
        $amsva_router->post($amsva_resource_base . '/delete/{id}', [ResourceController::class, 'destroy']);
    }
}

/* ------------------------- Fallback route ------------------------- */
$amsva_router->get('/{slug}', [ShopController::class, 'dynamic']);

// ---------------------------------------------------------------------
// Dispatch
// ---------------------------------------------------------------------
$amsva_path   = Request::path();
$amsva_method = Request::method();

try {
    // Any /admin request (known route or not) requires an authenticated admin.
    if (str_starts_with($amsva_path, '/admin') && ! Auth::adminCheck() && ! in_array($amsva_path, ['/admin', '/admin/login'], true)) {
        Session::put('amsva_admin_intended', $amsva_path);
        header('Location: ' . Helper::url('/admin/login'));
        exit;
    }

    if (str_starts_with($amsva_path, '/admin') && Auth::adminCheck()) {
        $amsva_signed_in = Auth::admin();
        if ($amsva_signed_in === null || (int) ($amsva_signed_in['status'] ?? 0) !== 1 || empty($amsva_signed_in['role_name'])) {
            Auth::adminLogout();
            header('Location: ' . Helper::url('/admin/login'));
            exit;
        }
        // Custom-role permissions are not yet consistently enforced by every
        // admin controller. Fail closed rather than granting broad access.
        if (($amsva_signed_in['role_permission_type'] ?? '') !== 'all' && !Auth::financeStaff()
            && !in_array($amsva_path, ['/admin/logout', '/admin/user/account'], true)) {
            BaseController::abort(403, 'Custom-role access is unavailable until permissions are configured and enforced.');
        }
        $amsva_is_finance_path = $amsva_path === '/admin/finance' || str_starts_with($amsva_path, '/admin/finance/');
        $amsva_is_legacy_tax = $amsva_path === '/admin/settings/taxes' || str_starts_with($amsva_path, '/admin/settings/taxes/');
        if ($amsva_is_legacy_tax) {
            // Do not leave an unaudited bypass around finance tax management.
            if (Auth::financeAccess() && $amsva_method === 'GET') {
                header('Location: ' . Helper::url('/admin/finance/taxes'));
                exit;
            }
            BaseController::abort(403, 'Use the finance tax management section.');
        }
        if ($amsva_is_finance_path && ! Auth::financeAccess()) {
            BaseController::abort(403, 'Finance access is restricted.');
        }
        $amsva_is_identity_management = preg_match('#^/admin/settings/(users|roles)(/|$)#', $amsva_path) === 1;
        if ($amsva_is_identity_management && (($amsva_signed_in['role_name'] ?? '') !== 'Administrator' || ($amsva_signed_in['role_permission_type'] ?? '') !== 'all')) {
            BaseController::abort(403, 'Only an administrator may manage users and roles.');
        }
        if (Auth::financeStaff() && ! $amsva_is_finance_path
            && ! in_array($amsva_path, ['/admin', '/admin/login', '/admin/logout', '/admin/user/account'], true)) {
            BaseController::abort(403, 'This account is restricted to the finance section.');
        }
    }

    if (! $amsva_router->match($amsva_method, $amsva_path)) {
        BaseController::abort(404, 'The page you are looking for could not be found.');
    }

    Auth::verifyCsrf();

    // Shared across sessions on the same host; never trust forwarded client IPs here.
    $amsva_rate_scope = null;
    if ($amsva_method === 'POST') {
        if (in_array($amsva_path, ['/customer/login', '/admin/login'], true)) $amsva_rate_scope = ['login', 15];
        elseif (in_array($amsva_path, ['/customer/forgot-password', '/customer/reset-password'], true)) $amsva_rate_scope = ['recovery', 8];
        elseif ($amsva_path === '/customer/register' || ($amsva_path === '/checkout/address' && Request::boolean('create_account'))) $amsva_rate_scope = ['register', 10];
        elseif (in_array($amsva_path, ['/customer/account/profile', '/admin/user/account'], true)) $amsva_rate_scope = ['account', 20];
        elseif (preg_match('#^/customer/social/(google|facebook|x)/(start|unlink)$#', $amsva_path)) $amsva_rate_scope = ['social', 20];
    }
    if ($amsva_rate_scope !== null && !RateLimit::check($amsva_rate_scope[0], (string) ($_SERVER['REMOTE_ADDR'] ?? ''), $amsva_rate_scope[1], 900)) {
        http_response_code(429);
        header('Retry-After: 900');
        header('Content-Type: text/plain; charset=UTF-8');
        exit('Too many attempts. Please try again later.');
    }

    $amsva_handler = $amsva_router->matchedHandler();
    $amsva_params  = $amsva_router->params();

    if (! is_array($amsva_handler) ? ! is_callable($amsva_handler) : ! (isset($amsva_handler[0], $amsva_handler[1]) && method_exists($amsva_handler[0], $amsva_handler[1]))) {
        BaseController::abort(500, 'Route handler is not callable.');
    }

    $amsva_controller = is_array($amsva_handler) ? new $amsva_handler[0]() : null;
    $amsva_action     = is_array($amsva_handler) ? $amsva_handler[1] : null;

    if ($amsva_controller instanceof BaseController && $amsva_action !== null) {
        $amsva_controller->setRoute($amsva_router);
    }

    if ($amsva_controller !== null && $amsva_action !== null) {
        $amsva_controller->{$amsva_action}($amsva_params);
    } else {
        $amsva_handler($amsva_params);
    }
} catch (Throwable $amsva_throwable) {
    if (! empty($amsva_config['debug'])) {
        http_response_code(500);
        echo '<pre style="padding:20px;font-family:monospace;background:#111;color:#eee">';
        echo View::e(get_class($amsva_throwable) . ': ' . $amsva_throwable->getMessage() . "\n\n" . $amsva_throwable->getTraceAsString());
        echo '</pre>';
        exit;
    }

    error_log($amsva_throwable->getMessage());
    http_response_code(500);
    exit('An unexpected error occurred.');
}
