// Optional browser test: seeded admin account with finance already initialised.
// Install puppeteer-core outside the repository and set NODE_PATH and CHROME_PATH.
const assert = require('node:assert/strict');
const puppeteer = require('puppeteer-core');
const [base, email, password] = process.argv.slice(2);
if (!base || !email || !password || !process.env.CHROME_PATH) throw Error('Provide storefront URL, admin email and password, and CHROME_PATH');
const root = new URL(base.endsWith('/') ? base : base + '/');

async function main() {
    const browser = await puppeteer.launch({executablePath: process.env.CHROME_PATH, headless: true, args: ['--no-sandbox', '--disable-setuid-sandbox']});
    try {
        const page = await browser.newPage();
        await page.setViewport({width:1280, height:900});
        await page.goto(new URL('admin/login', root).href, {waitUntil:'networkidle0'});
        await page.type('#amsvaAdminEmail', email);
        await page.type('#amsvaAdminPassword', password);
        await Promise.all([page.waitForNavigation({waitUntil:'networkidle0'}), page.click('form button[type="submit"]')]);
        assert.ok(await page.$('.amsva-sidebar'), 'Admin login must succeed');
        for (const [path, label] of [['admin/finance', 'Finance overview'], ['admin/finance/entries', 'Cash & purchases'], ['admin/finance/taxes', 'Taxes'], ['admin/dashboard', 'Dashboard']]) {
            await page.goto(new URL(path, root).href, {waitUntil:'networkidle0'});
            const active = await page.$$eval('.amsva-sidebar-nav .amsva-nav-link.is-active', nodes => nodes.map(node => ({label:node.textContent.trim(), color:getComputedStyle(node).color, background:getComputedStyle(node).backgroundColor, current:node.getAttribute('aria-current')})));
            assert.deepEqual(active.map(item => item.label), [label], `Only ${label} should be highlighted`);
            assert.equal(active[0].color, 'rgb(255, 255, 255)');
            assert.equal(active[0].background, 'rgb(6, 12, 59)');
            assert.equal(active[0].current, 'page');
            const inactive = await page.$eval('.amsva-sidebar-nav a.amsva-nav-link:not(.is-active)', el => getComputedStyle(el).color);
            assert.equal(inactive, 'rgb(75, 85, 99)', 'Inactive links should use the sidebar text color, not the global link color');
        }
        await page.goto(new URL('admin/catalog/products', root).href, {waitUntil:'networkidle0'});
        const catalog = await page.$eval('#amsvaNavCatalog', element => ({shown:element.classList.contains('show'), active:element.querySelector('a.is-active')?.textContent.trim(), color:getComputedStyle(element.querySelector('a.is-active')).color}));
        assert.deepEqual(catalog, {shown:true, active:'Products', color:'rgb(6, 12, 59)'});
        const inactiveSub = await page.$eval('#amsvaNavCatalog a:not(.is-active)', el => getComputedStyle(el).color);
        assert.equal(inactiveSub, 'rgb(107, 114, 128)');
        await page.hover('#amsvaNavCatalog a:not(.is-active)');
        assert.equal(await page.$eval('#amsvaNavCatalog a:not(.is-active)', el => getComputedStyle(el).color), 'rgb(6, 12, 59)');
        console.log('Admin sidebar browser tests passed');
    } finally { await browser.close(); }
}
main().catch(error => { console.error(error); process.exitCode = 1; });
