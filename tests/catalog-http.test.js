// DESTRUCTIVE test: only run against a disposable installed copy with catalog upgrade complete.
// node tests/catalog-http.test.js http://127.0.0.1:8089/ --disposable admin@example.com password
const amsva_assert = require('node:assert/strict');
const amsva_fs = require('node:fs');
const [amsva_url, amsva_flag, amsva_email, amsva_password] = process.argv.slice(2);
if (!amsva_url || amsva_flag !== '--disposable' || !amsva_email || !amsva_password) {
    console.error('Use a disposable installed store: URL --disposable admin-email admin-password');
    process.exit(1);
}
const amsva_base = new URL(amsva_url.endsWith('/') ? amsva_url : amsva_url + '/');
const amsva_image = amsva_fs.readFileSync(__dirname + '/../assets/img/placeholder.png');
let amsva_cookie = '';
let amsva_token = '';
async function amsva_fetch(amsva_path, amsva_options = {}) {
    const amsva_headers = { ...(amsva_options.headers || {}), ...(amsva_cookie ? { Cookie: amsva_cookie } : {}) };
    const amsva_response = await fetch(new URL(amsva_path.replace(/^\//, ''), amsva_base), { ...amsva_options, headers: amsva_headers, redirect: 'manual' });
    const amsva_set = amsva_response.headers.getSetCookie();
    if (amsva_set.length) { amsva_cookie = amsva_set[0].split(';')[0]; }
    return amsva_response;
}
async function amsva_form(amsva_path, amsva_fields, amsva_images = []) {
    const amsva_data = new FormData();
    amsva_data.append('_token', amsva_token);
    for (const [amsva_key, amsva_value] of Object.entries(amsva_fields)) { amsva_data.append(amsva_key, amsva_value); }
    for (const [amsva_key, amsva_bytes] of amsva_images) { amsva_data.append(amsva_key, new Blob([amsva_bytes], { type: 'image/png' }), 'test.png'); }
    return amsva_fetch(amsva_path, { method: 'POST', body: amsva_data });
}
async function amsva_run() {
    let amsva_page = await amsva_fetch('admin/login');
    let amsva_html = await amsva_page.text();
    amsva_token = /name="amsva-csrf-token" content="([^"]+)"/.exec(amsva_html)[1];
    amsva_page = await amsva_form('admin/login', { email: amsva_email, password: amsva_password });
    amsva_assert.equal(amsva_page.status, 302);
    amsva_page = await amsva_fetch('admin/catalog/brands');
    amsva_html = await amsva_page.text();
    amsva_assert.equal(amsva_page.status, 200);
    amsva_assert.ok(!amsva_html.includes('Upgrade catalog'), 'Upgrade catalog first');
    amsva_token = /name="amsva-csrf-token" content="([^"]+)"/.exec(amsva_html)[1];
    const amsva_suffix = Date.now().toString(36);
    const amsva_name = 'Test Brand ' + amsva_suffix;
    amsva_page = await amsva_form('admin/catalog/brands/create', { name: amsva_name }, [['image', amsva_image]]);
    amsva_assert.match(amsva_page.headers.get('location') || '', /brands\/edit\/\d+/);
    const amsva_brand_id = /edit\/(\d+)/.exec(amsva_page.headers.get('location'))[1];
    amsva_page = await amsva_fetch('admin/catalog/brands/edit/' + amsva_brand_id);
    amsva_html = await amsva_page.text();
    amsva_assert.match(amsva_html, new RegExp('assets/img/brands/test-brand-' + amsva_suffix + '\\.png'));
    const amsva_images = Array.from({ length: 20 }, () => ['images[]', amsva_image]);
    amsva_page = await amsva_form('admin/catalog/products/create', { name: 'Catalog Test ' + amsva_suffix, price: '25', brand_id: amsva_brand_id, status: '1', visible_individually: '1', sku: 'FORGED' }, amsva_images);
    amsva_assert.match(amsva_page.headers.get('location') || '', /products\/edit\/\d+/);
    const amsva_product_path = amsva_page.headers.get('location');
    amsva_page = await amsva_fetch(amsva_product_path);
    amsva_html = await amsva_page.text();
    const amsva_sku = /AMSVA-[A-F0-9]{16}/.exec(amsva_html);
    amsva_assert.ok(amsva_sku && !amsva_html.includes('FORGED'));
    amsva_assert.equal((amsva_html.match(/title="Remove"/g) || []).length, 20);
    amsva_assert.ok(amsva_html.includes('assets/img/products/' + amsva_sku[0] + '/'));
    const amsva_image_url = /src="([^\"]*assets\/img\/products\/[^\"]+\.png)"/.exec(amsva_html)[1];
    amsva_assert.equal((await amsva_fetch(amsva_image_url)).status, 200, 'Product image should be publicly readable');
    amsva_page = await amsva_fetch('catalog-test-' + amsva_suffix);
    amsva_html = await amsva_page.text();
    amsva_assert.equal(amsva_page.status, 200);
    amsva_assert.ok(amsva_html.includes('Brand: ' + amsva_name), 'The product page should show its assigned brand');
    amsva_page = await amsva_form(amsva_product_path, { name: 'Catalog Test ' + amsva_suffix, price: '25', brand_id: amsva_brand_id }, [['images[]', amsva_image]]);
    amsva_assert.equal(amsva_page.status, 302);
    amsva_page = await amsva_fetch(amsva_product_path);
    amsva_html = await amsva_page.text();
    amsva_assert.ok(amsva_html.includes('A product may have at most 20 images'));
    amsva_assert.equal((amsva_html.match(/title="Remove"/g) || []).length, 20);
    amsva_page = await amsva_form('admin/catalog/categories/create', { name: 'Test Category ' + amsva_suffix, slug: 'test-category-' + amsva_suffix }, [['image', amsva_image]]);
    amsva_assert.equal(amsva_page.status, 302);
    amsva_page = await amsva_fetch('admin/catalog/categories');
    amsva_html = await amsva_page.text();
    amsva_assert.ok(amsva_html.includes('assets/img/categories/test-category-' + amsva_suffix + '/'));
    const amsva_large = new Uint8Array(2097152);
    amsva_large.set(amsva_image);
    amsva_page = await amsva_form('admin/catalog/brands/create', { name: 'Oversize ' + amsva_suffix }, [['image', amsva_large]]);
    amsva_assert.match(amsva_page.headers.get('location') || '', /brands\/create/);
    amsva_page = await amsva_fetch('admin/catalog/brands/create');
    amsva_html = await amsva_page.text();
    amsva_assert.ok(amsva_html.includes('Each image must be smaller than 2 MB'));
    console.log('Catalog HTTP brand, category, SKU, 20-image and 2 MB checks passed.');
}
amsva_run().catch((amsva_error) => { console.error(amsva_error); process.exitCode = 1; });
