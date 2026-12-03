// Non-destructive smoke test with a pre-created disposable customer.
// node tests/storefront-auth-http.test.js <url> <customer-email> <password>
const assert = require('node:assert/strict');
const [base, email, password] = process.argv.slice(2);
if (!base || !email || !password) throw Error('Pass a disposable installed site URL and test customer credentials');
const url = p => new URL(p.replace(/^\//, ''), base.endsWith('/') ? base : base + '/');
(async () => {
    let res = await fetch(url('customer/login'));
    assert.equal(res.status, 200);
    let cookie = (res.headers.get('set-cookie') || '').split(';')[0];
    let html = await res.text();
    for (const label of ['Google', 'Facebook', 'X']) assert.ok(html.includes(`Continue with ${label}`));
    const stylesheet = html.match(/href="([^"]*css\/shop\.css\?v=\d+)"/);
    assert.ok(stylesheet, 'Storefront stylesheet should have a cache-busting version');
    const css = await (await fetch(new URL(stylesheet[1], base))).text();
    const socialButton = css.match(/\.amsva-social-login-button\s*\{([^}]*)\}/);
    assert.ok(socialButton && /border:\s*0\b/.test(socialButton[1]) && /background:\s*transparent\b/.test(socialButton[1]), 'Social actions should have no button shape');
    assert.match(socialButton[1], /gap:\s*12px/, 'Leave space between icons and labels');
    assert.ok(html.includes('class="amsva-login-wrap"'), 'Login should have its own responsive width');
    assert.match(css, /\.amsva-auth\s*>\s*\.amsva-container\s*\{[^}]*width:\s*100%/, 'Auth flex container must not shrink to content');
    assert.match(css, /\.amsva-login-wrap\s*\{[^}]*max-width:\s*600px/, 'Login card should remain comfortably wide');
    assert.match(css, /\.amsva-auth--login\s+\.form-amsva-control\s*\{[^}]*font-size:\s*16px/, 'Login fields must remain readable');
    for (const logo of ['visa.svg', 'mastercard.svg', 'american-express.svg', 'discover.svg', 'google-pay.svg', 'koko.png', 'payzy.png', 'mintpay.webp']) {
        const image = html.match(new RegExp(`<img[^>]*img/payment/${logo.replace('.', '\\.')}[^>]*>`));
        assert.ok(image, logo);
        assert.match(image[0], /width="42" height="26"/, `${logo} should have compact dimensions`);
    }
    for (const brand of ['facebook', 'x', 'instagram', 'youtube']) {
        assert.match(html, new RegExp(`<img[^>]*img/social/${brand}\\.svg[^>]*width="20" height="20"`), `${brand} footer icon`);
    }
    assert.ok(html.indexOf('amsva-footer-links') < html.indexOf('amsva-footer-connect'));
    assert.ok(!html.includes('customer123') && !html.includes('amsvaRemember'));
    let token = html.match(/name="_token" value="([^"]+)"/)[1];
    const post = (path, data) => fetch(url(path), {method: 'POST', redirect: 'manual', headers: {'content-type': 'application/x-www-form-urlencoded', cookie}, body: new URLSearchParams(data)});
    res = await post('customer/social/google/start', {_token: 'invalid'}); assert.equal(res.status, 419);
    res = await fetch(url('customer/social/google/callback?state=invalid&code=invalid'), {redirect: 'manual', headers: {cookie}}); assert.equal(res.status, 302); assert.ok(res.headers.get('location').endsWith('/customer/login'));
    res = await post('customer/login', {_token: token, email, password});
    assert.equal(res.status, 302); assert.ok(res.headers.get('location').endsWith('/customer/account'));
    cookie = (res.headers.get('set-cookie') || '').split(';')[0];
    res = await fetch(url('customer/account'), {headers: {cookie}}); html = await res.text(); assert.equal(res.status, 200); assert.ok(html.includes('Hello,'));
    console.log('Storefront footer, login, CSRF and callback smoke tests passed.');
})().catch(e => { console.error(e); process.exitCode = 1; });
