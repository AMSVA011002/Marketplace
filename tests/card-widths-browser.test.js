// Optional non-destructive Chromium test for matching category and product card widths.
// Set NODE_PATH to an external puppeteer-core installation and CHROME_PATH to Chromium.
const assert = require('node:assert/strict');
const puppeteer = require('puppeteer-core');
const [base, categoryPath] = process.argv.slice(2);
if (!base || !categoryPath || !process.env.CHROME_PATH) throw Error('Provide storefront URL, category path with products, and CHROME_PATH');
const root = new URL(base.endsWith('/') ? base : base + '/');
const wait = ms => new Promise(resolve => setTimeout(resolve, ms));

async function main() {
    const browser = await puppeteer.launch({executablePath: process.env.CHROME_PATH, headless: true, args: ['--no-sandbox', '--disable-setuid-sandbox']});
    try {
        const page = await browser.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.setViewport({width: 1440, height: 900});
        await page.goto(root.href, {waitUntil: 'networkidle0'});
        assert.ok(await page.$('.amsva-cat-card'), 'Seed categories');
        assert.ok(await page.$('.amsva-carousel-track .amsva-product-card'), 'Seed featured or new products');
        // Probe either side of the category grid's column transitions, resizing without reloading.
        for (const width of [1920, 1440, 1251, 1248, 1200, 1016, 1015, 992, 991, 968, 967, 768, 733, 732, 600, 498, 497, 375, 320]) {
            await page.setViewport({width, height:900});
            await wait(75);
            const state = await page.evaluate(() => {
                const category = document.querySelector('.amsva-cat-card').getBoundingClientRect().width;
                const grid = document.querySelector('.amsva-cat-grid');
                return {category, gap: getComputedStyle(grid).columnGap, products: [...document.querySelectorAll('.amsva-carousel-track')].map(track => ({gap:getComputedStyle(track).columnGap, widths:[...track.children].map(card => card.getBoundingClientRect().width)}))};
            });
            for (const carousel of state.products) {
                assert.equal(carousel.gap, state.gap, `Carousel gap must match category grid at ${width}px`);
                for (const product of carousel.widths) assert.ok(Math.abs(product - state.category) < 1, `Category width ${state.category} != product width ${product} at ${width}px`);
            }
        }
        // Carousel arrows should still move by one newly sized card.
        await page.click('[data-amsva-scroll="next"][data-amsva-target="amsvaFeatured"]');
        await wait(800);
        assert.ok(await page.$eval('#amsvaFeatured .amsva-carousel-track', track => track.scrollLeft > 0), 'Carousel next button should scroll');
        await page.click('[data-amsva-scroll="prev"][data-amsva-target="amsvaFeatured"]');
        await wait(800);
        assert.ok(await page.$eval('#amsvaFeatured .amsva-carousel-track', track => track.scrollLeft < 2), 'Carousel previous button should scroll back');
        for (const width of [1440, 1024, 768, 600, 375, 320]) {
            await page.setViewport({width, height:900});
            await page.goto(new URL(categoryPath.replace(/^\//, ''), root).href, {waitUntil:'networkidle0'});
            const sizes = await page.evaluate(() => {
                const grid = document.querySelector('.amsva-product-grid');
                if (!grid || !grid.querySelector('.amsva-product-card')) return null;
                const probe = document.createElement('div');
                probe.className = 'amsva-cat-grid';
                for (let i = 0; i < 10; i++) { const card = document.createElement('div'); card.className = 'amsva-cat-card'; probe.appendChild(card); }
                grid.after(probe);
                return {category:probe.firstElementChild.getBoundingClientRect().width, product:grid.firstElementChild.getBoundingClientRect().width, catGap:getComputedStyle(probe).columnGap, productGap:getComputedStyle(grid).columnGap};
            });
            assert.ok(sizes, 'Seed products in the chosen category');
            assert.ok(Math.abs(sizes.product - sizes.category) < 1, `Product grid should match category grid sizing at ${width}px`);
            assert.equal(sizes.catGap, sizes.productGap);
        }
        // Explicit list view is intentionally full-width rather than a category-style tile.
        await page.goto(new URL(categoryPath.replace(/^\//, '') + (categoryPath.includes('?') ? '&' : '?') + 'mode=list', root).href, {waitUntil:'networkidle0'});
        assert.ok(await page.$eval('.amsva-product-grid.is-list', grid => Math.abs(grid.clientWidth - grid.firstElementChild.getBoundingClientRect().width) < 1));
        assert.deepEqual(errors, []);
        // Sizing is CSS-driven and still works without JavaScript.
        const noJS = await browser.newPage();
        await noJS.setJavaScriptEnabled(false);
        await noJS.setViewport({width: 1440, height: 900});
        await noJS.goto(root.href, {waitUntil:'networkidle0'});
        const difference = await noJS.evaluate(() => Math.abs(document.querySelector('.amsva-cat-card').getBoundingClientRect().width - document.querySelector('.amsva-carousel-track .amsva-product-card').getBoundingClientRect().width));
        assert.ok(difference < 1, 'Category and product widths should match without JavaScript');
        console.log('Category and product card width browser tests passed');
    } finally { await browser.close(); }
}
main().catch(error => { console.error(error); process.exitCode = 1; });
