// Disposable site with fake social credentials only: node tests/social-diagnostics-http.test.js <url> <admin-email> <admin-password> <finance-email> <finance-password>
const assert = require('node:assert/strict');
const [base, adminEmail, adminPassword, financeEmail, financePassword] = process.argv.slice(2);
if (!financePassword) throw Error('Provide a disposable site and admin and finance credentials');
const url = path => new URL(path, base.endsWith('/') ? base : base + '/');
class Browser {
    cookie = '';
    async request(path, options = {}) {
        const response = await fetch(url(path), {redirect: 'manual', ...options, headers: {...options.headers, cookie: this.cookie}});
        const cookie = response.headers.get('set-cookie');
        if (cookie) this.cookie = cookie.split(';')[0];
        return response;
    }
    async login(email, password) {
        const page = await this.request('admin/login');
        const html = await page.text();
        const token = html.match(/name="_token" value="([^"]+)"/)[1];
        const response = await this.request('admin/login', {method: 'POST', headers: {'content-type': 'application/x-www-form-urlencoded'}, body: new URLSearchParams({_token: token, email, password})});
        assert.equal(response.status, 302);
        assert.ok(!response.headers.get('location').includes('/login'), 'Login failed');
    }
}
(async () => {
    let browser = new Browser();
    let response = await browser.request('admin/user/account');
    assert.equal(response.status, 302, 'Unauthenticated diagnostics are unavailable');
    await browser.login(adminEmail, adminPassword);
    response = await browser.request('admin/user/account');
    assert.equal(response.status, 200);
    const html = await response.text();
    assert.match(html, /Customer social sign-in setup/);
    assert.match(html, /PHP cURL:/);
    assert.match(html, /Social database prerequisites:.*Present/s);
    for (const name of ['Google', 'Facebook', 'X']) assert.ok(html.includes(name + ':'), name);
    assert.ok(!html.includes('fake-client-secret') && !html.includes('fake-client-id'), 'No OAuth credentials in page');
    assert.match(response.headers.get('cache-control') || '', /no-store/i);
    browser = new Browser();
    await browser.login(financeEmail, financePassword);
    response = await browser.request('admin/user/account');
    assert.equal(response.status, 200);
    assert.ok(!(await response.text()).includes('Customer social sign-in setup'), 'Finance users cannot see diagnostic panel');
    console.log('Social diagnostics restricted to full administrators; credentials not displayed.');
})().catch(error => { console.error(error); process.exitCode = 1; });
