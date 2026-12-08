<?php

declare(strict_types=1);

namespace Eira\Core;

use Eira\Models\Badge;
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
            2 => function (): void {
                // 出厂自带的评论者头衔。rule_type 的取值：
                // admin 管理员；email 指定邮箱；website 填写了站点；comments_gte 已批准评论数达到 rule_value；default 兜底
                $badges = [
                    ['name' => '博主', 'style' => 'bg-zinc-900 text-white border-zinc-900', 'rule_type' => 'admin', 'rule_value' => null, 'sort_order' => 0],
                    ['name' => '老朋友', 'style' => 'bg-rose-50 text-rose-600 border-rose-200', 'rule_type' => 'comments_gte', 'rule_value' => '10', 'sort_order' => 1],
                    ['name' => '博友', 'style' => 'bg-emerald-50 text-emerald-600 border-emerald-200', 'rule_type' => 'website', 'rule_value' => null, 'sort_order' => 2],
                    ['name' => '新访客', 'style' => 'bg-amber-50 text-amber-700 border-amber-200', 'rule_type' => 'default', 'rule_value' => null, 'sort_order' => 9],
                ];
                foreach ($badges as $badge) {
                    Badge::create($badge);
                }
            },
            3 => function (): void {
                // 给 posts 表加 likes_count 字段（点赞数），默认 0
                if (!Schema::hasColumn('posts', 'likes_count')) {
                    $isSqlite = Schema::isSqlite();
                    $type = $isSqlite ? 'INTEGER DEFAULT 0' : 'BIGINT DEFAULT 0';
                    Database::run('ALTER TABLE `' . Database::table('posts') . '` ADD COLUMN `likes_count` ' . $type);
                }
            },
            4 => function (): void {
                // 友情链接表：前台申请入 pending，后台审核后 approved；rejected 表示驳回
                Schema::create('links', [
                    'id' => 'id',
                    'name' => 'string',
                    'url' => 'string',
                    'description' => 'text?',
                    'email' => 'string?',
                    'status' => 'string',
                    'sort_order' => 'int',
                    'created_at' => 'int',
                ], [], ['status']);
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
