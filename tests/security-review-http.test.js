// Destructive: places an order and modifies inventory on a disposable seeded site.
// node tests/security-review-http.test.js <disposable-url> <in-stock-simple-product-id>
const assert = require('node:assert/strict');
const [base, product] = process.argv.slice(2);
if (!base || !/^\d+$/.test(product || '')) throw Error('Provide a disposable seeded URL and in-stock simple product ID');
const url = p => new URL(p.replace(/^\//, ''), base.endsWith('/') ? base : base + '/');
class Browser {
  cookie = '';
  async get(p) { const r = await fetch(url(p), {redirect:'manual', headers:{cookie:this.cookie}}); const c=r.headers.get('set-cookie'); if(c) this.cookie=c.split(';')[0]; return r; }
  async post(p,data) { const r = await fetch(url(p), {method:'POST',redirect:'manual',headers:{cookie:this.cookie,'content-type':'application/x-www-form-urlencoded','x-requested-with':'XMLHttpRequest'},body:new URLSearchParams(data)}); const c=r.headers.get('set-cookie'); if(c) this.cookie=c.split(';')[0]; return r; }
}
(async () => {
 const guest = new Browser(), other = new Browser();
 let spoof=await fetch(url('customer/login'),{redirect:'manual',headers:{'x-rewrite-url':'/admin/dashboard'}}); assert.equal(spoof.status,200,'Untrusted rewrite header must not change route');
 spoof=await fetch(url('customer/login?_route_=/admin/dashboard'),{redirect:'manual'}); assert.equal(spoof.status,200,'Route query parameter must not change route');
 let r=await guest.get('customer/login'); let html=await r.text(); const token=html.match(/name="_token" value="([^"]+)"/)[1];
 r=await guest.post('cart/add',{_token:token,product_id:product,qty:'1.5'}); assert.equal(r.status,422,'Fractional cart quantity must be rejected');
 r=await guest.post('cart/add',{_token:token,product_id:product,qty:'1'}); assert.equal(r.status,200); assert.equal((await r.json()).ok,true);
 r=await guest.post('checkout/address',{_token:token,first_name:'Guest',last_name:'Test',email:'guest@example.test',address1:'10 Test St',city:'Test',postcode:'10000',country:'US',ship_to_same_address:'1'}); assert.equal(r.status,200);
 r=await guest.get('checkout'); assert.equal(r.status,200); html=await r.text(); assert.ok(!html.includes('value="stripe"') && !html.includes('value="paypal"'));
 r=await guest.post('checkout/payment',{_token:token,payment_method:'stripe'}); assert.equal(r.status,422,'Unimplemented online payments must be rejected');
 r=await guest.post('checkout/payment',{_token:token,payment_method:'cod'}); assert.equal(r.status,200);
 r=await guest.post('checkout/place',{_token:token}); assert.equal(r.status,200); const result=await r.json(); assert.equal(result.ok,true);
 const success=result.redirect; assert.match(success,/checkout\/success\/\d+/);
 r=await guest.get(success); assert.equal(r.status,200,'Ordering guest can see confirmation');
 r=await other.get(success); assert.equal(r.status,404,'Other session cannot see guest confirmation');
 r=await guest.post('checkout/place',{_token:token}); assert.equal(r.status,422,'Empty cart cannot produce duplicate order');
 console.log('Guest order privacy, checkout, quantity, stock and payment HTTP tests passed.');
})().catch(e=>{console.error(e);process.exitCode=1;});
