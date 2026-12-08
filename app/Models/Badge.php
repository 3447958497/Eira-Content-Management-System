<?php

declare(strict_types=1);

namespace Eira\Models;

use Eira\Core\Database;
use Eira\Core\Model;

/** 评论者头衔 */
final class Badge extends Model
{
    protected static string $table = 'badges';

    /** 取全部头衔，按排序值排列 */
    public static function all(): array
    {
        return self::where([], '`sort_order` ASC, `id` ASC');
    }

    /** 新建头衔时轮流使用的配色 */
    public static function styles(): array
    {
        return [
            'bg-purple-50 text-purple-600 border-purple-200',
            'bg-teal-50 text-teal-600 border-teal-200',
            'bg-indigo-50 text-indigo-600 border-indigo-200',
            'bg-sky-50 text-sky-600 border-sky-200',
            'bg-rose-50 text-rose-600 border-rose-200',
            'bg-emerald-50 text-emerald-600 border-emerald-200',
        ];
    }

    /** 按规则判断一条评论应佩戴的头衔，没有可用的头衔时返回 null */
    public static function forComment(array $comment): ?array
    {
        $fallback = null;
        foreach (self::all() as $badge) {
            $type = $badge['rule_type'];
            if ($type === 'default') {
                $fallback ??= $badge;
            } elseif ($type === 'admin' && !empty($comment['user_id'])) {
                return $badge;
            } elseif ($type === 'email' && strcasecmp((string) $comment['email'], (string) $badge['rule_value']) === 0) {
                return $badge;
            } elseif ($type === 'website' && trim((string) $comment['website']) !== '') {
                return $badge;
            } elseif ($type === 'comments_gte') {
                $count = (int) Database::fetchValue(
                    'SELECT COUNT(*) FROM `' . Database::table('comments') . '` WHERE `email` = ? AND `status` = ?',
                    [$comment['email'], 'approved']
                );
                if ($count >= (int) $badge['rule_value']) {
                    return $badge;
                }
            } elseif ($type === 'old_friend') {
                // 老朋友：邮箱必须匹配已批准友链站长邮箱，且该邮箱评论数 >= rule_value（默认20）
                $email = strtolower(trim((string) $comment['email']));
                if ($email !== '') {
                    $linkedEmails = self::approvedLinkEmails();
                    if (in_array($email, $linkedEmails, true)) {
                        $count = (int) Database::fetchValue(
                            'SELECT COUNT(*) FROM `' . Database::table('comments') . '` WHERE LOWER(`email`) = ? AND `status` = ?',
                            [$email, 'approved']
                        );
                        if ($count >= (int) $badge['rule_value']) {
                            return $badge;
                        }
                    }
                }
            }
        }

        return $fallback;
    }

    /** 已批准友链的站长邮箱集合（小写，去重） */
    private static function approvedLinkEmails(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $rows = Database::fetchAll(
            'SELECT `email` FROM `' . Database::table('links') . '` WHERE `status` = ? AND `email` IS NOT NULL AND `email` <> ?',
            ['approved', '']
        );
        $cache = [];
        foreach ($rows as $row) {
            $cache[] = strtolower(trim((string) $row['email']));
        }
        return $cache;
    }
}
