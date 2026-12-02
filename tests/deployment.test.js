// Non-destructive smoke test for a fresh, disposable deployment. Run with:
// node tests/deployment.test.js http://127.0.0.1:8083/
const amsva_assert = require('node:assert/strict');
const amsva_base = process.argv[2];
if (!amsva_base) {
    console.error('Provide the URL of a fresh, uninstalled test site; do not use a live store.');
    process.exit(1);
}

async function amsva_run() {
    const amsva_url = new URL(amsva_base.endsWith('/') ? amsva_base : `${amsva_base}/`);
    const amsva_home = await fetch(amsva_url, { redirect: 'manual' });
    amsva_assert.equal(amsva_home.status, 302, 'A fresh site should redirect to its installer');
    amsva_assert.equal(new URL(amsva_home.headers.get('location'), amsva_url).href, new URL('install.php', amsva_url).href);

    const amsva_installer = await fetch(new URL('install.php', amsva_url));
    const amsva_html = await amsva_installer.text();
    amsva_assert.equal(amsva_installer.status, 200);
    for (const amsva_field of ['_token', 'amsva_store_name', 'amsva_driver', 'amsva_admin_email', 'amsva_admin_password']) {
        amsva_assert.ok(amsva_html.includes(`name="${amsva_field}"`), `Missing installer field: ${amsva_field}`);
    }
    const amsva_cookie = (amsva_installer.headers.get('set-cookie') || '').split(';')[0];
    const amsva_invalid = await fetch(new URL('install.php', amsva_url), {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'Cookie': amsva_cookie },
        body: '_token=invalid',
    });
    amsva_assert.equal(amsva_invalid.status, 419, 'Installation must reject invalid CSRF tokens');
    for (const amsva_path of ['storage/config/settings.php', 'storage/config/social.json', 'tests/social-config.test.php', 'tools/social-check.php']) {
        const amsva_private = await fetch(new URL(amsva_path, amsva_url), { redirect: 'manual' });
        amsva_assert.equal(amsva_private.status, 403, `${amsva_path} must be blocked by the server`);
    }
    console.log('Fresh-deployment redirect, installer, CSRF, and private-storage checks passed.');
}

amsva_run().catch((amsva_error) => { console.error(amsva_error.message); process.exitCode = 1; });
