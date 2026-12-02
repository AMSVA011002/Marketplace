// Optional real-browser integration test on an installed, seeded storefront.
// Install puppeteer-core outside this repository and set NODE_PATH and CHROME_PATH.
const assert = require('node:assert/strict');
const puppeteer = require('puppeteer-core');
const url = process.argv[2];
if (!url || !process.env.CHROME_PATH) throw Error('Provide a storefront URL and set CHROME_PATH');
const wait = ms => new Promise(resolve => setTimeout(resolve, ms));

async function main() {
    const browser = await puppeteer.launch({executablePath: process.env.CHROME_PATH, headless: true, args: ['--no-sandbox', '--disable-setuid-sandbox']});
    try {
        const page = await browser.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.setViewport({width: 1440, height: 900});
        await page.goto(url, {waitUntil: 'networkidle0'});
        await wait(200);
        const categories = await page.evaluate(() => {
            const nav = document.querySelector('[data-amsva-priority-nav]');
            return [...nav.querySelectorAll('[data-amsva-nav-item]')].map(item => [...new Set([...item.querySelectorAll('a')].map(a => a.href))].sort());
        });
        assert.ok(categories.length >= 2, 'Seed at least two categories');
        assert.ok(categories.some(links => links.length > 1), 'Seed a category with a child');
        async function check(width) {
            await page.setViewport({width, height: 900});
            await wait(200);
            const state = await page.evaluate(() => {
                const nav = document.querySelector('[data-amsva-priority-nav]');
                const items = [...nav.querySelectorAll('[data-amsva-nav-item]')];
                const groups = [...nav.querySelectorAll('[data-amsva-nav-overflow]')];
                const more = nav.querySelector('[data-amsva-nav-more]');
                const rect = nav.getBoundingClientRect();
                return {width: rect.width, scroll: document.documentElement.scrollWidth, viewport: document.documentElement.clientWidth,
                    visible: items.map(item => !item.hidden), overflow: groups.map(group => !group.hidden), more: !more.hidden,
                    groupLinks: groups.map(group => [...new Set([...group.querySelectorAll('a')].map(a => a.href))].sort()),
                    fits: [...items.filter(item => !item.hidden), ...(!more.hidden ? [more] : [])].every(el => el.getBoundingClientRect().right <= rect.right + 1)};
            });
            assert.equal(state.scroll, state.viewport, `Unexpected horizontal scroll at ${width}px`);
            assert.deepEqual(state.groupLinks, categories, 'More must retain every parent and child URL');
            if (width >= 1200) {
                assert.ok(state.fits, `Categories overflow their allotted space at ${width}px`);
                assert.deepEqual(state.overflow, state.visible.map(value => !value));
                assert.equal(state.more, state.overflow.some(Boolean));
            } else assert.equal(state.width, 0, 'Desktop navigation should give way to the existing drawer');
            return state;
        }
        let sawOverflow = false;
        for (const width of [1920, 1600, 1440, 1280, 1200]) {
            const state = await check(width);
            sawOverflow ||= state.more;
        }
        assert.ok(sawOverflow, 'Seed enough or sufficiently long category names to exercise More');
        await page.click('[data-amsva-nav-more] button');
        assert.equal(await page.$eval('[data-amsva-nav-more] button', el => el.getAttribute('aria-expanded')), 'true');
        assert.ok(await page.$eval('[data-amsva-nav-more] .dropdown-menu', el => el.classList.contains('show')), 'More menu should open');
        const longNameFits = await page.$eval('[data-amsva-nav-overflow]:not([hidden]) a', link => {
            const original = link.textContent;
            link.textContent = 'VeryLongCategoryName'.repeat(20);
            const fits = link.scrollWidth <= link.clientWidth;
            link.textContent = original;
            return fits;
        });
        assert.ok(longNameFits, 'Long category names should wrap inside More');
        // Force enough space, then narrow it again without reloading to exercise ResizeObserver and focus restoration.
        await page.evaluate(() => { document.querySelector('[data-amsva-priority-nav]').style.flex = '0 0 2000px'; });
        await wait(250);
        assert.equal(await page.$eval('[data-amsva-nav-more]', el => el.hidden), true);
        await page.evaluate(() => { document.querySelector('[data-amsva-priority-nav]').style.flex = ''; });
        await wait(250);
        assert.equal(await page.$eval('[data-amsva-nav-more]', el => el.hidden), false);
        await page.click('[data-amsva-nav-more] button');
        await page.$eval('[data-amsva-nav-overflow]:not([hidden]) a', el => el.focus());
        await page.evaluate(() => { document.querySelector('[data-amsva-priority-nav]').style.flex = '0 0 2000px'; });
        await wait(250);
        assert.equal(await page.evaluate(() => document.activeElement.matches('[data-amsva-nav-item] a')), true, 'Focus must not be left in a hidden More menu');
        await page.evaluate(() => { document.querySelector('[data-amsva-priority-nav]').style.flex = ''; });
        for (const width of [1199, 1024, 768, 375]) await check(width);
        assert.equal(await page.$eval('[data-bs-target="#amsvaNavDrawer"]', el => getComputedStyle(el).display !== 'none'), true);
        await page.click('[data-bs-target="#amsvaNavDrawer"]');
        await page.waitForSelector('#amsvaNavDrawer.show');
        assert.equal(await page.$$eval('#amsvaMobileNav .accordion-item', els => els.length), categories.length);
        await page.click('#amsvaMobileNav .accordion-button');
        await page.waitForSelector('#amsvaMobileNav .accordion-collapse.show');
        assert.ok(await page.$eval('#amsvaMobileNav .accordion-collapse.show a', el => !!el.href));
        assert.deepEqual(errors, []);
        console.log('Responsive category navigation browser tests passed');
    } finally { await browser.close(); }
}
main().catch(error => { console.error(error); process.exitCode = 1; });
