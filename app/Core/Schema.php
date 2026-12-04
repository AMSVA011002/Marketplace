<?php
/**
 * AMSVA Marketplace — Schema builder.
 *
 * Renders database/schema.php into MySQL or SQLite DDL so the same definition
 * installs identically on a shared host and in the local sandbox.
 */

declare(strict_types=1);

final class Schema
{
    /** Load the raw schema definition. */
    public static function definition(): array
    {
        return require Config::rootPath() . '/database/schema.php';
    }

    /** Generate every CREATE TABLE statement for a driver. */
    public static function statements(string $amsva_driver): array
    {
        $amsva_definition = self::definition();
        $amsva_statements = [];

        foreach ($amsva_definition as $amsva_table => $amsva_spec) {
            $amsva_statements[] = self::createTable($amsva_driver, (string) $amsva_table, (array) $amsva_spec);
        }

        return $amsva_statements;
    }

    /** Render one CREATE TABLE statement. */
    private static function createTable(string $amsva_driver, string $amsva_table, array $amsva_spec): string
    {
        $amsva_is_mysql = $amsva_driver === 'mysql';
        $amsva_lines = [];

        foreach ((array) ($amsva_spec['columns'] ?? []) as $amsva_column => $amsva_type) {
            $amsva_lines[] = '    `' . $amsva_column . '` ' . self::columnType($amsva_is_mysql, (string) $amsva_type);
        }

        foreach ((array) ($amsva_spec['indexes'] ?? []) as $amsva_index) {
            $amsva_columns = is_array($amsva_index) ? $amsva_index : [$amsva_index];
            $amsva_name    = $amsva_table . '_' . implode('_', $amsva_columns);
            $amsva_escaped = implode('`, `', array_map(static fn ($amsva_c) => (string) $amsva_c, $amsva_columns));

            if ($amsva_is_mysql) {
                $amsva_lines[] = '    INDEX `' . $amsva_name . '` (`' . $amsva_escaped . '`)';
            } else {
                // SQLite creates secondary indexes in separate statements.
                continue;
            }
        }

        foreach (self::uniqueIndexes($amsva_table, $amsva_spec) as [$amsva_name, $amsva_columns]) {
            if ($amsva_is_mysql) {
                $amsva_lines[] = '    UNIQUE KEY `' . $amsva_name . '` (`' . $amsva_columns . '`)';
            }
            // SQLite gets a separate CREATE UNIQUE INDEX (see indexStatements()).
        }

        $amsva_sql = 'CREATE TABLE IF NOT EXISTS `' . $amsva_table . "` (\n" . implode(",\n", $amsva_lines) . "\n)";

        if ($amsva_is_mysql) {
            $amsva_sql .= ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        }

        return $amsva_sql;
    }

    /** Idempotent, non-destructive finance upgrade for existing installations. */
    public static function financeStatements(string $amsva_driver): array
    {
        $amsva_spec = self::definition()['finance_entries'];
        $amsva_statements = [self::createTable($amsva_driver, 'finance_entries', $amsva_spec)];
        if ($amsva_driver === 'sqlite') {
            foreach (self::indexStatements($amsva_driver) as $amsva_statement) {
                if (str_contains($amsva_statement, ' ON `finance_entries` ')) {
                    $amsva_statements[] = $amsva_statement;
                }
            }
        }
        return $amsva_statements;
    }

    /** Non-destructive catalog tables for existing installations. */
    public static function catalogStatements(string $amsva_driver): array
    {
        $amsva_definition = self::definition();
        $amsva_statements = [];
        foreach (['brands', 'product_brands'] as $amsva_table) {
            $amsva_statements[] = self::createTable($amsva_driver, $amsva_table, $amsva_definition[$amsva_table]);
        }
        if ($amsva_driver === 'sqlite') {
            foreach (self::indexStatements($amsva_driver) as $amsva_statement) {
                if (str_contains($amsva_statement, ' ON `brands` ') || str_contains($amsva_statement, ' ON `product_brands` ') || str_contains($amsva_statement, '`products_sku_unique`')) {
                    $amsva_statements[] = $amsva_statement;
                }
            }
        }
        return $amsva_statements;
    }

    /** Non-destructive upgrade for expiring password reset tokens. */
    public static function passwordResetStatements(string $amsva_driver): array
    {
        $amsva_statements = [self::createTable($amsva_driver, 'customer_password_resets', self::definition()['customer_password_resets'])];
        if ($amsva_driver === 'sqlite') {
            foreach (self::indexStatements($amsva_driver) as $amsva_statement) {
                if (str_contains($amsva_statement, ' ON `customer_password_resets` ')) $amsva_statements[] = $amsva_statement;
            }
        }
        return $amsva_statements;
    }

    /**
     * Verify security-table unique keys. Create missing tables only when needed,
     * so the normal runtime database user can be deprived of DDL privileges.
     * Set $createIfMissing to false for non-mutating diagnostics.
     */
    public static function ensureSecurityTable(string $table, bool $createIfMissing = true): void
    {
        $required = [
            'customer_password_resets' => [['customer_id'], ['token_hash']],
            'customer_social_identities' => [['provider', 'subject_hash'], ['customer_id', 'provider']],
        ];
        if (!isset($required[$table])) throw new InvalidArgumentException('Unknown security table');
        $driver = Db::driver();
        $exists = $driver === 'mysql'
            ? (int) Db::value('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?', [$table]) > 0
            : (int) Db::value("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = ?", [$table]) > 0;
        if (!$exists) {
            if (!$createIfMissing) throw new RuntimeException('A required security table is missing.');
            $statements = $table === 'customer_password_resets' ? self::passwordResetStatements($driver) : self::socialStatements($driver);
            foreach ($statements as $statement) Db::unprepared($statement);
        }
        $indexes = [];
        $invalid = [];
        if ($driver === 'mysql') {
            $rows = Db::select('SELECT INDEX_NAME AS idx, COLUMN_NAME AS col, SEQ_IN_INDEX AS seq, NON_UNIQUE AS non_unique, SUB_PART AS prefix_length FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? ORDER BY INDEX_NAME, SEQ_IN_INDEX', [$table]);
            foreach ($rows as $row) {
                $name = (string) $row['idx'];
                if ((int) $row['non_unique'] !== 0 || $row['prefix_length'] !== null || !is_string($row['col'])) { $invalid[$name] = true; continue; }
                $indexes[$name][(int) $row['seq']] = $row['col'];
            }
        } else {
            foreach (Db::select('PRAGMA index_list(' . Db::quote($table) . ')') as $index) {
                if ((int) $index['unique'] !== 1 || (int) ($index['partial'] ?? 0) !== 0) continue;
                $columns = Db::select('PRAGMA index_info(' . Db::quote((string) $index['name']) . ')');
                foreach ($columns as $column) {
                    if (is_string($column['name'])) $indexes[(string) $index['name']][(int) $column['seqno'] + 1] = $column['name'];
                    else $invalid[(string) $index['name']] = true;
                }
            }
        }
        $found = [];
        foreach ($indexes as $name => $columns) { if (isset($invalid[$name])) continue; ksort($columns); $found[] = array_values($columns); }
        foreach ($required[$table] as $columns) {
            if (!in_array($columns, $found, true)) throw new RuntimeException('A required security index is missing. Apply the security upgrade before continuing.');
        }
    }

    /** Create social identity storage without altering existing accounts. */
    public static function socialStatements(string $amsva_driver): array
    {
        $amsva_statements = [self::createTable($amsva_driver, 'customer_social_identities', self::definition()['customer_social_identities'])];
        if ($amsva_driver === 'sqlite') {
            foreach (self::indexStatements($amsva_driver) as $amsva_statement) {
                if (str_contains($amsva_statement, ' ON `customer_social_identities` ')) {
                    $amsva_statements[] = $amsva_statement;
                }
            }
        }
        return $amsva_statements;
    }

    /** Extra statements that must run after the tables (SQLite indexes). */
    public static function indexStatements(string $amsva_driver): array
    {
        if ($amsva_driver === 'mysql') {
            return [];
        }

        $amsva_statements = [];

        foreach (self::definition() as $amsva_table => $amsva_spec) {
            foreach ((array) ($amsva_spec['indexes'] ?? []) as $amsva_index) {
                $amsva_columns = is_array($amsva_index) ? $amsva_index : [$amsva_index];
                $amsva_name    = $amsva_table . '_' . implode('_', $amsva_columns);
                $amsva_escaped = implode('`, `', array_map(static fn ($amsva_c) => (string) $amsva_c, $amsva_columns));

                $amsva_statements[] = sprintf('CREATE INDEX IF NOT EXISTS `%s` ON `%s` (`%s`)', $amsva_name, $amsva_table, $amsva_escaped);
            }
        }

        foreach (self::definition() as $amsva_table => $amsva_spec) {
            foreach (self::uniqueIndexes((string) $amsva_table, (array) $amsva_spec) as [$amsva_name, $amsva_columns]) {
                // SKU matching must be case-insensitive on SQLite as it is on the MySQL collation.
                if ($amsva_table === 'products' && $amsva_name === 'products_sku_unique') {
                    $amsva_statements[] = 'CREATE UNIQUE INDEX IF NOT EXISTS `products_sku_unique` ON `products` (`sku` COLLATE NOCASE)';
                } else {
                    $amsva_statements[] = sprintf('CREATE UNIQUE INDEX IF NOT EXISTS `%s` ON `%s` (`%s`)', $amsva_name, $amsva_table, $amsva_columns);
                }
            }
        }

        return $amsva_statements;
    }

    /** @return array<int, array{0: string, 1: string}> [index name, `a`, `b` column list] */
    private static function uniqueIndexes(string $amsva_table, array $amsva_spec): array
    {
        $amsva_result = [];

        foreach ((array) ($amsva_spec['unique'] ?? []) as $amsva_unique) {
            $amsva_columns  = is_array($amsva_unique) ? $amsva_unique : [$amsva_unique];
            $amsva_result[] = [
                $amsva_table . '_' . implode('_', array_map('strval', $amsva_columns)) . '_unique',
                implode('`, `', array_map(static fn ($amsva_c) => (string) $amsva_c, $amsva_columns)),
            ];
        }

        return $amsva_result;
    }

    /** Map the schema DSL to a physical column type. */
    private static function columnType(bool $amsva_is_mysql, string $amsva_type): string
    {
        [$amsva_kind, $amsva_args] = array_pad(explode(':', $amsva_type, 2), 2, '');

        if ($amsva_is_mysql) {
            return match ($amsva_kind) {
                'pk'       => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
                'int'      => 'INT NOT NULL DEFAULT 0',
                'intnull'  => 'INT NULL',
                'string'   => sprintf('VARCHAR(%d) NULL', $amsva_args !== '' ? (int) $amsva_args : 191),
                'decimalnull' => sprintf('DECIMAL(%s) NULL', $amsva_args !== '' ? $amsva_args : '12,4'),
                'text'     => 'LONGTEXT NULL',
                'decimal'  => sprintf('DECIMAL(%s) NOT NULL DEFAULT 0', $amsva_args !== '' ? $amsva_args : '12,4'),
                'bool'     => 'TINYINT(1) NOT NULL DEFAULT 0',
                'date'     => 'DATE NULL',
                'datetime' => 'TIMESTAMP NULL DEFAULT NULL',
                'json'     => 'JSON NULL',
                default    => 'TEXT NULL',
            };
        }

        return match ($amsva_kind) {
            'pk'       => 'INTEGER PRIMARY KEY AUTOINCREMENT',
            'int'      => 'INTEGER NOT NULL DEFAULT 0',
            'intnull'  => 'INTEGER NULL',
            'string'   => sprintf('VARCHAR(%d) NULL', $amsva_args !== '' ? (int) $amsva_args : 191),
            'decimalnull' => 'NUMERIC NULL',
            'text'     => 'TEXT NULL',
            'decimal'  => 'NUMERIC NOT NULL DEFAULT 0',
            'bool'     => 'INTEGER NOT NULL DEFAULT 0',
            'date'     => 'TEXT NULL',
            'datetime' => 'TEXT NULL',
            'json'     => 'TEXT NULL',
            default    => 'TEXT NULL',
        };
    }

    /** Drop every table (used by the installer reset option). */
    public static function dropStatements(string $amsva_driver): array
    {
        $amsva_statements = [];

        if ($amsva_driver === 'mysql') {
            $amsva_statements[] = 'SET FOREIGN_KEY_CHECKS = 0';
        }

        foreach (array_keys(self::definition()) as $amsva_table) {
            $amsva_statements[] = 'DROP TABLE IF EXISTS `' . $amsva_table . '`';
        }

        if ($amsva_driver === 'mysql') {
            $amsva_statements[] = 'SET FOREIGN_KEY_CHECKS = 1';
        }

        return $amsva_statements;
    }
}
