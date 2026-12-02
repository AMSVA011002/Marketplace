// Optional browser integration test against a seeded, installed storefront.
// Set NODE_PATH to an external puppeteer-core installation and CHROME_PATH to Chromium.
const assert = require('node:assert/strict');
const puppeteer = require('puppeteer-core');
const base = process.argv[2];
const categoryPath = process.argv[3];
if (!base || !categoryPath || !process.env.CHROME_PATH) throw Error('Provide storefront URL, a category path with products, and CHROME_PATH');
const root = new URL(base.endsWith('/') ? base : base + '/');
const wait = ms => new Promise(resolve => setTimeout(resolve, ms));

async function main() {
    const browser = await puppeteer.launch({executablePath: process.env.CHROME_PATH, headless: true, args: ['--no-sandbox', '--disable-setuid-sandbox']});
    try {
        const page = await browser.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        for (const route of ['', categoryPath.replace(/^\//, '') + (categoryPath.includes('?') ? '&' : '?') + 'mode=list']) {
            for (const width of [1440, 1024, 768, 600, 375, 320]) {
                await page.setViewport({width, height: 900});
                await page.goto(new URL(route, root).href, {waitUntil: 'networkidle0'});
                const state = await page.evaluate(async () => {
                    const cats = [...document.querySelectorAll('.amsva-cat-card-media img')];
                    const products = [...document.querySelectorAll('.amsva-product-image img')];
                    const image = (w, h) => 'data:image/svg+xml,' + encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}"><rect width="100%" height="100%" fill="red"/></svg>`);
                    [...cats, ...products].forEach((img, i) => { img.loading = 'eager'; img.src = i % 2 ? image(100, 400) : image(400, 100); });
                    await Promise.all([...cats, ...products].map(img => img.decode()));
                    const inspect = img => {
                        const r = img.getBoundingClientRect();
                        const parent = img.parentElement.getBoundingClientRect();
                        return {fit: getComputedStyle(img).objectFit, transform: getComputedStyle(img).transform, width: r.width, height: r.height,
                            fitsBox: r.left >= parent.left - 1 && r.right <= parent.right + 1 && r.top >= parent.top - 1 && r.bottom <= parent.bottom + 1};
                    };
                    const overlays = products.map(img => {
                        const r = img.getBoundingClientRect();
                        return [...img.closest('.amsva-product-media').querySelectorAll('.amsva-product-badges, .amsva-product-actions, .amsva-product-rating')].filter(el => el.getBoundingClientRect().width > 0).map(el => {
                            const s = el.getBoundingClientRect();
                            return {overlap: s.left < r.right && s.right > r.left && s.top < r.bottom && s.bottom > r.top, visible: getComputedStyle(el).visibility !== 'hidden' && +getComputedStyle(el).opacity !== 0};
                        });
                    });
                    return {cats: cats.map(inspect), products: products.map(inspect), overlays, scroll: document.documentElement.scrollWidth, viewport: document.documentElement.clientWidth};
                });
                if (!route) assert.ok(state.cats.length, 'Seed at least one category');
                assert.ok(state.products.length, 'Seed at least one product in the selected page');
                for (const img of [...state.cats, ...state.products]) {
                    assert.equal(img.fit, 'contain', `Image must not be cropped at ${width}px`);
                    assert.equal(img.transform, 'none', 'Images should not zoom and crop');
                    assert.ok(img.width > 0 && img.height > 0 && img.fitsBox, `Image should fit its card at ${width}px`);
                }
                if (width < 768) for (const controls of state.overlays) for (const control of controls) {
                    assert.equal(control.overlap, false, 'Mobile controls must not obscure images');
                    assert.ok(control.visible, 'Mobile controls must remain visible');
                }
                assert.equal(state.scroll, state.viewport, `Unexpected horizontal page scroll at ${width}px`);
                if (width === 1440) {
                    await page.hover('.amsva-product-card');
                    await wait(300);
                    assert.equal(await page.$eval('.amsva-product-image img', img => getComputedStyle(img).transform), 'none', 'Hover must not crop the product image');
                    if (!route) {
                        await page.hover('.amsva-cat-card');
                        await wait(300);
                        assert.equal(await page.$eval('.amsva-cat-card img', img => getComputedStyle(img).transform), 'none', 'Hover must not crop the category image');
                    }
                }
            }
        }
        assert.deepEqual(errors, []);
        console.log('Responsive storefront card image browser tests passed');
    } finally { await browser.close(); }
}
main().catch(error => { console.error(error); process.exitCode = 1; });
