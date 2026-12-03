<?php
/** Run with php tests/social-auth.test.php; uses an in-memory database. */
declare(strict_types=1);
require __DIR__ . '/../app/Core/Config.php';
require __DIR__ . '/../app/Core/Db.php';
require __DIR__ . '/../app/Core/Schema.php';
require __DIR__ . '/../app/Core/SocialAuth.php';
function social_expect(bool $value, string $message): void { if (!$value) throw new RuntimeException($message); }
Config::configure(['db' => ['driver' => 'sqlite', 'sqlite' => ':memory:']]);
foreach (Schema::statements('sqlite') as $statement) Db::unprepared($statement);
foreach (Schema::indexStatements('sqlite') as $statement) Db::unprepared($statement);
SocialAuth::ensureSchema(); SocialAuth::ensureSchema();
Db::insert('customer_social_identities', ['customer_id' => 1, 'provider' => 'google', 'subject_hash' => hash('sha256', 'subA')]);
try { Db::insert('customer_social_identities', ['customer_id' => 2, 'provider' => 'google', 'subject_hash' => hash('sha256', 'subA')]); throw new Exception('Provider subject linked twice'); } catch (PDOException $e) {}
try { Db::insert('customer_social_identities', ['customer_id' => 1, 'provider' => 'google', 'subject_hash' => hash('sha256', 'subB')]); throw new Exception('Customer has two identities for provider'); } catch (PDOException $e) {}
Db::insert('customer_social_identities', ['customer_id' => 1, 'provider' => 'x', 'subject_hash' => hash('sha256', 'subA')]);
Db::statement('DELETE FROM `customer_social_identities`');
$newHash = hash('sha256', 'new-provider-subject');
$newId = SocialAuth::createCustomer('google', $newHash);
$newCustomer = Db::first('SELECT * FROM `customers` WHERE `id` = ?', [$newId]);
social_expect($newCustomer !== null && $newCustomer['email'] === null && $newCustomer['password'] === null, 'Social signup must not invent an email or password');
social_expect(SocialAuth::createCustomer('google', $newHash) === $newId, 'Same identity must resolve to the same customer');
$otherId = SocialAuth::createCustomer('facebook', $newHash);
social_expect($otherId !== $newId, 'Identities from different providers must not be merged');
$count = Db::count('customers');
Db::unprepared("CREATE TRIGGER social_reject BEFORE INSERT ON customer_social_identities BEGIN SELECT RAISE(ABORT, 'test failure'); END");
try { SocialAuth::createCustomer('x', hash('sha256', 'fail')); throw new Exception('Insert should fail'); } catch (PDOException $e) {}
social_expect(Db::count('customers') === $count, 'Failed identity creation must roll back the customer');
try { SocialAuth::createCustomer('instagram', $newHash); throw new Exception('Unknown provider accepted'); } catch (InvalidArgumentException $e) {}
$config = ['id' => 'client', 'secret' => 'secret', 'redirect' => 'https://shop.example/store/customer/social/google/callback'];
foreach (SocialAuth::PROVIDERS as $provider => $label) {
    $url = SocialAuth::authorizationUrl($provider, $config, 'state-test', 'verifier-test');
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
    social_expect(($query['state'] ?? '') === 'state-test' && ($query['redirect_uri'] ?? '') === $config['redirect'] && ($query['response_type'] ?? '') === 'code', 'Missing security parameters');
    if ($provider !== 'facebook') social_expect(($query['code_challenge_method'] ?? '') === 'S256' && ($query['code_challenge'] ?? '') === SocialAuth::base64url(hash('sha256', 'verifier-test', true)), 'PKCE mismatch');
    social_expect(!str_contains($url, 'secret'), 'Client secret leaked to browser');
}
social_expect(SocialAuth::config('unknown') === null, 'Unknown providers must not be accepted');
echo "Social onboarding, rollback, identity uniqueness and authorization parameters passed.\n";
