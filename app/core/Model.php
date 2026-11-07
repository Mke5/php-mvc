<?php

/**
 * Base model: small active-record style query builder shared by all models.
 */

namespace App\Models;

use InvalidArgumentException;

defined('BASE_PATH') OR exit('Access Denied!');

trait Model
{
    use Database;

    /**
     * Concrete models declare:
     *   protected string $table = 'users';
     *   protected array $allowedColumns = [...];
     * Properties are not declared here: PHP 8.3+ rejects a trait property whose
     * definition differs from the class that uses it.
     */

    /** Default query window. */
    protected int $limit = 25;
    protected int $offset = 0;
    protected string $order_type = 'desc';
    protected string $order_column = 'id';

    /** Validation errors collected by concrete models. */
    public array $errors = [];

    /** Select every row using the current limit/offset/order. */
    public function findAll(): array
    {
        $query = sprintf(
            'SELECT * FROM %s ORDER BY %s %s LIMIT %d OFFSET %d',
            $this->quotedTable(),
            $this->quoteIdentifier($this->order_column),
            $this->orderDirection(),
            $this->limit,
            $this->offset
        );

        return $this->read($query);
    }

    /** Select rows matching every given equality / inequality condition. */
    public function where(array $data, array $data_not = []): array
    {
        if ($data === [] && $data_not === []) {
            return $this->findAll();
        }

        $conditions = [];
        $params = [];

        foreach ($data as $column => $value) {
            $this->quoteIdentifier($column);
            $conditions[] = $this->quoteIdentifier($column) . ' = :w_' . $column;
            $params[':w_' . $column] = $value;
        }

        foreach ($data_not as $column => $value) {
            $this->quoteIdentifier($column);
            $conditions[] = $this->quoteIdentifier($column) . ' != :n_' . $column;
            $params[':n_' . $column] = $value;
        }

        $query = sprintf(
            'SELECT * FROM %s WHERE %s ORDER BY %s %s LIMIT %d OFFSET %d',
            $this->quotedTable(),
            implode(' AND ', $conditions),
            $this->quoteIdentifier($this->order_column),
            $this->orderDirection(),
            $this->limit,
            $this->offset
        );

        return $this->read($query, $params);
    }

    /** Return the first matching row, or null. */
    public function first(array $data = [], array $data_not = []): ?object
    {
        $rows = $this->where($data, $data_not);

        return $rows[0] ?? null;
    }

    /** Return the first row of the table, or null when it is empty. */
    public function firstOrNull(): ?object
    {
        $rows = $this->read(sprintf(
            'SELECT * FROM %s ORDER BY %s LIMIT 1',
            $this->quotedTable(),
            $this->quoteIdentifier($this->order_column)
        ));

        return $rows[0] ?? null;
    }

    /** Case-insensitive search across one or more columns. */
    public function search(array $columns, string $term): array
    {
        if ($columns === [] || trim($term) === '') {
            return [];
        }

        $conditions = [];
        $params = [];

        foreach (array_values($columns) as $index => $column) {
            $this->quoteIdentifier($column);
            $conditions[] = $this->quoteIdentifier($column) . ' LIKE :s' . $index;
            $params[':s' . $index] = '%' . $term . '%';
        }

        $query = sprintf(
            'SELECT * FROM %s WHERE (%s) ORDER BY %s %s LIMIT %d OFFSET %d',
            $this->quotedTable(),
            implode(' OR ', $conditions),
            $this->quoteIdentifier($this->order_column),
            $this->orderDirection(),
            $this->limit,
            $this->offset
        );

        return $this->read($query, $params);
    }

    /** Insert one row and return whether it succeeded. */
    public function insert(array $data): bool
    {
        $data = $this->filterAllowedColumns($data);

        if ($data === []) {
            throw new InvalidArgumentException('No insertable columns were provided.');
        }

        $keys = array_keys($data);
        $placeholders = array_map(static fn (string $key): string => ':' . $key, $keys);

        $query = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->quotedTable(),
            implode(', ', array_map(fn (string $key): string => $this->quoteIdentifier($key), $keys)),
            implode(', ', $placeholders)
        );

        return $this->write($query, $data);
    }

    /** Update a row selected by $id_column. */
    public function update(mixed $id, array $data, string $id_column = 'id'): bool
    {
        $data = $this->filterAllowedColumns($data);

        if ($data === []) {
            throw new InvalidArgumentException('No updatable columns were provided.');
        }

        $assignments = [];

        foreach (array_keys($data) as $key) {
            $assignments[] = $this->quoteIdentifier($key) . ' = :' . $key;
        }

        $query = sprintf(
            'UPDATE %s SET %s WHERE %s = :__id',
            $this->quotedTable(),
            implode(', ', $assignments),
            $this->quoteIdentifier($id_column)
        );

        $data['__id'] = $id;

        return $this->write($query, $data);
    }

    /** Delete a row selected by $id_column. */
    public function delete(mixed $id, string $id_column = 'id'): bool
    {
        $query = sprintf(
            'DELETE FROM %s WHERE %s = :__id',
            $this->quotedTable(),
            $this->quoteIdentifier($id_column)
        );

        return $this->write($query, ['__id' => $id]);
    }

    /** Count rows, optionally filtered by equality conditions. */
    public function count(array $data = []): int
    {
        $query = 'SELECT COUNT(*) AS total FROM ' . $this->quotedTable();
        $params = [];

        if ($data !== []) {
            $conditions = [];

            foreach ($data as $column => $value) {
                $this->quoteIdentifier($column);
                $conditions[] = $this->quoteIdentifier($column) . ' = :c_' . $column;
                $params[':c_' . $column] = $value;
            }

            $query .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $row = $this->readOne($query, $params);

        return (int) ($row->total ?? 0);
    }

    /** Set the query limit, clamped to a sane range. */
    public function limit(int $limit): static
    {
        $this->limit = max(1, min($limit, 1000));

        return $this;
    }

    /** Set the query offset. */
    public function offset(int $offset): static
    {
        $this->offset = max(0, $offset);

        return $this;
    }

    /** Set the default ordering. */
    public function orderBy(string $column, string $direction = 'asc'): static
    {
        $this->order_column = $column;
        $this->order_type = strtolower($direction) === 'asc' ? 'asc' : 'desc';

        return $this;
    }

    /** Drop keys that are not mass-assignable. */
    private function filterAllowedColumns(array $data): array
    {
        $allowed = $this->allowedColumns ?? [];

        if ($allowed === []) {
            return [];
        }

        return array_intersect_key($data, array_flip($allowed));
    }

    private function quotedTable(): string
    {
        $table = $this->table ?? '';

        if ($table === '') {
            throw new InvalidArgumentException(static::class . ' has no $table defined.');
        }

        return $this->quoteIdentifier($table);
    }

    /** Validate and quote a SQL identifier (table or column name). */
    private function quoteIdentifier(string $identifier): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $identifier)) {
            throw new InvalidArgumentException("Invalid SQL identifier: {$identifier}");
        }

        return '`' . $identifier . '`';
    }

    private function orderDirection(): string
    {
        return $this->order_type === 'asc' ? 'ASC' : 'DESC';
    }
}
