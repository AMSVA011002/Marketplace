<?php
/**
 * AMSVA Marketplace — Storefront header.
 *
 * @var string $amsva_base_url
 * @var array  $amsva_categories  root categories
 * @var array  $amsva_child_map    categories grouped by parent id
 * @var array|null $amsva_customer
 * @var int    $amsva_cart_count
 * @var float  $amsva_cart_total
 * @var int    $amsva_compare_count
 * @var string $amsva_current_path
 */

$amsva_cart_items = Cart::items();
$amsva_search_query = Request::string('query');
?>
<header class="amsva-header-wrap">
    <div class="amsva-topbar d-none d-md-block">
        <div class="amsva-container d-flex align-items-center justify-content-between py-2">
            <div class="d-flex align-items-center gap-4">
                <span class="d-inline-flex align-items-center gap-2"><i class="bi bi-truck"></i> Free shipping on orders over <?= View::e(Helper::money(Config::get('shipping.free_shipping_subtotal', 0))) ?></span>
                <span class="amsva-divider">|</span>
                <span class="d-inline-flex align-items-center gap-2"><i class="bi bi-shield-check"></i> 30 day hassle-free returns</span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <a href="<?= View::e($amsva_base_url) ?>page/about-us">Help</a>
                <span class="amsva-divider">|</span>
                <a href="<?= View::e($amsva_base_url) ?>page/return-policy">Order &amp; Returns</a>
                <span class="amsva-divider">|</span>
                <?php if ($amsva_customer !== null): ?>
                    <a href="<?= View::e($amsva_base_url) ?>customer/account">Hi, <?= View::e($amsva_customer['first_name']) ?></a>
                <?php else: ?>
                    <a href="<?= View::e($amsva_base_url) ?>customer/login">Sign In</a>
                    <span class="amsva-divider">|</span>
                    <a href="<?= View::e($amsva_base_url) ?>customer/register">Create an Account</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="amsva-header">
        <div class="amsva-container">
            <div class="amsva-header-inner">
                <div class="d-flex align-items-center gap-3">
                    <button class="btn p-0 border-0 d-xl-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#amsvaNavDrawer" aria-label="Open menu">
                        <i class="bi bi-list fs-3 text-dark"></i>
                    </button>
                    <a class="amsva-logo" href="<?= View::e($amsva_base_url) ?>" aria-label="AMSVA Marketplace home">
                        <img src="<?= View::e(Helper::asset('img/logo.svg')) ?>" alt="AMSVA Marketplace" width="131" height="29">
                    </a>
                </div>

                <nav class="amsva-nav d-none d-xl-flex" aria-label="Categories" data-amsva-priority-nav>
                    <?php foreach ($amsva_categories as $amsva_index => $amsva_category): ?>
                        <?php $amsva_children = $amsva_child_map[(int) $amsva_category['id']] ?? []; ?>
                        <div class="amsva-nav-item <?= count($amsva_children) > 0 ? 'dropdown' : '' ?>" data-amsva-nav-item="<?= (int) $amsva_index ?>">
                            <?php if (count($amsva_children) > 0): ?>
                                <a class="amsva-nav-link <?= $amsva_current_path === '/category/' . $amsva_category['slug'] ? 'is-active' : '' ?>"
                                   href="<?= View::e($amsva_base_url) ?>category/<?= View::e($amsva_category['slug']) ?>"
                                   role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <?= View::e($amsva_category['name']) ?> <i class="bi bi-chevron-down"></i>
                                </a>
                                <div class="amsva-mega dropdown-menu">
                                    <?php foreach ($amsva_children as $amsva_child): ?>
                                        <a href="<?= View::e($amsva_base_url) ?>category/<?= View::e($amsva_child['slug']) ?>"><?= View::e($amsva_child['name']) ?></a>
                                    <?php endforeach; ?>
                                    <div class="dropdown-divider"></div>
                                    <a href="<?= View::e($amsva_base_url) ?>category/<?= View::e($amsva_category['slug']) ?>"><strong>View all <?= View::e($amsva_category['name']) ?></strong></a>
                                </div>
                            <?php else: ?>
                                <a class="amsva-nav-link <?= $amsva_current_path === '/category/' . $amsva_category['slug'] ? 'is-active' : '' ?>"
                                   href="<?= View::e($amsva_base_url) ?>category/<?= View::e($amsva_category['slug']) ?>">
                                    <?= View::e($amsva_category['name']) ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <div class="dropdown amsva-nav-more" data-amsva-nav-more hidden>
                        <button class="amsva-nav-link amsva-nav-more-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">More <i class="bi bi-chevron-down" aria-hidden="true"></i></button>
                        <div class="amsva-mega dropdown-menu dropdown-menu-end" aria-label="More categories">
                            <?php foreach ($amsva_categories as $amsva_index => $amsva_category): ?>
                                <?php $amsva_children = $amsva_child_map[(int) $amsva_category['id']] ?? []; ?>
                                <div class="amsva-nav-more-group" data-amsva-nav-overflow="<?= (int) $amsva_index ?>" hidden>
                                    <a class="dropdown-item amsva-nav-more-parent" href="<?= View::e($amsva_base_url) ?>category/<?= View::e($amsva_category['slug']) ?>"><?= View::e($amsva_category['name']) ?></a>
                                    <?php foreach ($amsva_children as $amsva_child): ?>
                                        <a class="dropdown-item amsva-nav-more-child" href="<?= View::e($amsva_base_url) ?>category/<?= View::e($amsva_child['slug']) ?>"><?= View::e($amsva_child['name']) ?></a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </nav>

                <form class="amsva-search d-none d-lg-block" data-amsva-search-suggest action="<?= View::e($amsva_base_url) ?>search" method="get" role="search">
                    <i class="bi bi-search"></i>
                    <label class="visually-hidden" for="amsva-search-input">Search products</label>
                    <input type="search" maxlength="100" id="amsva-search-input" name="query" value="<?= View::e($amsva_search_query) ?>"
                           placeholder="Search products…" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="amsva-search-results-desktop">
                    <ul class="amsva-search-results" id="amsva-search-results-desktop" role="listbox" aria-label="Product suggestions" hidden></ul>
                    <span class="visually-hidden" data-amsva-search-status role="status" aria-live="polite"></span>
                </form>

                <div class="amsva-header-actions">
                    <a class="amsva-header-action d-none d-md-flex" href="<?= View::e($amsva_base_url) ?>compare" title="Compare">
                        <i class="bi bi-arrow-left-right"></i>
                    </a>
                    <a class="amsva-header-action d-none d-md-flex" href="<?= View::e($amsva_base_url) ?>customer/account/wishlist" title="Wishlist">
                        <i class="bi bi-heart"></i>
                    </a>
                    <?php if ($amsva_customer !== null): ?>
                        <div class="dropdown">
                            <a class="amsva-header-action" href="<?= View::e($amsva_base_url) ?>customer/account" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle"></i>
                                <span class="d-none d-lg-inline"><?= View::e($amsva_customer['first_name']) ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end amsva-mega">
                                <li><a class="dropdown-item" href="<?= View::e($amsva_base_url) ?>customer/account">My Account</a></li>
                                <li><a class="dropdown-item" href="<?= View::e($amsva_base_url) ?>customer/account/orders">My Orders</a></li>
                                <li><a class="dropdown-item" href="<?= View::e($amsva_base_url) ?>customer/account/addresses">Address Book</a></li>
                                <li><a class="dropdown-item" href="<?= View::e($amsva_base_url) ?>customer/account/reviews">My Reviews</a></li>
                                <li><a class="dropdown-item" href="<?= View::e($amsva_base_url) ?>customer/account/profile">Profile</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="post" action="<?= View::e($amsva_base_url) ?>customer/logout" class="m-0">
                                        <?= Auth::csrfField() ?>
                                        <button type="submit" class="dropdown-item">Sign Out</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a class="amsva-header-action d-none d-md-flex" href="<?= View::e($amsva_base_url) ?>customer/login" title="Sign in">
                            <i class="bi bi-person"></i>
                        </a>
                    <?php endif; ?>

                    <a class="amsva-header-action amsva-cart-link" href="<?= View::e($amsva_base_url) ?>cart" title="Cart"
                       data-bs-toggle="offcanvas" data-bs-target="#amsvaMiniCart" aria-controls="amsvaMiniCart">
                        <i class="bi bi-bag"></i>
                        <span class="d-none d-lg-inline">Cart</span>
                        <span class="amsva-cart-badge" data-amsva-cart-count<?= (int) $amsva_cart_count > 0 ? '' : ' hidden' ?>><?= (int) $amsva_cart_count ?></span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="amsva-mobile-bar d-lg-none">
        <div class="amsva-container">
            <form class="amsva-search w-100 mt-3 mb-3" data-amsva-search-suggest action="<?= View::e($amsva_base_url) ?>search" method="get" role="search">
                <i class="bi bi-search"></i>
                <input type="search" maxlength="100" name="query" value="<?= View::e($amsva_search_query) ?>" placeholder="Search products…" aria-label="Search products" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="amsva-search-results-mobile">
                <ul class="amsva-search-results" id="amsva-search-results-mobile" role="listbox" aria-label="Product suggestions" hidden></ul>
                <span class="visually-hidden" data-amsva-search-status role="status" aria-live="polite"></span>
            </form>
        </div>
    </div>
</header>

<!-- Mobile navigation drawer -->
<div class="offcanvas offcanvas-start amsva-offcanvas" tabindex="-1" id="amsvaNavDrawer" aria-labelledby="amsvaNavDrawerLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="amsvaNavDrawerLabel">Browse Categories</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <div class="accordion" id="amsvaMobileNav">
            <?php foreach ($amsva_categories as $amsva_index => $amsva_category): ?>
                <?php $amsva_children = $amsva_child_map[(int) $amsva_category['id']] ?? []; ?>
                <div class="accordion-item border-0 border-bottom">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed bg-transparent shadow-none px-0" type="button" data-bs-toggle="collapse" data-bs-target="#amsvaCat<?= (int) $amsva_category['id'] ?>">
                            <?= View::e($amsva_category['name']) ?>
                        </button>
                    </h2>
                    <div id="amsvaCat<?= (int) $amsva_category['id'] ?>" class="accordion-collapse collapse" data-bs-parent="#amsvaMobileNav">
                        <div class="accordion-body px-0 pt-0">
                            <a class="d-block py-2" href="<?= View::e($amsva_base_url) ?>category/<?= View::e($amsva_category['slug']) ?>">All <?= View::e($amsva_category['name']) ?></a>
                            <?php foreach ($amsva_children as $amsva_child): ?>
                                <a class="d-block py-2 ps-3" href="<?= View::e($amsva_base_url) ?>category/<?= View::e($amsva_child['slug']) ?>"><?= View::e($amsva_child['name']) ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <hr class="my-4">
        <div class="d-grid gap-2">
            <a class="btn btn-amsva-outline btn-amsva-sm" href="<?= View::e($amsva_base_url) ?>compare">Compare</a>
            <a class="btn btn-amsva-outline btn-amsva-sm" href="<?= View::e($amsva_base_url) ?>customer/account/wishlist">Wishlist</a>
            <?php if ($amsva_customer === null): ?>
                <a class="btn btn-amsva-primary btn-amsva-sm" href="<?= View::e($amsva_base_url) ?>customer/login">Sign In</a>
                <a class="btn btn-amsva-outline btn-amsva-sm" href="<?= View::e($amsva_base_url) ?>customer/register">Create an Account</a>
            <?php else: ?>
                <a class="btn btn-amsva-primary btn-amsva-sm" href="<?= View::e($amsva_base_url) ?>customer/account">My Account</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Mini cart -->
<div class="offcanvas offcanvas-end amsva-offcanvas" tabindex="-1" id="amsvaMiniCart" aria-labelledby="amsvaMiniCartLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="amsvaMiniCartLabel">
            Shopping Cart <span class="text-muted fw-normal">(<?= (int) $amsva_cart_count ?>)</span>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column">
        <?php if (count($amsva_cart_items) === 0): ?>
            <div class="amsva-empty border-0">
                <i class="bi bi-bag"></i>
                <h3>Your cart is empty</h3>
                <p>Add something you love to get started.</p>
                <a class="btn btn-amsva-primary btn-amsva-sm" href="<?= View::e($amsva_base_url) ?>">Start Shopping</a>
            </div>
        <?php else: ?>
            <div class="flex-grow-1 overflow-auto">
                <?php foreach ($amsva_cart_items as $amsva_item): ?>
                    <div class="amsva-minicart-item">
                        <img src="<?= View::e(Helper::upload($amsva_item['image'], 'img/placeholder.png')) ?>" alt="<?= View::e($amsva_item['name']) ?>">
                        <div class="flex-grow-1">
                            <div class="amsva-minicart-name"><?= View::e($amsva_item['name']) ?></div>
                            <div class="amsva-minicart-meta">
                                <?= View::e(Helper::money($amsva_item['price'])) ?> × <?= (float) $amsva_item['quantity'] ?>
                                <?php if (! empty($amsva_item['additional']['options'])): ?>
                                    <div><?= View::e(implode(' / ', (array) $amsva_item['additional']['options'])) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="amsva-minicart-total"><?= View::e(Helper::money((float) $amsva_item['price'] * (float) $amsva_item['quantity'])) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="pt-3 border-top">
                <div class="amsva-summary-row mb-3">
                    <span>Subtotal</span>
                    <span data-amsva-cart-total><?= View::e(Helper::money(Cart::subtotal())) ?></span>
                </div>
                <div class="d-grid gap-2">
                    <a class="btn btn-amsva-primary" href="<?= View::e($amsva_base_url) ?>checkout">Checkout</a>
                    <a class="btn btn-amsva-outline" href="<?= View::e($amsva_base_url) ?>cart">View Cart</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
