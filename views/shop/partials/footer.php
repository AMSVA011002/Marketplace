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
        'links' => array_map(static fn ($amsva_category) => [
            'label' => (string) $amsva_category['name'],
            'url'   => '/category/' . $amsva_category['slug'],
        ], array_slice($amsva_categories, 0, 6)),
    ],
    [
        'title' => 'Customer Service',
        'links' => [
            ['label' => 'Contact Us',       'url' => '/contact-us'],
            ['label' => 'Return Policy',    'url' => '/page/return-policy'],
            ['label' => 'Privacy Policy',   'url' => '/page/privacy-policy'],
            ['label' => 'Terms & Conditions','url' => '/page/terms-conditions'],
        ],
    ],
    [
        'title' => 'My Account',
        'links' => [
            ['label' => 'My Account',   'url' => '/customer/account'],
            ['label' => 'My Orders',    'url' => '/customer/account/orders'],
            ['label' => 'Address Book', 'url' => '/customer/account/addresses'],
            ['label' => 'Wishlist',     'url' => '/customer/account/wishlist'],
            ['label' => 'Compare',      'url' => '/compare'],
        ],
    ],
    [
        'title' => 'Company',
        'links' => [
            ['label' => 'About Us', 'url' => '/page/about-us'],
            ['label' => 'Admin Panel', 'url' => '/admin'],
            ['label' => 'Search', 'url' => '/search'],
        ],
    ],
];
?>
<footer class="amsva-footer">
    <div class="amsva-container">
        <div class="amsva-footer-main">
            <div class="amsva-footer-brand">
                <a class="amsva-logo" href="<?= View::e($amsva_base_url) ?>">
                    <img src="<?= View::e(Helper::asset('img/logo.svg')) ?>" alt="AMSVA Marketplace" width="131" height="29">
                </a>
                <p>
                    A Bagisto style eCommerce storefront and admin panel rebuilt with PHP, MySQL, HTML, CSS,
                    JavaScript and Bootstrap <?= View::e(AMSVA_BOOTSTRAP_VERSION) ?>. Shop electronics, fashion,
                    home &amp; living, books, sports and beauty in one place.
                </p>
                <div class="amsva-social">
                    <a href="#" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                    <a href="#" aria-label="Twitter / X"><i class="bi bi-twitter-x"></i></a>
                    <a href="#" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="#" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
                </div>
            </div>

            <?php foreach ($amsva_footer_links as $amsva_column): ?>
                <div>
                    <h4><?= View::e($amsva_column['title']) ?></h4>
                    <ul>
                        <?php foreach ($amsva_column['links'] as $amsva_link): ?>
                            <li><a href="<?= View::e($amsva_base_url . ltrim($amsva_link['url'], '/')) ?>"><?= View::e($amsva_link['label']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>

            <div>
                <h4>Newsletter</h4>
                <p class="text-muted small mb-0">Get the latest products and offers straight to your inbox.</p>
                <form class="amsva-newsletter mt-3" data-amsva-newsletter novalidate>
                    <label class="visually-hidden" for="amsva-footer-email">Email address</label>
                    <input type="email" id="amsva-footer-email" name="email" placeholder="Your email address" required>
                    <button class="btn btn-amsva-primary btn-amsva-sm" type="submit">Subscribe</button>
                </form>
            </div>
        </div>

        <div class="amsva-footer-bottom">
            <span>&copy; <?= date('Y') ?> <?= View::e((string) Config::get('app.name', 'AMSVA Marketplace')) ?>. All rights reserved.</span>
            <span>Built with PHP · MySQL · Bootstrap <?= View::e(AMSVA_BOOTSTRAP_VERSION) ?></span>
        </div>
    </div>
</footer>
