<?php
/**
 * PDO database connection & query helpers.
 *
 * All statements use prepared parameters. Where a raw fragment is unavoidable
 * (ORDER BY direction, column names) the value is validated against an allowlist.
 *
 * @package NuraPortfolio\Core
 */

declare(strict_types=1);

namespace Core;

use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

final class Database
{
    private static ?self $instance = null;

    private ?PDO $pdo = null;

    /** @var array<string, mixed> */
    private array $config;

    private bool $inTransaction = false;

    private int $queryCount = 0;

    /** @var callable|null Bridge used by the local dev runtime to talk to MariaDB-in-WASM. */
    private $bridge = null;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public static function connection(array $config): self
    {
        if (!self::$instance instanceof self) {
            self::$instance = new self($config);
            self::$instance->connect();
        }
        return self::$instance;
    }

    /** Allows the local dev runner to plug in a database bridge. */
    public static function instance(): ?self
    {
        return self::$instance;
    }

    public function setBridge(callable $bridge): void
    {
        $this->bridge = $bridge;
    }

    public function connect(): void
    {
        if (is_callable($this->bridge) || $this->pdo instanceof PDO) {
            return;
        }

        $c = $this->config;
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $c['host'],
            (int) $c['port'],
            $c['name'],
            $c['charset'] ?? 'utf8mb4'
        );

        try {
            $this->pdo = new PDO($dsn, (string) $c['user'], (string) $c['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => true, // guarantees ? placeholders work everywhere (incl. LIMIT ?)
                PDO::ATTR_STRINGIFY_FETCHES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . ($c['charset'] ?? 'utf8mb4') . " COLLATE " . ($c['collation'] ?? 'utf8mb4_unicode_ci') . ", sql_mode='STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'",
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException('Database connection failed: ' . $e->getMessage(), 0, $e);
        }
    }

    public function pdo(): PDO
    {
        $this->connect();
        if (!$this->pdo instanceof PDO) {
            throw new RuntimeException('No PDO connection available (bridged mode).');
        }
        return $this->pdo;
    }

    public function usesBridge(): bool
    {
        return is_callable($this->bridge);
    }

    /** @return array{rows: array<int, array<string, mixed>>, affected: int, insert_id: int, fields: array<int, string>} */
    private function bridgeQuery(string $sql, array $params): array
    {
        $result = ($this->bridge)($sql, $params);
        return $result + ['rows' => [], 'affected' => 0, 'insert_id' => 0, 'fields' => []];
    }

    public function query(string $sql, array $params = []): PDOStatement|array
    {
        $this->queryCount++;
        if ($this->usesBridge()) {
            return $this->bridgeQuery($sql, $params);
        }

        $stmt = $this->pdo()->prepare($sql);
        foreach ($params as $key => $value) {
            $paramKey = is_int($key) ? $key + 1 : $key;
            $type = match (true) {
                is_bool($value) => PDO::PARAM_BOOL,
                is_int($value)  => PDO::PARAM_INT,
                is_null($value) => PDO::PARAM_NULL,
                default         => PDO::PARAM_STR,
            };
            $stmt->bindValue($paramKey, is_bool($value) ? (int) $value : $value, $type);
        }
        $stmt->execute();
        return $stmt;
    }

    /** @return array<int, array<string, mixed>> */
    public function select(string $sql, array $params = []): array
    {
        $result = $this->query($sql, $params);
        return $result instanceof PDOStatement ? $result->fetchAll() : $result['rows'];
    }

    /** @return array<string, mixed>|null */
    public function first(string $sql, array $params = []): ?array
    {
        $rows = $this->select($sql . ' LIMIT 1', $params);
        return $rows[0] ?? null;
    }

    public function scalar(string $sql, array $params = [], mixed $default = null): mixed
    {
        $row = $this->first($sql, $params);
        if ($row === null) {
            return $default;
        }
        $value = reset($row);
        return $value === null ? $default : $value;
    }

    public function execute(string $sql, array $params = []): int
    {
        $result = $this->query($sql, $params);
        if ($result instanceof PDOStatement) {
            return $result->rowCount();
        }
        return (int) $result['affected'];
    }

    public function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $placeholders = array_map(static fn ($c) => ':' . $c, $columns);
        $sql = sprintf(
            'INSERT INTO `%s` (%s) VALUES (%s)',
            $this->identifier($table),
            implode(', ', array_map(fn ($c) => '`' . $this->identifier($c) . '`', $columns)),
            implode(', ', $placeholders)
        );
        $params = [];
        foreach ($data as $key => $value) {
            $params[':' . $key] = $value;
        }
        $this->query($sql, $params);

        if ($this->usesBridge()) {
            $last = $this->bridgeQuery('SELECT LAST_INSERT_ID() AS id', []);
            return (int) ($last['rows'][0]['id'] ?? 0);
        }
        return (int) $this->pdo()->lastInsertId();
    }

    public function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        if ($data === []) {
            return 0;
        }
        $sets = [];
        $params = [];
        foreach ($data as $column => $value) {
            $sets[] = '`' . $this->identifier($column) . '` = :set_' . $column;
            $params[':set_' . $column] = $value;
        }
        foreach ($whereParams as $k => $v) {
            $params[is_int($k) ? $k + 1 : $k] = $v;
        }
        // Where params may be positional (?), rebind sequentially after named params.
        $sql = sprintf('UPDATE `%s` SET %s WHERE %s', $this->identifier($table), implode(', ', $sets), $where);
        return $this->execute($sql, $params);
    }

    public function delete(string $table, string $where, array $params = []): int
    {
        return $this->execute(sprintf('DELETE FROM `%s` WHERE %s', $this->identifier($table), $where), $params);
    }

    public function table(string $table): QueryBuilder
    {
        return new QueryBuilder($this, $table);
    }

    public function beginTransaction(): void
    {
        if ($this->usesBridge()) {
            $this->bridgeQuery('START TRANSACTION', []);
            $this->inTransaction = true;
            return;
        }
        $this->pdo()->beginTransaction();
        $this->inTransaction = true;
    }

    public function commit(): void
    {
        if ($this->usesBridge()) {
            $this->bridgeQuery('COMMIT', []);
            $this->inTransaction = false;
            return;
        }
        $this->pdo()->commit();
        $this->inTransaction = false;
    }

    public function rollBack(): void
    {
        if ($this->usesBridge()) {
            $this->bridgeQuery('ROLLBACK', []);
            $this->inTransaction = false;
            return;
        }
        if ($this->pdo()->inTransaction()) {
            $this->pdo()->rollBack();
        }
        $this->inTransaction = false;
    }

    public function transaction(callable $callback): mixed
    {
        $this->beginTransaction();
        try {
            $result = $callback($this);
            $this->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    public function inTransaction(): bool
    {
        return $this->inTransaction;
    }

    public function queryCount(): int
    {
        return $this->queryCount;
    }

    /** Sanitise an identifier (table/column name) against injection. */
    public function identifier(string $name): string
    {
        if (preg_match('/^[A-Za-z0-9_]+$/', $name) !== 1) {
            throw new RuntimeException('Invalid SQL identifier: ' . $name);
        }
        return $name;
    }

    /** Run raw SQL script statements (used by installer / backup restore). */
    public function runScript(string $sql): void
    {
        $statements = $this->splitStatements($sql);
        foreach ($statements as $statement) {
            if (trim($statement) === '') {
                continue;
            }
            if ($this->usesBridge()) {
                $this->bridgeQuery($statement, []);
            } else {
                $this->pdo()->exec($statement);
            }
        }
    }

    /** @return array<int, string> */
    public function splitStatements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $inString = false;
        $stringChar = '';
        $length = strlen($sql);
        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $prev = $i > 0 ? $sql[$i - 1] : '';
            if ($inString) {
                $buffer .= $char;
                if ($char === $stringChar && $prev !== '\\') {
                    $inString = false;
                }
                continue;
            }
            if ($char === "'" || $char === '"') {
                $inString = true;
                $stringChar = $char;
                $buffer .= $char;
                continue;
            }
            if ($char === '-' && $prev === '-' && strlen(trim($buffer)) === 0) {
                // Skip line comment
                while ($i < $length && $sql[$i] !== "\n") {
                    $i++;
                }
                $buffer .= "\n";
                continue;
            }
            if ($char === ';') {
                $statements[] = trim($buffer);
                $buffer = '';
                continue;
            }
            $buffer .= $char;
        }
        if (trim($buffer) !== '') {
            $statements[] = trim($buffer);
        }
        return array_values(array_filter($statements, static fn ($s) => trim($s) !== ''));
    }

    public function serverVersion(): string
    {
        try {
            return (string) $this->scalar('SELECT VERSION()', [], 'unknown');
        } catch (\Throwable) {
            return 'unknown';
        }
    }
}
