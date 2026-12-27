<?php

namespace ghostphp\aura\database;

use PDO;

/**
 * Class QueryBuilder
 *
 * Builds and runs SELECT / INSERT / UPDATE / DELETE statements for a single table
 * with method chaining.
 *
 * Values are bound as placeholders. Table names, column names, operators
 * and sort directions cannot be bound, so they are validated before being
 * added to the SQL.
 *
 * e.g. (new QueryBuilder($pdo, 'posts'))
 *          ->where('user_id', 1)
 *          ->orderBy('id', 'desc')
 *          ->limit(10)
 *          ->get();
 */
class QueryBuilder {
    /**
     * Comparison operators allowed in where().
     */
    private const OPERATORS = ['=', '!=', '<', '>', '<=', '>=', 'LIKE', 'NOT LIKE'];

    /**
     * @var string The compiled column list of the SELECT clause.
     */
    private string $columns = '*';

    /**
     * @var string[] The compiled JOIN clauses.
     */
    private array $joins = [];

    /**
     * @var string[] The compiled WHERE conditions.
     */
    private array $wheres = [];

    /**
     * @var array<int, mixed> The values bound to the WHERE placeholders, in order.
     */
    private array $bindings = [];

    /**
     * @var string[] The compiled ORDER BY terms.
     */
    private array $orders = [];

    /**
     * @var string The compiled LIMIT clause.
     */
    private string $limit = '';

    /**
     * QueryBuilder constructor.
     *
     * e.g. new QueryBuilder($pdo, 'posts')
     *
     * @param PDO $pdo The PDO instance used to run queries.
     * @param string $table The name of the table to query.
     * @throws \InvalidArgumentException If the table name contains invalid characters.
     */
    public function __construct(private PDO $pdo, private string $table) {
        $this->table = $this->quote($table);
    }

    /**
     * Set the columns to select. All columns are selected when none are given.
     *
     * e.g. select('id', 'title')            -> SELECT `id`,`title`
     *      select('posts.*', 'users.name')  -> SELECT `posts`.*,`users`.`name`
     *
     * @param string ...$columns Column names, e.g. 'id', 'posts.title' or 'posts.*'.
     * @return static
     * @throws \InvalidArgumentException If a column name contains invalid characters.
     */
    public function select(string ...$columns): static {
        $this->columns = implode(',', array_map($this->quote(...), $columns ?: ['*']));
        return $this;
    }

    /**
     * Add an INNER JOIN.
     *
     * e.g. join('users', 'posts.user_id', 'users.id')
     *      -> INNER JOIN `users` ON `posts`.`user_id` = `users`.`id`
     *
     * @param string $table The name of the table to join.
     * @param string $left The left column of the ON condition, e.g. 'posts.user_id'.
     * @param string $right The right column of the ON condition, e.g. 'users.id'.
     * @return static
     * @throws \InvalidArgumentException If a table or column name contains invalid characters.
     */
    public function join(string $table, string $left, string $right): static {
        return $this->addJoin('INNER JOIN', $table, $left, $right);
    }

    /**
     * Add a LEFT OUTER JOIN. Rows of the base table are kept even when
     * the joined table has no matching row (its columns become NULL).
     *
     * e.g. leftJoin('users', 'posts.user_id', 'users.id')
     *      -> LEFT JOIN `users` ON `posts`.`user_id` = `users`.`id`
     *
     * @param string $table The name of the table to join.
     * @param string $left The left column of the ON condition, e.g. 'posts.user_id'.
     * @param string $right The right column of the ON condition, e.g. 'users.id'.
     * @return static
     * @throws \InvalidArgumentException If a table or column name contains invalid characters.
     */
    public function leftJoin(string $table, string $left, string $right): static {
        return $this->addJoin('LEFT JOIN', $table, $left, $right);
    }

    /**
     * Add a WHERE condition. Multiple conditions are combined with AND.
     *
     * e.g. where('id', 1)                  -> `id` = ?
     *      where('title', 'LIKE', '%php%') -> `title` LIKE ?
     *
     * @param string $column The column name.
     * @param mixed $operator The operator, or the value when called with two arguments.
     * @param mixed $value The value to compare with.
     * @return static
     * @throws \InvalidArgumentException If the column name or operator is invalid, or the value is null.
     */
    public function where(string $column, mixed $operator, mixed $value = null): static {
        // where('id', 1) is shorthand for where('id', '=', 1)
        if (\func_num_args() === 2) {
            [$operator, $value] = ['=', $operator];
        }

        $operator = strtoupper((string)$operator);
        if (!\in_array($operator, self::OPERATORS, true) || $value === null) {
            throw new \InvalidArgumentException('Invalid where condition.');
        }

        $this->wheres[] = $this->quote($column) . " {$operator} ?";
        $this->bindings[] = $value;
        return $this;
    }

    /**
     * Add a "column IN (...)" condition. Multiple conditions are combined with AND.
     *
     * e.g. whereIn('id', [1, 2, 3]) -> `id` IN (?,?,?)
     *      whereIn('id', [])        -> 0 = 1 (matches no rows)
     *
     * @param string $column The column name.
     * @param array $values The values to match. An empty array matches no rows.
     * @return static
     * @throws \InvalidArgumentException If the column name contains invalid characters.
     */
    public function whereIn(string $column, array $values): static {
        $column = $this->quote($column);

        // "IN ()" is a syntax error, so an empty list matches no rows instead
        if ($values === []) {
            $this->wheres[] = '0 = 1';
            return $this;
        }

        $this->wheres[] = $column . ' IN (' . implode(',', array_fill(0, \count($values), '?')) . ')';
        array_push($this->bindings, ...array_values($values));
        return $this;
    }

    /**
     * Add an ORDER BY term. Multiple terms are applied in the order they are added.
     *
     * e.g. orderBy('id', 'desc')  -> ORDER BY `id` DESC
     *      orderBy('title')       -> ORDER BY `title` ASC
     *
     * @param string $column The column name.
     * @param string $direction 'asc' or 'desc' (case-insensitive).
     * @return static
     * @throws \InvalidArgumentException If the column name or direction is invalid.
     */
    public function orderBy(string $column, string $direction = 'ASC'): static {
        $direction = strtoupper($direction);
        if ($direction !== 'ASC' && $direction !== 'DESC') {
            throw new \InvalidArgumentException('Invalid sort direction.');
        }

        $this->orders[] = $this->quote($column) . " {$direction}";
        return $this;
    }

    /**
     * Limit the number of rows, optionally skipping some first.
     *
     * e.g. limit(10)      -> LIMIT 10 OFFSET 0  (rows 1-10)
     *      limit(10, 20)  -> LIMIT 10 OFFSET 20 (rows 21-30)
     *
     * @param int $limit The maximum number of rows.
     * @param int $offset The number of rows to skip.
     * @return static
     * @throws \InvalidArgumentException If limit or offset is negative.
     */
    public function limit(int $limit, int $offset = 0): static {
        if ($limit < 0 || $offset < 0) {
            throw new \InvalidArgumentException('Limit and offset must not be negative.');
        }

        $this->limit = " LIMIT {$limit} OFFSET {$offset}";
        return $this;
    }

    /**
     * Run the SELECT and return all matching rows.
     *
     * e.g. where('user_id', 1)->get() -> [['id' => 1, ...], ['id' => 2, ...]]
     *
     * @return array<int, array<string, mixed>> The rows as associative arrays (empty if none).
     */
    public function get(): array {
        return $this->run($this->selectSql($this->columns))->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Run the SELECT and return the first matching row.
     *
     * e.g. where('id', 1)->first()  -> ['id' => 1, 'title' => ...]
     *      where('id', 99)->first() -> null
     *
     * @return array<string, mixed>|null The row, or null if none matched.
     */
    public function first(): ?array {
        // Clone so that limit(1) does not change this builder
        $query = (clone $this)->limit(1);
        return $query->run($query->selectSql($query->columns))->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Count the matching rows. ORDER BY and LIMIT are ignored.
     *
     * e.g. where('user_id', 1)->count() -> 3
     *
     * @return int The number of matching rows.
     */
    public function count(): int {
        return (int)$this->run($this->selectSql('COUNT(*)', false))->fetchColumn();
    }

    /**
     * Insert one row.
     *
     * e.g. insert(['title' => 'a', 'user_id' => 1])
     *      -> INSERT INTO `posts` (`title`, `user_id`) VALUES (?, ?)
     *
     * @param array<string, mixed> $data Column => value.
     * @return bool True on success.
     * @throws \InvalidArgumentException If $data is empty or contains an invalid column name.
     * @throws \LogicException If where conditions were given.
     */
    public function insert(array $data): bool {
        return $this->pdo->prepare($this->insertSql([$data]))->execute(array_values($data));
    }

    /**
     * Insert multiple rows with a single INSERT statement.
     *
     * Column names are taken from the keys of the first row; every row must have
     * the same keys in the same order. A single INSERT is atomic, so no transaction
     * is started here.
     *
     * e.g. insertMany([['title' => 'a'], ['title' => 'b']])
     *      -> INSERT INTO `posts` (`title`) VALUES (?), (?)
     *
     * @param array<int, array<string, mixed>> $rows The rows to insert.
     * @return bool True on success, false if $rows is empty.
     * @throws \InvalidArgumentException If a column name is invalid or the rows have mismatched keys.
     * @throws \LogicException If where conditions were given.
     */
    public function insertMany(array $rows): bool {
        if ($rows === []) {
            return false;
        }

        $rows = array_values($rows);
        $params = [];
        foreach ($rows as $row) {
            array_push($params, ...array_values($row));
        }

        return $this->pdo->prepare($this->insertSql($rows))->execute($params);
    }

    /**
     * Update the matching rows. A where condition is required.
     *
     * e.g. where('id', 1)->update(['title' => 'new'])
     *      -> UPDATE `posts` SET `title` = ? WHERE `id` = ?
     *
     * @param array<string, mixed> $data Column => new value.
     * @return int The number of updated rows.
     * @throws \InvalidArgumentException If $data is empty or contains an invalid column name.
     * @throws \LogicException If no where condition was given.
     */
    public function update(array $data): int {
        return $this->run($this->updateSql($data), array_values($data))->rowCount();
    }

    /**
     * Delete the matching rows. A where condition is required.
     *
     * e.g. where('id', 1)->delete() -> DELETE FROM `posts` WHERE `id` = ?
     *
     * @return int The number of deleted rows.
     * @throws \LogicException If no where condition was given.
     */
    public function delete(): int {
        return $this->run($this->deleteSql())->rowCount();
    }

    /**
     * Get the SELECT statement this builder would run, with placeholders (for debugging).
     *
     * e.g. where('id', 1)->debugSql() -> SELECT * FROM `posts` WHERE `id` = ?
     *
     * @return string The SQL statement.
     */
    public function debugSql(): string {
        return $this->selectSql($this->columns);
    }

    /**
     * Get the values that will be bound to the placeholders, in order (for debugging).
     *
     * e.g. where('id', 1)->whereIn('user_id', [2, 3])->debugParams() -> [1, 2, 3]
     *
     * @return array<int, mixed> The bound values.
     */
    public function debugParams(): array {
        return $this->bindings;
    }

    /**
     * Get the INSERT statement insert() would run, without running it (for debugging).
     * The bound values are array_values($data).
     *
     * e.g. debugInsertSql(['title' => 'a', 'user_id' => 1])
     *      -> INSERT INTO `posts` (`title`, `user_id`) VALUES (?, ?)
     *
     * @param array<string, mixed> $data Column => value, as passed to insert().
     * @return string The SQL statement.
     * @throws \InvalidArgumentException If $data is empty or contains an invalid column name.
     * @throws \LogicException If where conditions were given.
     */
    public function debugInsertSql(array $data): string {
        return $this->insertSql([$data]);
    }

    /**
     * Get the UPDATE statement update() would run, without running it (for debugging).
     *
     * e.g. where('id', 1)->debugUpdateSql(['title' => 'new'])
     *      -> UPDATE `posts` SET `title` = ? WHERE `id` = ?
     *
     * @param array<string, mixed> $data Column => new value, as passed to update().
     * @return string The SQL statement.
     * @throws \InvalidArgumentException If $data is empty or contains an invalid column name.
     * @throws \LogicException If no where condition was given.
     */
    public function debugUpdateSql(array $data): string {
        return $this->updateSql($data);
    }

    /**
     * Get the values update() would bind: the SET values first, then the WHERE values (for debugging).
     *
     * e.g. where('id', 1)->debugUpdateParams(['title' => 'new']) -> ['new', 1]
     *
     * @param array<string, mixed> $data Column => new value, as passed to update().
     * @return array<int, mixed> The bound values.
     */
    public function debugUpdateParams(array $data): array {
        return [...array_values($data), ...$this->bindings];
    }

    /**
     * Get the DELETE statement delete() would run, without running it (for debugging).
     * The bound values are the same as debugParams().
     *
     * e.g. where('id', 1)->debugDeleteSql() -> DELETE FROM `posts` WHERE `id` = ?
     *
     * @return string The SQL statement.
     * @throws \LogicException If no where condition was given.
     */
    public function debugDeleteSql(): string {
        return $this->deleteSql();
    }

    /**
     * Add a JOIN clause of the given type.
     *
     * e.g. addJoin('LEFT JOIN', 'users', 'posts.user_id', 'users.id')
     *      -> LEFT JOIN `users` ON `posts`.`user_id` = `users`.`id`
     *
     * @param string $type 'INNER JOIN' or 'LEFT JOIN'.
     * @param string $table The name of the table to join.
     * @param string $left The left column of the ON condition.
     * @param string $right The right column of the ON condition.
     * @return static
     * @throws \InvalidArgumentException If a table or column name contains invalid characters.
     */
    private function addJoin(string $type, string $table, string $left, string $right): static {
        $this->joins[] = "{$type} " . $this->quote($table)
            . ' ON ' . $this->quote($left) . ' = ' . $this->quote($right);
        return $this;
    }

    /**
     * Build a SELECT statement from the current state.
     *
     * e.g. selectSql('*')              -> SELECT * FROM `posts` WHERE `id` = ? ORDER BY `id` DESC LIMIT 10 OFFSET 0
     *      selectSql('COUNT(*)', false) -> SELECT COUNT(*) FROM `posts` WHERE `id` = ?
     *
     * @param string $columns The compiled column list, e.g. '*' or 'COUNT(*)'.
     * @param bool $withOrder Whether to add ORDER BY and LIMIT (false for count()).
     * @return string The SQL statement.
     */
    private function selectSql(string $columns, bool $withOrder = true): string {
        $sql = "SELECT {$columns} FROM {$this->table}";
        $sql .= $this->joins ? ' ' . implode(' ', $this->joins) : '';
        $sql .= $this->whereSql();

        if ($withOrder) {
            $sql .= $this->orders ? ' ORDER BY ' . implode(', ', $this->orders) : '';
            $sql .= $this->limit;
        }

        return $sql;
    }

    /**
     * Build an INSERT statement for the given rows.
     *
     * e.g. insertSql([['title' => 'a'], ['title' => 'b']])
     *      -> INSERT INTO `posts` (`title`) VALUES (?), (?)
     *
     * @param array<int, array<string, mixed>> $rows The rows to insert (at least one).
     * @return string The SQL statement.
     * @throws \InvalidArgumentException If a row is empty, a column name is invalid or the rows have mismatched keys.
     * @throws \LogicException If where conditions were given.
     */
    private function insertSql(array $rows): string {
        // INSERT has no WHERE; refuse instead of silently ignoring the conditions
        if ($this->wheres !== []) {
            throw new \LogicException('insert() does not take where conditions.');
        }

        $keys = array_keys($rows[0]);
        if ($keys === []) {
            throw new \InvalidArgumentException('No columns to insert.');
        }

        foreach ($rows as $row) {
            if (array_keys($row) !== $keys) {
                throw new \InvalidArgumentException('All rows must have the same columns in the same order.');
            }
        }

        $columns = implode(', ', array_map(fn($column) => $this->quote((string)$column), $keys));
        $placeholder = '(' . implode(', ', array_fill(0, \count($keys), '?')) . ')';

        return "INSERT INTO {$this->table} ({$columns}) VALUES "
            . implode(', ', array_fill(0, \count($rows), $placeholder));
    }

    /**
     * Build an UPDATE statement from the current conditions.
     *
     * e.g. updateSql(['title' => 'new']) -> UPDATE `posts` SET `title` = ? WHERE `id` = ?
     *
     * @param array<string, mixed> $data Column => new value.
     * @return string The SQL statement.
     * @throws \InvalidArgumentException If $data is empty or contains an invalid column name.
     * @throws \LogicException If no where condition was given.
     */
    private function updateSql(array $data): string {
        if ($data === []) {
            throw new \InvalidArgumentException('No columns to update.');
        }

        $set = implode(', ', array_map(fn($column) => $this->quote((string)$column) . ' = ?', array_keys($data)));
        return "UPDATE {$this->table} SET {$set}" . $this->whereSql(true);
    }

    /**
     * Build a DELETE statement from the current conditions.
     *
     * e.g. deleteSql() -> DELETE FROM `posts` WHERE `id` = ?
     *
     * @return string The SQL statement.
     * @throws \LogicException If no where condition was given.
     */
    private function deleteSql(): string {
        return "DELETE FROM {$this->table}" . $this->whereSql(true);
    }

    /**
     * Build the WHERE clause from the current conditions.
     *
     * e.g. ' WHERE `user_id` = ? AND `id` IN (?,?)', or '' when there are no conditions
     *
     * @param bool $required Whether at least one condition is required (true for update / delete).
     * @return string The WHERE clause with a leading space, or an empty string.
     * @throws \LogicException If a condition is required but none was given.
     */
    private function whereSql(bool $required = false): string {
        // Refuse to update or delete every row by mistake
        if ($required && $this->wheres === []) {
            throw new \LogicException('A where condition is required.');
        }

        return $this->wheres ? ' WHERE ' . implode(' AND ', $this->wheres) : '';
    }

    /**
     * Prepare and execute a statement with the bound values.
     *
     * e.g. run('UPDATE `posts` SET `title` = ? WHERE `id` = ?', ['new'])
     *      -> binds ['new', <where values>]
     *
     * @param string $sql The SQL statement.
     * @param array $leadingBindings Values bound before the WHERE values (the SET values of an UPDATE).
     * @return \PDOStatement The executed statement.
     */
    private function run(string $sql, array $leadingBindings = []): \PDOStatement {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([...$leadingBindings, ...$this->bindings]);
        return $stmt;
    }

    /**
     * Validate an identifier and wrap it in backticks.
     *
     * e.g. quote('title')       -> `title`
     *      quote('posts.title') -> `posts`.`title`
     *      quote('posts.*')     -> `posts`.*
     *
     * @param string $name A table or column name, 'table.column', 'table.*' or '*'.
     * @return string The quoted identifier.
     * @throws \InvalidArgumentException If the name contains invalid characters.
     */
    private function quote(string $name): string {
        if ($name === '*') {
            return '*';
        }

        // Identifiers cannot be bound as placeholders, so allow only these forms:
        //   'title'       column
        //   'posts.title' table.column
        //   'posts.*'     all columns of a table
        if (!preg_match('/^[a-zA-Z0-9_]+(\.([a-zA-Z0-9_]+|\*))?$/', $name)) {
            throw new \InvalidArgumentException('Invalid identifier.');
        }

        // Wrap each name in backticks: posts.title -> `posts`.`title`
        return preg_replace('/([a-zA-Z0-9_]+)/', '`$1`', $name);
    }
}
