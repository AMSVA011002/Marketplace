<?php
/** AMSVA Marketplace — interactive installation, with private persisted settings. */
declare(strict_types=1);

if (PHP_VERSION_ID < 80100) {
    http_response_code(500);
    exit('AMSVA Marketplace requires PHP 8.1 or newer. Select a newer PHP version in your hosting control panel.');
}

require __DIR__ . '/app/Core/Config.php';
require __DIR__ . '/app/Core/Db.php';
require __DIR__ . '/app/Core/Schema.php';
require __DIR__ . '/app/Core/Http.php';
require __DIR__ . '/app/Core/Router.php';
require __DIR__ . '/app/Core/Support.php';
require __DIR__ . '/app/Core/Auth.php';
require __DIR__ . '/database/Seed.php';

function amsva_install_input(array $amsva_source, string $amsva_key, string $amsva_default = ''): string
{
    $amsva_value = $amsva_source[$amsva_key] ?? $amsva_default;
    return is_string($amsva_value) ? $amsva_value : '';
}

$amsva_is_cli = PHP_SAPI === 'cli';
$amsva_can_reinstall = $amsva_is_cli || (bool) Config::get('app.allow_reinstall', false);
$amsva_installed = Config::installed();
$amsva_reset = $amsva_is_cli ? in_array('--reset', $argv ?? [], true) : (! empty($_POST['amsva_reset']) && $amsva_can_reinstall);
$amsva_requested = $amsva_is_cli || ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$amsva_errors = [];
$amsva_result = null;
$amsva_ran = false;
$amsva_defaults = [
    'amsva_store_name' => (string) Config::get('app.name', 'Marketplace'),
    'amsva_tagline' => (string) Config::get('app.tagline', ''),
    'amsva_timezone' => (string) Config::get('app.timezone', 'UTC'),
    'amsva_base_currency' => (string) Config::get('store.base_currency', 'USD'),
    'amsva_driver' => (string) Config::get('db.driver', 'sqlite'),
    'amsva_sqlite_file' => basename((string) Config::get('db.sqlite')),
    'amsva_db_host' => (string) Config::get('db.host', '127.0.0.1'),
    'amsva_db_port' => (string) Config::get('db.port', 3306),
    'amsva_db_name' => (string) Config::get('db.database', ''),
    'amsva_db_user' => (string) Config::get('db.username', ''),
    'amsva_db_socket' => (string) Config::get('db.socket', ''),
    'amsva_mail_transport' => (string) Config::get('mail.transport', 'log'),
    'amsva_mail_from' => (string) Config::get('mail.from.address', ''),
    'amsva_mail_name' => (string) Config::get('mail.from.name', ''),
    'amsva_admin_name' => '', 'amsva_admin_email' => '',
];
$amsva_values = $amsva_defaults;
$amsva_db_password = '';
$amsva_admin_password = '';
$amsva_admin_confirmation = '';
$amsva_preflight_errors = [];

if (! $amsva_installed || ($amsva_can_reinstall && ($amsva_is_cli ? $amsva_reset : true))) {
    foreach (['pdo', 'json', 'filter', 'ctype'] as $amsva_extension) {
        if (! extension_loaded($amsva_extension)) {
            $amsva_preflight_errors[] = 'Required PHP extension is missing: ' . $amsva_extension . '. Enable it in your hosting control panel.';
        }
    }
    if (! $amsva_is_cli && ! extension_loaded('session')) {
        $amsva_preflight_errors[] = 'Required PHP session extension is missing. Enable it in your hosting control panel.';
    }
    $amsva_storage = rtrim((string) Config::get('paths.storage'), '/');
    foreach (['', 'config', 'database', 'cache', 'logs', 'sessions', 'uploads', 'uploads/product', 'uploads/category', 'uploads/banner'] as $amsva_folder) {
        $amsva_directory = $amsva_storage . ($amsva_folder === '' ? '' : '/' . $amsva_folder);
        if ((! is_dir($amsva_directory) && ! @mkdir($amsva_directory, 0775, true)) || ! is_writable($amsva_directory)) {
            $amsva_preflight_errors[] = 'Make storage/' . $amsva_folder . ' writable by PHP and reload this page.';
        }
    }
    foreach (['products', 'categories', 'brands'] as $amsva_folder) {
        $amsva_directory = Config::rootPath() . '/assets/img/' . $amsva_folder;
        if ((! is_dir($amsva_directory) && ! @mkdir($amsva_directory, 0775, true)) || ! is_writable($amsva_directory)) {
            $amsva_preflight_errors[] = 'Make assets/img/' . $amsva_folder . ' writable by PHP and reload this page.';
        }
    }
}

if (! $amsva_is_cli) {
    header('Cache-Control: no-store');
    if ((! $amsva_installed || $amsva_can_reinstall) && ! $amsva_preflight_errors) {
        Session::start();
        if (session_status() !== PHP_SESSION_ACTIVE) {
            $amsva_preflight_errors[] = 'Could not start a PHP session. Check the PHP session settings and storage/sessions permissions.';
        }
    }
    if ($amsva_requested && ! $amsva_preflight_errors && (! $amsva_installed || ($amsva_can_reinstall && $amsva_reset))) {
        $amsva_token = amsva_install_input($_POST, '_token');
        if ($amsva_token === '' || ! hash_equals(Auth::csrfToken(), $amsva_token)) {
            $amsva_errors[] = 'Your session expired. Refresh this page and try again.';
            http_response_code(419);
        }
        foreach ($amsva_defaults as $amsva_key => $amsva_default) {
            $amsva_values[$amsva_key] = trim(amsva_install_input($_POST, $amsva_key, $amsva_default));
        }
        $amsva_db_password = amsva_install_input($_POST, 'amsva_db_password');
        $amsva_admin_password = amsva_install_input($_POST, 'amsva_admin_password');
        $amsva_admin_confirmation = amsva_install_input($_POST, 'amsva_admin_confirmation');
    }
} else {
    // Environment variables let CLI installations avoid exposing passwords in arguments.
    foreach ($amsva_defaults as $amsva_key => $amsva_default) {
        $amsva_env = getenv(strtoupper($amsva_key));
        if ($amsva_env !== false) {
            $amsva_values[$amsva_key] = trim($amsva_env);
        }
    }
    $amsva_env_password = getenv('AMSVA_DB_PASSWORD');
    $amsva_db_password = $amsva_env_password !== false ? $amsva_env_password : (string) Config::get('db.password', '');
    $amsva_env_admin_password = getenv('AMSVA_ADMIN_PASSWORD');
    $amsva_admin_password = $amsva_env_admin_password !== false ? $amsva_env_admin_password : '';
    $amsva_admin_confirmation = $amsva_admin_password;
}

$amsva_errors = array_merge($amsva_preflight_errors, $amsva_errors);

if ($amsva_requested && (! $amsva_installed || ($amsva_can_reinstall && $amsva_reset)) && ! $amsva_errors) {
    if ($amsva_values['amsva_store_name'] === '' || strlen($amsva_values['amsva_store_name']) > 120 || strlen($amsva_values['amsva_tagline']) > 255) {
        $amsva_errors[] = 'Enter a store name (up to 120 characters) and a tagline of at most 255 characters.';
    }
    if (! in_array($amsva_values['amsva_timezone'], timezone_identifiers_list(DateTimeZone::ALL_WITH_BC), true)) {
        $amsva_errors[] = 'Choose a valid PHP timezone.';
    }
    if (! in_array($amsva_values['amsva_base_currency'], ['USD', 'EUR', 'GBP', 'LKR'], true)) {
        $amsva_errors[] = 'Choose a supported base currency.';
    }
    if (! in_array($amsva_values['amsva_driver'], ['sqlite', 'mysql'], true)) {
        $amsva_errors[] = 'Choose SQLite or MySQL / MariaDB.';
    }
    if ($amsva_values['amsva_driver'] === 'sqlite' && ! preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_.-]{0,95}\.sqlite\z/', $amsva_values['amsva_sqlite_file'])) {
        $amsva_errors[] = 'SQLite file must be a simple filename ending in .sqlite (no directories).';
    }
    if ($amsva_values['amsva_driver'] === 'mysql') {
        foreach (['amsva_db_host', 'amsva_db_name', 'amsva_db_user', 'amsva_db_socket'] as $amsva_key) {
            if (strlen($amsva_values[$amsva_key]) > 255 || preg_match('/[;\x00-\x1f\x7f]/', $amsva_values[$amsva_key])) {
                $amsva_errors[] = 'Database fields contain invalid characters or are too long.';
                break;
            }
        }
        if ($amsva_values['amsva_db_name'] === '' || $amsva_values['amsva_db_user'] === '' || ($amsva_values['amsva_db_host'] === '' && $amsva_values['amsva_db_socket'] === '')) {
            $amsva_errors[] = 'Enter the MySQL database, username and host or socket.';
        }
        if (! ctype_digit($amsva_values['amsva_db_port']) || (int) $amsva_values['amsva_db_port'] < 1 || (int) $amsva_values['amsva_db_port'] > 65535) {
            $amsva_errors[] = 'Enter a valid MySQL port (1–65535).';
        }
    }
    if (! in_array($amsva_values['amsva_mail_transport'], ['log', 'mail'], true) || ! filter_var($amsva_values['amsva_mail_from'], FILTER_VALIDATE_EMAIL) || strlen($amsva_values['amsva_mail_from']) > 254 || $amsva_values['amsva_mail_name'] === '' || strlen($amsva_values['amsva_mail_name']) > 120 || preg_match('/[\r\n]/', $amsva_values['amsva_mail_name'])) {
        $amsva_errors[] = 'Enter a valid mail sender name, email address and transport.';
    }
    if ($amsva_values['amsva_admin_name'] === '' || strlen($amsva_values['amsva_admin_name']) > 120 || ! filter_var($amsva_values['amsva_admin_email'], FILTER_VALIDATE_EMAIL) || strlen($amsva_values['amsva_admin_email']) > 191) {
        $amsva_errors[] = 'Enter a valid administrator name and email address (up to 191 bytes).';
    }
    if (strlen($amsva_admin_password) < 12 || strlen($amsva_admin_password) > 72 || $amsva_admin_password !== $amsva_admin_confirmation) {
        $amsva_errors[] = 'Administrator passwords must match and contain 12–72 bytes.';
    }

    if (! $amsva_errors) {
        $amsva_lock = null;
        $amsva_pending = null;
        $amsva_stage = 'preparing installation';
        try {
            $amsva_lock = fopen(Config::storagePath('cache') . '/installer.lock', 'c');
            if (! $amsva_lock || ! flock($amsva_lock, LOCK_EX | LOCK_NB)) {
                throw new RuntimeException('Another installation is in progress. Please try again later.');
            }
            clearstatcache(true);
            if (Config::installed() && ! ($amsva_can_reinstall && $amsva_reset)) {
                throw new RuntimeException('The application is already installed.');
            }
            $amsva_driver = $amsva_values['amsva_driver'];
            $amsva_override = [
                'app' => ['name' => $amsva_values['amsva_store_name'], 'tagline' => $amsva_values['amsva_tagline'], 'timezone' => $amsva_values['amsva_timezone'], 'key' => $amsva_installed ? (string) Config::get('app.key') : 'amsva_base64:' . base64_encode(random_bytes(32))],
                'store' => ['base_currency' => $amsva_values['amsva_base_currency']],
                'db' => ['driver' => $amsva_driver, 'host' => $amsva_values['amsva_db_host'], 'port' => (int) $amsva_values['amsva_db_port'], 'database' => $amsva_values['amsva_db_name'], 'username' => $amsva_values['amsva_db_user'], 'password' => $amsva_db_password, 'socket' => $amsva_values['amsva_db_socket'] !== '' ? $amsva_values['amsva_db_socket'] : null, 'sqlite' => Config::rootPath() . '/storage/database/' . $amsva_values['amsva_sqlite_file']],
                'mail' => ['transport' => $amsva_values['amsva_mail_transport'], 'from' => ['address' => $amsva_values['amsva_mail_from'], 'name' => $amsva_values['amsva_mail_name']]],
            ];
            Config::configure($amsva_override);
            date_default_timezone_set($amsva_values['amsva_timezone']);
            $amsva_stage = 'connecting to the database';
            Db::pdo();
            $amsva_stage = 'checking existing tables';
            if (! $amsva_reset) {
                $amsva_existing_tables = $amsva_driver === 'mysql'
                    ? Db::select('SELECT TABLE_NAME AS amsva_name FROM information_schema.tables WHERE table_schema = DATABASE()')
                    : Db::select("SELECT name AS amsva_name FROM sqlite_master WHERE type = 'table'");
                $amsva_existing_names = array_column($amsva_existing_tables, 'amsva_name');
                if (array_intersect(array_keys(Schema::definition()), $amsva_existing_names)) {
                    throw new RuntimeException('This database already contains Marketplace tables. Use a new empty database; existing data was not changed.');
                }
            }
            $amsva_config_dir = Config::storagePath('config');
            $amsva_pending = tempnam($amsva_config_dir, 'amsva_');
            if ($amsva_pending === false || file_put_contents($amsva_pending, "<?php\nreturn " . var_export($amsva_override, true) . ";\n", LOCK_EX) === false || ! chmod($amsva_pending, 0600)) {
                throw new RuntimeException('Cannot write private configuration. Make storage/config writable by PHP.');
            }
            $amsva_stage = 'creating database tables';
            if ($amsva_reset) {
                foreach (Schema::dropStatements($amsva_driver) as $amsva_statement) {
                    Db::unprepared($amsva_statement);
                }
            }
            foreach (Schema::statements($amsva_driver) as $amsva_statement) {
                Db::unprepared($amsva_statement);
            }
            foreach (Schema::indexStatements($amsva_driver) as $amsva_statement) {
                Db::unprepared($amsva_statement);
            }
            $amsva_stage = 'loading initial store data';
            $amsva_result = Seed::run(['name' => $amsva_values['amsva_admin_name'], 'email' => strtolower($amsva_values['amsva_admin_email']), 'password' => $amsva_admin_password]);
            $amsva_stage = 'saving configuration';
            if (! rename($amsva_pending, $amsva_config_dir . '/settings.php')) {
                throw new RuntimeException('Cannot save private configuration. Make storage/config writable by PHP.');
            }
            $amsva_pending = null;
            $amsva_marker = rtrim((string) Config::get('paths.storage'), '/') . '/installed';
            if (file_put_contents($amsva_marker, date('c') . "\n" . $amsva_driver . "\n", LOCK_EX) === false) {
                throw new RuntimeException('Cannot write the installation marker. Check storage permissions.');
            }
            $amsva_ran = true;
        } catch (Throwable $amsva_throwable) {
            // Keep diagnostics in the server log, not in the public installer.
            // Redact supplied secrets even if a driver includes them in its error.
            $amsva_cause = $amsva_throwable->getPrevious() ?? $amsva_throwable;
            $amsva_log_message = $amsva_cause->getMessage();
            foreach ([$amsva_db_password, $amsva_admin_password] as $amsva_secret) {
                if ($amsva_secret !== '') {
                    $amsva_log_message = str_replace($amsva_secret, '[redacted]', $amsva_log_message);
                }
            }
            error_log('AMSVA installer (' . $amsva_stage . '): ' . $amsva_log_message);
            $amsva_errors[] = $amsva_throwable instanceof RuntimeException && ! ($amsva_throwable instanceof PDOException)
                ? $amsva_throwable->getMessage()
                : 'Installation failed while ' . $amsva_stage . '. Check the PHP error log and database permissions; use a new empty database before retrying.';
        } finally {
            if (is_string($amsva_pending) && is_file($amsva_pending)) {
                unlink($amsva_pending);
            }
            if (is_resource($amsva_lock)) {
                flock($amsva_lock, LOCK_UN);
                fclose($amsva_lock);
            }
        }
    }
}

if ($amsva_is_cli) {
    if ($amsva_errors) {
        fwrite(STDERR, "INSTALL FAILED\n" . implode("\n", $amsva_errors) . "\n");
        exit(1);
    }
    if (! $amsva_ran) {
        fwrite(STDOUT, "Already installed. Use --reset to reinstall.\n");
        exit(0);
    }
    fwrite(STDOUT, "AMSVA Marketplace installed (" . $amsva_values['amsva_driver'] . "). Admin: " . $amsva_values['amsva_admin_email'] . "\n");
    exit(0);
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script src="<?= View::e(Helper::asset('js/context-menu.js') . '?v=' . (string) @filemtime(Config::rootPath() . '/assets/js/context-menu.js')) ?>"></script>
    <title>Install · AMSVA Marketplace</title>
    <link rel="stylesheet" href="<?= View::e(Helper::asset('vendor/bootstrap/css/bootstrap.min.css')) ?>">
    <style>
        body { background: #f6f2eb; font-family: system-ui, sans-serif; color: #060c3b; }
        .amsva-install-card { max-width: 880px; margin: 40px auto; border: 0; border-radius: 16px; box-shadow: 0 20px 60px rgba(6,12,59,.1); }
        .amsva-install-btn { background: #060c3b; border-color: #060c3b; }
        .amsva-install-section { border-top: 1px solid #e8e1d8; margin-top: 1.75rem; padding-top: 1.5rem; }
    </style>
</head>
<body>
<div class="container"><div class="card amsva-install-card"><div class="card-body p-4 p-md-5">
    <div class="text-uppercase small fw-semibold mb-2">AMSVA Marketplace · Installer</div>
    <h1 class="h3 fw-bold">Set up your store</h1>
    <p class="text-muted">Enter your hosting details and create your administrator account. No PHP configuration editing is required.</p>
    <?php if ($amsva_errors): ?>
        <div class="alert alert-danger" role="alert"><strong>Installation could not be completed.</strong><ul class="mb-0 mt-2"><?php foreach ($amsva_errors as $amsva_error): ?><li><?= View::e($amsva_error) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <?php if ($amsva_ran): ?>
        <div class="alert alert-success"><strong>Installation complete.</strong> Sign in using the administrator email and password you entered.</div>
    <?php elseif ($amsva_installed && ! $amsva_can_reinstall): ?>
        <div class="alert alert-warning">The application is already installed and the installer is locked.</div>
    <?php endif; ?>
    <?php if (! $amsva_ran && ! $amsva_preflight_errors && (! $amsva_installed || $amsva_can_reinstall)): ?>
    <form method="post" autocomplete="off">
        <?= Auth::csrfField() ?>
        <section class="amsva-install-section"><h2 class="h5">Store details</h2><div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="amsva_store_name">Store name</label><input class="form-control" id="amsva_store_name" name="amsva_store_name" required maxlength="120" value="<?= View::e($amsva_values['amsva_store_name']) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="amsva_tagline">Tagline</label><input class="form-control" id="amsva_tagline" name="amsva_tagline" maxlength="255" value="<?= View::e($amsva_values['amsva_tagline']) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="amsva_timezone">Timezone</label><select class="form-select" id="amsva_timezone" name="amsva_timezone"><?php foreach (timezone_identifiers_list(DateTimeZone::ALL_WITH_BC) as $amsva_timezone): ?><option value="<?= View::e($amsva_timezone) ?>" <?= $amsva_values['amsva_timezone'] === $amsva_timezone ? 'selected' : '' ?>><?= View::e($amsva_timezone) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label" for="amsva_base_currency">Store base currency</label><select class="form-select" id="amsva_base_currency" name="amsva_base_currency"><?php foreach (['USD', 'EUR', 'GBP', 'LKR'] as $amsva_currency): ?><option value="<?= View::e($amsva_currency) ?>" <?= $amsva_values['amsva_base_currency'] === $amsva_currency ? 'selected' : '' ?>><?= View::e($amsva_currency) ?></option><?php endforeach; ?></select><div class="form-text">Choose before entering real prices and transactions; amounts are not converted automatically.</div></div>
        </div></section>
        <section class="amsva-install-section"><h2 class="h5">Database</h2><p class="text-muted small">Use an empty MySQL / MariaDB database created by your host, or SQLite for a file-based installation. Microsoft SQL Server is not supported.</p><div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="amsva_driver">Database type</label><select class="form-select" id="amsva_driver" name="amsva_driver"><option value="sqlite" <?= $amsva_values['amsva_driver'] === 'sqlite' ? 'selected' : '' ?>>SQLite</option><option value="mysql" <?= $amsva_values['amsva_driver'] === 'mysql' ? 'selected' : '' ?>>MySQL / MariaDB</option></select></div>
            <div class="col-md-6" data-amsva-db="sqlite"><label class="form-label" for="amsva_sqlite_file">SQLite filename</label><input class="form-control" id="amsva_sqlite_file" name="amsva_sqlite_file" value="<?= View::e($amsva_values['amsva_sqlite_file']) ?>"><div class="form-text">Stored privately in storage/database; SQLite only.</div></div>
            <div class="col-md-6" data-amsva-db="mysql"><label class="form-label" for="amsva_db_host">MySQL host</label><input class="form-control" id="amsva_db_host" name="amsva_db_host" value="<?= View::e($amsva_values['amsva_db_host']) ?>"></div>
            <div class="col-md-6" data-amsva-db="mysql"><label class="form-label" for="amsva_db_port">MySQL port</label><input class="form-control" id="amsva_db_port" name="amsva_db_port" inputmode="numeric" value="<?= View::e($amsva_values['amsva_db_port']) ?>"></div>
            <div class="col-md-6" data-amsva-db="mysql"><label class="form-label" for="amsva_db_name">MySQL database</label><input class="form-control" id="amsva_db_name" name="amsva_db_name" value="<?= View::e($amsva_values['amsva_db_name']) ?>"></div>
            <div class="col-md-6" data-amsva-db="mysql"><label class="form-label" for="amsva_db_user">MySQL username</label><input class="form-control" id="amsva_db_user" name="amsva_db_user" value="<?= View::e($amsva_values['amsva_db_user']) ?>"></div>
            <div class="col-md-6" data-amsva-db="mysql"><label class="form-label" for="amsva_db_password">MySQL password</label><input class="form-control" type="password" id="amsva_db_password" name="amsva_db_password" autocomplete="new-password"></div>
            <div class="col-md-6" data-amsva-db="mysql"><label class="form-label" for="amsva_db_socket">MySQL socket <span class="text-muted">(optional)</span></label><input class="form-control" id="amsva_db_socket" name="amsva_db_socket" value="<?= View::e($amsva_values['amsva_db_socket']) ?>"></div>
        </div></section>
        <section class="amsva-install-section"><h2 class="h5">Email</h2><div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="amsva_mail_transport">Delivery</label><select class="form-select" id="amsva_mail_transport" name="amsva_mail_transport"><option value="log" <?= $amsva_values['amsva_mail_transport'] === 'log' ? 'selected' : '' ?>>Log messages (no email sent)</option><option value="mail" <?= $amsva_values['amsva_mail_transport'] === 'mail' ? 'selected' : '' ?>>PHP mail()</option></select></div>
            <div class="col-md-6"><label class="form-label" for="amsva_mail_from">Sender email</label><input class="form-control" type="email" id="amsva_mail_from" name="amsva_mail_from" required value="<?= View::e($amsva_values['amsva_mail_from']) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="amsva_mail_name">Sender name</label><input class="form-control" id="amsva_mail_name" name="amsva_mail_name" required maxlength="120" value="<?= View::e($amsva_values['amsva_mail_name']) ?>"></div>
        </div></section>
        <section class="amsva-install-section"><h2 class="h5">Administrator account</h2><div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="amsva_admin_name">Name</label><input class="form-control" id="amsva_admin_name" name="amsva_admin_name" required maxlength="120" value="<?= View::e($amsva_values['amsva_admin_name']) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="amsva_admin_email">Email</label><input class="form-control" type="email" id="amsva_admin_email" name="amsva_admin_email" required value="<?= View::e($amsva_values['amsva_admin_email']) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="amsva_admin_password">Password</label><input class="form-control" type="password" id="amsva_admin_password" name="amsva_admin_password" required minlength="12" maxlength="72" autocomplete="new-password"><div class="form-text">At least 12 characters; maximum 72 bytes.</div></div>
            <div class="col-md-6"><label class="form-label" for="amsva_admin_confirmation">Confirm password</label><input class="form-control" type="password" id="amsva_admin_confirmation" name="amsva_admin_confirmation" required minlength="12" maxlength="72" autocomplete="new-password"></div>
        </div></section>
        <?php if ($amsva_installed): ?><div class="form-check mt-4"><input class="form-check-input" type="checkbox" name="amsva_reset" id="amsva_reset" value="1" required><label class="form-check-label" for="amsva_reset">Drop Marketplace tables and reinstall (irreversible)</label></div><?php endif; ?>
        <div class="mt-4"><button type="submit" class="btn btn-primary amsva-install-btn px-4"><?= $amsva_installed ? 'Reset and install' : 'Install now' ?></button></div>
    </form>
    <?php endif; ?>
    <?php if ($amsva_ran || $amsva_installed): ?><div class="d-flex gap-3 mt-4"><a href="<?= View::e(Helper::url('/')) ?>">Storefront</a><a href="<?= View::e(Helper::url('/admin')) ?>">Admin panel</a></div><?php endif; ?>
</div></div></div>
<script>
    const amsva_driver = document.getElementById('amsva_driver');
    if (amsva_driver) {
        const amsva_update_database_fields = () => {
            document.querySelectorAll('[data-amsva-db]').forEach((amsva_field) => {
                amsva_field.hidden = amsva_field.dataset.amsvaDb !== amsva_driver.value;
            });
        };
        amsva_driver.addEventListener('change', amsva_update_database_fields);
        amsva_update_database_fields();
    }
</script>
</body>
</html>
