<?php

declare(strict_types=1);

namespace Eira\Models;

use Eira\Core\Database;
use Eira\Core\Model;

/** 系统设置、主题与插件的配置项，均以键值形式保存 */
final class Setting extends Model
{
    protected static string $table = 'options';

    /** 出厂默认值，安装时写入 */
    public static function defaults(): array
    {
        return [
            'site_title' => 'Eira',
            'site_subtitle' => '雪落无声，文字有声。',
            'description' => 'Eira 内容管理系统：一个为写作者造的现代博客系统。雪落无声，文字有声。',
            'site_url' => '',
            'posts_per_page' => '10',
            'permalink_pattern' => '/archives/{slug}.html',
            'require_name_email' => '1',
            'moderate_first_time' => '1',
            'theme' => 'mono',
        ];
    }

    /** 读取一项设置，不存在时返回默认值 */
    public static function get(string $name, mixed $default = null): mixed
    {
        $value = Database::fetchValue(
            'SELECT `value` FROM `' . Database::table('options') . '` WHERE `name` = ?',
            [$name]
        );

        return $value === null ? $default : $value;
    }

    /** 写入一项设置，已存在则覆盖 */
    public static function set(string $name, mixed $value): void
    {
        $value = is_bool($value) ? ($value ? '1' : '0') : (string) $value;

        $updated = Database::update(
            Database::table('options'),
            ['value' => $value],
            '`name` = :w_name',
            ['w_name' => $name]
        );
        if ($updated === 0) {
            self::create(['name' => $name, 'value' => $value]);
        }
    }

    /** 写入全部出厂默认值，已有同样名称的设置不会被覆盖 */
    public static function seedDefaults(): void
    {
        foreach (self::defaults() as $name => $value) {
            if (self::first(['name' => $name]) === null) {
                self::set($name, $value);
            }
        }
    }
}
