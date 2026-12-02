// Verify the vendored icon font URLs and every layout that loads them.
const amsva_assert = require('node:assert/strict');
const amsva_fs = require('node:fs');
const amsva_path = require('node:path');

const amsva_root = amsva_path.resolve(__dirname, '..');
const amsva_css_path = amsva_path.join(amsva_root, 'assets/vendor/bootstrap-icons/css/bootstrap-icons.min.css');
const amsva_css = amsva_fs.readFileSync(amsva_css_path, 'utf8');
const amsva_font_urls = [...amsva_css.matchAll(/url\(["']?([^"')]+\.woff2?(?:\?[^"')]+)?)["']?\)/g)];
amsva_assert.equal(amsva_font_urls.length, 2, 'Expected both WOFF2 and WOFF font URLs');
for (const amsva_match of amsva_font_urls) {
    const amsva_url = amsva_match[1].split('?')[0];
    const amsva_file = amsva_path.resolve(amsva_path.dirname(amsva_css_path), amsva_url);
    amsva_assert.ok(amsva_fs.existsSync(amsva_file), `Font URL does not resolve: ${amsva_url}`);
    const amsva_signature = amsva_fs.readFileSync(amsva_file).subarray(0, 4).toString('ascii');
    amsva_assert.equal(amsva_signature, amsva_file.endsWith('.woff2') ? 'wOF2' : 'wOFF', `Invalid font: ${amsva_url}`);
}
for (const amsva_layout of ['views/shop/layouts/master.php', 'views/admin/layouts/master.php', 'views/admin/layouts/blank.php']) {
    const amsva_content = amsva_fs.readFileSync(amsva_path.join(amsva_root, amsva_layout), 'utf8');
    amsva_assert.ok(amsva_content.includes('vendor/bootstrap-icons/css/bootstrap-icons.min.css?v=1.13.2-amsva1'), `Missing updated stylesheet: ${amsva_layout}`);
}
const amsva_icon_classes = new Set([...amsva_css.matchAll(/\.(bi-[\w-]+)::before/g)].map((amsva_match) => amsva_match[1]));
function amsva_check_icons(amsva_directory) {
    for (const amsva_entry of amsva_fs.readdirSync(amsva_directory, { withFileTypes: true })) {
        const amsva_file = amsva_path.join(amsva_directory, amsva_entry.name);
        if (amsva_entry.isDirectory()) {
            amsva_check_icons(amsva_file);
        } else if (amsva_entry.name.endsWith('.php')) {
            const amsva_content = amsva_fs.readFileSync(amsva_file, 'utf8');
            for (const amsva_match of amsva_content.matchAll(/\bbi-[a-z0-9]+(?:-[a-z0-9]+)*\b/g)) {
                amsva_assert.ok(amsva_icon_classes.has(amsva_match[0]), `Unknown icon ${amsva_match[0]} in ${amsva_file}`);
            }
        }
    }
}
for (const amsva_directory of ['views', 'app']) {
    amsva_check_icons(amsva_path.join(amsva_root, amsva_directory));
}
console.log('Bootstrap icon fonts, layout links and icon names are valid.');
