// Uses a disposable installed storefront: the cart test adds and removes a product.
// Install puppeteer-core outside the repository and set NODE_PATH and CHROME_PATH.
const assert = require('node:assert/strict');
const puppeteer = require('puppeteer-core');
const [base, categoryPath] = process.argv.slice(2);
if (!base || !categoryPath || !process.env.CHROME_PATH) throw Error('Provide disposable storefront URL, category path with products, and CHROME_PATH');
const root = new URL(base.endsWith('/') ? base : base + '/');

async function main() {
    const browser = await puppeteer.launch({executablePath: process.env.CHROME_PATH, headless: true, args: ['--no-sandbox', '--disable-setuid-sandbox']});
    try {
        const page = await browser.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        for (const width of [1440, 1024, 768, 600, 375, 320]) {
            for (const path of ['', categoryPath.replace(/^\//, '')]) {
                await page.setViewport({width, height: 900});
                await page.goto(new URL(path, root).href, {waitUntil: 'networkidle0'});
                const sections = await page.evaluate(() => [...document.querySelectorAll('.amsva-product-grid, .amsva-carousel-track')].map(section => [...section.querySelectorAll('.amsva-product-card')].map(card => {
                    const media = card.querySelector('.amsva-product-media');
                    const rect = el => { const r = el.getBoundingClientRect(); return {left:r.left, right:r.right, top:r.top, bottom:r.bottom}; };
                    const badges = card.querySelector('.amsva-product-badges');
                    // Add two representative badges if this fixture has none or only one.
                    while (badges.children.length < 2) {
                        const badge = document.createElement('span'); badge.className = 'amsva-badge-new'; badge.textContent = 'Featured'; badges.appendChild(badge);
                    }
                    const actions = [...card.querySelectorAll('.amsva-product-actions button')];
                    const badgeRects = [...badges.children].map(rect);
                    const buttonRects = actions.map(rect);
                    return {width:card.offsetWidth, height:card.offsetHeight, media:rect(media), image:rect(card.querySelector('.amsva-product-image')),
                        badges:badgeRects, actions:buttonRects, visible:actions.every(el => getComputedStyle(el).opacity !== '0' && getComputedStyle(el).display !== 'none')};
                })));
                assert.ok(sections.some(s => s.length > 1), 'Seed at least two products on each tested page');
                for (const cards of sections) {
                    if (!cards.length) continue;
                    for (const card of cards) {
                        assert.ok(Math.abs(card.width - cards[0].width) <= 1 && Math.abs(card.height - cards[0].height) <= 1, `Cards in the same section must have equal dimensions at ${width}px`);
                        assert.equal(card.actions.length, 3); assert.ok(card.visible, 'Wishlist, compare and view must be visible');
                        for (const elements of [card.badges, card.actions]) {
                            assert.ok(elements.every(r => r.left >= card.media.left - 1 && r.right <= card.media.right + 1 && r.top >= card.media.top - 1 && r.bottom <= card.media.bottom + 1), 'Controls and badges must fit inside the image area');
                            assert.ok(elements.every(r => Math.abs(r.top - elements[0].top) <= 1), 'Badges and controls must each form horizontal rows');
                            assert.ok(elements.every(r => r.bottom <= card.image.top + 1 || r.top >= card.image.bottom - 1), 'Controls and badges must not cover the image');
                        }
                    }
                }
            }
        }
        // A clean browser session starts empty. The badge appears immediately on AJAX add,
        // remains after reload, and disappears after the last item is removed and reloaded.
        await page.goto(root.href, {waitUntil: 'networkidle0'});
        assert.ok(await page.$eval('[data-amsva-cart-count]', el => el.hidden && getComputedStyle(el).display === 'none'));
        const forms = await page.$$('[data-amsva-add-to-cart]');
        assert.ok(forms.length >= 2, 'Seed two available simple products');
        const firstId = await forms[0].evaluate(el => el.dataset.amsvaProductId);
        let second = null;
        for (const form of forms.slice(1)) {
            if (await form.evaluate(el => el.dataset.amsvaProductId) !== firstId) { second = form; break; }
        }
        assert.ok(second, 'Seed two different available simple products');
        await forms[0].$('button[type="submit"]').then(button => button.click());
        await page.waitForFunction(() => { const badge = document.querySelector('[data-amsva-cart-count]'); return !badge.hidden && badge.textContent.trim() === '1' && getComputedStyle(badge).display !== 'none'; });
        await second.$('button[type="submit"]').then(button => button.click());
        await page.waitForFunction(() => document.querySelector('[data-amsva-cart-count]').textContent.trim() === '2');
        await page.reload({waitUntil:'networkidle0'});
        assert.equal(await page.$eval('[data-amsva-cart-count]', el => !el.hidden && el.textContent.trim() === '2'), true);
        await page.goto(new URL('cart', root).href, {waitUntil:'networkidle0'});
        page.on('dialog', dialog => dialog.accept());
        // A zero quantity removes a row through the update endpoint as well.
        await page.$eval('[data-amsva-qty]', input => { input.value = '0'; });
        let navigation = page.waitForNavigation({waitUntil:'networkidle0'});
        await page.click('[data-amsva-update-item]');
        await page.waitForFunction(() => document.querySelector('[data-amsva-cart-count]').textContent.trim() === '1');
        await navigation;
        assert.equal(await page.$eval('[data-amsva-cart-count]', el => !el.hidden && el.textContent.trim() === '1'), true);
        navigation = page.waitForNavigation({waitUntil:'networkidle0'});
        await page.click('[data-amsva-remove-item]');
        await page.waitForFunction(() => { const badge = document.querySelector('[data-amsva-cart-count]'); return badge.textContent.trim() === '0' && badge.hidden; });
        await navigation;
        assert.equal(await page.$eval('[data-amsva-cart-count]', el => el.hidden), true);
        assert.ok(await page.$eval('[data-amsva-cart-count]', el => getComputedStyle(el).display === 'none'));
        assert.deepEqual(errors, []);
        console.log('Storefront cart badge and uniform card browser tests passed');
    } finally { await browser.close(); }
}
main().catch(error => { console.error(error); process.exitCode = 1; });
