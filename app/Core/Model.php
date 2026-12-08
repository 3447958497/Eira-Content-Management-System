<?php

declare(strict_types=1);

namespace Eira\Core;

/** 数据模型的公共查询能力，查询结果为关联数组 */
abstract class Model
{
    protected static string $table = '';

    private static function table(): string
    {
        return Database::table(static::$table);
    }

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM `' . self::table() . '` WHERE `id` = ?', [$id]);
    }

    /** @param array<string, mixed> $conditions 等值条件 */
    public static function where(array $conditions = [], string $orderBy = '`id` ASC', int $limit = 0, int $offset = 0): array
    {
        $sql = 'SELECT * FROM `' . self::table() . '`';
        $params = [];
        if ($conditions !== []) {
            $sets = [];
            foreach ($conditions as $column => $value) {
                $sets[] = '`' . $column . '` = ?';
                $params[] = $value;
            }
            $sql .= ' WHERE ' . implode(' AND ', $sets);
        }
        if ($orderBy !== '') {
            $sql .= ' ORDER BY ' . $orderBy;
        }
        if ($limit > 0) {
            $sql .= ' LIMIT ' . $limit . ' OFFSET ' . $offset;
        }

        return Database::fetchAll($sql, $params);
    }

    /** @param array<string, mixed> $conditions */
    public static function first(array $conditions): ?array
    {
        return self::where($conditions)[0] ?? null;
    }

    /** @param array<string, mixed> $conditions */
    public static function count(array $conditions = []): int
    {
        $sql = 'SELECT COUNT(*) FROM `' . self::table() . '`';
        $params = [];
        if ($conditions !== []) {
            $sets = [];
            foreach ($conditions as $column => $value) {
                $sets[] = '`' . $column . '` = ?';
                $params[] = $value;
            }
            $sql .= ' WHERE ' . implode(' AND ', $sets);
        }

        return (int) Database::fetchValue($sql, $params, 0);
    }

    /** 插入一行并返回主键 */
    public static function create(array $data): int
    {
        return Database::insert(self::table(), $data);
    }

    public static function update(int $id, array $data): int
    {
        return Database::update(self::table(), $data, '`id` = :w_id', ['w_id' => $id]);
    }

    public static function delete(int $id): bool
    {
        return Database::delete(self::table(), '`id` = ?', [$id]) > 0;
    }
}
