<?php
/** Restricted finance workspace; all state-changing actions use the front-controller CSRF gate. */
declare(strict_types=1);

final class FinanceController extends BaseController
{
    private function requireFinance(): void
    {
        $this->requireAdmin();
        if (! Auth::financeAccess()) {
            self::abort(403, 'Finance access is restricted.');
        }
    }

    private function requireSetup(): void
    {
        $this->requireFinance();
        if (! Finance::ready()) {
            $this->flashRedirect('error', 'An administrator must initialise finance before it can be used.', '/admin/finance');
        }
    }

    public function setup(array $amsva_params = []): void
    {
        $this->requireFinance();
        if (Auth::financeStaff()) {
            self::abort(403, 'Only an administrator can initialise finance.');
        }
        $amsva_lock = fopen(Config::storagePath('cache') . '/finance-upgrade.lock', 'c');
        if (! $amsva_lock || ! flock($amsva_lock, LOCK_EX | LOCK_NB)) {
            $this->flashRedirect('error', 'Finance setup is already running.', '/admin/finance');
        }
        try {
            Finance::setup();
            Finance::audit('finance.setup', 'Finance tables and roles initialised.');
        } finally {
            flock($amsva_lock, LOCK_UN);
            fclose($amsva_lock);
        }
        $this->flashRedirect('success', 'Finance is ready. Assign finance roles under Settings → Users.', '/admin/finance');
    }

    public function dashboard(array $amsva_params = []): void
    {
        $this->requireFinance();
        if (! Finance::ready()) {
            View::render('admin/pages/finance/setup', array_merge($this->adminShared(), ['amsva_page_title' => 'Finance setup']), 'admin/layouts/master');
            return;
        }
        $amsva_preset = Request::string('range', '30d');
        if (! in_array($amsva_preset, ['today', '7d', '30d', 'custom'], true)) { $amsva_preset = '30d'; }
        try {
            $amsva_range = Finance::range($amsva_preset, Request::string('from'), Request::string('to'));
        } catch (InvalidArgumentException $amsva_exception) {
            Flash::error($amsva_exception->getMessage());
            $this->redirect('/admin/finance');
        }
        $amsva_currency = Helper::currency();
        $amsva_current = Finance::summary($amsva_range['from'], $amsva_range['to'], $amsva_currency);
        $amsva_previous = Finance::summary($amsva_range['previous_from'], $amsva_range['previous_to'], $amsva_currency);
        View::render('admin/pages/finance/dashboard', array_merge($this->adminShared(), [
            'amsva_page_title' => 'Finance overview', 'amsva_preset' => $amsva_preset, 'amsva_range' => $amsva_range,
            'amsva_currency' => $amsva_currency, 'amsva_current_summary' => $amsva_current, 'amsva_previous_summary' => $amsva_previous,
            'amsva_balance' => Finance::balance($amsva_range['to'], $amsva_currency),
        ]), 'admin/layouts/master');
    }

    public function entries(array $amsva_params = []): void
    {
        $this->requireSetup();
        $amsva_rows = Db::select('SELECT f.*, u.`name` AS `author`, r.`id` AS `reversed_id` FROM `finance_entries` f LEFT JOIN `core_users` u ON u.`id` = f.`created_by` LEFT JOIN `finance_entries` r ON r.`reversal_of` = f.`id` ORDER BY f.`entry_date` DESC, f.`id` DESC LIMIT 200');
        View::render('admin/pages/finance/entries', array_merge($this->adminShared(), ['amsva_page_title' => 'Cash & purchases', 'amsva_entries' => $amsva_rows, 'amsva_currency' => Helper::currency()]), 'admin/layouts/master');
    }

    public function storeEntry(array $amsva_params = []): void
    {
        $this->requireSetup();
        $amsva_kind = Request::string('kind');
        $amsva_date = Request::string('entry_date');
        $amsva_amount = Request::string('amount');
        $amsva_description = Request::string('description');
        $amsva_party = Request::string('counterparty');
        $amsva_reference = Request::string('reference');
        if (! isset(Finance::AMSVA_KINDS[$amsva_kind]) || ! Finance::validDate($amsva_date) || $amsva_date > date('Y-m-d') || ! preg_match('/\A\d{1,8}(?:\.\d{1,2})?\z/', $amsva_amount) || (float) $amsva_amount <= 0
            || $amsva_description === '' || strlen($amsva_description) > 191 || strlen($amsva_party) > 191 || strlen($amsva_reference) > 100) {
            $this->flashRedirect('error', 'Enter a valid non-future date, type, description and positive amount (up to 2 decimal places).', '/admin/finance/entries');
        }
        Db::transaction(static function () use ($amsva_kind, $amsva_date, $amsva_amount, $amsva_description, $amsva_party, $amsva_reference): void {
            $amsva_id = Db::insert('finance_entries', ['entry_date' => $amsva_date, 'kind' => $amsva_kind, 'amount' => $amsva_amount,
                'currency' => Helper::currency(), 'description' => $amsva_description, 'counterparty' => $amsva_party,
                'reference' => $amsva_reference, 'created_by' => Auth::adminId(), 'reversal_of' => null, 'created_at' => Db::now()]);
            Finance::audit('finance.entry.created', 'Journal entry #' . $amsva_id . ' (' . $amsva_kind . ').');
        });
        $this->flashRedirect('success', 'Cash entry recorded.', '/admin/finance/entries');
    }

    public function reverseEntry(array $amsva_params = []): void
    {
        $this->requireSetup();
        $amsva_id = (int) ($amsva_params['id'] ?? 0);
        $amsva_entry = Db::first('SELECT * FROM `finance_entries` WHERE `id` = ? AND `reversal_of` IS NULL', [$amsva_id]);
        if ($amsva_entry === null || Db::count('finance_entries', '`reversal_of` = ?', [$amsva_id]) > 0) {
            $this->flashRedirect('error', 'Entry not found or already reversed.', '/admin/finance/entries');
        }
        try {
            Db::transaction(static function () use ($amsva_entry, $amsva_id): void {
                Db::insert('finance_entries', ['entry_date' => date('Y-m-d'), 'kind' => $amsva_entry['kind'], 'amount' => $amsva_entry['amount'],
                    'currency' => $amsva_entry['currency'], 'description' => 'Reversal of #' . $amsva_id, 'counterparty' => $amsva_entry['counterparty'],
                    'reference' => $amsva_entry['reference'], 'created_by' => Auth::adminId(), 'reversal_of' => $amsva_id, 'created_at' => Db::now()]);
                Finance::audit('finance.entry.reversed', 'Reversed journal entry #' . $amsva_id . '.');
            });
        } catch (PDOException $amsva_exception) {
            $this->flashRedirect('error', 'Could not reverse entry; it may already be reversed.', '/admin/finance/entries');
        }
        $this->flashRedirect('success', 'Reversal recorded today; the original entry remains in the audit trail.', '/admin/finance/entries');
    }

    public function taxes(array $amsva_params = []): void
    {
        $this->requireSetup();
        $amsva_categories = Db::select('SELECT * FROM `tax_categories` ORDER BY `name` ASC');
        $amsva_rates = Db::select('SELECT r.*, m.`tax_category_id`, c.`name` AS `category_name` FROM `tax_rates` r LEFT JOIN `tax_mappings` m ON m.`tax_rate_id` = r.`id` LEFT JOIN `tax_categories` c ON c.`id` = m.`tax_category_id` ORDER BY r.`id` DESC');
        View::render('admin/pages/finance/taxes', array_merge($this->adminShared(), ['amsva_page_title' => 'Taxes', 'amsva_categories' => $amsva_categories, 'amsva_rates' => $amsva_rates]), 'admin/layouts/master');
    }

    public function storeCategory(array $amsva_params = []): void
    {
        $this->requireSetup();
        $amsva_name = Request::string('name');
        $amsva_code = strtoupper(Request::string('code'));
        if ($amsva_name === '' || strlen($amsva_name) > 100 || ! preg_match('/\A[A-Z0-9_-]{1,100}\z/', $amsva_code) || Db::count('tax_categories', '`code` = ?', [$amsva_code]) > 0) {
            $this->flashRedirect('error', 'Enter a unique tax code (letters, numbers, hyphens or underscores) and a name.', '/admin/finance/taxes');
        }
        Db::transaction(static function () use ($amsva_name, $amsva_code): void {
            $amsva_id = Db::insert('tax_categories', ['name' => $amsva_name, 'code' => $amsva_code, 'description' => '', 'created_at' => Db::now(), 'updated_at' => Db::now()]);
            Finance::audit('finance.tax.category.created', 'Tax category #' . $amsva_id . ' created.');
        });
        $this->flashRedirect('success', 'Tax category created.', '/admin/finance/taxes');
    }

    private function validateRate(): array
    {
        $amsva_name = Request::string('identifier');
        $amsva_country = strtoupper(Request::string('country', 'LK'));
        $amsva_rate = Request::string('tax_rate');
        $amsva_category_id = Request::integer('tax_category_id');
        if ($amsva_name === '' || strlen($amsva_name) > 100 || ! preg_match('/\A[A-Z]{2}\z/', $amsva_country)
            || ! preg_match('/\A\d{1,3}(?:\.\d{1,4})?\z/', $amsva_rate) || (float) $amsva_rate > 100
            || Db::count('tax_categories', '`id` = ?', [$amsva_category_id]) !== 1) {
            $this->flashRedirect('error', 'Enter a tax name, two-letter country, category and rate between 0 and 100%.', '/admin/finance/taxes');
        }
        return [$amsva_name, $amsva_country, $amsva_rate, $amsva_category_id];
    }

    public function storeRate(array $amsva_params = []): void
    {
        $this->requireSetup();
        [$amsva_name, $amsva_country, $amsva_rate, $amsva_category_id] = $this->validateRate();
        Db::transaction(static function () use ($amsva_name, $amsva_country, $amsva_rate, $amsva_category_id): void {
            $amsva_id = Db::insert('tax_rates', ['identifier' => $amsva_name, 'country' => $amsva_country, 'state' => '', 'zip_code' => '*', 'zip_from' => '', 'zip_to' => '', 'tax_rate' => $amsva_rate, 'created_at' => Db::now(), 'updated_at' => Db::now()]);
            Db::insert('tax_mappings', ['tax_category_id' => $amsva_category_id, 'tax_rate_id' => $amsva_id, 'product_id' => null, 'created_at' => Db::now()]);
            Finance::audit('finance.tax.rate.created', 'Tax rate #' . $amsva_id . ' created for category #' . $amsva_category_id . ' at ' . $amsva_rate . '%.');
        });
        $this->flashRedirect('success', 'Tax rate added. New checkout calculations use the updated rate.', '/admin/finance/taxes');
    }

    public function updateRate(array $amsva_params = []): void
    {
        $this->requireSetup();
        $amsva_id = (int) ($amsva_params['id'] ?? 0);
        [$amsva_name, $amsva_country, $amsva_rate, $amsva_category_id] = $this->validateRate();
        $amsva_old = Db::first('SELECT * FROM `tax_rates` WHERE `id` = ?', [$amsva_id]);
        if ($amsva_old === null) { $this->flashRedirect('error', 'Tax rate not found.', '/admin/finance/taxes'); }
        if (Db::count('tax_mappings', '`tax_rate_id` = ?', [$amsva_id]) > 1) {
            $this->flashRedirect('error', 'This rate is mapped to multiple categories; remove the extra mappings before editing.', '/admin/finance/taxes');
        }
        Db::transaction(static function () use ($amsva_old, $amsva_id, $amsva_name, $amsva_country, $amsva_rate, $amsva_category_id): void {
            Db::update('tax_rates', ['identifier' => $amsva_name, 'country' => $amsva_country, 'tax_rate' => $amsva_rate, 'updated_at' => Db::now()], '`id` = ?', [$amsva_id]);
            Db::delete('tax_mappings', '`tax_rate_id` = ?', [$amsva_id]);
            Db::insert('tax_mappings', ['tax_category_id' => $amsva_category_id, 'tax_rate_id' => $amsva_id, 'product_id' => null, 'created_at' => Db::now()]);
            Finance::audit('finance.tax.rate.updated', 'Tax rate #' . $amsva_id . ' changed from ' . $amsva_old['tax_rate'] . '% to ' . $amsva_rate . '%.');
        });
        $this->flashRedirect('success', 'Tax rate updated. Existing order totals are unchanged.', '/admin/finance/taxes');
    }

    public function deleteRate(array $amsva_params = []): void
    {
        $this->requireSetup();
        $amsva_id = (int) ($amsva_params['id'] ?? 0);
        $amsva_rate = Db::first('SELECT * FROM `tax_rates` WHERE `id` = ?', [$amsva_id]);
        if ($amsva_rate === null) { $this->flashRedirect('error', 'Tax rate not found.', '/admin/finance/taxes'); }
        Db::transaction(static function () use ($amsva_id, $amsva_rate): void {
            Db::delete('tax_mappings', '`tax_rate_id` = ?', [$amsva_id]);
            Db::delete('tax_rates', '`id` = ?', [$amsva_id]);
            Finance::audit('finance.tax.rate.deleted', 'Tax rate #' . $amsva_id . ' (' . $amsva_rate['identifier'] . ', ' . $amsva_rate['tax_rate'] . '%) removed.');
        });
        $this->flashRedirect('success', 'Tax rate removed. Existing order totals are unchanged.', '/admin/finance/taxes');
    }

    public function deleteCategory(array $amsva_params = []): void
    {
        $this->requireSetup();
        $amsva_id = (int) ($amsva_params['id'] ?? 0);
        if (Db::count('products', '`tax_category_id` = ?', [$amsva_id]) > 0 || Db::count('tax_mappings', '`tax_category_id` = ?', [$amsva_id]) > 0) {
            $this->flashRedirect('error', 'Remove product assignments and rates before deleting this tax category.', '/admin/finance/taxes');
        }
        Db::transaction(static function () use ($amsva_id): void {
            if (Db::delete('tax_categories', '`id` = ?', [$amsva_id]) > 0) { Finance::audit('finance.tax.category.deleted', 'Tax category #' . $amsva_id . ' removed.'); }
        });
        $this->flashRedirect('success', 'Tax category removed.', '/admin/finance/taxes');
    }

    public function export(array $amsva_params = []): void
    {
        $this->requireSetup();
        $amsva_from = Request::string('from'); $amsva_to = Request::string('to');
        try { $amsva_range = Finance::range('custom', $amsva_from, $amsva_to); }
        catch (InvalidArgumentException $amsva_exception) { $this->flashRedirect('error', $amsva_exception->getMessage(), '/admin/finance'); }
        $amsva_rows = Db::select('SELECT f.*, u.`name` AS `author` FROM `finance_entries` f LEFT JOIN `core_users` u ON u.`id` = f.`created_by` WHERE f.`entry_date` >= ? AND f.`entry_date` <= ? AND f.`currency` = ? ORDER BY f.`entry_date`, f.`id`', [$amsva_range['from'], $amsva_range['to'], Helper::currency()]);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="amsva-finance-journal.csv"');
        header('Cache-Control: no-store');
        $amsva_output = fopen('php://output', 'w');
        fputcsv($amsva_output, ['ID', 'Date', 'Type', 'Currency', 'Amount', 'Reversal of', 'Description', 'Counterparty', 'Reference', 'Recorded by'], ',', '"', '');
        foreach ($amsva_rows as $amsva_row) {
            $amsva_safe = static function (mixed $amsva_value): string {
                $amsva_text = (string) $amsva_value;
                return preg_match('/\A[\s]*[=+@\-\t\r]/', $amsva_text) ? "'" . $amsva_text : $amsva_text;
            };
            fputcsv($amsva_output, [$amsva_row['id'], $amsva_row['entry_date'], $amsva_row['kind'], $amsva_row['currency'], $amsva_row['amount'], $amsva_row['reversal_of'], $amsva_safe($amsva_row['description']), $amsva_safe($amsva_row['counterparty']), $amsva_safe($amsva_row['reference']), $amsva_safe($amsva_row['author'])], ',', '"', '');
        }
        fclose($amsva_output);
        exit;
    }
}
