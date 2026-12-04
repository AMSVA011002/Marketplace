<?php
/**
 * AMSVA Marketplace — Database layer.
 *
 * A thin PDO wrapper that transparently supports MySQL (production) and
 * SQLite (local sandbox). All SQL written against this class is portable.
 */

declare(strict_types=1);

final class Db
{
    private static ?PDO $amsva_pdo = null;
    private static string $amsva_driver = 'sqlite';

    /** Establish (once) and return the shared PDO connection. */
    public static function pdo(): PDO
    {
        if (self::$amsva_pdo instanceof PDO) {
            return self::$amsva_pdo;
        }

        $amsva_config = Config::get('db');

        $amsva_driver = strtolower((string) ($amsva_config['driver'] ?? 'sqlite'));
        if (! in_array($amsva_driver, ['sqlite', 'mysql'], true) || ! in_array($amsva_driver, PDO::getAvailableDrivers(), true)) {
            throw new RuntimeException('The selected database PDO driver is not available. Enable the appropriate PHP extension.');
        }
        self::$amsva_driver = $amsva_driver;

        if ($amsva_driver === 'mysql') {
            $amsva_dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $amsva_config['host'],
                $amsva_config['port'],
                $amsva_config['database']
            );
            if (! empty($amsva_config['socket'])) {
                $amsva_dsn = sprintf('mysql:unix_socket=%s;dbname=%s;charset=utf8mb4', $amsva_config['socket'], $amsva_config['database']);
            }
            $amsva_user = (string) $amsva_config['username'];
            $amsva_pass = (string) $amsva_config['password'];
        } else {
            $amsva_sqlite_path = (string) $amsva_config['sqlite'];
            $amsva_dir = dirname($amsva_sqlite_path);

            if (! is_dir($amsva_dir)) {
                mkdir($amsva_dir, 0775, true);
            }

            $amsva_dsn  = 'sqlite:' . $amsva_sqlite_path;
            $amsva_user = null;
            $amsva_pass = null;
        }

        $amsva_options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $amsva_require_tls = false;
        if ($amsva_driver === 'mysql') {
            $amsva_tls = self::mysqlTlsSettings($amsva_config);
            $amsva_require_tls = $amsva_tls['required'];
            if ($amsva_require_tls) {
                // Refuse configurations/drivers without certificate verification.
                if (!defined('PDO::MYSQL_ATTR_SSL_CA') || !defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                    throw new RuntimeException('The MySQL PDO driver does not support verified TLS.');
                }
                $amsva_options[constant('PDO::MYSQL_ATTR_SSL_CA')] = $amsva_tls['ca_file'];
                $amsva_options[constant('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')] = true;
            }
        }
        try {
            $amsva_connection = new PDO($amsva_dsn, $amsva_user, $amsva_pass, $amsva_options);
            if ($amsva_require_tls) {
                $amsva_cipher_query = $amsva_connection->query("SHOW SESSION STATUS LIKE 'Ssl_cipher'");
                $amsva_cipher = $amsva_cipher_query === false ? false : $amsva_cipher_query->fetch(PDO::FETCH_NUM);
                if (!is_array($amsva_cipher) || !isset($amsva_cipher[1]) || (string) $amsva_cipher[1] === '') {
                    throw new RuntimeException('The database connection did not negotiate TLS.');
                }
            }
        } catch (PDOException $amsva_exception) {
            // Do not print connection strings or credentials in an HTTP response.
            throw new RuntimeException('Database connection failed. Check the server details, credentials, database and PDO driver.', 0, $amsva_exception);
        }

        if (self::$amsva_driver === 'mysql') {
            $amsva_connection->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
            $amsva_connection->exec("SET NAMES utf8mb4");
        } else {
            $amsva_connection->exec('PRAGMA foreign_keys = ON');
            $amsva_connection->exec('PRAGMA journal_mode = WAL');
        }

        self::$amsva_pdo = $amsva_connection;
        return self::$amsva_pdo;
    }

    /** Validate TLS settings before attempting a TCP MySQL connection. */
    public static function mysqlTlsSettings(array $config): array
    {
        $tls = $config['tls'] ?? ['required' => false];
        if (!is_array($tls) || !is_bool($tls['required'] ?? false)) throw new RuntimeException('Invalid MySQL TLS configuration.');
        if (!($tls['required'] ?? false)) return ['required' => false, 'ca_file' => ''];
        if (!empty($config['socket'])) throw new RuntimeException('MySQL TLS is configured for TCP, not a Unix socket.');
        $ca = $tls['ca_file'] ?? '';
        if (!is_string($ca) || !str_starts_with($ca, '/') || !is_file($ca) || !is_readable($ca)) throw new RuntimeException('MySQL TLS requires an absolute path to a readable trusted CA certificate file.');
        return ['required' => true, 'ca_file' => $ca];
    }

    public static function driver(): string
    {
        self::pdo();

        return self::$amsva_driver;
    }

    /** Run a SELECT and return every row. */
    public static function select(string $amsva_sql, array $amsva_bindings = []): array
    {
        $amsva_statement = self::pdo()->prepare($amsva_sql);
        $amsva_statement->execute($amsva_bindings);

        return $amsva_statement->fetchAll();
    }

    /** Run a SELECT and return the first row (or null). */
    public static function first(string $amsva_sql, array $amsva_bindings = []): ?array
    {
        $amsva_statement = self::pdo()->prepare($amsva_sql);
        $amsva_statement->execute($amsva_bindings);
        $amsva_row = $amsva_statement->fetch();

        return $amsva_row === false ? null : $amsva_row;
    }

    /** Run a SELECT and return the value of the first column of the first row. */
    public static function value(string $amsva_sql, array $amsva_bindings = [], mixed $amsva_default = null): mixed
    {
        $amsva_statement = self::pdo()->prepare($amsva_sql);
        $amsva_statement->execute($amsva_bindings);
        $amsva_result = $amsva_statement->fetchColumn();

        return $amsva_result === false ? $amsva_default : $amsva_result;
    }

    /** Run an INSERT and return the new primary key. */
    public static function insert(string $amsva_table, array $amsva_data): int
    {
        $amsva_columns = array_keys($amsva_data);

        $amsva_sql = sprintf(
            'INSERT INTO `%s` (`%s`) VALUES (%s)',
            $amsva_table,
            implode('`, `', $amsva_columns),
            implode(', ', array_fill(0, count($amsva_columns), '?'))
        );

        self::pdo()->prepare($amsva_sql)->execute(array_values($amsva_data));

        return (int) self::pdo()->lastInsertId();
    }

    /** Run an UPDATE and return the number of affected rows. */
    public static function update(string $amsva_table, array $amsva_data, string $amsva_where, array $amsva_bindings = []): int
    {
        $amsva_sets = [];

        foreach (array_keys($amsva_data) as $amsva_column) {
            $amsva_sets[] = sprintf('`%s` = ?', $amsva_column);
        }

        $amsva_sql = sprintf('UPDATE `%s` SET %s WHERE %s', $amsva_table, implode(', ', $amsva_sets), $amsva_where);

        $amsva_statement = self::pdo()->prepare($amsva_sql);
        $amsva_statement->execute(array_merge(array_values($amsva_data), $amsva_bindings));

        return $amsva_statement->rowCount();
    }

    /** Run a DELETE and return the number of affected rows. */
    public static function delete(string $amsva_table, string $amsva_where, array $amsva_bindings = []): int
    {
        $amsva_statement = self::pdo()->prepare(sprintf('DELETE FROM `%s` WHERE %s', $amsva_table, $amsva_where));
        $amsva_statement->execute($amsva_bindings);

        return $amsva_statement->rowCount();
    }

    /** Run any statement, return the affected row count. */
    public static function statement(string $amsva_sql, array $amsva_bindings = []): int
    {
        return self::pdo()->prepare($amsva_sql)->execute($amsva_bindings) ? 1 : 0;
    }

    /** Execute raw SQL (schema installation). */
    public static function unprepared(string $amsva_sql): void
    {
        self::pdo()->exec($amsva_sql);
    }

    /** Count rows matching a COUNT(*) prefix-less query fragment. */
    public static function count(string $amsva_table, string $amsva_where = '1', array $amsva_bindings = []): int
    {
        return (int) self::value(sprintf('SELECT COUNT(*) FROM `%s` WHERE %s', $amsva_table, $amsva_where), $amsva_bindings, 0);
    }

    /** Wrap a callable in a transaction. */
    public static function transaction(callable $amsva_callback): mixed
    {
        $amsva_pdo = self::pdo();
        $amsva_pdo->beginTransaction();

        try {
            $amsva_result = $amsva_callback($amsva_pdo);
            $amsva_pdo->commit();

            return $amsva_result;
        } catch (Throwable $amsva_throwable) {
            if ($amsva_pdo->inTransaction()) {
                $amsva_pdo->rollBack();
            }

            throw $amsva_throwable;
        }
    }

    /** Current timestamp in the portable Y-m-d H:i:s form. */
    public static function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    /** Quote a value for raw interpolation (used only for schema generation). */
    public static function quote(mixed $amsva_value): string
    {
        return self::pdo()->quote((string) $amsva_value);
    }
}
