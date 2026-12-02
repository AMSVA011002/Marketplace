// Run against a disposable installed site with demo seed data:
// node tests/search-http.test.js http://127.0.0.1:8097/ admin@amsva.test admin123
const assert = require('node:assert/strict');
const [base, email, password] = process.argv.slice(2);
if (!base || !email || !password) throw Error('Provide disposable site URL and seeded admin credentials');
const url = path => new URL(path.replace(/^\//, ''), base.endsWith('/') ? base : base + '/');
(async () => {
    for (const query of ['', 'ab', '🦊🦊', 'x'.repeat(101)]) {
        const response = await fetch(url('search/suggestions?query=' + encodeURIComponent(query)));
        assert.equal(response.status, 200);
        assert.deepEqual((await response.json()).results, [], 'Suggestions require 3–100 characters');
    }
    let response = await fetch(url('search/suggestions?query=samsung'));
    assert.equal(response.status, 200);
    assert.match(response.headers.get('content-type'), /application\/json/);
    const results = (await response.json()).results;
    assert.ok(results.length > 0 && results.length <= 8);
    assert.ok(results.every(item => item.name && item.sku && item.price && item.url.startsWith('/')));
    response = await fetch(url('search/suggestions?query=zzzxxyynonexistent'));
    assert.deepEqual((await response.json()).results, []);
    response = await fetch(url('customer/login'));
    let html = await response.text();
    assert.equal((html.match(/data-amsva-search-suggest/g) || []).length, 2, 'Desktop and mobile search should both have suggestions');
    response = await fetch(url('admin/catalog/products?search=samsung'), {redirect: 'manual'});
    assert.equal(response.status, 302, 'Admin search must remain protected');
    response = await fetch(url('admin/login'));
    let cookie = (response.headers.get('set-cookie') || '').split(';')[0];
    html = await response.text();
    const token = html.match(/name="_token" value="([^"]+)"/)[1];
    response = await fetch(url('admin/login'), {method:'POST', redirect:'manual', headers:{cookie,'content-type':'application/x-www-form-urlencoded'}, body:new URLSearchParams({_token:token,email,password})});
    assert.equal(response.status, 302);
    cookie = (response.headers.get('set-cookie') || '').split(';')[0];
    for (const [path, match] of [
        ['admin/catalog/products?search=samsung', 'Samsung'],
        ['admin/customers/customers?search=Nimal%20Perera', 'Nimal'],
        ['admin/sales/orders?search=Perera', 'Perera'],
        ['admin/catalog/attributes?search=color', 'Color']
    ]) {
        response = await fetch(url(path), {headers:{cookie}});
        html = await response.text();
        assert.equal(response.status, 200, path);
        assert.ok(html.includes('data-amsva-live-results') && html.includes('<table'), path + ' should return table markup');
        assert.ok(html.includes(match), path + ' should contain matching records');
    }
    console.log('Search suggestion endpoint and authenticated admin table searches passed.');
})().catch(error => {console.error(error);process.exitCode=1;});
