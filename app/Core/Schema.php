<?php

declare(strict_types=1);

namespace Eira\Core;

use PDOException;

/** 数据表的创建与结构检查 */
final class Schema
{
    private static function isSqlite(): bool
    {
        return Config::get('db.driver') === 'sqlite';
    }

    private static function quote(string $name): string
    {
        return '`' . $name . '`';
    }

    /** 把通用字段类型转换为当前数据库的类型 */
    private static function column(string $type): string
    {
        $sqlite = self::isSqlite();
        $nullable = str_ends_with($type, '?');
        $type = rtrim($type, '?');

        $sql = match ($type) {
            'id' => $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
            'int' => $sqlite ? 'INTEGER' : 'BIGINT',
            'bool' => $sqlite ? 'INTEGER' : 'TINYINT(1)',
            'string' => 'VARCHAR(255)',
            'text' => 'TEXT',
            default => throw new \InvalidArgumentException('未知的字段类型：' . $type),
        };

        if ($type === 'id' || $nullable) {
            return $sql;
        }

        return $sql . ' NOT NULL';
    }

    /**
     * 创建数据表，已存在则跳过。
     *
     * @param array<string, string> $columns 字段名 => 类型，必须包含 id 字段
     * @param array<int, string|array<int, string>> $unique 唯一索引，单个字段写字符串，多个字段写数组
     * @param array<int, string|array<int, string>> $index 普通索引，写法同上
     */
    public static function create(string $table, array $columns, array $unique = [], array $index = []): void
    {
        if (self::hasTable($table)) {
            return;
        }

        $definitions = [];
        foreach ($columns as $name => $type) {
            $definitions[] = self::quote($name) . ' ' . self::column($type);
        }
        if (!self::isSqlite()) {
            $definitions[] = 'PRIMARY KEY (`id`)';
        }
        foreach ($unique as $columnsOfIndex) {
            $definitions[] = 'CONSTRAINT ' . self::quote('uk_' . implode('_', (array) $columnsOfIndex))
                . ' UNIQUE (' . implode(', ', array_map(self::quote(...), (array) $columnsOfIndex)) . ')';
        }

        $sql = sprintf('CREATE TABLE `%s` (%s)', Database::table($table), implode(', ', $definitions));
        if (!self::isSqlite()) {
            $sql .= ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        }
        Database::run($sql);

        foreach ($index as $columnsOfIndex) {
            self::index($table, (array) $columnsOfIndex);
        }
    }

    /** @param array<int, string> $columns */
    public static function index(string $table, array $columns): void
    {
        $name = 'idx_' . $table . '_' . implode('_', $columns);
        $table = Database::table($table);
        $columnSql = implode(', ', array_map(self::quote(...), $columns));

        if (self::hasIndex($table, $name)) {
            return;
        }
        if (self::isSqlite()) {
            Database::run(sprintf('CREATE INDEX IF NOT EXISTS `%s` ON `%s` (%s)', $name, $table, $columnSql));
        } else {
            Database::run(sprintf('CREATE INDEX `%s` ON `%s` (%s)', $name, $table, $columnSql));
        }
    }

    /** 数据表是否存在（通过数据库自带的元数据判断） */
    public static function hasTable(string $table): bool
    {
        $table = Database::table($table);
        if (self::isSqlite()) {
            $row = Database::fetch("SELECT name FROM sqlite_master WHERE type = 'table' AND name = ?", [$table]);
        } else {
            $row = Database::fetch('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$table]);
        }

        return $row !== null;
    }

    /** 字段是否存在（通过数据库自带的元数据判断） */
    public static function hasColumn(string $table, string $column): bool
    {
        $table = Database::table($table);
        if (self::isSqlite()) {
            foreach (Database::fetchAll('PRAGMA table_info(`' . $table . '`)') as $row) {
                if ($row['name'] === $column) {
                    return true;
                }
            }

            return false;
        }

        $row = Database::fetch(
            'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, $column]
        );

        return $row !== null;
    }

    private static function hasIndex(string $table, string $name): bool
    {
        try {
            if (self::isSqlite()) {
                $row = Database::fetch("SELECT name FROM sqlite_master WHERE type = 'index' AND name = ?", [$name]);
            } else {
                $row = Database::fetch(
                    'SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?',
                    [$table, $name]
                );
            }
        } catch (PDOException) {
            return false;
        }

        return $row !== null;
    }
}
