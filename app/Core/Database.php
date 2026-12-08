<?php

declare(strict_types=1);

namespace Eira\Core;

use PDO;
use PDOException;
use PDOStatement;

/** 数据库访问，同时支持 SQLite 与 MySQL */
final class Database
{
    private static ?PDO $pdo = null;

    /** @param array<string, mixed> $config */
    public static function connect(array $config): PDO
    {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        $driver = $config['driver'] ?? 'sqlite';
        if ($driver === 'sqlite') {
            $pdo = new PDO('sqlite:' . eira_path($config['path']), null, null, $options);
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA journal_mode = WAL');
            $pdo->exec('PRAGMA busy_timeout = 5000');
        } elseif ($driver === 'mysql') {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $config['host'],
                (int) ($config['port'] ?? 3306),
                $config['name']
            );
            $pdo = new PDO($dsn, $config['user'], $config['pass'], $options);
        } else {
            throw new \InvalidArgumentException('不支持的数据库类型：' . $driver);
        }

        self::$pdo = $pdo;

        return $pdo;
    }

    /** 断开连接，下一次查询时重新连接 */
    public static function disconnect(): void
    {
        self::$pdo = null;
    }

    public static function pdo(): PDO
    {
        return self::$pdo ??= self::connect(Config::get('db'));
    }

    /** 带前缀的数据表名 */
    public static function table(string $name): string
    {
        return (string) Config::get('db.prefix', 'eira_') . $name;
    }

    /** @param array<int|string, mixed> $params */
    public static function run(string $sql, array $params = []): PDOStatement
    {
        $statement = self::pdo()->prepare($sql);
        $statement->execute($params);

        return $statement;
    }

    /** @param array<int|string, mixed> $params */
    public static function fetch(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();

        return $row === false ? null : $row;
    }

    /** @param array<int|string, mixed> $params */
    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    /** @param array<int|string, mixed> $params */
    public static function fetchValue(string $sql, array $params = [], mixed $default = null): mixed
    {
        $value = self::run($sql, $params)->fetchColumn();

        return $value === false ? $default : $value;
    }

    /** 插入一行，返回新行的主键 */
    public static function insert(string $table, array $data): int
    {
        $columns = [];
        $placeholders = [];
        $params = [];
        foreach ($data as $column => $value) {
            $columns[] = '`' . $column . '`';
            $placeholders[] = ':v_' . $column;
            $params['v_' . $column] = $value;
        }

        self::run(
            sprintf('INSERT INTO `%s` (%s) VALUES (%s)', $table, implode(', ', $columns), implode(', ', $placeholders)),
            $params
        );

        return (int) self::pdo()->lastInsertId();
    }

    /** @param array<int|string, mixed> $whereParams */
    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $sets = [];
        $params = [];
        foreach ($data as $column => $value) {
            $sets[] = '`' . $column . '` = :v_' . $column;
            $params['v_' . $column] = $value;
        }

        $statement = self::run(
            sprintf('UPDATE `%s` SET %s WHERE %s', $table, implode(', ', $sets), $where),
            array_merge($params, $whereParams)
        );

        return $statement->rowCount();
    }

    /** @param array<int|string, mixed> $params */
    public static function delete(string $table, string $where, array $params = []): int
    {
        return self::run(sprintf('DELETE FROM `%s` WHERE %s', $table, $where), $params)->rowCount();
    }

    /** 在事务中执行，出现异常时回滚 */
    public static function transaction(callable $callback): mixed
    {
        self::pdo()->beginTransaction();
        try {
            $result = $callback();
            self::pdo()->commit();

            return $result;
        } catch (\Throwable $e) {
            if (self::pdo()->inTransaction()) {
                self::pdo()->rollBack();
            }
            throw $e;
        }
    }
}
