<?php
/**
 * Small fluent query builder for common CRUD operations.
 *
 * Every value is bound as a prepared parameter. Use it for simple reads and
 * writes; complex reporting queries live in the models/services.
 *
 * @package NuraPortfolio\Core
 */

declare(strict_types=1);

namespace Core;

use InvalidArgumentException;

final class QueryBuilder
{
    private Database $db;
    private string $table;

    /** @var array<int, string> */
    private array $columns = ['*'];

    /** @var array<int, array{0: string, 1: string, 2: mixed}> */
    private array $wheres = [];

    /** @var array<int, string> */
    private array $joins = [];

    /** @var array<int, string> */
    private array $groupBy = [];

    /** @var array<int, array{0: string, 1: string}> */
    private array $having = [];

    private ?string $orderBy = null;
    private ?int $limit = null;
    private ?int $offset = null;
    private bool $distinct = false;

    public function __construct(Database $db, string $table)
    {
        $this->db = $db;
        $this->table = $db->identifier($table);
    }

    public function select(string|array $columns = ['*']): self
    {
        $this->columns = is_array($columns) ? $columns : func_get_args();
        return $this;
    }

    public function distinct(): self
    {
        $this->distinct = true;
        return $this;
    }

    public function where(string $column, mixed $operatorOrValue, mixed $value = null, string $boolean = 'AND'): self
    {
        if ($value === null && func_num_args() < 3) {
            $value = $operatorOrValue;
            $operator = '=';
        } else {
            $operator = strtoupper((string) $operatorOrValue);
            if (!in_array($operator, ['=', '!=', '<>', '<', '>', '<=', '>=', 'LIKE', 'NOT LIKE', 'IN', 'NOT IN', 'IS', 'IS NOT'], true)) {
                throw new InvalidArgumentException('Unsupported SQL operator: ' . $operator);
            }
        }

        $this->wheres[] = [$boolean, $this->qualify($column) . ' ' . $operator . ' ?', $value];
        return $this;
    }

    public function orWhere(string $column, mixed $operatorOrValue, mixed $value = null): self
    {
        if ($value === null) {
            return $this->where($column, $operatorOrValue, null, 'OR');
        }
        return $this->where($column, $operatorOrValue, $value, 'OR');
    }

    public function whereNull(string $column): self
    {
        $this->wheres[] = ['AND', $this->qualify($column) . ' IS NULL', null];
        return $this;
    }

    public function whereNotNull(string $column): self
    {
        $this->wheres[] = ['AND', $this->qualify($column) . ' IS NOT NULL', null];
        return $this;
    }

    public function whereIn(string $column, array $values): self
    {
        if ($values === []) {
            $this->wheres[] = ['AND', '1 = 0', null];
            return $this;
        }
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $this->wheres[] = ['AND', $this->qualify($column) . ' IN (' . $placeholders . ')', array_values($values)];
        return $this;
    }

    public function whereRaw(string $sql, array $params = [], string $boolean = 'AND'): self
    {
        $this->wheres[] = [$boolean, '(' . $sql . ')', $params];
        return $this;
    }

    public function join(string $table, string $first, string $operator, string $second, string $type = 'INNER'): self
    {
        $type = strtoupper($type);
        if (!in_array($type, ['INNER', 'LEFT', 'RIGHT'], true)) {
            throw new InvalidArgumentException('Invalid join type');
        }
        $this->joins[] = sprintf('%s JOIN `%s` ON %s %s %s', $type, $this->db->identifier($table), $first, $operator, $second);
        return $this;
    }

    public function leftJoin(string $table, string $first, string $operator, string $second): self
    {
        return $this->join($table, $first, $operator, $second, 'LEFT');
    }

    public function groupBy(string ...$columns): self
    {
        foreach ($columns as $column) {
            $this->groupBy[] = $this->qualify($column);
        }
        return $this;
    }

    public function having(string $expression, array $params = []): self
    {
        $this->having[] = [$expression, $params];
        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        if ($column === 'RAND' || strtoupper($column) === 'RAND()') {
            $this->orderBy = 'RAND()';
            return $this;
        }
        $this->orderBy = $this->qualify($column) . ' ' . $direction;
        return $this;
    }

    public function orderByRaw(string $expression): self
    {
        $this->orderBy = $expression;
        return $this;
    }

    public function latest(string $column = 'created_at'): self
    {
        return $this->orderBy($column, 'DESC');
    }

    public function limit(int $limit): self
    {
        $this->limit = max(0, $limit);
        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offset = max(0, $offset);
        return $this;
    }

    public function paginate(int $page, int $perPage = 20): self
    {
        $page = max(1, $page);
        $this->limit = $perPage;
        $this->offset = ($page - 1) * $perPage;
        return $this;
    }

    // -------------------------------------------------------------------

    /** @return array<int, array<string, mixed>> */
    public function get(): array
    {
        [$sql, $params] = $this->toSelectSql();
        return $this->db->select($sql, $params);
    }

    /** @return array<string, mixed>|null */
    public function first(): ?array
    {
        $this->limit(1);
        $rows = $this->get();
        return $rows[0] ?? null;
    }

    public function count(): int
    {
        $clone = clone $this;
        $clone->columns = ['COUNT(*) AS aggregate'];
        $clone->orderBy = null;
        $clone->limit = null;
        $clone->offset = null;
        [$sql, $params] = $clone->toSelectSql();
        return (int) $this->db->scalar($sql, $params, 0);
    }

    public function exists(): bool
    {
        return $this->count() > 0;
    }

    public function value(string $column): mixed
    {
        $row = $this->select([$column])->first();
        return $row === null ? null : reset($row);
    }

    /** @return array<int, mixed> */
    public function pluck(string $column): array
    {
        $rows = $this->select([$column])->get();
        return array_map(static fn ($row) => reset($row), $rows);
    }

    public function insert(array $data): int
    {
        return $this->db->insert($this->table, $data);
    }

    public function update(array $data): int
    {
        if ($this->wheres === []) {
            throw new InvalidArgumentException('Refusing to update without WHERE clause');
        }
        [$where, $params] = $this->compileWhere();
        $sets = [];
        $bindings = [];
        foreach ($data as $column => $value) {
            $sets[] = '`' . $this->db->identifier($column) . '` = ?';
            $bindings[] = $value;
        }
        $sql = sprintf('UPDATE `%s` SET %s WHERE %s', $this->table, implode(', ', $sets), $where);
        return $this->db->execute($sql, array_merge($bindings, $params));
    }

    public function delete(): int
    {
        if ($this->wheres === []) {
            throw new InvalidArgumentException('Refusing to delete without WHERE clause');
        }
        [$where, $params] = $this->compileWhere();
        return $this->db->execute(sprintf('DELETE FROM `%s` WHERE %s', $this->table, $where), $params);
    }

    public function increment(string $column, int $amount = 1): int
    {
        if ($this->wheres === []) {
            throw new InvalidArgumentException('Refusing to update without WHERE clause');
        }
        [$where, $params] = $this->compileWhere();
        $column = $this->db->identifier($column);
        return $this->db->execute(
            sprintf('UPDATE `%s` SET `%s` = `%s` + ? WHERE %s', $this->table, $column, $column, $where),
            array_merge([$amount], $params)
        );
    }

    // -------------------------------------------------------------------

    /** @return array{0: string, 1: array<int, mixed>} */
    private function toSelectSql(): array
    {
        [$where, $whereParams] = $this->compileWhere();

        $sql = 'SELECT ' . ($this->distinct ? 'DISTINCT ' : '') . implode(', ', $this->columns);
        $sql .= ' FROM `' . $this->table . '`';
        if ($this->joins !== []) {
            $sql .= ' ' . implode(' ', $this->joins);
        }
        if ($where !== '') {
            $sql .= ' WHERE ' . $where;
        }
        if ($this->groupBy !== []) {
            $sql .= ' GROUP BY ' . implode(', ', $this->groupBy);
        }
        if ($this->having !== []) {
            $havingSql = [];
            foreach ($this->having as [$expression]) {
                $havingSql[] = $expression;
            }
            $sql .= ' HAVING ' . implode(' AND ', $havingSql);
        }
        if ($this->orderBy !== null) {
            $sql .= ' ORDER BY ' . $this->orderBy;
        }
        $params = $whereParams;
        foreach ($this->having as [, $havingParams]) {
            $params = array_merge($params, $havingParams);
        }
        if ($this->limit !== null) {
            $sql .= ' LIMIT ' . $this->limit;
            if ($this->offset !== null) {
                $sql .= ' OFFSET ' . $this->offset;
            }
        }

        return [$sql, $params];
    }

    /** @return array{0: string, 1: array<int, mixed>} */
    private function compileWhere(): array
    {
        $sql = [];
        $params = [];
        foreach ($this->wheres as $i => [$boolean, $expression, $value]) {
            $prefix = $i === 0 ? '' : $boolean . ' ';
            $sql[] = $prefix . $expression;
            if (is_array($value)) {
                $params = array_merge($params, $value);
            } elseif ($value !== null) {
                $params[] = $value;
            }
        }
        return [implode(' ', $sql), $params];
    }

    private function qualify(string $column): string
    {
        if ($column === '*' || str_contains($column, '`') || preg_match('/^[A-Za-z0-9_]+\(.+\)$/', $column)) {
            return $column;
        }
        $parts = explode('.', $column);
        foreach ($parts as $part) {
            $this->db->identifier($part);
        }
        return implode('.', array_map(static fn ($p) => '`' . $p . '`', $parts));
    }
}
