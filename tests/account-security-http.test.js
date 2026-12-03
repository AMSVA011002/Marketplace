// Destructive: updates a demo customer and registers another on a disposable site.
// node tests/account-security-http.test.js <url> <demo-customer-email> <password> <admin-email> <admin-password>
const assert=require('node:assert/strict');
const [base,email,password,adminEmail,adminPassword]=process.argv.slice(2);
if (!adminPassword) throw Error('Provide disposable URL and demo customer/admin credentials');
const url=p=>new URL(p.replace(/^\//,''),base.endsWith('/')?base:base+'/');
class Browser {
 cookie='';
 async get(p) {const r=await fetch(url(p),{redirect:'manual',headers:{cookie:this.cookie}});const c=r.headers.get('set-cookie');if(c)this.cookie=c.split(';')[0];return r;}
 async post(p,data) {const r=await fetch(url(p),{method:'POST',redirect:'manual',headers:{cookie:this.cookie,'content-type':'application/x-www-form-urlencoded'},body:new URLSearchParams(data)});const c=r.headers.get('set-cookie');if(c)this.cookie=c.split(';')[0];return r;}
}
const token=h=>h.match(/name="_token" value="([^"]+)"/)[1];
(async()=>{
 const user=new Browser();let r=await user.get('customer/login');let csrf=token(await r.text());
 r=await user.post('customer/login',{_token:csrf,email,password});assert.equal(r.status,302);assert.match(r.headers.get('location'),/customer\/account/);
 r=await user.get('customer/account/profile');let html=await r.text();csrf=token(html);
 const profile={_token:csrf,first_name:'Test',last_name:'Customer',email:'changed-security@example.test',phone:'',gender:''};
 r=await user.post('customer/account/profile',profile);assert.equal(r.status,302);
 r=await user.get('customer/account/profile');html=await r.text();assert.ok(!html.includes('changed-security@example.test'),'Email change must require fresh authentication');
 r=await user.post('customer/account/profile',{...profile,current_password:password});assert.equal(r.status,302);
 r=await user.get('customer/account/profile');assert.equal(r.status,302,'Email change invalidates existing session');
 r=await user.get('customer/login');csrf=token(await r.text());r=await user.post('customer/login',{_token:csrf,email:'changed-security@example.test',password});assert.equal(r.status,302);
 r=await user.get('customer/account/profile');html=await r.text();assert.ok(html.includes('changed-security@example.test'),'Valid current password permits email change');
 const attacker=new Browser();r=await attacker.get('customer/register');csrf=token(await r.text());
 r=await attacker.post('customer/register',{_token:csrf,first_name:'=1+2',last_name:'Formula',email:'csv-test@example.test',password:'strongPass12345',password_confirmation:'strongPass12345'});assert.equal(r.status,302);
 const admin=new Browser();r=await admin.get('admin/login');csrf=token(await r.text());r=await admin.post('admin/login',{_token:csrf,email:adminEmail,password:adminPassword});assert.equal(r.status,302);assert.match(r.headers.get('location'),/admin/);
 r=await admin.get('admin/export/customers');assert.equal(r.status,200);let csv=await r.text();assert.ok(csv.includes("'=1+2"),'Formula cells must be neutralized in customer export');
 console.log('Account email reauthentication and CSV formula protection passed.');
})().catch(e=>{console.error(e);process.exitCode=1;});
