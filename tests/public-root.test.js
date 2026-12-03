// Structural checks; these do not validate web-server access controls.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const root = path.resolve(__dirname, '..');
const publicRoot = path.join(root, 'public');
assert.equal(fs.realpathSync(path.join(publicRoot, 'assets')), fs.realpathSync(path.join(root, 'assets')));
assert.equal(fs.realpathSync(path.join(publicRoot, 'storage', 'uploads')), fs.realpathSync(path.join(root, 'storage', 'uploads')));
assert.deepEqual(fs.readdirSync(publicRoot).sort(), ['.htaccess', 'assets', 'index.php', 'install.php', 'storage']);
for (const file of ['index.php', 'install.php']) {
  assert.match(fs.readFileSync(path.join(publicRoot, file), 'utf8'), /require dirname\(__DIR__\)/);
}
assert.ok(fs.existsSync(path.join(publicRoot, 'assets', 'css', 'shop.css')));
console.log('Public-root entry points and asset links are present.');
