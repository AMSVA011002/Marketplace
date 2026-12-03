<?php
/**
 * AMSVA Marketplace — Generic CRUD controller for the smaller admin sections.
 *
 * Every definition lives in app/Config/admin_resources.php; this controller
 * renders the datagrid, the create/edit form and handles the writes so that
 * the many settings, marketing and content screens stay consistent.
 */

declare(strict_types=1);

class ResourceController extends BaseController
{
    /** All registered resources keyed by their URL path. */
    public static function definitions(): array
    {
        static $amsva_definitions = null;

        if ($amsva_definitions === null) {
            $amsva_definitions = require Config::rootPath() . '/app/Config/admin_resources.php';
        }

        return $amsva_definitions;
    }

    /** Resource key for the current request (e.g. "settings/users"). */
    private function resourceKey(): string
    {
        $amsva_path = Request::path();
        $amsva_key = preg_replace('#^/admin/#', '', $amsva_path) ?? '';
        $amsva_key = preg_replace('#/(create|edit/\d+|delete/\d+|toggle/\d+)$#', '', $amsva_key) ?? '';

        return trim($amsva_key, '/');
    }

    private function definition(): array
    {
        $amsva_key = $this->resourceKey();
        $amsva_definitions = self::definitions();

        if (! isset($amsva_definitions[$amsva_key])) {
            self::abort(404, 'Unknown admin resource.');
        }

        return $amsva_definitions[$amsva_key];
    }

    private function baseUrl(array $amsva_definition): string
    {
        return '/admin/' . $this->resourceKey();
    }

    /* ===============================================================
     | List
     * =============================================================*/
    public function index(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_definition = $this->definition();
        $amsva_table = (string) $amsva_definition['table'];
        $amsva_search = Request::string('search');
        $amsva_page = max(1, Request::integer('page', 1));
        $amsva_per_page = 15;

        $amsva_wheres = ['1'];
        $amsva_binds = [];

        if ($amsva_search !== '' && ! empty($amsva_definition['search'])) {
            $amsva_or = [];

            foreach ((array) $amsva_definition['search'] as $amsva_column) {
                $amsva_or[] = sprintf('t.`%s` LIKE ?', $amsva_column);
                $amsva_binds[] = '%' . $amsva_search . '%';
            }

            $amsva_wheres[] = '(' . implode(' OR ', $amsva_or) . ')';
        }

        $amsva_where_sql = implode(' AND ', $amsva_wheres);
        $amsva_joins = (string) ($amsva_definition['joins'] ?? '');
        $amsva_select = (string) ($amsva_definition['select'] ?? 't.*');

        $amsva_total = (int) Db::value(
            'SELECT COUNT(*) FROM `' . $amsva_table . '` t ' . $amsva_joins . ' WHERE ' . $amsva_where_sql,
            $amsva_binds,
            0
        );

        $amsva_order_by = (string) ($amsva_definition['order_by'] ?? '`id` DESC');
        $amsva_order_by = preg_replace_callback('#`([a-zA-Z0-9_]+)`#', static fn ($amsva_match) => '`' . $amsva_match[1] . '`', $amsva_order_by) ?? $amsva_order_by;
        $amsva_order_by = str_replace('`t.`', 't.`', $amsva_order_by);

        $amsva_rows = Db::select(
            sprintf(
                'SELECT %s FROM `%s` t %s WHERE %s ORDER BY %s LIMIT %d OFFSET %d',
                $amsva_select,
                $amsva_table,
                $amsva_joins,
                $amsva_where_sql,
                $amsva_order_by,
                $amsva_per_page,
                ($amsva_page - 1) * $amsva_per_page
            ),
            $amsva_binds
        );

        View::render('admin/pages/resource/index', array_merge($this->adminShared(), [
            'amsva_page_title'  => (string) $amsva_definition['title'],
            'amsva_definition'  => $amsva_definition,
            'amsva_rows'        => $amsva_rows,
            'amsva_total'       => $amsva_total,
            'amsva_search'      => $amsva_search,
            'amsva_resource_url' => $this->baseUrl($amsva_definition),
            'amsva_creatable'   => ! empty($amsva_definition['creatable']),
            'amsva_read_only'   => ! empty($amsva_definition['read_only']),
            'amsva_pagination'  => Helper::paginate($amsva_total, $amsva_per_page, $amsva_page, $this->baseUrl($amsva_definition), array_filter(['search' => $amsva_search])),
        ]), 'admin/layouts/master');
    }

    /* ===============================================================
     | Create
     * =============================================================*/
    public function create(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_definition = $this->definition();

        if (empty($amsva_definition['creatable'])) {
            self::abort(403, 'This section is read only.');
        }

        $this->renderForm($amsva_definition, null);
    }

    public function store(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_definition = $this->definition();

        if (empty($amsva_definition['creatable'])) {
            self::abort(403, 'This section is read only.');
        }

        $amsva_payload = $this->collectPayload($amsva_definition);

        if ($amsva_payload === null) {
            $this->redirect($this->baseUrl($amsva_definition) . '/create');
        }

        if (($amsva_definition['table'] ?? '') === 'roles' && in_array((string) ($amsva_payload['name'] ?? ''), array_merge(['Administrator'], Finance::AMSVA_ROLES), true)) {
            $this->flashRedirect('error', 'This role name is reserved.', $this->baseUrl($amsva_definition));
        }
        $amsva_id = Db::insert((string) $amsva_definition['table'], $amsva_payload);

        Flash::success((string) $amsva_definition['title'] . ' record created successfully.');

        $this->redirect($this->baseUrl($amsva_definition) . '/edit/' . $amsva_id);
    }

    /* ===============================================================
     | Edit
     * =============================================================*/
    public function edit(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_definition = $this->definition();
        $amsva_table = (string) $amsva_definition['table'];
        $amsva_id = (int) ($amsva_params['id'] ?? 0);

        $amsva_row = Db::first('SELECT * FROM `' . $amsva_table . '` WHERE `id` = ? LIMIT 1', [$amsva_id]);

        if ($amsva_row === null) {
            self::abort(404, 'Record not found.');
        }

        $this->renderForm($amsva_definition, $amsva_row);
    }

    public function update(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_definition = $this->definition();
        $amsva_table = (string) $amsva_definition['table'];
        $amsva_id = (int) ($amsva_params['id'] ?? 0);

        if (Db::count($amsva_table, '`id` = ?', [$amsva_id]) === 0) {
            self::abort(404, 'Record not found.');
        }

        $amsva_payload = $this->collectPayload($amsva_definition, true);

        if ($amsva_payload === null) {
            $this->redirect($this->baseUrl($amsva_definition) . '/edit/' . $amsva_id);
        }

        if ($amsva_table === 'roles') {
            $amsva_existing_role = (string) Db::value('SELECT `name` FROM `roles` WHERE `id` = ?', [$amsva_id], '');
            $amsva_reserved = array_merge(['Administrator'], Finance::AMSVA_ROLES);
            if (in_array($amsva_existing_role, $amsva_reserved, true) || in_array((string) ($amsva_payload['name'] ?? ''), $amsva_reserved, true)) {
                $this->flashRedirect('error', 'System roles cannot be renamed or changed.', $this->baseUrl($amsva_definition));
            }
        }
        Db::update($amsva_table, $amsva_payload, '`id` = ?', [$amsva_id]);

        Flash::success('Record updated successfully.');

        $this->redirect($this->baseUrl($amsva_definition));
    }

    public function destroy(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_definition = $this->definition();
        $amsva_table = (string) $amsva_definition['table'];
        $amsva_id = (int) ($amsva_params['id'] ?? 0);

        if ($amsva_table === 'roles' && (in_array((string) Db::value('SELECT `name` FROM `roles` WHERE `id` = ?', [$amsva_id], ''), array_merge(['Administrator'], Finance::AMSVA_ROLES), true) || Db::count('core_users', '`role_id` = ?', [$amsva_id]) > 0)) {
            $this->flashRedirect('error', 'System roles and roles assigned to users cannot be deleted.', $this->baseUrl($amsva_definition));
        }
        if (in_array($amsva_id, array_map('intval', (array) ($amsva_definition['protect'] ?? [])), true)) {
            Flash::error('This record is protected and cannot be deleted.');
            $this->redirect($this->baseUrl($amsva_definition));
        }

        Db::delete($amsva_table, '`id` = ?', [$amsva_id]);

        Flash::success('Record deleted successfully.');

        $this->redirect($this->baseUrl($amsva_definition));
    }

    /** Flip a boolean column (used by the status toggles in the datagrid). */
    public function toggle(array $amsva_params = []): void
    {
        $this->requireAdmin();

        $amsva_definition = $this->definition();
        $amsva_table = (string) $amsva_definition['table'];
        $amsva_id = (int) ($amsva_params['id'] ?? 0);
        $amsva_column = Request::string('column');

        if (! preg_match('#^[a-zA-Z0-9_]+$#', $amsva_column) || ! isset($amsva_definition['columns'][$amsva_column])) {
            self::abort(400, 'Invalid column.');
        }

        $amsva_row = Db::first('SELECT `' . $amsva_column . '` AS `amsva_value` FROM `' . $amsva_table . '` WHERE `id` = ?', [$amsva_id]);

        if ($amsva_row === null) {
            self::abort(404, 'Record not found.');
        }

        Db::update($amsva_table, [$amsva_column => ((int) $amsva_row['amsva_value'] === 1 ? 0 : 1)], '`id` = ?', [$amsva_id]);

        $this->redirect($this->baseUrl($amsva_definition));
    }

    /* ===============================================================
     | Internals
     * =============================================================*/
    private function renderForm(array $amsva_definition, ?array $amsva_row): void
    {
        $amsva_fields = (array) ($amsva_definition['fields'] ?? []);

        foreach ($amsva_fields as $amsva_code => $amsva_field) {
            if (($amsva_field['options'] ?? null) === 'roles') {
                $amsva_options = [];

                foreach (Db::select('SELECT `id`, `name` FROM `roles` ORDER BY `id` ASC') as $amsva_role) {
                    $amsva_options[(string) $amsva_role['id']] = (string) $amsva_role['name'];
                }

                $amsva_fields[$amsva_code]['options'] = $amsva_options;
            }
        }

        $amsva_old = Session::get('amsva_old_resource', []);
        Session::forget('amsva_old_resource');

        View::render('admin/pages/resource/form', array_merge($this->adminShared(), [
            'amsva_page_title'  => ($amsva_row === null ? 'Create ' : 'Edit ') . rtrim((string) $amsva_definition['title'], 's'),
            'amsva_definition'  => $amsva_definition,
            'amsva_fields'      => $amsva_fields,
            'amsva_row'         => $amsva_row,
            'amsva_old'         => is_array($amsva_old) ? $amsva_old : [],
            'amsva_resource_url' => $this->baseUrl($amsva_definition),
            'amsva_countries'   => Helper::countries(),
        ]), 'admin/layouts/master');
    }

    /**
     * Validate the submitted form and build the insert/update payload.
     * Returns null (and flashes the error) when validation fails.
     */
    private function collectPayload(array $amsva_definition, bool $amsva_is_update = false): ?array
    {
        $amsva_fields = (array) ($amsva_definition['fields'] ?? []);
        $amsva_rules = [];
        $amsva_input = [];

        foreach ($amsva_fields as $amsva_code => $amsva_field) {
            if (! empty($amsva_field['rules'])) {
                $amsva_rules[$amsva_code] = (string) $amsva_field['rules'];
            }

            $amsva_input[$amsva_code] = Request::post($amsva_code);
        }

        // A blank password on update means "keep the existing one".
        if ($amsva_is_update && isset($amsva_input['password']) && trim((string) $amsva_input['password']) === '') {
            unset($amsva_rules['password'], $amsva_input['password']);
        }

        $amsva_validator = new Validator($amsva_input, $amsva_rules);

        if (! $amsva_validator->validate()->passes()) {
            Flash::error($amsva_validator->firstError());
            Session::put('amsva_old_resource', array_diff_key($_POST, array_flip(['password', 'password_confirmation', '_token'])));

            return null;
        }

        $amsva_payload = [];
        $amsva_hash = array_map('strval', (array) ($amsva_definition['hash'] ?? []));

        foreach ($amsva_fields as $amsva_code => $amsva_field) {
            $amsva_type = (string) ($amsva_field['type'] ?? 'text');
            $amsva_raw = Request::post($amsva_code);

            if ($amsva_is_update && in_array($amsva_code, $amsva_hash, true) && trim((string) $amsva_raw) === '') {
                continue;
            }

            switch ($amsva_type) {
                case 'boolean':
                    $amsva_payload[$amsva_code] = Request::boolean($amsva_code) ? 1 : 0;
                    break;

                case 'number':
                    $amsva_payload[$amsva_code] = $amsva_raw === '' || $amsva_raw === null
                        ? (float) ($amsva_field['default'] ?? 0)
                        : (float) $amsva_raw;
                    break;

                case 'password':
                    if (!Helper::validNewPassword($amsva_raw)) {
                        Flash::error('Password must contain 12 to 72 bytes.');
                        return null;
                    }
                    $amsva_payload[$amsva_code] = Helper::hash((string) $amsva_raw);
                    break;

                case 'json':
                    $amsva_json = trim((string) $amsva_raw);

                    if ($amsva_json === '') {
                        $amsva_payload[$amsva_code] = $amsva_field['default'] ?? null;
                        break;
                    }

                    $amsva_decoded = json_decode($amsva_json, true);

                    if (json_last_error() !== JSON_ERROR_NONE) {
                        Flash::error(ucfirst(str_replace('_', ' ', (string) $amsva_code)) . ' must contain valid JSON.');
                        Session::put('amsva_old_resource', array_diff_key($_POST, array_flip(['password', 'password_confirmation', '_token'])));

                        return null;
                    }

                    $amsva_payload[$amsva_code] = json_encode($amsva_decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'date':
                    $amsva_payload[$amsva_code] = trim((string) $amsva_raw) !== '' ? date('Y-m-d', strtotime((string) $amsva_raw)) : null;
                    break;

                default:
                    $amsva_payload[$amsva_code] = $amsva_raw === null ? null : (string) $amsva_raw;
                    break;
            }
        }

        // Auto-generate an API token for new admin users when left blank.
        if (array_key_exists('api_token', $amsva_payload) && trim((string) $amsva_payload['api_token']) === '') {
            $amsva_payload['api_token'] = Helper::token(40);
        }

        $amsva_table_columns = array_column($this->tableColumns((string) $amsva_definition['table']), 'name');

        if (in_array('created_at', $amsva_table_columns, true) && ! $amsva_is_update) {
            $amsva_payload['created_at'] = Db::now();
        }

        if (in_array('updated_at', $amsva_table_columns, true)) {
            $amsva_payload['updated_at'] = Db::now();
        }

        return $amsva_payload;
    }

    /** Column names of a table, used to know whether timestamp columns exist. */
    private function tableColumns(string $amsva_table): array
    {
        $amsva_driver = Db::driver();

        if ($amsva_driver === 'mysql') {
            $amsva_database = (string) Config::get('db.database');

            return Db::select('SELECT `COLUMN_NAME` AS `name` FROM `information_schema`.`COLUMNS` WHERE `TABLE_SCHEMA` = ? AND `TABLE_NAME` = ?', [$amsva_database, $amsva_table]);
        }

        return Db::select('SELECT "name" FROM pragma_table_info(?)', [$amsva_table]);
    }
}
