<?php
/**
 * AMSVA Marketplace — Storefront footer.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_categories
 * @var array  $amsva_child_map
 */

$amsva_footer_links = [
    [
        'title' => 'Shop',
        'links' => array_merge(array_map(static fn ($amsva_category) => [
            'label' => (string) $amsva_category['name'],
            'url'   => '/category/' . $amsva_category['slug'],
        ], array_slice($amsva_categories, 0, 6)), [
            ['label' => 'Search', 'url' => '/search'],
            ['label' => 'Compare', 'url' => '/compare'],
        ]),
    ],
    [
        'title' => 'Help',
        'links' => [
            ['label' => 'Contact Us',        'url' => '/contact-us'],
            ['label' => 'Return Policy',     'url' => '/page/return-policy'],
            ['label' => 'Privacy Policy',    'url' => '/page/privacy-policy'],
            ['label' => 'Terms & Conditions', 'url' => '/page/terms-conditions'],
        ],
    ],
    [
        'title' => 'Company',
        'links' => [
            ['label' => 'About Us',     'url' => '/page/about-us'],
            ['label' => 'My Account',   'url' => '/customer/account'],
            ['label' => 'My Orders',    'url' => '/customer/account/orders'],
            ['label' => 'Address Book', 'url' => '/customer/account/addresses'],
            ['label' => 'Wishlist',     'url' => '/customer/account/wishlist'],
            ['label' => 'Admin Panel',  'url' => '/admin'],
        ],
    ],
];

// Store contact details are optional and must be configured by the merchant.
$amsva_contact_address = trim((string) Config::get('store.contact.address', ''));
$amsva_contact_phone = trim((string) Config::get('store.contact.phone', ''));
$amsva_contact_email = trim((string) Config::get('store.contact.email', ''));
$amsva_phone_link = preg_replace('/[^0-9+]/', '', $amsva_contact_phone) ?? '';
$amsva_valid_phone = preg_match('/^\+?[0-9]{3,20}$/', $amsva_phone_link) === 1;
$amsva_valid_email = filter_var($amsva_contact_email, FILTER_VALIDATE_EMAIL) !== false;
?>
<footer class="amsva-footer">
    <div class="amsva-container">
        <div class="amsva-footer-main">
            <div class="amsva-footer-brand">
                <a class="amsva-logo" href="<?= View::e($amsva_base_url) ?>"><img src="<?= View::e(Helper::asset('img/logo.svg')) ?>" alt="AMSVA Marketplace" width="131" height="29"></a>
                <p>Discover great products, thoughtful service and everyday inspiration at <?= View::e((string) Config::get('app.name', 'AMSVA Marketplace')) ?>.</p>
                <ul class="amsva-footer-contact" aria-label="Store contact information">
                    <?php if ($amsva_contact_address !== ''): ?>
                        <li><i class="bi bi-geo-alt" aria-hidden="true"></i><span><?= View::e($amsva_contact_address) ?></span></li>
                    <?php endif; ?>
                    <?php if ($amsva_contact_phone !== ''): ?>
                        <li><i class="bi bi-telephone" aria-hidden="true"></i><?php if ($amsva_valid_phone): ?><a href="tel:<?= View::e($amsva_phone_link) ?>"><?= View::e($amsva_contact_phone) ?></a><?php else: ?><span><?= View::e($amsva_contact_phone) ?></span><?php endif; ?></li>
                    <?php endif; ?>
                    <?php if ($amsva_contact_email !== ''): ?>
                        <li><i class="bi bi-envelope" aria-hidden="true"></i><?php if ($amsva_valid_email): ?><a href="mailto:<?= View::e($amsva_contact_email) ?>"><?= View::e($amsva_contact_email) ?></a><?php else: ?><span><?= View::e($amsva_contact_email) ?></span><?php endif; ?></li>
                    <?php endif; ?>
                    <?php if ($amsva_contact_address === '' && $amsva_contact_phone === '' && $amsva_contact_email === ''): ?>
                        <li><i class="bi bi-envelope" aria-hidden="true"></i><a href="<?= View::e($amsva_base_url) ?>contact-us">Contact Us</a></li>
                    <?php endif; ?>
                </ul>
                <div class="amsva-social" aria-label="Social media">
                    <a href="#" aria-label="Facebook" class="amsva-social-facebook"><img src="<?= View::e(Helper::asset('img/social/facebook.svg')) ?>" alt="" width="20" height="20"></a>
                    <a href="#" aria-label="X" class="amsva-social-x"><img src="<?= View::e(Helper::asset('img/social/x.svg')) ?>" alt="" width="20" height="20"></a>
                    <a href="#" aria-label="Instagram" class="amsva-social-instagram"><img src="<?= View::e(Helper::asset('img/social/instagram.svg')) ?>" alt="" width="20" height="20"></a>
                    <a href="#" aria-label="YouTube" class="amsva-social-youtube"><img src="<?= View::e(Helper::asset('img/social/youtube.svg')) ?>" alt="" width="20" height="20"></a>
                </div>
            </div>
            <nav class="amsva-footer-links" aria-label="Footer navigation">
                <?php foreach ($amsva_footer_links as $amsva_column): ?>
                    <section><h4><?= View::e($amsva_column['title']) ?></h4><ul>
                        <?php foreach ($amsva_column['links'] as $amsva_link): ?>
                            <li><a href="<?= View::e($amsva_base_url . ltrim($amsva_link['url'], '/')) ?>"><?= View::e($amsva_link['label']) ?></a></li>
                        <?php endforeach; ?>
                    </ul></section>
                <?php endforeach; ?>
            </nav>
        </div>
        <section class="amsva-footer-connect" aria-labelledby="amsvaNewsletterHeading">
            <h4 id="amsvaNewsletterHeading">Stay in the loop</h4>
            <p>Get the latest products and offers straight to your inbox.</p>
            <form class="amsva-newsletter" data-amsva-newsletter>
                <label class="visually-hidden" for="amsva-footer-email">Email address</label>
                <input type="email" id="amsva-footer-email" name="email" placeholder="Your email address" required>
                <button class="btn btn-amsva-primary" type="submit">Subscribe</button>
            </form>
            <div class="amsva-payment-strip" aria-label="Payment brands">
                <?php foreach (['visa.svg' => 'Visa', 'mastercard.svg' => 'Mastercard', 'american-express.svg' => 'American Express', 'discover.svg' => 'Discover', 'google-pay.svg' => 'Google Pay', 'koko.png' => 'Koko', 'payzy.png' => 'Payzy', 'mintpay.webp' => 'Mintpay'] as $amsva_file => $amsva_name): ?>
                    <span class="amsva-payment-mark"><img src="<?= View::e(Helper::asset('img/payment/' . $amsva_file)) ?>" alt="<?= View::e($amsva_name) ?>" width="42" height="26" loading="lazy" style="object-fit: contain"></span>
                <?php endforeach; ?>
            </div>
            <p class="amsva-payment-note">Payment availability depends on the options shown at checkout.</p>
        </section>

        <div class="amsva-footer-bottom">
            <span>&copy; <?= date('Y') ?> <?= View::e((string) Config::get('app.name', 'AMSVA Marketplace')) ?>. All rights reserved.</span>
            <span>Built with PHP · MySQL · Bootstrap <?= View::e(AMSVA_BOOTSTRAP_VERSION) ?></span>
        </div>
    </div>
</footer>
