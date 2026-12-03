<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/** Creates the database (if allowed) and applies database/migrations/*.sql once each. */
final class Migrator
{
    private array $dbCfg;
    private string $migrationsDir;

    public function __construct(array $dbCfg, string $migrationsDir)
    {
        $this->dbCfg = $dbCfg;
        $this->migrationsDir = $migrationsDir;
    }

    /** Server-level connection (no database selected). */
    public function serverPdo(): PDO
    {
        $c = $this->dbCfg;
        $dsn = $c['socket'] !== ''
            ? "mysql:unix_socket={$c['socket']};charset=utf8mb4"
            : "mysql:host={$c['host']};port={$c['port']};charset=utf8mb4";
        return new PDO($dsn, $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    }

    public function createDatabaseIfMissing(): void
    {
        $name = $this->dbCfg['name'];
        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $name)) {
            throw new \RuntimeException('DB_NAME may only contain letters, digits and underscores.');
        }
        $this->serverPdo()->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }

    /** @return string[] names of migrations applied in this run */
    public function migrate(PDO $pdo, bool $fresh = false): array
    {
        if ($fresh) {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            foreach ($pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(PDO::FETCH_NUM) as [$t]) {
                $pdo->exec("DROP TABLE IF EXISTS `$t`");
            }
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
        $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
            migration VARCHAR(190) NOT NULL PRIMARY KEY,
            applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $applied = $pdo->query('SELECT migration FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
        $files = glob($this->migrationsDir . '/*.sql') ?: [];
        sort($files);
        $done = [];
        foreach ($files as $file) {
            $name = basename($file);
            if (in_array($name, $applied, true)) {
                continue;
            }
            foreach (self::splitSql((string) file_get_contents($file)) as $stmt) {
                $pdo->exec($stmt);
            }
            $pdo->prepare('INSERT INTO schema_migrations (migration) VALUES (?)')->execute([$name]);
            $done[] = $name;
        }
        return $done;
    }

    /** Split a SQL script into statements, honouring DELIMITER directives. */
    public static function splitSql(string $sql): array
    {
        $statements = [];
        $delimiter = ';';
        $buffer = '';
        foreach (preg_split('/\R/', $sql) as $line) {
            if (preg_match('/^\s*DELIMITER\s+(\S+)\s*$/i', $line, $m)) {
                $delimiter = $m[1];
                continue;
            }
            if ($buffer === '' && preg_match('/^\s*(--|#)/', $line)) {
                continue;
            }
            $buffer .= $line . "\n";
            if (str_ends_with(rtrim($line), $delimiter)) {
                $stmt = trim(substr(rtrim($buffer), 0, -strlen($delimiter)));
                if ($stmt !== '') {
                    $statements[] = $stmt;
                }
                $buffer = '';
            }
        }
        if (trim($buffer) !== '') {
            $statements[] = trim($buffer);
        }
        return $statements;
    }
}
