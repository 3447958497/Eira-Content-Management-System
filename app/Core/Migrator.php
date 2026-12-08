<?php

declare(strict_types=1);

namespace Eira\Core;

use Eira\Models\Setting;

/** 数据库结构迁移：按版本号顺序执行，已执行的不再重复 */
final class Migrator
{
    /** @return array<int, callable> 键为迁移版本号 */
    private static function migrations(): array
    {
        return [
            1 => function (): void {
                Schema::create('users', [
                    'id' => 'id',
                    'username' => 'string',
                    'email' => 'string',
                    'password' => 'string',
                    'display_name' => 'string',
                    'role' => 'string',
                    'created_at' => 'int',
                    'last_login_at' => 'int?',
                ], ['username', 'email']);

                Schema::create('posts', [
                    'id' => 'id',
                    'user_id' => 'int',
                    'title' => 'string',
                    'slug' => 'string',
                    'content' => 'text',
                    'excerpt' => 'text?',
                    'status' => 'string',
                    'category_id' => 'int?',
                    'is_pinned' => 'bool',
                    'views' => 'int',
                    'published_at' => 'int?',
                    'created_at' => 'int',
                    'updated_at' => 'int',
                ], ['slug'], ['status', 'category_id', ['status', 'published_at']]);

                Schema::create('pages', [
                    'id' => 'id',
                    'title' => 'string',
                    'slug' => 'string',
                    'content' => 'text',
                    'template' => 'string',
                    'sort_order' => 'int',
                    'in_nav' => 'bool',
                    'created_at' => 'int',
                    'updated_at' => 'int',
                ], ['slug']);

                Schema::create('categories', [
                    'id' => 'id',
                    'name' => 'string',
                    'slug' => 'string',
                    'description' => 'text?',
                    'sort_order' => 'int',
                ], ['slug', 'name']);

                Schema::create('tags', [
                    'id' => 'id',
                    'name' => 'string',
                    'slug' => 'string',
                ], ['slug', 'name']);

                Schema::create('post_tags', [
                    'id' => 'id',
                    'post_id' => 'int',
                    'tag_id' => 'int',
                ], [['post_id', 'tag_id']], ['tag_id']);

                Schema::create('metas', [
                    'id' => 'id',
                    'target_type' => 'string',
                    'target_id' => 'int',
                    'meta_key' => 'string',
                    'meta_value' => 'text',
                ], [], [['target_type', 'target_id']]);

                Schema::create('comments', [
                    'id' => 'id',
                    'target_type' => 'string',
                    'target_id' => 'int',
                    'parent_id' => 'int?',
                    'user_id' => 'int?',
                    'nickname' => 'string',
                    'email' => 'string?',
                    'website' => 'string?',
                    'content' => 'text',
                    'status' => 'string',
                    'created_at' => 'int',
                ], [], [['target_type', 'target_id', 'status']]);

                Schema::create('badges', [
                    'id' => 'id',
                    'name' => 'string',
                    'style' => 'text',
                    'rule_type' => 'string',
                    'rule_value' => 'text?',
                    'sort_order' => 'int',
                ], ['name']);

                Schema::create('attachments', [
                    'id' => 'id',
                    'user_id' => 'int',
                    'filename' => 'string',
                    'path' => 'string',
                    'mime_type' => 'string',
                    'size' => 'int',
                    'width' => 'int?',
                    'height' => 'int?',
                    'created_at' => 'int',
                ], []);

                Schema::create('options', [
                    'id' => 'id',
                    'name' => 'string',
                    'value' => 'text',
                ], ['name']);
            },
        ];
    }

    /** 执行所有尚未执行的迁移 */
    public static function run(): void
    {
        $current = Schema::hasTable('options')
            ? (int) Setting::get('schema_version', '0')
            : 0;

        foreach (self::migrations() as $version => $migration) {
            if ($version <= $current) {
                continue;
            }
            Database::transaction(function () use ($migration, $version): void {
                $migration();
                Setting::set('schema_version', (string) $version);
            });
        }
    }
}
