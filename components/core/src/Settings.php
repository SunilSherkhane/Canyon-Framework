<?php

namespace Canyon\Core;

/** Canyon Framework - Settings
 *
 * Plugin and user settings management.
 * Elgg's settings system.
 */
class Settings
{

  /** @var \PDO Database connection */
  protected \PDO $db;

  /** @var string Settings table */
  protected string $table = 'settings';

  /** @var string User settings table */
  protected string $userTable = 'user_settings';

  /**
   * Create a new Settings instance.
   */
  public function __construct(?\PDO $pdo = null)
  {
    $this->db = $pdo ?? (new Database())->getConnection();
    $this->ensureTables();
  }

  /**
   * Ensure settings tables exist.
   *
   * The previous implementation was MySQL-only (AUTO_INCREMENT, ENGINE,
   * ON DUPLICATE KEY).  Driver-specific DDL is generated here and the
   * upsert statements in set()/setUser() are portable across MySQL,
   * SQLite and PostgreSQL.
   */
  protected function ensureTables(): void
  {
    $driver = strtolower($this->db->getAttribute(\PDO::ATTR_DRIVER_NAME));

    if ($driver === 'pgsql') {
      // PostgreSQL has no CREATE TABLE IF NOT EXISTS.
      if (!$this->tableExists($this->table)) {
        $this->db->exec($this->buildSettingsSql('pgsql', $this->table));
      }
      if (!$this->tableExists($this->userTable)) {
        $this->db->exec($this->buildSettingsSql('pgsql', $this->userTable));
      }
      return;
    }

    $this->db->exec($this->buildSettingsSql($driver, $this->table));
    $this->db->exec($this->buildSettingsSql($driver, $this->userTable));
  }

  /** Check whether a settings table already exists in the current driver. */
  protected function tableExists(string $table): bool
  {
    $driver = strtolower($this->db->getAttribute(\PDO::ATTR_DRIVER_NAME));

    if ($driver === 'sqlite') {
      $sql = "SELECT COUNT(*) FROM sqlite_master
              WHERE type = 'table' AND name = " . $this->db->quote($table);
    } elseif ($driver === 'pgsql') {
      $sql = "SELECT COUNT(*) FROM information_schema.tables
              WHERE table_schema = 'public' AND table_name = " . $this->db->quote($table);
    } else {
      $sql = "SELECT COUNT(*) FROM information_schema.tables
              WHERE table_schema = 'information_schema' AND table_name = " . $this->db->quote($table);
    }

    return (int) $this->db->query($sql)->fetchColumn() > 0;
  }

  /**
   * Build a driver-specific CREATE TABLE statement for the settings
   * tables.  Only the schema differs; the table name is passed in.
   */
  protected function buildSettingsSql(string $driver, string $table): string
  {
    $quote = $driver === 'mysql' ? '`' : '"';
    $table = $quote . str_replace($quote, $quote . $quote, $table) . $quote;

    switch ($driver) {
      case 'pgsql':
        return "CREATE TABLE IF NOT EXISTS {$table} (
          id SERIAL PRIMARY KEY,
          entity_id VARCHAR(255) NOT NULL,
          entity_type VARCHAR(50) NOT NULL DEFAULT 'plugin',
          name VARCHAR(255) NOT NULL,
          value TEXT,
          created_at BIGINT NOT NULL DEFAULT EXTRACT(EPOCH FROM NOW()),
          updated_at BIGINT NOT NULL DEFAULT EXTRACT(EPOCH FROM NOW()),
          UNIQUE (entity_id, entity_type, name)
        )";

      case 'sqlite':
        return "CREATE TABLE IF NOT EXISTS {$table} (
          id INTEGER PRIMARY KEY AUTOINCREMENT,
          entity_id VARCHAR(255) NOT NULL,
          entity_type VARCHAR(50) NOT NULL DEFAULT 'plugin',
          name VARCHAR(255) NOT NULL,
          value TEXT,
          created_at INTEGER NOT NULL DEFAULT (strftime('%s', 'now')),
          updated_at INTEGER NOT NULL DEFAULT (strftime('%s', 'now')),
          UNIQUE (entity_id, entity_type, name)
        )";

      case 'mysql':
      default:
        return "CREATE TABLE IF NOT EXISTS {$table} (
          id INT UNSIGNED NOT NULL AUTO_INCREMENT,
          entity_id VARCHAR(255) NOT NULL,
          entity_type VARCHAR(50) NOT NULL DEFAULT 'plugin',
          name VARCHAR(255) NOT NULL,
          value TEXT,
          created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          UNIQUE INDEX unique_setting (entity_id, entity_type, name),
          PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    }
  }

  /**
   * Build a driver-portable upsert statement for set()/setUser().
   *
   * MySQL uses ON DUPLICATE KEY UPDATE, SQLite and PostgreSQL use the
   * ANSI-standard ON CONFLICT ... DO UPDATE SET ... EXCLUDED.
   */
  protected function buildUpsertSql(string $table): string
  {
    $driver = strtolower($this->db->getAttribute(\PDO::ATTR_DRIVER_NAME));
    $quote = $driver === 'mysql' ? '`' : '"';
    $table = $quote . str_replace($quote, $quote . $quote, $table) . $quote;

    switch ($driver) {
      case 'pgsql':
        return "INSERT INTO {$table} (entity_id, entity_type, name, value)
          VALUES (?, ?, ?, ?)
          ON CONFLICT (entity_id, entity_type, name) DO UPDATE SET value = EXCLUDED.value";

      case 'sqlite':
        return "INSERT INTO {$table} (entity_id, entity_type, name, value)
          VALUES (?, ?, ?, ?)
          ON CONFLICT (entity_id, entity_type, name) DO UPDATE SET value = excluded.value";

      case 'mysql':
      default:
        return "INSERT INTO {$table} (entity_id, entity_type, name, value)
          VALUES (?, ?, ?, ?)
          ON DUPLICATE KEY UPDATE value = VALUES(value)";
    }
  }

  /** Get a setting value. */
  public function get(string $entityId, string $name, mixed $default = null, string $entityType = 'plugin'): mixed
  {
    $stmt = $this->db->prepare(
      "SELECT value FROM `{$this->table}` WHERE entity_id = ? AND entity_type = ? AND name = ?"
    );
    $stmt->execute([$entityId, $entityType, $name]);
    $value = $stmt->fetchColumn();

    if ($value === false) {
      return $default;
    }

    return $this->unserialize($value);
  }

  /** Set a setting value. */
  public function set(string $entityId, string $name, mixed $value, string $entityType = 'plugin'): bool
  {
    $serialized = $this->serialize($value);

    $stmt = $this->db->prepare($this->buildUpsertSql($this->table));
    return $stmt->execute([$entityId, $entityType, $name, $serialized]);
  }

  /** Delete a setting. */
  public function delete(string $entityId, string $name, string $entityType = 'plugin'): bool
  {
    $stmt = $this->db->prepare(
      "DELETE FROM `{$this->table}` WHERE entity_id = ? AND entity_type = ? AND name = ?"
    );
    return $stmt->execute([$entityId, $entityType, $name]);
  }

  /** Get all settings for an entity. */
  public function all(string $entityId, string $entityType = 'plugin'): array
  {
    $stmt = $this->db->prepare(
      "SELECT name, value FROM `{$this->table}` WHERE entity_id = ? AND entity_type = ?"
    );
    $stmt->execute([$entityId, $entityType]);

    $settings = [];
    foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
      $settings[$row['name']] = $this->unserialize($row['value']);
    }

    return $settings;
  }

  /** Get a user setting. */
  public function getUser(string $userId, string $name, mixed $default = null): mixed
  {
    $stmt = $this->db->prepare(
      "SELECT value FROM `{$this->userTable}` WHERE user_id = ? AND name = ?"
    );
    $stmt->execute([$userId, $name]);
    $value = $stmt->fetchColumn();

    if ($value === false) {
      return $default;
    }

    return $this->unserialize($value);
  }

  /** Set a user setting. */
  public function setUser(string $userId, string $name, mixed $value): bool
  {
    $serialized = $this->serialize($value);

    $stmt = $this->db->prepare($this->buildUpsertSql($this->userTable));
    return $stmt->execute([$userId, $name, $serialized]);
  }

  /** Delete a user setting. */
  public function deleteUser(string $userId, string $name): bool
  {
    $stmt = $this->db->prepare(
      "DELETE FROM `{$this->userTable}` WHERE user_id = ? AND name = ?"
    );
    return $stmt->execute([$userId, $name]);
  }

  /** Get all user settings. */
  public function allUser(string $userId): array
  {
    $stmt = $this->db->prepare(
      "SELECT name, value FROM `{$this->userTable}` WHERE user_id = ?"
    );
    $stmt->execute([$userId]);

    $settings = [];
    foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
      $settings[$row['name']] = $this->unserialize($row['value']);
    }

    return $settings;
  }

  /** Serialize a value. */
  protected function serialize(mixed $value): string
  {
    return serialize($value);
  }

  /** Unserialize a value. */
  protected function unserialize(string $value): mixed
  {
    // allowed_classes => false: settings values may be writable by an
    // attacker (SQL injection, compromised admin account), and a crafted
    // serialized payload would otherwise give object injection / RCE.
    return unserialize($value, ['allowed_classes' => false]);
  }

}
