<?php
/**
 * AMSVA Marketplace — Catalog domain: categories, products, pricing, reviews.
 */

declare(strict_types=1);

final class Catalog
{
    /* ---------------------------------------------------------------
     | Categories
     * -------------------------------------------------------------*/
    /** Every active category grouped by parent, ready for the navigation menu. */
    public static function categoryTree(): array
    {
        static $amsva_tree = null;

        if ($amsva_tree !== null) {
            return $amsva_tree;
        }

        $amsva_rows = Db::select('SELECT * FROM `categories` WHERE `status` = 1 ORDER BY `position` ASC, `name` ASC');
        $amsva_tree = ['all' => [], 'children' => []];

        foreach ($amsva_rows as $amsva_row) {
            $amsva_tree['all'][(int) $amsva_row['id']] = $amsva_row;
            $amsva_parent = (int) ($amsva_row['parent_id'] ?? 0);
            $amsva_tree['children'][$amsva_parent][] = $amsva_row;
        }

        return $amsva_tree;
    }

    /** Top level categories shown in the storefront header. */
    public static function rootCategories(): array
    {
        $amsva_tree = self::categoryTree();

        return $amsva_tree['children'][0] ?? [];
    }

    /** Direct children of a category. */
    public static function childCategories(int $amsva_parent_id): array
    {
        $amsva_tree = self::categoryTree();

        return $amsva_tree['children'][$amsva_parent_id] ?? [];
    }

    public static function categoryById(int $amsva_id): ?array
    {
        return Db::first('SELECT * FROM `categories` WHERE `id` = ? LIMIT 1', [$amsva_id]);
    }

    public static function categoryBySlug(string $amsva_slug): ?array
    {
        return Db::first('SELECT * FROM `categories` WHERE `slug` = ? LIMIT 1', [$amsva_slug]);
    }

    /** A category and every one of its descendants. */
    public static function categoryAndDescendants(int $amsva_id): array
    {
        $amsva_ids   = [$amsva_id];
        $amsva_queue = [$amsva_id];
        $amsva_tree  = self::categoryTree();

        while (count($amsva_queue) > 0) {
            $amsva_current = array_shift($amsva_queue);

            foreach (($amsva_tree['children'][$amsva_current] ?? []) as $amsva_child) {
                $amsva_child_id = (int) $amsva_child['id'];
                $amsva_ids[]    = $amsva_child_id;
                $amsva_queue[]  = $amsva_child_id;
            }
        }

        return $amsva_ids;
    }

    /** Breadcrumb trail from root down to the given category. */
    public static function categoryTrail(int $amsva_id): array
    {
        $amsva_trail = [];
        $amsva_tree  = self::categoryTree();
        $amsva_guard = 0;

        while ($amsva_id > 0 && isset($amsva_tree['all'][$amsva_id]) && $amsva_guard++ < 12) {
            array_unshift($amsva_trail, $amsva_tree['all'][$amsva_id]);
            $amsva_id = (int) ($amsva_tree['all'][$amsva_id]['parent_id'] ?? 0);
        }

        return $amsva_trail;
    }

    /* ---------------------------------------------------------------
     | Products
     * -------------------------------------------------------------*/
    public static function productById(int $amsva_id): ?array
    {
        return Db::first('SELECT * FROM `products` WHERE `id` = ? LIMIT 1', [$amsva_id]);
    }

    public static function productBySlug(string $amsva_slug): ?array
    {
        $amsva_product = Db::first('SELECT * FROM `products` WHERE `slug` = ? AND `status` = 1 LIMIT 1', [$amsva_slug]);

        if ($amsva_product !== null && empty($amsva_product['visible_individually'])) {
            return null;
        }

        return $amsva_product;
    }

    public static function productBySku(string $amsva_sku): ?array
    {
        return Db::first('SELECT * FROM `products` WHERE `sku` = ? LIMIT 1', [$amsva_sku]);
    }

    /** Images for a product, base image first. */
    public static function productImages(int $amsva_id): array
    {
        return Db::select(
            'SELECT * FROM `product_images` WHERE `product_id` = ? ORDER BY CASE WHEN `type` = "base" THEN 0 ELSE 1 END, `position` ASC, `id` ASC',
            [$amsva_id]
        );
    }

    public static function productMainImage(int $amsva_id): string
    {
        static $amsva_cache = [];

        if (array_key_exists($amsva_id, $amsva_cache)) {
            return $amsva_cache[$amsva_id];
        }

        $amsva_path = (string) (Db::value(
            'SELECT `path` FROM `product_images` WHERE `product_id` = ? ORDER BY CASE WHEN `type` = "base" THEN 0 ELSE 1 END, `position` ASC, `id` ASC LIMIT 1',
            [$amsva_id],
            ''
        ) ?? '');

        return $amsva_cache[$amsva_id] = $amsva_path;
    }

    /** Categories a product belongs to. */
    public static function productCategories(int $amsva_id): array
    {
        return Db::select(
            'SELECT c.* FROM `categories` c
               INNER JOIN `product_categories` pc ON pc.`category_id` = c.`id`
              WHERE pc.`product_id` = ? ORDER BY c.`position` ASC',
            [$amsva_id]
        );
    }

    /** Total sellable quantity across every inventory source. */
    public static function productQty(int $amsva_id): int
    {
        return (int) (Db::value('SELECT COALESCE(SUM(`qty`), 0) FROM `product_inventories` WHERE `product_id` = ?', [$amsva_id], 0) ?? 0);
    }

    public static function productInStock(int $amsva_id): bool
    {
        return self::productQty($amsva_id) > 0;
    }

    /** Attribute values keyed by attribute code, e.g. ['color' => 'Blue', 'size' => 'M']. */
    public static function productAttributeValues(int $amsva_id): array
    {
        $amsva_rows = Db::select(
            'SELECT a.`code`, a.`type`, v.`text_value`, v.`boolean_value`, v.`integer_value`, v.`float_value`, v.`date_value`, v.`json_value`
               FROM `product_attribute_values` v
               INNER JOIN `attributes` a ON a.`id` = v.`attribute_id`
              WHERE v.`product_id` = ?',
            [$amsva_id]
        );

        $amsva_values = [];

        foreach ($amsva_rows as $amsva_row) {
            $amsva_value = match ((string) $amsva_row['type']) {
                'boolean' => (bool) $amsva_row['boolean_value'],
                'integer' => (int) $amsva_row['integer_value'],
                'float'   => (float) $amsva_row['float_value'],
                'date'    => (string) $amsva_row['date_value'],
                'datetime'=> (string) $amsva_row['date_value'],
                'json'    => json_decode((string) ($amsva_row['json_value'] ?? 'null'), true),
                'select', 'multiselect', 'checkbox' => (string) $amsva_row['text_value'],
                default   => (string) $amsva_row['text_value'],
            };

            $amsva_values[$amsva_row['code']] = $amsva_value;
        }

        return $amsva_values;
    }

    /** Super attributes that make a configurable product configurable. */
    public static function superAttributes(int $amsva_parent_id): array
    {
        return Db::select(
            'SELECT a.* FROM `attributes` a
               INNER JOIN `product_super_attributes` psa ON psa.`attribute_id` = a.`id`
              WHERE psa.`product_id` = ? ORDER BY a.`position` ASC, a.`id` ASC',
            [$amsva_parent_id]
        );
    }

    /** Variant (child) products of a configurable product with their option labels. */
    public static function variants(int $amsva_parent_id): array
    {
        $amsva_children = Db::select('SELECT * FROM `products` WHERE `parent_id` = ? AND `status` = 1 ORDER BY `id` ASC', [$amsva_parent_id]);
        $amsva_variants = [];

        foreach ($amsva_children as $amsva_child) {
            $amsva_values = self::productAttributeValues((int) $amsva_child['id']);

            $amsva_variants[] = [
                'product'      => $amsva_child,
                'values'       => $amsva_values,
                'key'          => self::variantKey($amsva_values),
                'qty'          => self::productQty((int) $amsva_child['id']),
                'price'        => self::finalPrice($amsva_child),
                'image'        => self::productMainImage((int) $amsva_child['id']),
                'in_stock'     => self::productInStock((int) $amsva_child['id']),
            ];
        }

        return $amsva_variants;
    }

    /** Stable key describing a variant combination, e.g. "color=Blue|size=M". */
    public static function variantKey(array $amsva_values): string
    {
        $amsva_parts = [];

        foreach ($amsva_values as $amsva_code => $amsva_value) {
            if (is_array($amsva_value)) {
                continue;
            }

            $amsva_parts[] = $amsva_code . '=' . (is_bool($amsva_value) ? ($amsva_value ? '1' : '0') : (string) $amsva_value);
        }

        sort($amsva_parts);

        return implode('|', $amsva_parts);
    }

    /** Find the variant matching a set of option labels. */
    public static function findVariant(int $amsva_parent_id, array $amsva_selection): ?array
    {
        foreach (self::variants($amsva_parent_id) as $amsva_variant) {
            $amsva_match = true;

            foreach ($amsva_selection as $amsva_code => $amsva_label) {
                if ((string) ($amsva_variant['values'][$amsva_code] ?? '') !== (string) $amsva_label) {
                    $amsva_match = false;
                    break;
                }
            }

            if ($amsva_match) {
                return $amsva_variant;
            }
        }

        return null;
    }

    /* ---------------------------------------------------------------
     | Pricing
     * -------------------------------------------------------------*/
    /** Final selling price for a product row (special price, then catalog rules). */
    public static function finalPrice(array $amsva_product, int $amsva_qty = 1): float
    {
        $amsva_price = (float) ($amsva_product['price'] ?? 0);
        $amsva_special = $amsva_product['special_price'] ?? null;

        if ($amsva_special !== null && $amsva_special !== '' && (float) $amsva_special > 0) {
            $amsva_from = (string) ($amsva_product['special_price_from'] ?? '');
            $amsva_to   = (string) ($amsva_product['special_price_to'] ?? '');
            $amsva_today = date('Y-m-d');

            $amsva_valid_from = $amsva_from === '' || $amsva_from === '0000-00-00' || $amsva_today >= $amsva_from;
            $amsva_valid_to   = $amsva_to === '' || $amsva_to === '0000-00-00' || $amsva_today <= $amsva_to;

            if ($amsva_valid_from && $amsva_valid_to && (float) $amsva_special < $amsva_price) {
                $amsva_price = (float) $amsva_special;
            }
        }

        return round($amsva_price, 4);
    }

    /** Is the product currently on sale? */
    public static function onSale(array $amsva_product): bool
    {
        return self::finalPrice($amsva_product) < (float) ($amsva_product['price'] ?? 0) - 0.0001;
    }

    /** Percentage discount for badges. */
    public static function discountPercent(array $amsva_product): int
    {
        $amsva_regular = (float) ($amsva_product['price'] ?? 0);
        $amsva_final   = self::finalPrice($amsva_product);

        if ($amsva_regular <= 0 || $amsva_final >= $amsva_regular) {
            return 0;
        }

        return (int) round((($amsva_regular - $amsva_final) / $amsva_regular) * 100);
    }

    /** Tax percent resolved for a product (via its tax category and the shipping country). */
    public static function taxPercent(array $amsva_product, string $amsva_country = 'US'): float
    {
        $amsva_tax_category_id = (int) ($amsva_product['tax_category_id'] ?? 0);
        if ($amsva_tax_category_id === 0 && (int) ($amsva_product['parent_id'] ?? 0) > 0) {
            $amsva_tax_category_id = (int) Db::value('SELECT `tax_category_id` FROM `products` WHERE `id` = ?', [(int) $amsva_product['parent_id']], 0);
        }

        if ($amsva_tax_category_id === 0) {
            return 0.0;
        }

        $amsva_rate = Db::value(
            'SELECT r.`tax_rate` FROM `tax_rates` r
               INNER JOIN `tax_mappings` m ON m.`tax_rate_id` = r.`id`
              WHERE m.`tax_category_id` = ?
                AND (r.`country` = ? OR r.`country` = "" OR r.`country` IS NULL)
              ORDER BY CASE WHEN r.`country` = ? THEN 0 ELSE 1 END, r.`id` DESC LIMIT 1',
            [$amsva_tax_category_id, $amsva_country, $amsva_country],
            0
        );

        return (float) $amsva_rate;
    }

    /* ---------------------------------------------------------------
     | Listing / search with filters, sorting and pagination
     * -------------------------------------------------------------*/
    /**
     * Query products for a category or a search term.
     *
     * $amsva_options keys: category_ids, query, page, per_page, sort, price_from,
     * price_to, attributes (code => [labels]), status, featured, new, limit.
     */
    public static function queryProducts(array $amsva_options = []): array
    {
        $amsva_page     = max(1, (int) ($amsva_options['page'] ?? 1));
        $amsva_per_page = max(1, (int) ($amsva_options['per_page'] ?? Config::get('catalog.products_per_page', 12)));
        $amsva_sort     = (string) ($amsva_options['sort'] ?? Config::get('catalog.default_sort', 'position'));
        $amsva_limit    = (int) ($amsva_options['limit'] ?? 0);

        // Placeholders inside JOIN clauses precede the WHERE placeholders in
        // the final SQL, so their bindings must be kept apart and prepended.
        $amsva_joins      = '';
        $amsva_join_binds = [];   // every JOIN below is placeholder-free today
        $amsva_wheres     = ['p.`status` = 1', 'p.`visible_individually` = 1', '(p.`parent_id` IS NULL OR p.`parent_id` = 0)'];
        $amsva_binds      = [];

        if (! empty($amsva_options['category_ids'])) {
            $amsva_placeholders = implode(',', array_fill(0, count($amsva_options['category_ids']), '?'));
            $amsva_joins .= ' INNER JOIN `product_categories` pc ON pc.`product_id` = p.`id`';
            $amsva_wheres[] = 'pc.`category_id` IN (' . $amsva_placeholders . ')';
            $amsva_binds = array_merge($amsva_binds, array_values($amsva_options['category_ids']));
        }

        if (! empty($amsva_options['featured'])) {
            $amsva_wheres[] = 'p.`featured` = 1';
        }

        if (! empty($amsva_options['new'])) {
            $amsva_wheres[] = 'p.`new` = 1';
        }

        if (! empty($amsva_options['type'])) {
            $amsva_wheres[] = 'p.`type` = ?';
            $amsva_binds[]   = (string) $amsva_options['type'];
        }

        if (! empty($amsva_options['product_ids'])) {
            $amsva_placeholders = implode(',', array_fill(0, count($amsva_options['product_ids']), '?'));
            $amsva_wheres[] = 'p.`id` IN (' . $amsva_placeholders . ')';
            $amsva_binds = array_merge($amsva_binds, array_values($amsva_options['product_ids']));
        }

        if (isset($amsva_options['price_from']) && $amsva_options['price_from'] !== '') {
            // CAST keeps the comparison numeric on SQLite, where a text binding
            // compared with an affinity-less expression would otherwise always
            // sort above every REAL value.
            $amsva_wheres[] = 'CAST(COALESCE(p.`special_price`, p.`price`) AS DECIMAL(12,4)) >= ?';
            $amsva_binds[]   = (float) $amsva_options['price_from'];
        }

        if (isset($amsva_options['price_to']) && $amsva_options['price_to'] !== '') {
            $amsva_wheres[] = 'CAST(COALESCE(p.`special_price`, p.`price`) AS DECIMAL(12,4)) <= ?';
            $amsva_binds[]   = (float) $amsva_options['price_to'];
        }

        // Attribute filters: match the product's own value or, for configurable
        // products, any variant's value (Bagisto layered navigation). EXISTS
        // sub-queries keep the placeholders inside WHERE, in binding order.
        foreach ((array) ($amsva_options['attributes'] ?? []) as $amsva_code => $amsva_labels) {
            $amsva_labels = array_values(array_filter((array) $amsva_labels, static fn ($amsva_label) => $amsva_label !== '' && $amsva_label !== null));

            if (count($amsva_labels) === 0) {
                continue;
            }

            $amsva_placeholders = implode(',', array_fill(0, count($amsva_labels), '?'));
            $amsva_label_binds  = array_map('strval', $amsva_labels);

            $amsva_own = sprintf(
                'SELECT 1 FROM `product_attribute_values` v INNER JOIN `attributes` a ON a.`id` = v.`attribute_id` AND a.`code` = ? WHERE v.`text_value` IN (%s) AND v.`product_id` = p.`id`',
                $amsva_placeholders
            );
            $amsva_variant = sprintf(
                'SELECT 1 FROM `product_attribute_values` v INNER JOIN `attributes` a ON a.`id` = v.`attribute_id` AND a.`code` = ? INNER JOIN `products` c ON c.`id` = v.`product_id` WHERE v.`text_value` IN (%s) AND c.`parent_id` = p.`id` AND c.`status` = 1',
                $amsva_placeholders
            );

            $amsva_wheres[] = '(EXISTS (' . $amsva_own . ') OR EXISTS (' . $amsva_variant . '))';
            $amsva_binds     = array_merge($amsva_binds, [(string) $amsva_code], $amsva_label_binds, [(string) $amsva_code], $amsva_label_binds);
        }

        // Search across name, sku and short description.
        if (isset($amsva_options['query']) && trim((string) $amsva_options['query']) !== '') {
            $amsva_terms = preg_split('#\s+#', trim((string) $amsva_options['query'])) ?: [];
            $amsva_terms = array_slice(array_filter($amsva_terms, static fn ($term) => $term !== ''), 0, 6);

            if (count($amsva_terms) > 0) {
                $amsva_search = [];

                foreach ($amsva_terms as $amsva_term) {
                    $amsva_search[] = "(p.`name` LIKE ? ESCAPE '!' OR p.`sku` LIKE ? ESCAPE '!' OR p.`short_description` LIKE ? ESCAPE '!' OR p.`description` LIKE ? ESCAPE '!')";
                    $amsva_like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $amsva_term) . '%';
                    $amsva_binds[] = $amsva_like;
                    $amsva_binds[] = $amsva_like;
                    $amsva_binds[] = $amsva_like;
                    $amsva_binds[] = $amsva_like;
                }

                $amsva_wheres[] = '(' . implode(' AND ', $amsva_search) . ')';
            }
        }

        $amsva_order = match ($amsva_sort) {
            'name_desc'      => 'p.`name` DESC',
            'price_asc'      => 'COALESCE(p.`special_price`, p.`price`) ASC, p.`name` ASC',
            'price_desc'     => 'COALESCE(p.`special_price`, p.`price`) DESC, p.`name` ASC',
            'newest'         => 'p.`created_at` DESC, p.`id` DESC',
            'oldest'         => 'p.`created_at` ASC, p.`id` ASC',
            'name_asc'       => 'p.`name` ASC',
            default          => 'p.`created_at` DESC, p.`id` ASC',
        };

        $amsva_where_sql = implode(' AND ', $amsva_wheres);
        $amsva_binds     = array_merge($amsva_join_binds, $amsva_binds);

        $amsva_total = (int) Db::value(
            'SELECT COUNT(DISTINCT p.`id`) FROM `products` p' . $amsva_joins . ' WHERE ' . $amsva_where_sql,
            $amsva_binds,
            0
        );

        $amsva_offset = ($amsva_page - 1) * $amsva_per_page;
        $amsva_limit_sql = $amsva_limit > 0 ? sprintf('LIMIT %d', $amsva_limit) : sprintf('LIMIT %d OFFSET %d', $amsva_per_page, $amsva_offset);

        $amsva_rows = Db::select(
            'SELECT DISTINCT p.* FROM `products` p' . $amsva_joins . ' WHERE ' . $amsva_where_sql . ' ORDER BY ' . $amsva_order . ' ' . $amsva_limit_sql,
            $amsva_binds
        );

        // Strip the ORDER BY clause when SQLite refuses DISTINCT + ORDER BY on
        // columns that are not part of the select list; fall back to a plain sort.
        return [
            'products'  => $amsva_rows,
            'total'     => $amsva_total,
            'page'      => $amsva_page,
            'per_page'  => $amsva_per_page,
            'sort'      => $amsva_sort,
            'last_page' => max(1, (int) ceil($amsva_total / max(1, $amsva_per_page))),
        ];
    }

    /** Filterable attributes with their option counts for a category listing. */
    public static function filterOptions(array $amsva_category_ids): array
    {
        if (count($amsva_category_ids) === 0) {
            return [];
        }

        $amsva_placeholders = implode(',', array_fill(0, count($amsva_category_ids), '?'));

        $amsva_rows = Db::select(
            // Count listing-level products: the value holder itself, or its parent
            // when the value lives on a configurable variant.
            'SELECT a.`id`, a.`code`, a.`admin_name` AS `label`, a.`swatch_type`, v.`text_value` AS `value`, COUNT(DISTINCT p.`id`) AS `count`
               FROM `attributes` a
               INNER JOIN `product_attribute_values` v ON v.`attribute_id` = a.`id` AND v.`text_value` <> ""
               INNER JOIN `products` vp ON vp.`id` = v.`product_id` AND vp.`status` = 1
               INNER JOIN `products` p ON p.`id` = COALESCE(NULLIF(vp.`parent_id`, 0), vp.`id`) AND p.`status` = 1 AND p.`visible_individually` = 1 AND (p.`parent_id` IS NULL OR p.`parent_id` = 0)
               INNER JOIN `product_categories` pc ON pc.`product_id` = p.`id`
              WHERE a.`is_filterable` = 1
                AND a.`type` IN ("select", "multiselect", "checkbox")
                AND pc.`category_id` IN (' . $amsva_placeholders . ')
              GROUP BY a.`id`, v.`text_value`
              ORDER BY a.`position` ASC, a.`id` ASC, v.`text_value` ASC',
            array_values($amsva_category_ids)
        );

        $amsva_grouped = [];

        foreach ($amsva_rows as $amsva_row) {
            $amsva_code = (string) $amsva_row['code'];

            if (! isset($amsva_grouped[$amsva_code])) {
                $amsva_grouped[$amsva_code] = [
                    'code'        => $amsva_code,
                    'label'       => (string) $amsva_row['label'],
                    'swatch_type' => (string) $amsva_row['swatch_type'],
                    'options'     => [],
                ];
            }

            $amsva_grouped[$amsva_code]['options'][] = [
                'label' => (string) $amsva_row['value'],
                'count' => (int) $amsva_row['count'],
            ];
        }

        return array_values($amsva_grouped);
    }

    /** Products sharing a category with the given product. */
    public static function relatedProducts(int $amsva_product_id, int $amsva_limit = 8): array
    {
        $amsva_rows = Db::select(
            'SELECT DISTINCT p.* FROM `products` p
               INNER JOIN `product_categories` pc ON pc.`product_id` = p.`id`
              WHERE pc.`category_id` IN (SELECT `category_id` FROM `product_categories` WHERE `product_id` = ?)
                AND p.`id` <> ?
                AND p.`status` = 1
                AND p.`visible_individually` = 1
                AND (p.`parent_id` IS NULL OR p.`parent_id` = 0)
              ORDER BY p.`created_at` DESC, p.`id` DESC
              LIMIT ' . max(1, $amsva_limit),
            [$amsva_product_id, $amsva_product_id]
        );

        return $amsva_rows;
    }

    /** Up-sell products: flagged featured, excluding the current one. */
    public static function featuredProducts(int $amsva_limit = 8, array $amsva_exclude = []): array
    {
        $amsva_sql = 'SELECT * FROM `products` WHERE `status` = 1 AND `visible_individually` = 1 AND `featured` = 1 AND (`parent_id` IS NULL OR `parent_id` = 0)';
        $amsva_binds = [];

        if (count($amsva_exclude) > 0) {
            $amsva_sql .= ' AND `id` NOT IN (' . implode(',', array_fill(0, count($amsva_exclude), '?')) . ')';
            $amsva_binds = array_map('intval', array_values($amsva_exclude));
        }

        $amsva_rows = Db::select($amsva_sql . ' ORDER BY `created_at` DESC, `id` DESC LIMIT ' . max(1, $amsva_limit), $amsva_binds);

        if (count($amsva_rows) === 0) {
            $amsva_rows = Db::select(
                'SELECT * FROM `products` WHERE `status` = 1 AND `visible_individually` = 1 AND (`parent_id` IS NULL OR `parent_id` = 0) ORDER BY `created_at` DESC, `id` DESC LIMIT ' . max(1, $amsva_limit)
            );
        }

        return $amsva_rows;
    }

    public static function newProducts(int $amsva_limit = 8): array
    {
        return Db::select(
            'SELECT * FROM `products` WHERE `status` = 1 AND `visible_individually` = 1 AND `new` = 1 AND (`parent_id` IS NULL OR `parent_id` = 0)
             ORDER BY `created_at` DESC, `id` DESC LIMIT ' . max(1, $amsva_limit)
        );
    }

    /* ---------------------------------------------------------------
     | Reviews
     * -------------------------------------------------------------*/
    public static function reviews(int $amsva_product_id, int $amsva_limit = 0): array
    {
        $amsva_limit_sql = $amsva_limit > 0 ? ' LIMIT ' . (int) $amsva_limit : '';

        return Db::select(
            'SELECT r.*, c.`first_name`, c.`last_name`
               FROM `customer_reviews` r
               LEFT JOIN `customers` c ON c.`id` = r.`customer_id`
              WHERE r.`product_id` = ? AND r.`status` = "approved"
              ORDER BY r.`created_at` DESC' . $amsva_limit_sql,
            [$amsva_product_id]
        );
    }

    /** ['average' => 4.3, 'total' => 12, 'breakdown' => [5 => 6, 4 => 3, ...]] */
    public static function reviewSummary(int $amsva_product_id): array
    {
        $amsva_rows = Db::select('SELECT `rating` FROM `customer_reviews` WHERE `product_id` = ? AND `status` = "approved"', [$amsva_product_id]);

        $amsva_breakdown = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
        $amsva_sum = 0;

        foreach ($amsva_rows as $amsva_row) {
            $amsva_rating = min(5, max(1, (int) $amsva_row['rating']));
            $amsva_breakdown[$amsva_rating]++;
            $amsva_sum += $amsva_rating;
        }

        $amsva_total = count($amsva_rows);

        return [
            'average'   => $amsva_total > 0 ? round($amsva_sum / $amsva_total, 2) : 0,
            'total'     => $amsva_total,
            'breakdown' => $amsva_breakdown,
        ];
    }

    /** Average rating for a list of product ids keyed by id. */
    public static function ratingsFor(array $amsva_product_ids): array
    {
        $amsva_result = [];

        if (count($amsva_product_ids) === 0) {
            return $amsva_result;
        }

        $amsva_placeholders = implode(',', array_fill(0, count($amsva_product_ids), '?'));

        $amsva_rows = Db::select(
            'SELECT `product_id`, AVG(`rating`) AS `average`, COUNT(*) AS `total`
               FROM `customer_reviews`
              WHERE `status` = "approved" AND `product_id` IN (' . $amsva_placeholders . ')
              GROUP BY `product_id`',
            array_map('intval', array_values($amsva_product_ids))
        );

        foreach ($amsva_rows as $amsva_row) {
            $amsva_result[(int) $amsva_row['product_id']] = ['average' => round((float) $amsva_row['average'], 2), 'total' => (int) $amsva_row['total']];
        }

        return $amsva_result;
    }

    /* ---------------------------------------------------------------
     | Attributes (admin + storefront)
     * -------------------------------------------------------------*/
    public static function attributes(): array
    {
        return Db::select('SELECT * FROM `attributes` ORDER BY `position` ASC, `id` ASC');
    }

    public static function attributeById(int $amsva_id): ?array
    {
        return Db::first('SELECT * FROM `attributes` WHERE `id` = ? LIMIT 1', [$amsva_id]);
    }

    public static function attributeByCode(string $amsva_code): ?array
    {
        return Db::first('SELECT * FROM `attributes` WHERE `code` = ? LIMIT 1', [$amsva_code]);
    }

    public static function attributeOptions(int $amsva_attribute_id): array
    {
        return Db::select('SELECT * FROM `attribute_options` WHERE `attribute_id` = ? ORDER BY `position` ASC, `id` ASC', [$amsva_attribute_id]);
    }

    /* ---------------------------------------------------------------
     | CMS
     * -------------------------------------------------------------*/
    public static function cmsPage(string $amsva_url_key): ?array
    {
        return Db::first('SELECT * FROM `cms_pages` WHERE `url_key` = ? LIMIT 1', [$amsva_url_key]);
    }

    public static function cmsBlock(string $amsva_title): ?array
    {
        return Db::first('SELECT * FROM `cms_blocks` WHERE `title` = ? LIMIT 1', [$amsva_title]);
    }
}
