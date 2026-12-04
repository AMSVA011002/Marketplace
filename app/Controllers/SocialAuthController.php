<?php
declare(strict_types=1);

final class SocialAuthController extends BaseController
{
    public function start(array $params = []): void
    {
        $provider = (string) ($params['provider'] ?? '');
        $config = SocialAuth::config($provider);
        if ($config === null) $this->flashRedirect('error', 'This sign-in option is not available yet.', '/customer/login');
        $link = Auth::customerCheck();
        if ($link) {
            $customer = Auth::customer();
            $password = Request::post('password');
            if ($customer === null || (int) $customer['status'] !== 1 || !is_string($password) || !Helper::verifyPassword($password, (string) $customer['password'])) {
                $this->flashRedirect('error', 'Enter your account password to connect a sign-in method.', '/customer/account');
            }
        }
        $state = SocialAuth::base64url(random_bytes(32));
        $verifier = SocialAuth::base64url(random_bytes(32));
        Session::put('amsva_social_flow', ['provider' => $provider, 'state' => $state, 'verifier' => $verifier, 'customer_id' => $link ? Auth::customerId() : 0, 'time' => time()]);
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        header('Location: ' . SocialAuth::authorizationUrl($provider, $config, $state, $verifier), true, 302);
        exit;
    }

    public function callback(array $params = []): void
    {
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        $provider = (string) ($params['provider'] ?? '');
        $flow = Session::get('amsva_social_flow');
        Session::forget('amsva_social_flow');
        $config = SocialAuth::config($provider);
        $state = Request::query('state');
        $code = Request::query('code');
        if ($config === null || !is_array($flow) || ($flow['provider'] ?? '') !== $provider || !is_string($state) || !is_string($flow['state'] ?? null) || !hash_equals($flow['state'], $state) || time() - (int) ($flow['time'] ?? 0) > 600 || (int) ($flow['customer_id'] ?? -1) !== Auth::customerId() || !is_string($code) || $code === '' || strlen($code) > 4096) {
            $this->flashRedirect('error', 'Sign-in was cancelled or expired. Please try again.', Auth::customerCheck() ? '/customer/account' : '/customer/login');
        }
        try {
            $subject = SocialAuth::subject($provider, $config, $code, (string) $flow['verifier']);
            SocialAuth::ensureSchema();
            $hash = hash('sha256', $subject);
            $identity = Db::first('SELECT * FROM `customer_social_identities` WHERE `provider` = ? AND `subject_hash` = ?', [$provider, $hash]);
            if (Auth::customerCheck()) {
                $customer = Auth::customer();
                if ($customer === null || (int) $customer['status'] !== 1) throw new RuntimeException('Inactive account');
                if ($identity !== null && (int) $identity['customer_id'] !== Auth::customerId()) $this->flashRedirect('error', 'This social account is already connected to another customer.', '/customer/account');
                $existing = Db::first('SELECT * FROM `customer_social_identities` WHERE `provider` = ? AND `customer_id` = ?', [$provider, Auth::customerId()]);
                if ($existing !== null && !hash_equals((string) $existing['subject_hash'], $hash)) $this->flashRedirect('error', 'Disconnect the existing provider account first.', '/customer/account');
                if ($identity === null) Db::insert('customer_social_identities', ['provider' => $provider, 'subject_hash' => $hash, 'customer_id' => Auth::customerId(), 'created_at' => Db::now()]);
                $this->flashRedirect('success', SocialAuth::PROVIDERS[$provider] . ' connected. You can now use it to sign in.', '/customer/account');
            }
            $newCustomer = $identity === null;
            if ($newCustomer) {
                // Never infer account ownership from a provider email. A new identity
                // gets its own account until the customer explicitly links it.
                try { $customerId = SocialAuth::createCustomer($provider, $hash); }
                catch (PDOException $e) {
                    // A concurrent callback may have created the same identity.
                    $identity = Db::first('SELECT `customer_id` FROM `customer_social_identities` WHERE `provider` = ? AND `subject_hash` = ?', [$provider, $hash]);
                    if ($identity === null) throw $e;
                    $customerId = (int) $identity['customer_id'];
                    $newCustomer = false;
                }
            } else $customerId = (int) $identity['customer_id'];
            $customer = Db::first('SELECT `id`, `status` FROM `customers` WHERE `id` = ?', [$customerId]);
            if ($customer === null || (int) $customer['status'] !== 1) throw new RuntimeException('Inactive account');
            Auth::customerLogin((int) $customer['id']);
            Session::put('amsva_recent_social_auth', ['customer_id' => $customerId, 'time' => time()]);
            Flash::success($newCustomer ? 'Welcome! Please add your name and contact email in your profile.' : 'Welcome back! You are signed in.');
            $this->redirect($this->intendedUrl('amsva_intended', '/customer/account'));
        } catch (Throwable $e) {
            error_log('Social authentication failed for ' . $provider . ': ' . ($e instanceof SocialAuthTransportException ? $e->getMessage() : get_class($e)));
            $this->flashRedirect('error', 'Social sign-in could not be completed. Please try again.', Auth::customerCheck() ? '/customer/account' : '/customer/login');
        }
    }

    public function unlink(array $params = []): void
    {
        $this->requireCustomer();
        $provider = (string) ($params['provider'] ?? '');
        $customer = Auth::customer();
        $password = Request::post('password');
        if (!isset(SocialAuth::PROVIDERS[$provider]) || $customer === null || (int) $customer['status'] !== 1 || !is_string($password) || !Helper::verifyPassword($password, (string) $customer['password'])) $this->flashRedirect('error', 'Enter your account password to disconnect a sign-in method.', '/customer/account');
        try {
            SocialAuth::ensureSchema();
            Db::statement('DELETE FROM `customer_social_identities` WHERE `provider` = ? AND `customer_id` = ?', [$provider, Auth::customerId()]);
        } catch (Throwable $e) { $this->flashRedirect('error', 'Could not disconnect the sign-in method.', '/customer/account'); }
        $this->flashRedirect('success', SocialAuth::PROVIDERS[$provider] . ' disconnected.', '/customer/account');
    }
}
