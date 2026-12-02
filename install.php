<?php
/**
 * AMSVA Marketplace — Installer.
 *
 * Creates the database schema, seeds the demo catalogue and writes the
 * "installed" marker. Works from the browser and from the command line:
 *
 *     php install.php            # install using config.php
 *     php install.php --reset    # drop every table first
 */

declare(strict_types=1);

require __DIR__ . '/app/Core/Config.php';
require __DIR__ . '/app/Core/Db.php';
require __DIR__ . '/app/Core/Schema.php';
require __DIR__ . '/app/Core/Http.php';
require __DIR__ . '/app/Core/Router.php';
require __DIR__ . '/app/Core/Support.php';
require __DIR__ . '/database/Seed.php';

$amsva_is_cli = PHP_SAPI === 'cli';
$amsva_reset  = $amsva_is_cli && in_array('--reset', $argv ?? [], true);

/* A destructive re-install over HTTP is only possible when explicitly enabled
   in config.php (app.allow_reinstall). The CLI keeps --reset for development. */
$amsva_can_reinstall = $amsva_is_cli || (bool) Config::get('app.allow_reinstall', false);

if (! $amsva_is_cli && $_SERVER['REQUEST_METHOD'] === 'POST' && $amsva_can_reinstall) {
    $amsva_reset = isset($_POST['amsva_reset']);
}

$amsva_driver = (string) Config::get('db.driver', 'sqlite');
$amsva_errors = [];
$amsva_result  = null;
$amsva_ran     = false;

$amsva_requested = $amsva_is_cli || $_SERVER['REQUEST_METHOD'] === 'POST';

if ($amsva_requested && (Config::installed() === false || ($amsva_reset && $amsva_can_reinstall))) {
    try {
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

        $amsva_result = Seed::run();
        $amsva_ran    = true;

        $amsva_marker = rtrim((string) Config::get('paths.storage'), '/') . '/installed';
        file_put_contents($amsva_marker, date('c') . "\n" . $amsva_driver . "\n");
    } catch (Throwable $amsva_throwable) {
        $amsva_errors[] = $amsva_throwable->getMessage();
    }
}

if ($amsva_is_cli) {
    if (count($amsva_errors) > 0) {
        fwrite(STDERR, "INSTALL FAILED\n" . implode("\n", $amsva_errors) . "\n");
        exit(1);
    }

    if (! $amsva_ran) {
        fwrite(STDOUT, "Already installed. Use --reset to reinstall.\n");
        exit(0);
    }

    fwrite(STDOUT, "AMSVA Marketplace installed (" . $amsva_driver . ")\n");
    fwrite(STDOUT, '  products: ' . $amsva_result['products'] . "\n");
    fwrite(STDOUT, '  categories: ' . $amsva_result['categories'] . "\n");
    fwrite(STDOUT, '  customers: ' . $amsva_result['customers'] . "\n");
    fwrite(STDOUT, '  orders: ' . $amsva_result['orders'] . "\n");
    fwrite(STDOUT, "  admin login: admin@amsva.test / admin123\n");
    exit(0);
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Install · AMSVA Marketplace</title>
    <link rel="stylesheet" href="<?= View::e(Helper::asset('vendor/bootstrap/css/bootstrap.min.css')) ?>">
    <style>
        body { background: #F6F2EB; font-family: Poppins, system-ui, sans-serif; }
        .amsva_install_card { max-width: 760px; margin: 56px auto; border: 0; border-radius: 16px; box-shadow: 0 20px 60px rgba(6, 12, 59, .10); }
        .amsva_install_brand { font-weight: 700; color: #060C3B; letter-spacing: .5px; }
        .amsva_install_badge { background: #060C3B; color: #F6F2EB; border-radius: 999px; font-size: 12px; padding: 4px 12px; }
        .amsva_install_btn { background: #060C3B; border-color: #060C3B; border-radius: 10px; padding: 10px 22px; }
        .amsva_install_btn:hover { background: #131b52; border-color: #131b52; }
        .amsva_install_table td { border-color: #e9decc; }
    </style>
</head>
<body>
<div class="container">
    <div class="card amsva_install_card">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex align-items-center justify-content-between mb-4">
                <div class="d-flex align-items-center gap-2">
                    <span class="amsva_install_brand fs-4">AMSVA Marketplace</span>
                </div>
                <span class="amsva_install_badge">Installer</span>
            </div>

            <h1 class="h4 fw-bold mb-1">Set up your store</h1>
            <p class="text-muted mb-4">This creates the database tables and loads the Bagisto-style demo catalogue.</p>

            <?php if (Config::installed() && ! $amsva_ran): ?>
                <div class="alert alert-warning mb-4">
                    The application is already installed.
                    <?php if ($amsva_can_reinstall): ?>
                        Re-running the installer adds tables that are missing; tick <strong>reset</strong> below to
                        drop every table first.
                    <?php else: ?>
                        The installer is locked. To run it again from the browser, set <code>app.allow_reinstall</code>
                        to <code>true</code> in <code>config.php</code> (or run <code>php install.php --reset</code>).
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (count($amsva_errors) > 0): ?>
                <div class="alert alert-danger">
                    <strong>Installation failed.</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($amsva_errors as $amsva_error): ?>
                            <li><?= View::e($amsva_error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($amsva_ran && $amsva_result !== null): ?>
                <div class="alert alert-success mb-4">
                    <strong>Installation complete.</strong> Sign in to the admin panel with
                    <code>admin@amsva.test</code> / <code>admin123</code>.
                </div>
            <?php endif; ?>

            <h2 class="h6 text-uppercase text-muted mb-3">Database</h2>
            <table class="table table-sm amsva_install_table mb-4">
                <tbody>
                    <tr><th class="text-muted fw-normal" style="width:220px">Driver</th><td><?= View::e($amsva_driver) ?></td></tr>
                    <tr><th class="text-muted fw-normal">Database</th><td><?= View::e((string) Config::get('db.database')) ?></td></tr>
                    <tr><th class="text-muted fw-normal">Host</th><td><?= View::e((string) Config::get('db.host')) ?></td></tr>
                    <tr><th class="text-muted fw-normal">PHP version</th><td><?= View::e(PHP_VERSION) ?></td></tr>
                </tbody>
            </table>

            <?php if (! Config::installed() || $amsva_can_reinstall): ?>
            <form method="post" class="d-flex flex-wrap gap-3 align-items-center">
                <?php if (Config::installed()): ?>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="amsva_reset" id="amsva_reset" value="1">
                    <label class="form-check-label" for="amsva_reset">Drop existing tables first (reset)</label>
                </div>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary amsva_install_btn">
                    <?= Config::installed() ? 'Re-run installer' : 'Install now' ?>
                </button>
                <a class="btn btn-link" href="<?= View::e(Helper::url('/')) ?>">Go to storefront</a>
                <a class="btn btn-link" href="<?= View::e(Helper::url('/admin')) ?>">Go to admin panel</a>
            </form>
            <?php else: ?>
            <div class="d-flex flex-wrap gap-3 align-items-center">
                <a class="btn btn-primary amsva_install_btn" href="<?= View::e(Helper::url('/')) ?>">Go to storefront</a>
                <a class="btn btn-link" href="<?= View::e(Helper::url('/admin')) ?>">Go to admin panel</a>
            </div>
            <?php endif; ?>

            <?php if ($amsva_ran && $amsva_result !== null): ?>
                <hr class="my-4">
                <h2 class="h6 text-uppercase text-muted mb-3">Seeded</h2>
                <div class="row g-3">
                    <?php foreach ($amsva_result as $amsva_label => $amsva_count): ?>
                        <div class="col-6 col-md-3">
                            <div class="border rounded-3 p-3 h-100">
                                <div class="text-muted small text-uppercase"><?= View::e($amsva_label) ?></div>
                                <div class="fs-3 fw-bold text-dark"><?= (int) $amsva_count ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
