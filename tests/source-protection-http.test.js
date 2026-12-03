// Non-destructive external checks against a disposable, installed host.
// node tests/source-protection-http.test.js https://example.test/
const assert = require('node:assert/strict');
const base = process.argv[2];
if (!base) throw Error('Provide a disposable installed site URL');
const url = p => new URL(p.replace(/^\//, ''), base.endsWith('/') ? base : base + '/');
(async () => {
  for (const path of ['app/Core/Auth.php','database/schema.php','views/shop/layouts/master.php',
    'config.php','.git/HEAD','.htaccess','storage/config/settings.php', 'storage/config/social.json',
    'storage/database/amsva_marketplace.sqlite','storage/sessions/', 'tests/security.test.php',
    'docs/social-config.example.json','README.md','SECURITY_DETAILS.md',
    'assets/js/shop.js.map', 'assets/img/products/test.php', 'assets/img/products/test.svg', 'storage/uploads/test.php', 'storage/uploads/test.js']) {
    const res = await fetch(url(path), {redirect: 'manual'});
    assert.ok([403,404].includes(res.status), `${path}: expected 403/404, got ${res.status}`);
  }
  const page = await fetch(url('customer/login'), {redirect: 'manual'});
  assert.equal(page.status, 200, 'Storefront PHP must execute');
  const html = await page.text();
  assert.ok(html.includes('name="_token"') && !html.includes('<?php'), 'PHP source must not be served');
  const css = await fetch(url('assets/css/shop.css'));
  assert.equal(css.status, 200, 'Public styles must load');
  assert.match(await css.text(), /amsva-/);
  const js = await fetch(url('assets/js/shop.js'));
  assert.equal(js.status, 200, 'Public scripts must load');
  const img = await fetch(url('assets/img/logo.svg'));
  assert.equal(img.status, 200, 'Public images must load');
  console.log('Source protection and public asset smoke checks passed.');
})().catch(error => {console.error(error);process.exitCode=1;});
