<?php
/**
 * AMSVA Marketplace — Admin (back office) controller.
 */

declare(strict_types=1);

class AdminController extends BaseController
{
    /* ===============================================================
     | Auth
     * =============================================================*/
    public function index(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $this->redirect(Auth::financeStaff() ? '/admin/finance' : '/admin/dashboard');
    }

    public function login(array $amsva_params = []): void
    {
        if (Auth::adminCheck()) {
            $this->redirect(Auth::financeStaff() ? '/admin/finance' : '/admin/dashboard');
        }

        View::render('admin/pages/login', [
            'amsva_page_title' => 'Admin Sign In',
            'amsva_base_url'   => Helper::url('/'),
            'amsva_asset_url'  => Helper::url('/assets'),
            'amsva_flash'      => Flash::pull(),
            'amsva_old_email'  => Session::get('amsva_admin_old_email', ''),
        ], 'admin/layouts/blank');
    }

    public function loginPost(array $amsva_params = []): void
    {
        $amsva_email    = Request::string('email');
        $amsva_password = (string) (Request::post('password') ?? '');

        if (Auth::adminAttempt($amsva_email, $amsva_password)) {
            $amsva_intended = $this->intendedUrl('amsva_admin_intended', Auth::financeStaff() ? '/admin/finance' : '/admin/dashboard');
            if (Auth::financeStaff() && ! ($amsva_intended === '/admin/finance' || str_starts_with($amsva_intended, '/admin/finance/'))) {
                $amsva_intended = '/admin/finance';
            }
            Flash::success('Welcome back, ' . ((string) (Auth::admin()['name'] ?? 'Admin')) . '!');
            $this->redirect($amsva_intended);
        }

        Session::put('amsva_admin_old_email', $amsva_email);
        Flash::error('These credentials do not match our records.');

        $this->redirect('/admin/login');
    }

    public function logout(array $amsva_params = []): void
    {
        Auth::adminLogout();
        Flash::success('You have been signed out.');

        $this->redirect('/admin/login');
    }

    /* ===============================================================
     | Dashboard
     * =============================================================*/
    public function dashboard(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_stats = Orders::dashboardStats();
        $amsva_sales = Orders::salesPerDay(14);
        $amsva_top_products = Orders::topProducts(5);
        $amsva_recent_orders = Orders::recentOrders(8);
        $amsva_status_breakdown = Orders::ordersByStatus();

        $amsva_low_stock = Db::select(
            'SELECT p.`id`, p.`name`, p.`sku`, COALESCE((SELECT SUM(`qty`) FROM `product_inventories` WHERE `product_id` = p.`id`), 0) AS `amsva_qty`
               FROM `products` p
              WHERE p.`status` = 1 AND (p.`parent_id` IS NULL OR p.`parent_id` = 0)
                AND COALESCE((SELECT SUM(`qty`) FROM `product_inventories` WHERE `product_id` = p.`id`), 0) <= 10
              ORDER BY `amsva_qty` ASC LIMIT 6'
        );

        $amsva_latest_customers = Db::select('SELECT * FROM `customers` ORDER BY `id` DESC LIMIT 5');

        View::render('admin/pages/dashboard', array_merge($this->adminShared(), [
            'amsva_page_title'      => 'Dashboard',
            'amsva_stats'           => $amsva_stats,
            'amsva_sales'           => $amsva_sales,
            'amsva_top_products'    => $amsva_top_products,
            'amsva_recent_orders'   => $amsva_recent_orders,
            'amsva_status_breakdown'=> $amsva_status_breakdown,
            'amsva_low_stock'       => $amsva_low_stock,
            'amsva_latest_customers'=> $amsva_latest_customers,
        ]), 'admin/layouts/master');
    }

    /* ===============================================================
     | Catalog — products
     * =============================================================*/
    public function products(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_page = max(1, Request::integer('page', 1));
        $amsva_per_page = 15;
        $amsva_search = Request::string('search');
        $amsva_type = Request::string('type');
        $amsva_status = Request::string('status');

        // Bagisto's grid lists every product, variants included (no parent filter).
        $amsva_wheres = ['1'];
        $amsva_binds = [];

        if ($amsva_search !== '') {
            $amsva_wheres[] = '(p.`name` LIKE ? OR p.`sku` LIKE ?)';
            $amsva_binds[] = '%' . $amsva_search . '%';
            $amsva_binds[] = '%' . $amsva_search . '%';
        }

        if ($amsva_type !== '') {
            $amsva_wheres[] = 'p.`type` = ?';
            $amsva_binds[] = $amsva_type;
        }

        if ($amsva_status !== '') {
            $amsva_wheres[] = 'p.`status` = ?';
            $amsva_binds[] = (int) $amsva_status;
        }

        $amsva_where_sql = implode(' AND ', $amsva_wheres);
        $amsva_total = (int) Db::value('SELECT COUNT(*) FROM `products` p WHERE ' . $amsva_where_sql, $amsva_binds, 0);
        $amsva_offset = ($amsva_page - 1) * $amsva_per_page;

        $amsva_products = Db::select(
            'SELECT p.*,
                    (SELECT `path` FROM `product_images` WHERE `product_id` = p.`id` ORDER BY `id` LIMIT 1) AS `amsva_image`,
                    COALESCE((SELECT SUM(`qty`) FROM `product_inventories` WHERE `product_id` = p.`id`), 0) AS `amsva_qty`
               FROM `products` p
              WHERE ' . $amsva_where_sql . '
              ORDER BY p.`id` DESC
              LIMIT ' . $amsva_per_page . ' OFFSET ' . $amsva_offset,
            $amsva_binds
        );

        View::render('admin/pages/products/index', array_merge($this->adminShared(), [
            'amsva_page_title' => 'Products',
            'amsva_products'   => $amsva_products,
            'amsva_total'      => $amsva_total,
            'amsva_search'     => $amsva_search,
            'amsva_type'       => $amsva_type,
            'amsva_status'     => $amsva_status,
            'amsva_pagination' => Helper::paginate($amsva_total, $amsva_per_page, $amsva_page, '/admin/catalog/products', array_filter(['search' => $amsva_search, 'type' => $amsva_type, 'status' => $amsva_status], static fn ($value) => $value !== '')),
        ]), 'admin/layouts/master');
    }

    public function catalogSetup(array $amsva_params = []): void
    {
        $this->requireAdmin();
        $amsva_user = Auth::admin();
        if (($amsva_user['role_name'] ?? '') !== 'Administrator' || ($amsva_user['role_permission_type'] ?? '') !== 'all') { self::abort(403, 'Only an administrator may upgrade the catalog.'); }
        $amsva_lock = fopen(Config::storagePath('cache') . '/catalog-images.lock', 'c');
        if (! $amsva_lock || ! flock($amsva_lock, LOCK_EX)) { $this->flashRedirect('error', 'Could not lock the catalog upgrade.', '/admin/catalog/brands'); }
        try { CatalogAdmin::setup(); }
        catch (Throwable $amsva_exception) {
            error_log('Catalog upgrade failed: ' . $amsva_exception->getMessage());
            Flash::error($amsva_exception instanceof RuntimeException && ! ($amsva_exception instanceof PDOException) ? $amsva_exception->getMessage() : 'Catalog upgrade failed. Check database permissions and existing duplicate SKUs.');
            $this->redirect('/admin/catalog/brands');
        } finally { flock($amsva_lock, LOCK_UN); fclose($amsva_lock); }
        $this->flashRedirect('success', 'Catalog upgrade complete.', '/admin/catalog/brands');
    }

    public function brands(array $amsva_params = []): void
    {
        $this->requireAdmin();
        $amsva_ready = CatalogAdmin::ready();
        $amsva_brands = $amsva_ready ? Db::select('SELECT b.*, (SELECT COUNT(*) FROM `product_brands` p WHERE p.`brand_id` = b.`id`) AS `product_count` FROM `brands` b ORDER BY b.`name`, b.`id`') : [];
        View::render('admin/pages/brands/index', array_merge($this->adminShared(), ['amsva_page_title' => 'Brands', 'amsva_ready' => $amsva_ready, 'amsva_brands' => $amsva_brands]), 'admin/layouts/master');
    }

    public function brandCreate(array $amsva_params = []): void
    {
        $this->requireAdmin(); $this->requireCatalogSetup(); $this->renderBrandForm(null);
    }

    public function brandEdit(array $amsva_params = []): void
    {
        $this->requireAdmin(); $this->requireCatalogSetup();
        $amsva_brand = Db::first('SELECT * FROM `brands` WHERE `id` = ?', [(int) ($amsva_params['id'] ?? 0)]);
        if (! $amsva_brand) { self::abort(404, 'Brand not found.'); }
        $this->renderBrandForm($amsva_brand);
    }

    private function renderBrandForm(?array $amsva_brand): void
    {
        View::render('admin/pages/brands/form', array_merge($this->adminShared(), ['amsva_page_title' => $amsva_brand ? 'Edit Brand' : 'Create Brand', 'amsva_brand' => $amsva_brand, 'amsva_old' => Session::get('amsva_old_brand', [])]), 'admin/layouts/master');
    }

    public function brandStore(array $amsva_params = []): void
    {
        $this->requireAdmin(); $this->requireCatalogSetup();
        $amsva_id = $this->saveBrand(null);
        if ($amsva_id === null) { $this->redirect('/admin/catalog/brands/create'); }
        $this->flashRedirect('success', 'Brand created.', '/admin/catalog/brands/edit/' . $amsva_id);
    }

    public function brandUpdate(array $amsva_params = []): void
    {
        $this->requireAdmin(); $this->requireCatalogSetup();
        $amsva_id = (int) ($amsva_params['id'] ?? 0);
        if (! Db::count('brands', '`id` = ?', [$amsva_id])) { self::abort(404, 'Brand not found.'); }
        if ($this->saveBrand($amsva_id) === null) { $this->redirect('/admin/catalog/brands/edit/' . $amsva_id); }
        $this->flashRedirect('success', 'Brand updated.', '/admin/catalog/brands/edit/' . $amsva_id);
    }

    private function saveBrand(?int $amsva_id): ?int
    {
        $amsva_name = Request::string('name');
        $amsva_slug = CatalogAdmin::brandSlug($amsva_name);
        if ($amsva_name === '' || strlen($amsva_name) > 160 || strlen($amsva_slug) > 160 || $amsva_slug === '') {
            Flash::error('Enter a brand name of up to 160 characters containing a letter or number.'); Session::put('amsva_old_brand', $_POST); return null;
        }
        $amsva_lock = fopen(Config::storagePath('cache') . '/catalog-images.lock', 'c');
        if (! $amsva_lock || ! flock($amsva_lock, LOCK_EX)) { Flash::error('Could not lock brand storage.'); return null; }
        $amsva_old_path = ''; $amsva_new_path = ''; $amsva_backup = '';
        try {
            if (Db::count('brands', '`slug` = ? AND `id` <> ?', [$amsva_slug, $amsva_id ?? 0])) { throw new InvalidArgumentException('A brand with this name already exists.'); }
            $amsva_old = $amsva_id ? Db::first('SELECT * FROM `brands` WHERE `id` = ?', [$amsva_id]) : null;
            $amsva_old_path = (string) ($amsva_old['image'] ?? '');
            $amsva_file = Request::file('image');
            CatalogAdmin::validateImages($amsva_file === null ? [] : [$amsva_file], 1);
            if ($amsva_file !== null) {
                [$amsva_new_path, $amsva_backup] = CatalogAdmin::brandImage($amsva_file, $amsva_slug, $amsva_old_path);
            } elseif ($amsva_old_path !== '' && $amsva_old && $amsva_slug !== $amsva_old['slug']) {
                $amsva_new_path = CatalogAdmin::copyBrandImage($amsva_old_path, $amsva_slug);
            }
            $amsva_payload = ['name' => $amsva_name, 'slug' => $amsva_slug, 'image' => $amsva_new_path ?: $amsva_old_path, 'updated_at' => Db::now()];
            if ($amsva_id === null) { $amsva_payload['created_at'] = Db::now(); $amsva_id = Db::insert('brands', $amsva_payload); }
            else { Db::update('brands', $amsva_payload, '`id` = ?', [$amsva_id]); }
        } catch (Throwable $amsva_exception) {
            if ($amsva_new_path !== '') { CatalogAdmin::removeImage($amsva_new_path); }
            if ($amsva_backup !== '') { @rename($amsva_backup, Config::rootPath() . '/' . $amsva_old_path); }
            error_log('Brand save failed: ' . $amsva_exception->getMessage());
            Flash::error($amsva_exception instanceof InvalidArgumentException || ($amsva_exception instanceof RuntimeException && ! ($amsva_exception instanceof PDOException)) ? $amsva_exception->getMessage() : 'Could not save the brand.');
            Session::put('amsva_old_brand', $_POST); return null;
        } finally { flock($amsva_lock, LOCK_UN); fclose($amsva_lock); }
        if ($amsva_backup !== '') { @unlink($amsva_backup); }
        if ($amsva_new_path !== '' && $amsva_new_path !== $amsva_old_path) { CatalogAdmin::removeImage($amsva_old_path); }
        Session::forget('amsva_old_brand');
        return $amsva_id;
    }

    public function brandDelete(array $amsva_params = []): void
    {
        $this->requireAdmin(); $this->requireCatalogSetup();
        $amsva_id = (int) ($amsva_params['id'] ?? 0);
        $amsva_lock = fopen(Config::storagePath('cache') . '/catalog-images.lock', 'c');
        if (! $amsva_lock || ! flock($amsva_lock, LOCK_EX)) { $this->flashRedirect('error', 'Could not lock brand storage.', '/admin/catalog/brands'); }
        try {
            if (Db::count('product_brands', '`brand_id` = ?', [$amsva_id]) > 0) { Flash::error('Remove this brand from its products before deleting it.'); }
            else {
                $amsva_image = (string) Db::value('SELECT `image` FROM `brands` WHERE `id` = ?', [$amsva_id], '');
                Db::delete('brands', '`id` = ?', [$amsva_id]);
                CatalogAdmin::removeImage($amsva_image);
                Flash::success('Brand removed.');
            }
        } finally { flock($amsva_lock, LOCK_UN); fclose($amsva_lock); }
        $this->redirect('/admin/catalog/brands');
    }

    private function requireCatalogSetup(): void
    {
        if (! CatalogAdmin::ready()) {
            $this->flashRedirect('warning', 'An administrator must complete the catalog upgrade first.', '/admin/catalog/brands');
        }
    }

    public function productCreate(array $amsva_params = []): void
    {
        $this->requireAdmin();
        $this->requireCatalogSetup();

        $this->renderProductForm(null);
    }

    public function productStore(array $amsva_params = []): void
    {
        $this->requireAdmin();
        $this->requireCatalogSetup();

        $amsva_product_id = $this->saveProduct(null);

        if ($amsva_product_id === null) {
            $this->redirect('/admin/catalog/products/create');
        }

        Flash::success('Product created successfully.');
        $this->redirect('/admin/catalog/products/edit/' . $amsva_product_id);
    }

    public function productEdit(array $amsva_params = []): void
    {
        $this->requireAdmin();
        $this->requireCatalogSetup();

        $amsva_product_id = (int) ($amsva_params['id'] ?? 0);
        $amsva_product = Db::first('SELECT * FROM `products` WHERE `id` = ? LIMIT 1', [$amsva_product_id]);

        if ($amsva_product === null) {
            self::abort(404, 'Product not found.');
        }

        $this->renderProductForm($amsva_product);
    }

    public function productUpdate(array $amsva_params = []): void
    {
        $this->requireAdmin();
        $this->requireCatalogSetup();

        $amsva_product_id = (int) ($amsva_params['id'] ?? 0);

        if (Db::count('products', '`id` = ?', [$amsva_product_id]) === 0) {
            self::abort(404, 'Product not found.');
        }

        if ($this->saveProduct($amsva_product_id) === null) {
            $this->redirect('/admin/catalog/products/edit/' . $amsva_product_id);
        }

        Flash::success('Product updated successfully.');
        $this->redirect('/admin/catalog/products/edit/' . $amsva_product_id);
    }

    private function renderProductForm(?array $amsva_product): void
    {
        $amsva_product_id = $amsva_product === null ? 0 : (int) $amsva_product['id'];

        $amsva_attributes = Db::select('SELECT * FROM `attributes` ORDER BY `position` ASC, `id` ASC');
        $amsva_attribute_values = [];

        foreach ($amsva_attributes as $amsva_attribute) {
            $amsva_attribute_values[$amsva_attribute['code']] = [
                'attribute' => $amsva_attribute,
                'options'   => Catalog::attributeOptions((int) $amsva_attribute['id']),
                'value'     => '',
            ];
        }

        if ($amsva_product_id > 0) {
            foreach (Catalog::productAttributeValues($amsva_product_id) as $amsva_code => $amsva_value) {
                if (isset($amsva_attribute_values[$amsva_code])) {
                    $amsva_attribute_values[$amsva_code]['value'] = is_array($amsva_value) ? implode(',', $amsva_value) : (string) $amsva_value;
                }
            }
        }

        $amsva_images = $amsva_product_id > 0 ? Catalog::productImages($amsva_product_id) : [];
        $amsva_inventories = Db::select('SELECT * FROM `inventory_sources` ORDER BY `id` ASC');
        $amsva_product_inventories = [];

        foreach ($amsva_inventories as $amsva_source) {
            $amsva_product_inventories[(int) $amsva_source['id']] = 0;
        }

        if ($amsva_product_id > 0) {
            foreach (Db::select('SELECT * FROM `product_inventories` WHERE `product_id` = ?', [$amsva_product_id]) as $amsva_inventory) {
                $amsva_product_inventories[(int) $amsva_inventory['inventory_source_id']] = (int) $amsva_inventory['qty'];
            }
        }

        $amsva_selected_categories = [];

        if ($amsva_product_id > 0) {
            foreach (Catalog::productCategories($amsva_product_id) as $amsva_category) {
                $amsva_selected_categories[] = (int) $amsva_category['id'];
            }
        }

        $amsva_super_attribute_ids = [];

        if ($amsva_product_id > 0) {
            foreach (Db::select('SELECT `attribute_id` FROM `product_super_attributes` WHERE `product_id` = ?', [$amsva_product_id]) as $amsva_row) {
                $amsva_super_attribute_ids[] = (int) $amsva_row['attribute_id'];
            }
        }

        $amsva_variants = $amsva_product !== null && ($amsva_product['type'] ?? '') === 'configurable' ? Catalog::variants($amsva_product_id) : [];

        View::render('admin/pages/products/form', array_merge($this->adminShared(), [
            'amsva_page_title'          => $amsva_product === null ? 'Create Product' : 'Edit Product',
            'amsva_product'             => $amsva_product,
            'amsva_product_id'          => $amsva_product_id,
            'amsva_images'              => $amsva_images,
            'amsva_attributes'          => $amsva_attributes,
            'amsva_attribute_values'    => $amsva_attribute_values,
            'amsva_inventories'         => $amsva_inventories,
            'amsva_product_inventories' => $amsva_product_inventories,
            'amsva_selected_categories' => $amsva_selected_categories,
            'amsva_super_attribute_ids' => $amsva_super_attribute_ids,
            'amsva_variants'            => $amsva_variants,
            'amsva_category_tree'       => $this->adminCategoryTree(),
            'amsva_families'            => Db::select('SELECT * FROM `attribute_groups` ORDER BY `id` ASC'),
            'amsva_tax_categories'      => Db::select('SELECT * FROM `tax_categories` ORDER BY `id` ASC'),
            'amsva_brands'              => Db::select('SELECT * FROM `brands` ORDER BY `name` ASC'),
            'amsva_brand_id'            => $amsva_product_id ? (int) Db::value('SELECT `brand_id` FROM `product_brands` WHERE `product_id` = ?', [$amsva_product_id], 0) : 0,
            'amsva_old'                 => Session::get('amsva_old_product', []),
        ]), 'admin/layouts/master');
    }

    /** Flattened category list with indentation markers for <select>. */
    private function adminCategoryTree(): array
    {
        // Back-office management must include disabled categories, unlike storefront navigation.
        $amsva_tree = ['children' => []];
        foreach (Db::select('SELECT * FROM `categories` ORDER BY `position` ASC, `name` ASC') as $amsva_category) {
            $amsva_tree['children'][(int) ($amsva_category['parent_id'] ?? 0)][] = $amsva_category;
        }
        $amsva_flat = [];

        $amsva_walk = static function (int $amsva_parent_id, int $amsva_depth) use (&$amsva_walk, &$amsva_flat, $amsva_tree): void {
            foreach (($amsva_tree['children'][$amsva_parent_id] ?? []) as $amsva_category) {
                $amsva_category['amsva_depth'] = $amsva_depth;
                $amsva_category['amsva_label'] = str_repeat('— ', $amsva_depth) . $amsva_category['name'];
                $amsva_flat[] = $amsva_category;
                $amsva_walk((int) $amsva_category['id'], $amsva_depth + 1);
            }
        };

        $amsva_walk(0, 0);

        return $amsva_flat;
    }

    /** Persist a product from the submitted form; returns the product id or null on validation failure. */
    private function saveProduct(?int $amsva_product_id): ?int
    {
        $amsva_payload = [
            'type'                 => Request::string('type', 'simple'),
            'sku'                  => $amsva_product_id === null ? CatalogAdmin::sku() : (string) Db::value('SELECT `sku` FROM `products` WHERE `id` = ?', [$amsva_product_id], ''),
            'attribute_family_id'  => Request::integer('attribute_family_id', 1) ?: 1,
            'name'                 => Request::string('name'),
            'short_description'    => Request::string('short_description'),
            'description'          => (string) (Request::post('description') ?? ''),
            'price'                => Request::float('price'),
            'special_price'        => Request::input('special_price') === '' || Request::input('special_price') === null ? null : Request::float('special_price'),
            'special_price_from'   => Request::string('special_price_from') ?: null,
            'special_price_to'     => Request::string('special_price_to') ?: null,
            'status'               => Request::boolean('status') ? 1 : 0,
            'visible_individually' => Request::boolean('visible_individually') ? 1 : 0,
            'guest_checkout'       => Request::boolean('guest_checkout') ? 1 : 0,
            'new'                  => Request::boolean('new') ? 1 : 0,
            'featured'             => Request::boolean('featured') ? 1 : 0,
            'weight'               => Request::float('weight'),
            'width'                => Request::float('width'),
            'height'               => Request::float('height'),
            'depth'                => Request::float('depth'),
            'tax_category_id'      => Request::integer('tax_category_id'),
            'meta_title'           => Request::string('meta_title'),
            'meta_description'     => Request::string('meta_description'),
            'meta_keywords'        => Request::string('meta_keywords'),
            'updated_at'           => Db::now(),
        ];

        $amsva_validator = new Validator($amsva_payload, [
            'name' => 'required|max:191',
            'sku'  => 'required|max:191',
            'price' => 'required|numeric',
        ]);

        if (! $amsva_validator->validate()->passes()) {
            Flash::error($amsva_validator->firstError());
            Session::put('amsva_old_product', $_POST);

            return null;
        }

        $amsva_brand_id = Request::integer('brand_id');
        if ($amsva_brand_id < 0 || ($amsva_brand_id > 0 && Db::count('brands', '`id` = ?', [$amsva_brand_id]) !== 1)) {
            Flash::error('Select a valid brand.');
            Session::put('amsva_old_product', $_POST);
            return null;
        }
        $amsva_files = Request::files('images');
        $amsva_lock = fopen(Config::storagePath('cache') . '/catalog-images.lock', 'c');
        if (! $amsva_lock || ! flock($amsva_lock, LOCK_EX)) {
            Flash::error('Could not lock catalog image storage.');
            return null;
        }
        $amsva_stored = [];
        try {
            if ($amsva_brand_id > 0 && ! Db::count('brands', '`id` = ?', [$amsva_brand_id])) { throw new InvalidArgumentException('The selected brand no longer exists.'); }
            $amsva_count = $amsva_product_id ? Db::count('product_images', '`product_id` = ?', [$amsva_product_id]) : 0;
            CatalogAdmin::validateImages($amsva_files, max(0, CatalogAdmin::AMSVA_PRODUCT_IMAGES - $amsva_count));
            foreach ($amsva_files as $amsva_file) {
                $amsva_stored[] = CatalogAdmin::storeImage($amsva_file, 'products', $amsva_payload['sku']);
            }
            $amsva_product_id = Db::transaction(function () use ($amsva_product_id, $amsva_payload, $amsva_brand_id, $amsva_stored): int {
                $amsva_slug_base = Helper::slug(Request::string('url_key') ?: $amsva_payload['name']);
                $amsva_slug = $amsva_slug_base;
                $amsva_suffix = 2;

                while (Db::count('products', '`slug` = ? AND `id` <> ?', [$amsva_slug, $amsva_product_id ?? 0]) > 0) {
                    $amsva_slug = $amsva_slug_base . '-' . $amsva_suffix++;
                }

                $amsva_payload['slug'] = $amsva_slug;
                $amsva_payload['url_key'] = $amsva_slug;

                if ($amsva_product_id === null) {
                    $amsva_payload['parent_id'] = null;
                    $amsva_payload['created_at'] = Db::now();
                    $amsva_product_id = Db::insert('products', $amsva_payload);
                } else {
                    Db::update('products', $amsva_payload, '`id` = ?', [$amsva_product_id]);
                    Db::delete('product_attribute_values', '`product_id` = ?', [$amsva_product_id]);
                    Db::delete('product_categories', '`product_id` = ?', [$amsva_product_id]);
                    Db::delete('product_super_attributes', '`product_id` = ?', [$amsva_product_id]);
                }

                // Categories.
                foreach ((array) (Request::post('categories') ?? []) as $amsva_category_id) {
                    Db::insert('product_categories', ['product_id' => $amsva_product_id, 'category_id' => (int) $amsva_category_id]);
                }

                // Attribute values.
                foreach ((array) (Request::post('attributes') ?? []) as $amsva_attribute_id => $amsva_value) {
                    if (is_array($amsva_value)) {
                        $amsva_value = implode(',', $amsva_value);
                    }

                    if (trim((string) $amsva_value) === '') {
                        continue;
                    }

                    Db::insert('product_attribute_values', [
                        'product_id' => $amsva_product_id, 'attribute_id' => (int) $amsva_attribute_id,
                        'text_value' => (string) $amsva_value, 'boolean_value' => 0, 'integer_value' => 0,
                        'float_value' => 0, 'datetime_value' => null, 'date_value' => null, 'json_value' => null,
                    ]);
                }

                // Super attributes for configurable products.
                foreach ((array) (Request::post('super_attributes') ?? []) as $amsva_attribute_id) {
                    Db::insert('product_super_attributes', ['product_id' => $amsva_product_id, 'attribute_id' => (int) $amsva_attribute_id]);
                }

                // Inventories.
                foreach ((array) (Request::post('inventories') ?? []) as $amsva_source_id => $amsva_qty) {
                    $amsva_source_id = (int) $amsva_source_id;

                    if ($amsva_source_id <= 0) {
                        continue;
                    }

                    $amsva_existing = Db::first('SELECT `id` FROM `product_inventories` WHERE `product_id` = ? AND `inventory_source_id` = ? LIMIT 1', [$amsva_product_id, $amsva_source_id]);

                    if ($amsva_existing !== null) {
                        Db::update('product_inventories', ['qty' => (int) $amsva_qty], '`id` = ?', [(int) $amsva_existing['id']]);
                    } else {
                        Db::insert('product_inventories', ['qty' => (int) $amsva_qty, 'product_id' => $amsva_product_id, 'inventory_source_id' => $amsva_source_id]);
                    }
                }

                // Brand and images.
                Db::delete('product_brands', '`product_id` = ?', [$amsva_product_id]);
                if ($amsva_brand_id > 0) { Db::insert('product_brands', ['product_id' => $amsva_product_id, 'brand_id' => $amsva_brand_id]); }
                $amsva_has_base = (int) Db::value('SELECT COUNT(*) FROM `product_images` WHERE `product_id` = ? AND `type` = "base"', [$amsva_product_id], 0);

                foreach ($amsva_stored as $amsva_index => $amsva_path) {
                    Db::insert('product_images', [
                        'type' => $amsva_index === 0 && $amsva_has_base === 0 ? 'base' : 'small',
                        'path' => $amsva_path,
                        'product_id' => $amsva_product_id,
                        'position' => $amsva_index + 1,
                    ]);
                    $amsva_has_base = 1;
                }

                return $amsva_product_id;
            });
        } catch (Throwable $amsva_exception) {
            foreach ($amsva_stored as $amsva_path) { CatalogAdmin::removeImage($amsva_path); }
            error_log('Catalog product save failed: ' . $amsva_exception->getMessage());
            Flash::error($amsva_exception instanceof InvalidArgumentException || $amsva_exception instanceof RuntimeException && ! $amsva_exception instanceof PDOException ? $amsva_exception->getMessage() : 'Could not save the product. Please try again.');
            Session::put('amsva_old_product', $_POST);
            return null;
        } finally {
            flock($amsva_lock, LOCK_UN);
            fclose($amsva_lock);
        }
        Session::forget('amsva_old_product');
        return $amsva_product_id;
    }

    public function productDelete(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_product_id = (int) ($amsva_params['id'] ?? 0);

        $amsva_lock = fopen(Config::storagePath('cache') . '/catalog-images.lock', 'c');
        if (! $amsva_lock || ! flock($amsva_lock, LOCK_EX)) { $this->flashRedirect('error', 'Could not lock catalog storage.', '/admin/catalog/products'); }
        try {
            $amsva_images = Db::select('SELECT `path` FROM `product_images` WHERE `product_id` = ?', [$amsva_product_id]);
            Db::transaction(static function () use ($amsva_product_id): void {
                if (CatalogAdmin::ready()) { Db::delete('product_brands', '`product_id` = ?', [$amsva_product_id]); }
                Db::delete('products', '`id` = ?', [$amsva_product_id]);
                Db::delete('product_images', '`product_id` = ?', [$amsva_product_id]);
                Db::delete('product_categories', '`product_id` = ?', [$amsva_product_id]);
                Db::delete('product_attribute_values', '`product_id` = ?', [$amsva_product_id]);
                Db::delete('product_super_attributes', '`product_id` = ?', [$amsva_product_id]);
                Db::delete('product_inventories', '`product_id` = ?', [$amsva_product_id]);
                Db::delete('cart_items', '`product_id` = ?', [$amsva_product_id]);
            });
            foreach ($amsva_images as $amsva_image) { CatalogAdmin::removeImage((string) $amsva_image['path']); }
        } finally { flock($amsva_lock, LOCK_UN); fclose($amsva_lock); }

        $this->flashRedirect('success', 'Product deleted successfully.', '/admin/catalog/products');
    }

    public function productImageDelete(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_image_id = (int) ($amsva_params['id'] ?? 0);
        $amsva_lock = fopen(Config::storagePath('cache') . '/catalog-images.lock', 'c');
        if (! $amsva_lock || ! flock($amsva_lock, LOCK_EX)) { $this->flashRedirect('error', 'Could not lock catalog storage.', '/admin/catalog/products'); }
        try {
            $amsva_image = Db::first('SELECT * FROM `product_images` WHERE `id` = ? LIMIT 1', [$amsva_image_id]);
            if ($amsva_image !== null) {
                $amsva_product_id = (int) $amsva_image['product_id'];
                Db::transaction(static function () use ($amsva_image_id, $amsva_product_id, $amsva_image): void {
                    Db::delete('product_images', '`id` = ?', [$amsva_image_id]);
                    if ((string) $amsva_image['type'] === 'base') {
                        $amsva_next = Db::first('SELECT * FROM `product_images` WHERE `product_id` = ? ORDER BY `id` ASC LIMIT 1', [$amsva_product_id]);
                        if ($amsva_next !== null) { Db::update('product_images', ['type' => 'base'], '`id` = ?', [(int) $amsva_next['id']]); }
                    }
                });
                CatalogAdmin::removeImage((string) $amsva_image['path']);
            }
        } finally { flock($amsva_lock, LOCK_UN); fclose($amsva_lock); }
        $this->redirect(isset($amsva_product_id) ? '/admin/catalog/products/edit/' . $amsva_product_id : '/admin/catalog/products');
    }

    /* ===============================================================
     | Catalog — categories
     * =============================================================*/
    public function categories(array $amsva_params = []): void
    {
        $this->requireAdmin();

        View::render('admin/pages/categories/index', array_merge($this->adminShared(), [
            'amsva_page_title'  => 'Categories',
            'amsva_category_tree' => $this->adminCategoryTree(),
            'amsva_product_counts' => self::categoryProductCounts(),
        ]), 'admin/layouts/master');
    }

    private static function categoryProductCounts(): array
    {
        $amsva_counts = [];

        foreach (Db::select('SELECT `category_id`, COUNT(*) AS `amsva_count` FROM `product_categories` GROUP BY `category_id`') as $amsva_row) {
            $amsva_counts[(int) $amsva_row['category_id']] = (int) $amsva_row['amsva_count'];
        }

        return $amsva_counts;
    }

    public function categoryCreate(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $this->renderCategoryForm(null);
    }

    public function categoryStore(array $amsva_params = []): void
    {
        $this->requireAdmin();

        if ($this->saveCategory(null) !== null) {
            Flash::success('Category created successfully.');
            $this->redirect('/admin/catalog/categories');
        }

        $this->redirect('/admin/catalog/categories/create');
    }

    public function categoryEdit(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_category = Catalog::categoryById((int) ($amsva_params['id'] ?? 0));

        if ($amsva_category === null) {
            self::abort(404, 'Category not found.');
        }

        $this->renderCategoryForm($amsva_category);
    }

    public function categoryUpdate(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_category_id = (int) ($amsva_params['id'] ?? 0);

        if (Db::count('categories', '`id` = ?', [$amsva_category_id]) === 0) {
            self::abort(404, 'Category not found.');
        }

        if ($this->saveCategory($amsva_category_id) !== null) {
            Flash::success('Category updated successfully.');
        }

        $this->redirect('/admin/catalog/categories');
    }

    private function renderCategoryForm(?array $amsva_category): void
    {
        View::render('admin/pages/categories/form', array_merge($this->adminShared(), [
            'amsva_page_title'    => $amsva_category === null ? 'Create Category' : 'Edit Category',
            'amsva_category'      => $amsva_category,
            'amsva_category_tree' => $this->adminCategoryTree(),
            'amsva_old'           => Session::get('amsva_old_category', []),
        ]), 'admin/layouts/master');
    }

    private function saveCategory(?int $amsva_category_id): ?int
    {
        $amsva_payload = [
            'parent_id'        => Request::integer('parent_id'),
            'position'         => Request::integer('position', 0),
            'status'           => Request::boolean('status') ? 1 : 0,
            'display_mode'     => Request::string('display_mode', 'products_and_description'),
            'name'             => Request::string('name'),
            'description'      => (string) (Request::post('description') ?? ''),
            'meta_title'       => Request::string('meta_title'),
            'meta_description' => Request::string('meta_description'),
            'meta_keywords'    => Request::string('meta_keywords'),
            'updated_at'       => Db::now(),
        ];

        $amsva_validator = new Validator($amsva_payload, ['name' => 'required|max:191']);

        if (! $amsva_validator->validate()->passes()) {
            Flash::error($amsva_validator->firstError());
            Session::put('amsva_old_category', $_POST);

            return null;
        }

        $amsva_lock = fopen(Config::storagePath('cache') . '/catalog-images.lock', 'c');
        if (! $amsva_lock || ! flock($amsva_lock, LOCK_EX)) { Flash::error('Could not lock category storage.'); return null; }
        try {
            $amsva_payload['slug'] = Helper::slug(Request::string('slug') ?: $amsva_payload['name']);
            if (strlen($amsva_payload['slug']) > 180 || Db::count('categories', '`slug` = ? AND `id` <> ?', [$amsva_payload['slug'], $amsva_category_id ?? 0]) > 0) {
                Flash::error('Choose a unique category slug of at most 180 characters.');
                Session::put('amsva_old_category', $_POST);
                return null;
            }
            $amsva_parent_id = (int) $amsva_payload['parent_id'];
            if ($amsva_parent_id < 0) { Flash::error('Select a valid parent category.'); Session::put('amsva_old_category', $_POST); return null; }
            $amsva_seen = [];
            while ($amsva_parent_id > 0) {
                if ($amsva_parent_id === $amsva_category_id || isset($amsva_seen[$amsva_parent_id])) {
                    Flash::error('A category cannot be its own ancestor.'); Session::put('amsva_old_category', $_POST); return null;
                }
                $amsva_seen[$amsva_parent_id] = true;
                $amsva_parent = Db::first('SELECT `parent_id` FROM `categories` WHERE `id` = ?', [$amsva_parent_id]);
                if ($amsva_parent === null) { Flash::error('Select a valid parent category.'); Session::put('amsva_old_category', $_POST); return null; }
                $amsva_parent_id = (int) $amsva_parent['parent_id'];
            }
            $amsva_old = $amsva_category_id ? Db::first('SELECT * FROM `categories` WHERE `id` = ?', [$amsva_category_id]) : null;
            $amsva_old_path = (string) ($amsva_old['image'] ?? '');
            $amsva_new_path = '';
            try {
                $amsva_file = Request::file('image');
                CatalogAdmin::validateImages($amsva_file === null ? [] : [$amsva_file], 1);
                if ($amsva_file !== null) {
                    $amsva_new_path = CatalogAdmin::storeImage($amsva_file, 'categories', $amsva_payload['slug']);
                    $amsva_payload['image'] = $amsva_new_path;
                } elseif ($amsva_old && $amsva_old['slug'] !== $amsva_payload['slug']) {
                    $amsva_new_path = CatalogAdmin::copyCategoryImage($amsva_old_path, $amsva_payload['slug']);
                    $amsva_payload['image'] = $amsva_new_path;
                } elseif ($amsva_category_id === null) { $amsva_payload['image'] = ''; }
                if ($amsva_category_id === null) {
                    $amsva_payload['created_at'] = Db::now();
                    $amsva_category_id = Db::insert('categories', $amsva_payload);
                } else { Db::update('categories', $amsva_payload, '`id` = ?', [$amsva_category_id]); }
            } catch (Throwable $amsva_exception) {
                if ($amsva_new_path !== '' && $amsva_new_path !== $amsva_old_path) { CatalogAdmin::removeImage($amsva_new_path); }
                error_log('Category save failed: ' . $amsva_exception->getMessage());
                Flash::error($amsva_exception instanceof InvalidArgumentException || ($amsva_exception instanceof RuntimeException && ! ($amsva_exception instanceof PDOException)) ? $amsva_exception->getMessage() : 'Could not save the category.');
                Session::put('amsva_old_category', $_POST);
                return null;
            }
            if ($amsva_new_path !== '' && $amsva_new_path !== $amsva_old_path) { CatalogAdmin::removeImage($amsva_old_path); }
            Session::forget('amsva_old_category');
            return $amsva_category_id;
        } finally { flock($amsva_lock, LOCK_UN); fclose($amsva_lock); }
    }

    public function categoryDelete(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_category_id = (int) ($amsva_params['id'] ?? 0);

        $amsva_old_image = (string) Db::value('SELECT `image` FROM `categories` WHERE `id` = ?', [$amsva_category_id], '');
        Db::delete('categories', '`id` = ?', [$amsva_category_id]);
        CatalogAdmin::removeImage($amsva_old_image);
        Db::delete('product_categories', '`category_id` = ?', [$amsva_category_id]);

        $this->flashRedirect('success', 'Category deleted successfully.', '/admin/catalog/categories');
    }

    /* ===============================================================
     | Sales — orders
     * =============================================================*/
    public function orders(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_page = max(1, Request::integer('page', 1));
        $amsva_per_page = 15;
        $amsva_search = Request::string('search');
        $amsva_status = Request::string('status');

        $amsva_wheres = ['1'];
        $amsva_binds = [];

        if ($amsva_search !== '') {
            $amsva_full_name = Db::driver() === 'mysql' ? "CONCAT(COALESCE(`customer_first_name`, ''), ' ', COALESCE(`customer_last_name`, ''))" : "(COALESCE(`customer_first_name`, '') || ' ' || COALESCE(`customer_last_name`, ''))";
            $amsva_wheres[] = '(`customer_email` LIKE ? OR `customer_first_name` LIKE ? OR `customer_last_name` LIKE ? OR ' . $amsva_full_name . ' LIKE ? OR `id` = ?)';
            for ($amsva_i = 0; $amsva_i < 4; $amsva_i++) $amsva_binds[] = '%' . $amsva_search . '%';
            $amsva_binds[] = ctype_digit($amsva_search) ? (int) $amsva_search : 0;
        }

        if ($amsva_status !== '') {
            $amsva_wheres[] = '`status` = ?';
            $amsva_binds[] = $amsva_status;
        }

        $amsva_where_sql = implode(' AND ', $amsva_wheres);
        $amsva_total = (int) Db::value('SELECT COUNT(*) FROM `orders` WHERE ' . $amsva_where_sql, $amsva_binds, 0);

        $amsva_orders = Db::select(
            'SELECT * FROM `orders` WHERE ' . $amsva_where_sql . ' ORDER BY `id` DESC LIMIT ' . $amsva_per_page . ' OFFSET ' . (($amsva_page - 1) * $amsva_per_page),
            $amsva_binds
        );

        View::render('admin/pages/orders/index', array_merge($this->adminShared(), [
            'amsva_page_title' => 'Orders',
            'amsva_orders'     => $amsva_orders,
            'amsva_total'      => $amsva_total,
            'amsva_search'     => $amsva_search,
            'amsva_status'     => $amsva_status,
            'amsva_statuses'   => Orders::statuses(),
            'amsva_pagination' => Helper::paginate($amsva_total, $amsva_per_page, $amsva_page, '/admin/sales/orders', array_filter(['search' => $amsva_search, 'status' => $amsva_status])),
        ]), 'admin/layouts/master');
    }

    public function orderView(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_order_id = (int) ($amsva_params['id'] ?? 0);
        $amsva_order = Orders::orderById($amsva_order_id);

        if ($amsva_order === null) {
            self::abort(404, 'Order not found.');
        }

        $amsva_customer = $amsva_order['customer_id'] ? Db::first('SELECT * FROM `customers` WHERE `id` = ? LIMIT 1', [(int) $amsva_order['customer_id']]) : null;

        View::render('admin/pages/orders/view', array_merge($this->adminShared(), [
            'amsva_page_title'   => 'Order #' . $amsva_order_id,
            'amsva_order'        => $amsva_order,
            'amsva_order_id'     => $amsva_order_id,
            'amsva_customer'     => $amsva_customer,
            'amsva_items'        => Orders::orderItems($amsva_order_id),
            'amsva_addresses'    => Orders::orderAddresses($amsva_order_id),
            'amsva_payment'      => Orders::orderPayment($amsva_order_id),
            'amsva_invoices'     => Orders::invoices($amsva_order_id),
            'amsva_shipments'    => Orders::shipments($amsva_order_id),
            'amsva_refunds'      => Orders::refunds($amsva_order_id),
            'amsva_comments'     => Orders::comments($amsva_order_id),
            'amsva_transactions' => Orders::transactions($amsva_order_id),
            'amsva_statuses'     => Orders::statuses(),
            'amsva_status'       => Helper::orderStatus((string) $amsva_order['status']),
            'amsva_invoiceable'  => Orders::invoiceableQtys($amsva_order_id),
            'amsva_shippable'    => Orders::shippableQtys($amsva_order_id),
            'amsva_refundable'   => Orders::refundableQtys($amsva_order_id),
        ]), 'admin/layouts/master');
    }

    public function orderStatus(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_order_id = (int) ($amsva_params['id'] ?? 0);
        $amsva_status = Request::string('status');

        if (! array_key_exists($amsva_status, Orders::statuses()) || $amsva_status === 'canceled') {
            $this->flashRedirect('error', 'Invalid order status.', '/admin/sales/orders/view/' . $amsva_order_id);
        }

        $amsva_order = Orders::orderById($amsva_order_id);
        if ($amsva_order === null || in_array((string) $amsva_order['status'], ['canceled', 'closed'], true)) {
            $this->flashRedirect('error', 'Canceled or closed orders cannot be reopened.', '/admin/sales/orders/view/' . $amsva_order_id);
        }
        // The conditional update cannot revive an order canceled concurrently.
        $amsva_updated = Db::update('orders', ['status' => $amsva_status, 'updated_at' => Db::now()], '`id` = ? AND `status` NOT IN (?, ?)', [$amsva_order_id, 'canceled', 'closed']);
        if ($amsva_updated === 0 && (string) $amsva_order['status'] !== $amsva_status) $this->flashRedirect('error', 'Order status changed. Please reload.', '/admin/sales/orders/view/' . $amsva_order_id);
        Orders::addComment($amsva_order_id, 'Order status changed to ' . str_replace('_', ' ', ucfirst($amsva_status)) . '.');

        $this->flashRedirect('success', 'Order status updated.', '/admin/sales/orders/view/' . $amsva_order_id);
    }

    public function orderComment(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_order_id = (int) ($amsva_params['id'] ?? 0);
        $amsva_comment = trim(Request::string('comment'));

        if ($amsva_comment === '') {
            $this->flashRedirect('error', 'Comment cannot be empty.', '/admin/sales/orders/view/' . $amsva_order_id);
        }

        Orders::addComment($amsva_order_id, $amsva_comment, Request::boolean('customer_notified'));

        $this->flashRedirect('success', 'Comment added.', '/admin/sales/orders/view/' . $amsva_order_id);
    }

    public function orderCancel(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_order_id = (int) ($amsva_params['id'] ?? 0);

        if (!Orders::cancelUnfulfilled($amsva_order_id)) {
            $this->flashRedirect('error', 'Only unfulfilled orders without invoices, shipments, refunds or payment records can be canceled; stock must be available for restoration.', '/admin/sales/orders/view/' . $amsva_order_id);
        }

        $this->flashRedirect('success', 'Order canceled and stock restored.', '/admin/sales/orders/view/' . $amsva_order_id);
    }

    public function invoiceCreate(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_order_id = (int) ($amsva_params['id'] ?? 0);
        $amsva_order_guard = Orders::orderById($amsva_order_id);
        if ($amsva_order_guard === null || in_array((string) $amsva_order_guard['status'], ['canceled', 'closed'], true)) {
            $this->flashRedirect('error', 'Documents cannot be created for canceled or closed orders.', '/admin/sales/orders/view/' . $amsva_order_id);
        }

        $amsva_invoice_id = Orders::createInvoice($amsva_order_id, (array) (Request::post('qty') ?? []), Request::string('state', 'paid'));

        if ($amsva_invoice_id === null) {
            $this->flashRedirect('error', 'There is nothing left to invoice for this order.', '/admin/sales/orders/view/' . $amsva_order_id);
        }

        $amsva_payment_method = (string) (Request::post('payment_transaction') ?? '');
        $amsva_order = Orders::orderById($amsva_order_id);

        if ($amsva_payment_method !== '' && $amsva_order !== null) {
            $amsva_invoice = Db::first('SELECT * FROM `order_invoices` WHERE `id` = ?', [$amsva_invoice_id]);
            Db::insert('order_transactions', [
                'transaction_id' => strtoupper(substr($amsva_payment_method, 0, 4)) . '-' . date('Ymd') . '-' . str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
                'status'         => 'paid',
                'title'          => 'Manual ' . ucfirst($amsva_payment_method) . ' payment record (not provider verified)',
                'amount'         => (float) ($amsva_invoice['grand_total'] ?? 0),
                'price'          => (float) ($amsva_invoice['grand_total'] ?? 0),
                'order_id'       => $amsva_order_id,
                'invoice_id'     => $amsva_invoice_id,
                'created_at'     => Db::now(),
            ]);

            Orders::updateStatus($amsva_order_id, 'processing');
        }

        $this->flashRedirect('success', 'Invoice created successfully.', '/admin/sales/orders/view/' . $amsva_order_id);
    }

    public function shipmentCreate(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_order_id = (int) ($amsva_params['id'] ?? 0);
        $amsva_order_guard = Orders::orderById($amsva_order_id);
        if ($amsva_order_guard === null || in_array((string) $amsva_order_guard['status'], ['canceled', 'closed'], true)) {
            $this->flashRedirect('error', 'Documents cannot be created for canceled or closed orders.', '/admin/sales/orders/view/' . $amsva_order_id);
        }

        $amsva_shipment_id = Orders::createShipment(
            $amsva_order_id,
            (array) (Request::post('qty') ?? []),
            Request::string('carrier_title', 'Manual'),
            Request::string('track_number')
        );

        if ($amsva_shipment_id === null) {
            $this->flashRedirect('error', 'There is nothing left to ship for this order.', '/admin/sales/orders/view/' . $amsva_order_id);
        }

        $this->flashRedirect('success', 'Shipment created successfully.', '/admin/sales/orders/view/' . $amsva_order_id);
    }

    public function refundCreate(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_order_id = (int) ($amsva_params['id'] ?? 0);
        $amsva_order_guard = Orders::orderById($amsva_order_id);
        if ($amsva_order_guard === null || in_array((string) $amsva_order_guard['status'], ['canceled', 'closed'], true)) {
            $this->flashRedirect('error', 'Documents cannot be created for canceled or closed orders.', '/admin/sales/orders/view/' . $amsva_order_id);
        }

        $amsva_refund_id = Orders::createRefund(
            $amsva_order_id,
            (array) (Request::post('qty') ?? []),
            Request::float('adjustment_refund'),
            Request::float('adjustment_fee')
        );

        if ($amsva_refund_id === null) {
            $this->flashRedirect('error', 'There is nothing to refund for this order.', '/admin/sales/orders/view/' . $amsva_order_id);
        }

        $this->flashRedirect('success', 'Refund created successfully.', '/admin/sales/orders/view/' . $amsva_order_id);
    }

    /* ===============================================================
     | Customers
     * =============================================================*/
    public function customers(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_page = max(1, Request::integer('page', 1));
        $amsva_per_page = 15;
        $amsva_search = Request::string('search');
        $amsva_group = Request::integer('group');

        $amsva_wheres = ['1'];
        $amsva_binds = [];

        if ($amsva_search !== '') {
            $amsva_full_name = Db::driver() === 'mysql' ? "CONCAT(COALESCE(`first_name`, ''), ' ', COALESCE(`last_name`, ''))" : "(COALESCE(`first_name`, '') || ' ' || COALESCE(`last_name`, ''))";
            $amsva_wheres[] = '(`email` LIKE ? OR `first_name` LIKE ? OR `last_name` LIKE ? OR ' . $amsva_full_name . ' LIKE ?)';
            for ($amsva_i = 0; $amsva_i < 4; $amsva_i++) $amsva_binds[] = '%' . $amsva_search . '%';
        }

        if ($amsva_group > 0) {
            $amsva_wheres[] = '`customer_group_id` = ?';
            $amsva_binds[] = $amsva_group;
        }

        $amsva_where_sql = implode(' AND ', $amsva_wheres);
        $amsva_total = (int) Db::value('SELECT COUNT(*) FROM `customers` WHERE ' . $amsva_where_sql, $amsva_binds, 0);

        $amsva_customers = Db::select(
            'SELECT c.*, g.`name` AS `amsva_group_name`,
                    (SELECT COUNT(*) FROM `orders` o WHERE o.`customer_id` = c.`id`) AS `amsva_orders_count`,
                    COALESCE((SELECT SUM(`grand_total`) FROM `orders` o WHERE o.`customer_id` = c.`id`), 0) AS `amsva_total_spent`
               FROM `customers` c
               LEFT JOIN `customer_groups` g ON g.`id` = c.`customer_group_id`
              WHERE ' . str_replace('`email`', 'c.`email`', str_replace('`first_name`', 'c.`first_name`', str_replace('`last_name`', 'c.`last_name`', str_replace('`customer_group_id`', 'c.`customer_group_id`', $amsva_where_sql)))) . '
              ORDER BY c.`id` DESC LIMIT ' . $amsva_per_page . ' OFFSET ' . (($amsva_page - 1) * $amsva_per_page),
            $amsva_binds
        );

        View::render('admin/pages/customers/index', array_merge($this->adminShared(), [
            'amsva_page_title' => 'Customers',
            'amsva_customers'  => $amsva_customers,
            'amsva_total'      => $amsva_total,
            'amsva_search'     => $amsva_search,
            'amsva_group'      => $amsva_group,
            'amsva_groups'     => Db::select('SELECT * FROM `customer_groups` ORDER BY `id` ASC'),
            'amsva_pagination' => Helper::paginate($amsva_total, $amsva_per_page, $amsva_page, '/admin/customers/customers', array_filter(['search' => $amsva_search, 'group' => $amsva_group ?: ''])),
        ]), 'admin/layouts/master');
    }

    public function customerView(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_customer_id = (int) ($amsva_params['id'] ?? 0);
        $amsva_customer = Db::first('SELECT * FROM `customers` WHERE `id` = ? LIMIT 1', [$amsva_customer_id]);

        if ($amsva_customer === null) {
            self::abort(404, 'Customer not found.');
        }

        View::render('admin/pages/customers/view', array_merge($this->adminShared(), [
            'amsva_page_title' => $amsva_customer['first_name'] . ' ' . $amsva_customer['last_name'],
            'amsva_customer'   => $amsva_customer,
            'amsva_customer_id'=> $amsva_customer_id,
            'amsva_addresses'  => Db::select('SELECT * FROM `customer_addresses` WHERE `customer_id` = ? ORDER BY `id` DESC', [$amsva_customer_id]),
            'amsva_orders'     => Orders::forCustomer($amsva_customer_id),
            'amsva_reviews'    => Db::select(
                'SELECT r.*, p.`name` AS `amsva_product_name`, p.`slug` AS `amsva_product_slug`
                   FROM `customer_reviews` r LEFT JOIN `products` p ON p.`id` = r.`product_id`
                  WHERE r.`customer_id` = ? ORDER BY r.`id` DESC',
                [$amsva_customer_id]
            ),
            'amsva_wishlist'   => Db::select(
                'SELECT w.`product_id`, p.`name` AS `amsva_product_name`, p.`price`
                   FROM `customer_wishlist` w LEFT JOIN `products` p ON p.`id` = w.`product_id`
                  WHERE w.`customer_id` = ? ORDER BY w.`id` DESC',
                [$amsva_customer_id]
            ),
            'amsva_group'      => Db::first('SELECT * FROM `customer_groups` WHERE `id` = ? LIMIT 1', [(int) $amsva_customer['customer_group_id']]),
        ]), 'admin/layouts/master');
    }

    /* ===============================================================
     | Admin user account
     * =============================================================*/
    public function account(array $amsva_params = []): void
    {
        $this->requireAdmin();

        View::render('admin/pages/account/index', array_merge($this->adminShared(), [
            'amsva_page_title' => 'My Account',
            'amsva_user'       => Auth::admin(),
            'amsva_roles'      => Db::select('SELECT * FROM `roles` ORDER BY `id` ASC'),
            'amsva_social_diagnostics' => (($amsva_admin = Auth::admin()) !== null && ($amsva_admin['role_name'] ?? '') === 'Administrator' && ($amsva_admin['role_permission_type'] ?? '') === 'all') ? array_merge(SocialAuth::diagnostics(), ['database_ready' => SocialAuth::databaseReady()]) : null,
        ]), 'admin/layouts/master');
    }

    public function accountPost(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_user = Auth::admin();
        $amsva_user_id = (int) $amsva_user['id'];

        $amsva_validator = new Validator(Request::all(), [
            'name'  => 'required|max:191',
            'email' => 'required|email',
        ]);

        if (! $amsva_validator->validate()->passes()) {
            $this->flashRedirect('error', $amsva_validator->firstError(), '/admin/user/account');
        }

        if (Db::count('core_users', '`email` = ? AND `id` <> ?', [strtolower(Request::string('email')), $amsva_user_id]) > 0) {
            $this->flashRedirect('error', 'That e-mail is already in use.', '/admin/user/account');
        }

        $amsva_update = [
            'name'       => Request::string('name'),
            'email'      => strtolower(Request::string('email')),
            'updated_at' => Db::now(),
        ];

        $amsva_new_password = (string) (Request::post('new_password') ?? '');

        if ($amsva_new_password !== '') {
            if (! Helper::verifyPassword((string) Request::post('current_password'), (string) $amsva_user['password'])) {
                $this->flashRedirect('error', 'Your current password is incorrect.', '/admin/user/account');
            }

            if (!Helper::validNewPassword($amsva_new_password) || $amsva_new_password !== Request::post('new_password_confirmation')) {
                $this->flashRedirect('error', 'Passwords must match and contain between 12 and 72 bytes.', '/admin/user/account');
            }
            $amsva_update['password'] = Helper::hash($amsva_new_password);
        }

        Db::update('core_users', $amsva_update, '`id` = ?', [$amsva_user_id]);

        $this->flashRedirect('success', 'Account updated successfully.', '/admin/user/account');
    }

    /* ===============================================================
     | Exports (CSV)
     * =============================================================*/
    public function export(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_type = (string) ($amsva_params['type'] ?? '');

        $amsva_map = [
            'orders'    => ['`orders`', ['id', 'status', 'customer_email', 'grand_total', 'total_qty_ordered', 'created_at']],
            'products'  => ['`products`', ['id', 'sku', 'name', 'type', 'price', 'special_price', 'status']],
            'customers' => ['`customers`', ['id', 'email', 'first_name', 'last_name', 'phone', 'customer_group_id', 'created_at']],
        ];

        if (! isset($amsva_map[$amsva_type])) {
            self::abort(404, 'Unknown export type.');
        }

        [$amsva_table, $amsva_columns] = $amsva_map[$amsva_type];

        $amsva_rows = Db::select('SELECT ' . implode(', ', $amsva_columns) . ' FROM ' . $amsva_table . ' ORDER BY `id` DESC');

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="amsva-' . $amsva_type . '-' . date('Ymd-His') . '.csv"');

        $amsva_handle = fopen('php://output', 'w');

        // Disable the proprietary escape and neutralize spreadsheet formulas.
        $amsva_escape = '';

        fputcsv($amsva_handle, $amsva_columns, ',', '"', $amsva_escape);

        foreach ($amsva_rows as $amsva_row) {
            fputcsv($amsva_handle, array_map([Helper::class, 'csvSafeCell'], array_values($amsva_row)), ',', '"', $amsva_escape);
        }

        fclose($amsva_handle);
        exit;
    }
}
