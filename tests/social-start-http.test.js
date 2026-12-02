// Checks configured OAuth initiation without contacting a provider. Use ONLY a
// disposable site configured with fake credentials and a fake HTTPS base URL.
const assert = require('node:assert/strict');
const [base, callbackBase] = process.argv.slice(2);
if (!base || !callbackBase) throw Error('Provide a disposable site URL and its configured fake HTTPS callback base');
const root = new URL(base.endsWith('/') ? base : base + '/');
const expectedBase = callbackBase.replace(/\/$/, '');
async function main() {
    for (const [provider, host, pathname] of [
        ['google', 'accounts.google.com', '/o/oauth2/v2/auth'],
        ['facebook', 'www.facebook.com', '/v25.0/dialog/oauth'],
        ['x', 'x.com', '/i/oauth2/authorize'],
    ]) {
        const login = await fetch(new URL('customer/login', root));
        assert.equal(login.status, 200);
        const html = await login.text();
        const setCookie = login.headers.get('set-cookie') || '';
        assert.match(setCookie, /;\s*secure/i, 'Configured HTTPS callbacks require a Secure session cookie');
        const cookie = setCookie.split(';')[0];
        const token = html.match(/name="_token" value="([^"]+)"/)[1];
        const form = html.match(new RegExp(`<form method="post" action="[^"]*customer/social/${provider}/start">([\\s\\S]*?)</form>`));
        assert.ok(form && !/\sdisabled(?:\s|>)/.test(form[1]), `${provider} should be enabled`);
        assert.ok(!html.includes('fake-client-secret'), 'Client secrets must never appear in HTML');
        const response = await fetch(new URL(`customer/social/${provider}/start`, root), {method:'POST', redirect:'manual', headers:{cookie, 'content-type':'application/x-www-form-urlencoded'}, body:new URLSearchParams({_token:token})});
        assert.equal(response.status, 302, `${provider} should redirect to its provider`);
        const location = new URL(response.headers.get('location'));
        assert.equal(location.protocol, 'https:');
        assert.equal(location.hostname, host);
        assert.equal(location.pathname, pathname);
        assert.equal(location.searchParams.get('redirect_uri'), `${expectedBase}/customer/social/${provider}/callback`);
        assert.equal(location.searchParams.get('response_type'), 'code');
        assert.ok(location.searchParams.get('state')?.length >= 40);
        assert.ok(!location.href.includes('fake-client-secret'));
        if (provider !== 'facebook') {
            assert.equal(location.searchParams.get('code_challenge_method'), 'S256');
            assert.ok(location.searchParams.get('code_challenge')?.length >= 40);
        }
        const rejected = await fetch(new URL(`customer/social/${provider}/callback?state=invalid&code=test`, root), {redirect:'manual', headers:{cookie}});
        assert.equal(rejected.status, 302, 'Invalid state must not authenticate');
        assert.ok(rejected.headers.get('location').endsWith('/customer/login'));
        const replay = await fetch(new URL(`customer/social/${provider}/callback?state=${encodeURIComponent(location.searchParams.get('state'))}&code=test`, root), {redirect:'manual', headers:{cookie}});
        assert.equal(replay.status, 302, 'A consumed flow must not be reusable');
        assert.ok(replay.headers.get('location').endsWith('/customer/login'));
    }
    console.log('Configured social OAuth initiation and invalid-state checks passed.');
}
main().catch(error => { console.error(error); process.exitCode = 1; });
