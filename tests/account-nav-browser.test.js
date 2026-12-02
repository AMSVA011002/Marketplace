// Optional non-destructive browser test against a seeded, installed storefront.
// Install puppeteer-core outside the repository; set NODE_PATH and CHROME_PATH.
const assert = require('node:assert/strict');
const puppeteer = require('puppeteer-core');
const [base, email, password] = process.argv.slice(2);
if (!base || !email || !password || !process.env.CHROME_PATH) throw Error('Provide storefront URL, customer email and password, and CHROME_PATH');
const root = new URL(base.endsWith('/') ? base : base + '/');

async function main() {
    const browser = await puppeteer.launch({executablePath:process.env.CHROME_PATH, headless:true, args:['--no-sandbox', '--disable-setuid-sandbox']});
    try {
        const page = await browser.newPage();
        await page.goto(new URL('customer/login', root).href, {waitUntil:'networkidle0'});
        await page.type('input[name="email"]', email);
        await page.type('input[name="password"]', password);
        await Promise.all([page.waitForNavigation({waitUntil:'networkidle0'}), page.click('form[action$="/customer/login"] button[type="submit"]')]);
        assert.ok(await page.$('.amsva-account-nav'), 'Customer login must succeed');
        const cases = [
            ['customer/account', 'Dashboard', true],
            ['customer/account/orders', 'My Orders', true],
            ['customer/account/addresses', 'Address Book', true],
            ['customer/account/addresses/create', 'Address Book', false],
            ['customer/account/reviews', 'My Reviews', true],
            ['customer/account/wishlist', 'Wishlist', true],
            ['customer/account/profile', 'Profile', true],
        ];
        for (const width of [1280, 375]) {
            await page.setViewport({width, height:900});
            for (const [path, label, exact] of cases) {
                await page.goto(new URL(path, root).href, {waitUntil:'networkidle0'});
                const active = await page.$$eval('.amsva-account-nav .amsva-side-nav a.is-active', nodes => nodes.map(node => ({label:node.textContent.trim(), current:node.getAttribute('aria-current'), color:getComputedStyle(node).color, background:getComputedStyle(node).backgroundColor})));
                assert.deepEqual(active.map(item => item.label), [label], `Only ${label} should be selected on ${path} at ${width}px`);
                assert.equal(active[0].current, exact ? 'page' : null);
                assert.equal(active[0].color, 'rgb(255, 255, 255)');
                assert.equal(active[0].background, 'rgb(6, 12, 59)');
                assert.ok(await page.$('.amsva-account-nav form[action$="customer/logout"] button'), 'Sign-out must remain present');
            }
        }
        console.log('Customer account navigation browser tests passed');
    } finally { await browser.close(); }
}
main().catch(error => { console.error(error); process.exitCode = 1; });
