// Optional non-destructive Chromium layout test on a seeded storefront.
// Install puppeteer-core outside this repository, set NODE_PATH and CHROME_PATH.
const assert = require('node:assert/strict');
const puppeteer = require('puppeteer-core');
const url = process.argv[2];
if (!url || !process.env.CHROME_PATH) throw Error('Provide a storefront URL and set CHROME_PATH');

async function main() {
    const browser = await puppeteer.launch({executablePath:process.env.CHROME_PATH, headless:true, args:['--no-sandbox', '--disable-setuid-sandbox']});
    try {
        const page = await browser.newPage();
        await page.goto(url, {waitUntil:'networkidle0'});
        for (const width of [1440, 1280, 1024, 768, 600, 375, 320]) {
            await page.setViewport({width, height:900});
            const state = await page.evaluate(() => {
                const rect = el => { const r = el.getBoundingClientRect(); return {left:r.left, right:r.right, top:r.top, bottom:r.bottom, width:r.width}; };
                const footer = document.querySelector('.amsva-footer');
                const sections = [...footer.querySelectorAll('.amsva-footer-links section')];
                const connect = footer.querySelector('.amsva-footer-connect');
                return {scroll:document.documentElement.scrollWidth, viewport:document.documentElement.clientWidth,
                    footer:rect(footer), main:rect(footer.querySelector('.amsva-footer-main')), brand:rect(footer.querySelector('.amsva-footer-brand')),
                    nav:rect(footer.querySelector('.amsva-footer-links')), connect:rect(connect), form:rect(connect.querySelector('form')),
                    names:sections.map(el => el.querySelector('h4').textContent.trim()), headings:sections.map(el => rect(el.querySelector('h4'))),
                    linkRects:sections.map(el => [...el.querySelectorAll('li a')].map(rect)),
                    social:footer.querySelectorAll('.amsva-social a img').length, payment:footer.querySelectorAll('.amsva-payment-mark img').length};
            });
            assert.deepEqual(state.names, ['Shop', 'Help', 'Company']);
            assert.equal(state.scroll, state.viewport, `Unexpected horizontal scroll at ${width}px`);
            assert.equal(state.social, 4); assert.equal(state.payment, 8);
            assert.ok(state.connect.top >= state.main.bottom - 1, 'Newsletter and payment marks must follow the link columns');
            assert.ok(Math.abs((state.form.left + state.form.right) / 2 - (state.connect.left + state.connect.right) / 2) < 1, 'Newsletter must stay centered');
            if (width >= 768) {
                assert.ok(state.brand.right <= state.nav.left, 'Brand and navigation must not overlap');
                assert.ok(state.headings.every(heading => Math.abs(heading.top - state.headings[0].top) < 1), 'Desktop link headings must align');
                assert.ok(state.headings[0].left < state.headings[1].left && state.headings[1].left < state.headings[2].left, 'Three link columns must appear beside the brand');
            } else assert.ok(state.nav.top >= state.brand.bottom - 1, 'Small screens should stack navigation after the brand');
            for (const links of state.linkRects) {
                for (let i = 1; i < links.length; i++) assert.ok(links[i].top >= links[i - 1].bottom - 1, 'Links must form vertical lists');
            }
            for (const heading of state.headings) assert.ok(heading.left >= state.footer.left && heading.right <= state.footer.right, 'Column headings must fit in footer');
            if (width === 1280) {
                await page.$eval('.amsva-footer', el => el.scrollIntoView({behavior:'instant'}));
                await page.screenshot({path:'/tmp/footer-layout.png'});
            }
        }
        console.log('Responsive storefront footer browser tests passed');
    } finally { await browser.close(); }
}
main().catch(error => { console.error(error); process.exitCode = 1; });
