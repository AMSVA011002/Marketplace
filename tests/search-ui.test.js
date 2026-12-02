// Optional DOM integration test, against a disposable installed demo site.
// Install jsdom outside the repository, then run e.g.:
// NODE_PATH=/tmp/pw/node_modules node tests/search-ui.test.js http://127.0.0.1:8097/ admin@amsva.test admin123
const assert = require('node:assert/strict');
const fs = require('node:fs');
const {JSDOM, VirtualConsole} = require('jsdom');
const [base, email, password] = process.argv.slice(2);
if (!base || !email || !password) throw Error('Provide disposable site URL and seeded admin credentials');
const root = new URL(base.endsWith('/') ? base : base + '/');
const url = path => new URL(path.replace(/^\//, ''), root);
const wait = ms => new Promise(resolve => setTimeout(resolve, ms));
async function main() {
    let response = await fetch(url('admin/login'));
    let cookie = (response.headers.get('set-cookie') || '').split(';')[0];
    let html = await response.text();
    const token = html.match(/name="_token" value="([^"]+)"/)[1];
    response = await fetch(url('admin/login'), {method:'POST',redirect:'manual',headers:{cookie,'content-type':'application/x-www-form-urlencoded'},body:new URLSearchParams({_token:token,email,password})});
    cookie = (response.headers.get('set-cookie') || '').split(';')[0];
    async function domFor(path, script, useCookie) {
        const response = await fetch(url(path), {headers:useCookie ? {cookie} : {}});
        const html = await response.text();
        const dom = new JSDOM(html, {url:url(path).href, runScripts:'outside-only', virtualConsole:new VirtualConsole()});
        const window = dom.window;
        window.AbortController = global.AbortController;
        window.HTMLElement.prototype.scrollIntoView = function () {};
        // Dashboard charts are not relevant to search and have no canvas in jsdom.
        window.document.querySelectorAll('canvas').forEach(node => node.remove());
        window.fetch = (target, options = {}) => fetch(new URL(target, window.location.href), {...options, headers:{...(options.headers || {}), ...(useCookie ? {cookie} : {})}});
        window.eval(fs.readFileSync(script, 'utf8'));
        return dom;
    }
    let dom = await domFor('customer/login', 'assets/js/shop.js', false);
    let doc = dom.window.document;
    const forms = [...doc.querySelectorAll('[data-amsva-search-suggest]')];
    assert.equal(forms.length, 2);
    for (const form of forms) {
        const input = form.querySelector('input');
        const list = form.querySelector('[role="listbox"]');
        input.focus(); input.value = 'sa'; input.dispatchEvent(new dom.window.Event('input', {bubbles:true}));
        await wait(400); assert.equal(list.hidden, true, 'Short queries must not open suggestions');
        input.value = 'sam'; input.dispatchEvent(new dom.window.Event('input', {bubbles:true}));
        await wait(650); assert.equal(list.hidden, false); assert.ok(list.textContent.includes('Samsung'));
        input.dispatchEvent(new dom.window.KeyboardEvent('keydown', {key:'ArrowDown', bubbles:true}));
        assert.equal(input.getAttribute('aria-expanded'), 'true');
        assert.ok(input.getAttribute('aria-activedescendant'));
        input.dispatchEvent(new dom.window.KeyboardEvent('keydown', {key:'Escape', bubbles:true}));
        assert.equal(list.hidden, true);
        input.value = 'zzzxxyynonexistent'; input.dispatchEvent(new dom.window.Event('input', {bubbles:true}));
        await wait(600); assert.match(list.textContent, /No products found/);
        input.value = ''; input.dispatchEvent(new dom.window.Event('input', {bubbles:true})); assert.equal(list.hidden, true);
    }
    // Delayed and malicious-looking responses must neither overwrite newer results
    // nor be interpreted as HTML or permit external suggestion URLs.
    const desktop = forms[0];
    const searchInput = desktop.querySelector('input');
    const listbox = desktop.querySelector('[role="listbox"]');
    const realFetch = dom.window.fetch;
    dom.window.fetch = (target, options) => {
        const query = new URL(target, dom.window.location.href).searchParams.get('query');
        if (query === 'late') return new Promise(resolve => setTimeout(() => resolve({ok:true, json:async () => ({results:[{name:'Stale result',url:'/product/stale'}]})}), 800));
        if (query === 'malicious') return Promise.resolve({ok:true,json:async () => ({results:[{name:'<img src=x onerror=alert(1)>',sku:'SAFE',url:'/product/safe'},{name:'external',url:'https://example.org/'}]})});
        return realFetch(target, options);
    };
    searchInput.focus(); searchInput.value = 'late'; searchInput.dispatchEvent(new dom.window.Event('input', {bubbles:true}));
    await wait(350);
    searchInput.value = 'sam'; searchInput.dispatchEvent(new dom.window.Event('input', {bubbles:true}));
    await wait(1100);
    assert.ok(listbox.textContent.includes('Samsung') && !listbox.textContent.includes('Stale result'));
    searchInput.value = 'malicious'; searchInput.dispatchEvent(new dom.window.Event('input', {bubbles:true}));
    await wait(500);
    assert.ok(listbox.textContent.includes('<img src=x onerror=alert(1)>'));
    assert.equal(listbox.querySelectorAll('img').length, 0);
    assert.equal(listbox.querySelectorAll('[role="option"]').length, 1);
    dom.window.close();
    dom = await domFor('admin/catalog/products', 'assets/js/admin.js', true);
    doc = dom.window.document;
    let input = doc.querySelector('#amsvaProductSearch');
    input.focus(); input.value = 'samsung'; input.dispatchEvent(new dom.window.Event('input', {bubbles:true}));
    await wait(850);
    assert.ok(doc.querySelector('[data-amsva-live-results]').textContent.includes('Samsung'));
    assert.equal(new URL(dom.window.location.href).searchParams.get('search'), 'samsung');
    assert.equal(doc.querySelector('#amsvaAdminSearch').value, 'samsung');
    assert.ok(doc.querySelector('[data-amsva-live-clear]'), 'Live search should provide a clear link');
    const selectAll = doc.querySelector('[data-amsva-live-results] [data-amsva-select-all]');
    selectAll.checked = true; selectAll.dispatchEvent(new dom.window.Event('change', {bubbles:true}));
    assert.ok([...doc.querySelectorAll('[data-amsva-row-check]')].every(item => item.checked), 'Select all must still work after a table refresh');
    input.value = 'sa'; input.dispatchEvent(new dom.window.Event('input', {bubbles:true}));
    await wait(850); assert.equal(new URL(dom.window.location.href).searchParams.get('search'), null);
    const select = doc.querySelector('#amsvaProductStatus');
    select.value = '0'; select.dispatchEvent(new dom.window.Event('change', {bubbles:true}));
    await wait(850); assert.equal(new URL(dom.window.location.href).searchParams.get('status'), '0');
    dom.window.close();
    for (const [path, id, query, expected] of [
        ['admin/customers/customers', 'amsvaCustomerSearch', 'Nimal Perera', 'Nimal'],
        ['admin/sales/orders', 'amsvaOrderSearch', 'Perera', 'Perera'],
        ['admin/catalog/attributes', 'amsvaResourceSearch', 'color', 'Color']
    ]) {
        dom = await domFor(path, 'assets/js/admin.js', true);
        doc = dom.window.document; input = doc.getElementById(id);
        input.focus(); input.value = query; input.dispatchEvent(new dom.window.Event('input', {bubbles:true}));
        await wait(850);
        assert.ok(doc.querySelector('[data-amsva-live-results]').textContent.includes(expected), path);
        assert.equal(new URL(dom.window.location.href).searchParams.get('search'), query);
        dom.window.close();
    }
    dom = await domFor('admin/dashboard', 'assets/js/admin.js', true);
    doc = dom.window.document; input = doc.getElementById('amsvaAdminSearch');
    input.focus(); input.value = 'samsung'; input.dispatchEvent(new dom.window.Event('input', {bubbles:true}));
    await wait(850);
    const panel = doc.querySelector('[aria-label="Product search results"]');
    assert.ok(panel && panel.querySelector('table') && panel.textContent.includes('Samsung'));
    assert.ok(!panel.querySelector('[role="listbox"]'), 'Admin results should be a table, not a dropdown');
    assert.ok(doc.querySelector('.amsva-page-head'), 'The original dashboard remains in place');
    input.value = 'sa'; input.dispatchEvent(new dom.window.Event('input', {bubbles:true}));
    assert.equal(doc.querySelector('[aria-label="Product search results"]'), null);
    dom.window.close();
    console.log('Desktop/mobile suggestions and live admin table filtering passed (jsdom).');
}
main().catch(error => {console.error(error);process.exitCode=1;});
