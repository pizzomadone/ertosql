<?php
declare(strict_types=1);

namespace App;

use PDO;
use PDOStatement;

/** Piccolo wrapper attorno a PDO (MySQL/MariaDB oppure SQLite). */
final class Database
{
    /** @var PDO */
    private $pdo;
    /** @var string */
    private $driver;

    private function __construct(PDO $pdo, string $driver)
    {
        $this->pdo = $pdo;
        $this->driver = $driver;
    }

    /**
     * Il file SQLite deve stare dentro la cartella dell'app: percorso relativo,
     * senza "..". Un percorso assoluto è accettato solo se punta già lì dentro.
     */
    private static function insideRoot(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));
        $root = rtrim(str_replace('\\', '/', ERTOSQL_ROOT), '/') . '/';
        if (strpos($path, $root) === 0) {
            $path = substr($path, strlen($root));
        }
        if ($path === '' || $path[0] === '/' || preg_match('#(^|/)\.\.(/|$)#', $path) || preg_match('#^[a-z]+:#i', $path)) {
            throw new \RuntimeException('sqlite_path must be a path inside the ERtoSQL folder (e.g. storage/database.sqlite)');
        }
        return $root . $path;
    }

    /** @param array<string,mixed> $cfg */
    public static function connect(array $cfg): Database
    {
        $driver = (string) ($cfg['driver'] ?? 'mysql');
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        if ($driver === 'sqlite') {
            $path = (string) ($cfg['sqlite_path'] ?? 'storage/database.sqlite');
            if ($path !== ':memory:') {
                $path = self::insideRoot($path);
            }
            $pdo = new PDO('sqlite:' . $path, null, null, $options);
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA journal_mode = WAL');
            $pdo->exec('PRAGMA busy_timeout = 5000');
            return new self($pdo, 'sqlite');
        }

        $charset = (string) ($cfg['charset'] ?? 'utf8mb4');
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            (string) ($cfg['host'] ?? 'localhost'),
            (int) ($cfg['port'] ?? 3306),
            (string) ($cfg['database'] ?? ''),
            $charset
        );
        $pdo = new PDO($dsn, (string) ($cfg['username'] ?? ''), (string) ($cfg['password'] ?? ''), $options);
        $pdo->exec("SET NAMES {$charset} COLLATE {$charset}_unicode_ci");
        return new self($pdo, 'mysql');
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function driver(): string
    {
        return $this->driver;
    }

    /** @param array<int|string,mixed> $params */
    public function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $name = is_int($k) ? $k + 1 : (strpos((string) $k, ':') === 0 ? (string) $k : ':' . $k);
            if (is_int($v)) {
                $stmt->bindValue($name, $v, PDO::PARAM_INT);
            } elseif (is_bool($v)) {
                $stmt->bindValue($name, $v ? 1 : 0, PDO::PARAM_INT);
            } elseif ($v === null) {
                $stmt->bindValue($name, null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue($name, (string) $v, PDO::PARAM_STR);
            }
        }
        $stmt->execute();
        return $stmt;
    }

    /** @return array<string,mixed>|null */
    public function one(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /** @return array<int,array<string,mixed>> */
    public function all(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    /** @return mixed */
    public function value(string $sql, array $params = [])
    {
        $v = $this->run($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    /** @param array<string,mixed> $data */
    public function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql = 'INSERT INTO ' . $table . ' (' . implode(', ', $cols) . ') VALUES (:' . implode(', :', $cols) . ')';
        $this->run($sql, $data);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array<string,mixed> $data
     * @param array<string,mixed> $whereParams
     */
    public function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $sets = [];
        $params = [];
        foreach ($data as $col => $val) {
            $sets[] = $col . ' = :set_' . $col;
            $params['set_' . $col] = $val;
        }
        $sql = 'UPDATE ' . $table . ' SET ' . implode(', ', $sets) . ' WHERE ' . $where;
        return $this->run($sql, array_merge($params, $whereParams))->rowCount();
    }

    public function exec(string $sql): void
    {
        $this->pdo->exec($sql);
    }

    public function transaction(callable $fn)
    {
        $this->pdo->beginTransaction();
        try {
            $result = $fn($this);
            $this->pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function tableExists(string $table): bool
    {
        if ($this->driver === 'sqlite') {
            return (bool) $this->value("SELECT name FROM sqlite_master WHERE type='table' AND name = ?", [$table]);
        }
        return (bool) $this->value('SHOW TABLES LIKE ' . $this->pdo->quote($table));
    }
}
