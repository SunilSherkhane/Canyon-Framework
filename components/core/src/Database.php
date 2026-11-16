<?php

namespace Canyon\Core;

/** Canyon Framework Database Layer
 *
 * Simple PDO-based database abstraction layer.
 * Provides query building, prepared statements, and result handling.
 *
 * Static-safe design: the persistence methods live on a shared connection so
 * both `Database::insert(...)` style static calls (used across the framework's
 * modules) and `$instance->insert(...)` style instance calls work identically.
 */
class Database
{

  /** @var \PDO|null Shared static connection used by static + instance callers */
  protected static ?\PDO $sharedConnection = null;

  /** @var \PDO|null Database connection instance (for $this->db usage) */
  protected ?\PDO $pdo = null;

  /** @var array Configuration for the active connection */
  protected array $config = [];

  /** Shared operator allow-list for select/update/delete. */
  protected const OPERATOR_ALLOWLIST = [
    '=', '!=', '<>', '<', '>', '<=', '>=',
    'LIKE', 'NOT LIKE', 'IN', 'IS NULL', 'IS NOT NULL', 'BETWEEN',
  ];

  /**
   * Create a new database connection using the default configuration.
   */
  public function __construct()
  {
    $this->config = $this->resolveConfig();
    $this->connect();
  }

  /** Resolve database configuration from environment or defaults. */
  protected function resolveConfig(): array
  {
    $connection = env('DB_CONNECTION', 'mysql');

    return [
      'driver'   => $connection,
      'host'     => env('DB_HOST', '127.0.0.1'),
      'port'     => env('DB_PORT', $connection === 'sqlite' ? '' : 3306),
      'database' => env('DB_DATABASE', 'canyon'),
      'username' => env('DB_USERNAME', 'root'),
      'password' => env('DB_PASSWORD', ''),
      'charset'  => env('DB_CHARSET', 'utf8mb4'),
    ];
  }

  /** Establish the PDO connection. */
  protected function connect(): void
  {
    $config = $this->config;
    $driver = $config['driver'];

    try {
      if ($driver === 'sqlite') {
        $path = $config['database'];
        $this->pdo = new \PDO("sqlite:$path");
      } else {
        $dsn = "{$config['driver']}:host={$config['host']};port={$config['port']};dbname={$config['database']};charset={$config['charset']}";
        $this->pdo = new \PDO(
          $dsn,
          $config['username'],
          $config['password'],
          [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES => false,
          ]
        );
      }
    } catch (\PDOException $e) {
      // Log the error but don't expose in production
      if (env('APP_DEBUG', false)) {
        throw new \RuntimeException('Database connection failed: ' . $e->getMessage(), 0, $e);
      }
      throw new \RuntimeException('Database connection failed.');
    }
  }

  /** Get the PDO instance. */
  public function getConnection(): \PDO
  {
    if ($this->pdo === null) {
      $this->connect();
    }
    return $this->pdo;
  }

  /** Lazy shared connection used by static (and auto-forwarded instance) calls. */
  protected static function getSharedConnection(): \PDO
  {
    if (self::$sharedConnection === null) {
      $db = new self();
      $db->connect();
      self::$sharedConnection = $db->pdo;
    }
    return self::$sharedConnection;
  }

  /**
   * Execute a raw SQL query with optional bindings.
   *
   * Both `Database::statement($sql, $bindings)` and `$db->statement($sql, $bindings)`
   * work; both operate on the shared connection.
   *
   * @param string $sql The SQL query
   * @param array $bindings Values to bind to the query
   * @return \PDOStatement The executed statement
   */
  public static function statement(string $sql, array $bindings = []): \PDOStatement
  {
    $stmt = self::getSharedConnection()->prepare($sql);
    $stmt->execute($bindings);
    return $stmt;
  }

  /** Execute a raw SQL query statically (convenience method). */
  public static function query(string $sql, array $bindings = []): \PDOStatement
  {
    return self::statement($sql, $bindings);
  }

  /**
   * Select rows from a table.
   *
   * @param string $table Table name
   * @param array $columns Columns to select (default: *) — a string is
   *                        rejected; every column is escaped individually.
   * @param array $where Where conditions [column, operator, value] or
   *                     [column => value]
   * @param int|null $limit Limit results
   * @param int|null $offset Offset results
   * @return array Selected rows
   */
  public static function select(string $table, array $columns = ['*'], array $where = [], ?int $limit = null, ?int $offset = null): array
  {
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);

    foreach ($columns as $column) {
      if (!is_string($column)) {
        throw new \InvalidArgumentException('Database::select() column names must be strings');
      }
    }

    $columnSql = implode(', ', array_map([self::class, 'quoteColumn'], $columns));

    $sql = "SELECT $columnSql FROM `$table`";
    $bindings = [];

    if (!empty($where)) {
      [$conditions, $whereBindings] = self::buildConditions($where);
      $sql .= ' WHERE ' . implode(' AND ', $conditions);
      $bindings = array_merge($bindings, $whereBindings);
    }

    if ($limit !== null) {
      $sql .= ' LIMIT :limit';
      $bindings[':limit'] = $limit;
    }

    if ($offset !== null) {
      $sql .= ' OFFSET :offset';
      $bindings[':offset'] = $offset;
    }

    return self::statement($sql, $bindings)->fetchAll();
  }

  /**
   * Insert a row into a table.
   *
   * @param string $table Table name
   * @param array $data Column => value pairs
   * @return int The insert ID
   */
  public static function insert(string $table, array $data): int
  {
    if (empty($data)) {
      throw new \InvalidArgumentException('Cannot insert empty data');
    }

    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $columns = implode(', ', array_map(fn($col) => '`' . str_replace('`', '``', $col) . '`', array_keys($data)));
    $placeholders = implode(', ', array_fill(0, count($data), '?'));

    $sql = "INSERT INTO `$table` ($columns) VALUES ($placeholders)";

    self::statement($sql, array_values($data));

    return (int) self::getSharedConnection()->lastInsertId();
  }

  /**
   * Update rows in a table.
   *
   * @param string $table Table name
   * @param array $data Column => value pairs to update
   * @param array $where Where conditions
   * @return int Number of affected rows
   */
  public static function update(string $table, array $data, array $where = []): int
  {
    if (empty($data)) {
      return 0;
    }

    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $set = implode(', ', array_map(fn($col) => '`' . str_replace('`', '``', $col) . '` = ?', array_keys($data)));
    $sql = "UPDATE `$table` SET $set";

    $bindings = array_values($data);

    if (!empty($where)) {
      [$conditions, $whereBindings] = self::buildConditions($where);
      $sql .= ' WHERE ' . implode(' AND ', $conditions);
      $bindings = array_merge($bindings, $whereBindings);
    }

    return self::statement($sql, $bindings)->rowCount();
  }

  /**
   * Delete rows from a table.
   *
   * @param string $table Table name
   * @param array $where Where conditions
   * @return int Number of deleted rows
   */
  public static function delete(string $table, array $where = []): int
  {
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $sql = "DELETE FROM `$table`";

    $bindings = [];
    if (!empty($where)) {
      [$conditions, $bindings] = self::buildConditions($where);
      $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    return self::statement($sql, $bindings)->rowCount();
  }

  /** Begin a transaction. */
  public static function beginTransaction(): void
  {
    self::getSharedConnection()->beginTransaction();
  }

  /** Commit a transaction. */
  public static function commit(): void
  {
    self::getSharedConnection()->commit();
  }

  /** Rollback a transaction. */
  public static function rollback(): void
  {
    self::getSharedConnection()->rollBack();
  }

  /**
   * Execute a callback within a transaction.
   */
  public static function transaction(callable $callback): mixed
  {
    self::beginTransaction();

    try {
      $result = $callback(self::getSharedConnection());
      self::commit();
      return $result;
    } catch (\Throwable $e) {
      self::rollback();
      throw $e;
    }
  }

  /**
   * Escape a column name for use inside backticks (doubling embedded
   * backticks, exactly like MySQL's escaping).
   */
  protected static function quoteColumn(string $column): string
  {
    return '`' . str_replace('`', '``', $column) . '`';
  }

  /**
   * Build WHERE conditions + bindings from a where-array.
   *
   * Shared by select(), update() and delete().  String column names are
   * escaped; every operator is validated against one allow-list that
   * includes BETWEEN (previously update()/delete() silently fell back to
   * '=').
   */
  protected static function buildConditions(array $where): array
  {
    $conditions = [];
    $bindings = [];

    foreach ($where as $key => $value) {
      if (is_array($value)) {
        // [operator, value] format — operator must be a safe comparison token
        $operator = preg_replace('/[^a-zA-Z0-9_<>=!]/', '', $value[0]);
        if (!in_array($operator, self::OPERATOR_ALLOWLIST, true)) {
          $operator = '=';
        }

        $column = '`' . str_replace('`', '``', (string) $key) . '`';

        if ($operator === 'IS NULL' || $operator === 'IS NOT NULL') {
            $conditions[] = "{$column} {$operator}";
        } elseif ($operator === 'BETWEEN') {
            $conditions[] = "{$column} BETWEEN ? AND ?";
            $bindings[] = $value[1] ?? null;
            $bindings[] = $value[2] ?? null;
        } elseif ($operator === 'IN') {
            $values = is_array($value[1]) ? $value[1] : [$value[1]];
            $conditions[] = "{$column} IN (" . implode(', ', array_fill(0, count($values), '?')) . ')';
            $bindings = array_merge($bindings, array_values($values));
        } else {
            $conditions[] = "{$column} {$operator} ?";
            $bindings[] = $value[1] ?? null;
        }
      } else {
        // [column => value] format - exact match
        $conditions[] = '`' . str_replace('`', '``', (string) $key) . '` = ?';
        $bindings[] = $value;
      }
    }

    return [$conditions, $bindings];
  }
}
