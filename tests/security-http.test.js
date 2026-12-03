// Run only on a disposable installed site using log mail transport.
const assert = require('node:assert/strict');
const base = process.argv[2];
if (!base) throw Error('Pass a disposable installed site URL');
const url = p => new URL(p.replace(/^\//, ''), base.endsWith('/') ? base : base + '/');
(async () => {
  let response = await fetch(url('customer/forgot-password'));
  assert.equal(response.status, 200);
  assert.match(response.headers.get('cache-control'), /no-store/);
  const cookie = (response.headers.get('set-cookie') || '').split(';')[0];
  const html = await response.text();
  const token = html.match(/name="_token" value="([^"]+)"/)[1];
  const post = data => fetch(url('customer/forgot-password'), {method:'POST', redirect:'manual', headers:{cookie,'content-type':'application/x-www-form-urlencoded'}, body:new URLSearchParams(data)});
  response = await post({_token:'bad',email:'nimal@example.com'}); assert.equal(response.status,419);
  for (let i=0; i<8; i++) {
    response = await post({_token:token,email:'nimal@example.com'});
    assert.equal(response.status,302);
  }
  response = await post({_token:token,email:'nimal@example.com'});
  assert.equal(response.status,429); assert.ok(response.headers.get('retry-after'));
  response = await fetch(url('customer/forgot-password'), {headers:{cookie}});
  const body = await response.text();
  assert.ok(!body.includes('/customer/reset-password/'), 'Recovery token must not be shown on the page');
  response = await fetch(url('customer/reset-password/' + 'a'.repeat(64)), {redirect:'manual'});
  assert.equal(response.status,302); assert.match(response.headers.get('referrer-policy'), /no-referrer/);
  console.log('Recovery page, no-store, CSRF and throttling HTTP checks passed.');
})().catch(error => {console.error(error); process.exitCode=1;});
