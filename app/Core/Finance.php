<?php
/** Finance reports and cash journal. They are management estimates, not a general ledger. */
declare(strict_types=1);

final class Finance
{
    public const AMSVA_ROLES = ['Finance Manager', 'Finance Executive', 'Finance Assistant'];
    public const AMSVA_KINDS = [
        'sale_receipt' => 'Customer receipt',
        'other_income' => 'Other income',
        'opening_balance' => 'Opening balance / capital in',
        'expense' => 'Operating expense',
        'purchase' => 'Purchase / supplier payment',
        'refund_payment' => 'Customer refund paid',
        'tax_payment' => 'Tax payment',
        'owner_draw' => 'Owner withdrawal',
    ];

    public static function ready(): bool
    {
        $amsva_table_exists = Db::driver() === 'mysql'
            ? (int) Db::value("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'finance_entries'", [], 0) > 0
            : (int) Db::value("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'finance_entries'", [], 0) > 0;
        if (! $amsva_table_exists) { return false; }
        $amsva_names = array_column(Db::select('SELECT `name` FROM `roles`'), 'name');
        foreach (self::AMSVA_ROLES as $amsva_role) {
            if (! in_array($amsva_role, $amsva_names, true)) { return false; }
        }
        return true;
    }

    /** Safe to run on an existing store: no drop or alteration of existing rows. */
    public static function setup(): void
    {
        foreach (Schema::financeStatements(Db::driver()) as $amsva_statement) {
            Db::unprepared($amsva_statement);
        }
        $amsva_names = array_column(Db::select('SELECT `name` FROM `roles`'), 'name');
        foreach (self::AMSVA_ROLES as $amsva_role) {
            if (! in_array($amsva_role, $amsva_names, true)) {
                Db::insert('roles', ['name' => $amsva_role, 'description' => 'Finance division access only.', 'permission_type' => 'custom', 'created_at' => Db::now()]);
            }
        }
    }

    public static function cashDirection(string $amsva_kind): int
    {
        return in_array($amsva_kind, ['sale_receipt', 'other_income', 'opening_balance'], true) ? 1 : -1;
    }

    public static function validDate(string $amsva_date): bool
    {
        $amsva_parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $amsva_date);
        return $amsva_parsed !== false && $amsva_parsed->format('Y-m-d') === $amsva_date;
    }

    /** Date range is inclusive, compared to the immediately preceding equal-length period. */
    public static function range(string $amsva_preset, string $amsva_from, string $amsva_to): array
    {
        $amsva_today = new DateTimeImmutable('today');
        $amsva_end = $amsva_today;
        if ($amsva_preset === 'custom') {
            if (! self::validDate($amsva_from) || ! self::validDate($amsva_to)) {
                throw new InvalidArgumentException('Choose valid start and end dates.');
            }
            $amsva_start = new DateTimeImmutable($amsva_from);
            $amsva_end = new DateTimeImmutable($amsva_to);
            $amsva_length = (int) $amsva_start->diff($amsva_end)->format('%r%a') + 1;
            if ($amsva_length < 1 || $amsva_length > 366) {
                throw new InvalidArgumentException('Date range must be between 1 and 366 days.');
            }
        } else {
            $amsva_length = ['today' => 1, '7d' => 7, '30d' => 30][$amsva_preset] ?? 30;
            $amsva_start = $amsva_end->modify('-' . ($amsva_length - 1) . ' days');
        }
        $amsva_previous_end = $amsva_start->modify('-1 day');
        return ['from' => $amsva_start->format('Y-m-d'), 'to' => $amsva_end->format('Y-m-d'),
            'previous_from' => $amsva_previous_end->modify('-' . ($amsva_length - 1) . ' days')->format('Y-m-d'),
            'previous_to' => $amsva_previous_end->format('Y-m-d'), 'days' => $amsva_length];
    }

    /** Invoices are not payment confirmation; only the manual journal changes cash. */
    public static function summary(string $amsva_from, string $amsva_to, string $amsva_currency): array
    {
        $amsva_start = $amsva_from . ' 00:00:00';
        $amsva_end = (new DateTimeImmutable($amsva_to))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
        $amsva_invoices = Db::first('SELECT COALESCE(SUM(i.`grand_total` - i.`tax_amount`), 0) AS net, COALESCE(SUM(i.`tax_amount`), 0) AS tax FROM `order_invoices` i JOIN `orders` o ON o.`id` = i.`order_id` WHERE i.`created_at` >= ? AND i.`created_at` < ? AND o.`base_currency_code` = ?', [$amsva_start, $amsva_end, $amsva_currency]);
        $amsva_refunds = Db::first('SELECT COALESCE(SUM(r.`grand_total` - r.`tax_amount`), 0) AS net, COALESCE(SUM(r.`tax_amount`), 0) AS tax FROM `order_refunds` r JOIN `orders` o ON o.`id` = r.`order_id` WHERE r.`created_at` >= ? AND r.`created_at` < ? AND o.`base_currency_code` = ?', [$amsva_start, $amsva_end, $amsva_currency]);
        $amsva_rows = Db::select('SELECT `kind`, COALESCE(SUM(CASE WHEN `reversal_of` IS NULL THEN `amount` ELSE -`amount` END), 0) AS `total` FROM `finance_entries` WHERE `entry_date` >= ? AND `entry_date` <= ? AND `currency` = ? GROUP BY `kind`', [$amsva_from, $amsva_to, $amsva_currency]);
        $amsva_kinds = array_fill_keys(array_keys(self::AMSVA_KINDS), 0.0);
        foreach ($amsva_rows as $amsva_row) {
            if (array_key_exists($amsva_row['kind'], $amsva_kinds)) {
                $amsva_kinds[$amsva_row['kind']] = (float) $amsva_row['total'];
            }
        }
        $amsva_in = $amsva_kinds['sale_receipt'] + $amsva_kinds['other_income'] + $amsva_kinds['opening_balance'];
        $amsva_out = $amsva_kinds['expense'] + $amsva_kinds['purchase'] + $amsva_kinds['refund_payment'] + $amsva_kinds['tax_payment'] + $amsva_kinds['owner_draw'];
        $amsva_sales = (float) ($amsva_invoices['net'] ?? 0) - (float) ($amsva_refunds['net'] ?? 0);
        return ['sales' => $amsva_sales, 'invoiced_sales' => (float) ($amsva_invoices['net'] ?? 0), 'refunds' => (float) ($amsva_refunds['net'] ?? 0),
            'tax' => (float) ($amsva_invoices['tax'] ?? 0) - (float) ($amsva_refunds['tax'] ?? 0),
            'other_income' => $amsva_kinds['other_income'], 'expenses' => $amsva_kinds['expense'], 'purchases' => $amsva_kinds['purchase'],
            'estimate' => $amsva_sales + $amsva_kinds['other_income'] - $amsva_kinds['expense'] - $amsva_kinds['purchase'],
            'cash_in' => $amsva_in, 'cash_out' => $amsva_out, 'net_cash' => $amsva_in - $amsva_out, 'tax_paid' => $amsva_kinds['tax_payment'], 'kinds' => $amsva_kinds];
    }

    /** Journal-derived balance as of the end date, not a bank reconciliation. */
    public static function balance(string $amsva_to, string $amsva_currency): float
    {
        $amsva_rows = Db::select('SELECT `kind`, COALESCE(SUM(CASE WHEN `reversal_of` IS NULL THEN `amount` ELSE -`amount` END), 0) AS `total` FROM `finance_entries` WHERE `entry_date` <= ? AND `currency` = ? GROUP BY `kind`', [$amsva_to, $amsva_currency]);
        $amsva_balance = 0.0;
        foreach ($amsva_rows as $amsva_row) {
            if (isset(self::AMSVA_KINDS[$amsva_row['kind']])) {
                $amsva_balance += self::cashDirection((string) $amsva_row['kind']) * (float) $amsva_row['total'];
            }
        }
        return $amsva_balance;
    }

    public static function audit(string $amsva_action, string $amsva_detail): void
    {
        Db::insert('activity_logs', ['user_type' => 'admin', 'user_id' => Auth::adminId(), 'action' => $amsva_action,
            'description' => $amsva_detail, 'ip_address' => Request::ip(), 'created_at' => Db::now()]);
    }
}
