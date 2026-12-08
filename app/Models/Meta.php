<?php

declare(strict_types=1);

namespace Eira\Models;

use Eira\Core\Database;
use Eira\Core\Model;

/** 自定义字段：挂在文章或独立页面上的键值数据 */
final class Meta extends Model
{
    protected static string $table = 'metas';

    /** 取某个对象的全自定义字段：键 => 值 */
    public static function of(string $targetType, int $targetId): array
    {
        $rows = self::where(['target_type' => $targetType, 'target_id' => $targetId], '`id` ASC');

        return array_column($rows, 'meta_value', 'meta_key');
    }

    /** 用一组键值整体替换某个对象的自定义字段 */
    public static function sync(string $targetType, int $targetId, array $values): void
    {
        $table = Database::table('metas');
        Database::delete($table, '`target_type` = ? AND `target_id` = ?', [$targetType, $targetId]);
        foreach ($values as $key => $value) {
            if (trim((string) $key) === '') {
                continue;
            }
            self::create([
                'target_type' => $targetType,
                'target_id' => $targetId,
                'meta_key' => trim((string) $key),
                'meta_value' => $value,
            ]);
        }
    }
}
