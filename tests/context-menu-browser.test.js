// Run on a disposable installed site: NODE_PATH=<node_modules> CHROME_PATH=<chromium>
// node tests/context-menu-browser.test.js <base-url> <admin-email> <admin-password>
const assert = require('node:assert/strict');
const puppeteer = require('puppeteer-core');
const [base, email, password] = process.argv.slice(2);
if (!base || !email || !password || !process.env.CHROME_PATH) throw Error('Provide the disposable site URL, admin credentials and CHROME_PATH');
const url = path => new URL(path.replace(/^\//, ''), base.endsWith('/') ? base : base + '/').href;

async function check(page, path, expectedStatus = 200) {
    const response = await page.goto(url(path), {waitUntil: 'domcontentloaded'});
    assert.equal(response.status(), expectedStatus, path);
    assert.ok(await page.$('script[src*="js/context-menu.js"]'), `Shared context menu script missing on ${path}`);
    const canceled = await page.evaluate(() => {
        const input = document.createElement('input');
        const dynamic = document.createElement('div');
        document.body.append(input, dynamic);
        const result = [document.body, input, dynamic].map(target => {
            const event = new MouseEvent('contextmenu', {bubbles: true, cancelable: true, button: 2});
            return !target.dispatchEvent(event) && event.defaultPrevented;
        });
        input.remove(); dynamic.remove();
        return result;
    });
    assert.deepEqual(canceled, [true, true, true], `Context menu should be canceled on ${path}`);
    // Exercise an actual right-click as well as a primary click and keyboard input.
    await page.evaluate(() => {
        const input = document.createElement('input');
        input.id = 'context-menu-test-input';
        input.style.cssText = 'position:fixed;top:20px;left:20px;z-index:999999;width:150px;height:30px';
        document.body.appendChild(input);
        window.contextMenuObserved = false;
        window.addEventListener('contextmenu', event => { window.contextMenuObserved = event.defaultPrevented; }, {once: true});
    });
    await page.click('#context-menu-test-input', {button: 'right'});
    assert.equal(await page.evaluate(() => window.contextMenuObserved), true, `Right-click not canceled on ${path}`);
    await page.click('#context-menu-test-input');
    await page.keyboard.type('normal typing');
    assert.equal(await page.$eval('#context-menu-test-input', el => el.value), 'normal typing', `Normal input broken on ${path}`);
}

(async () => {
    const browser = await puppeteer.launch({executablePath: process.env.CHROME_PATH, headless: true, args: ['--no-sandbox', '--disable-setuid-sandbox']});
    try {
        const page = await browser.newPage();
        await check(page, '');
        await check(page, 'customer/login');
        await check(page, 'nonexistent-context-menu-test', 404);
        await check(page, 'install.php');
        await check(page, 'admin/login');
        await page.type('input[name="email"]', email);
        await page.type('input[name="password"]', password);
        await Promise.all([page.waitForNavigation({waitUntil: 'domcontentloaded'}), page.click('button[type="submit"]')]);
        assert.match(page.url(), /admin\/(dashboard)?$/);
        await check(page, 'admin/dashboard');
        console.log('Context menu disabled across storefront, errors, installer and admin; normal interaction preserved.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
