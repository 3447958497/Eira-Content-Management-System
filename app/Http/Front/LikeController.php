<?php

declare(strict_types=1);

namespace Eira\Http\Front;

use Eira\Core\Database;
use Eira\Core\Request;

/** 文章点赞：用 Cookie 防重复，同浏览器 24 小时内只能赞一次 */
final class LikeController
{
    /**
     * 点赞文章接口（AJAX）。
     * 返回 JSON：{ ok: true, likes: 12, liked: true }
     */
    public function toggle(): never
    {
        header('Content-Type: application/json; charset=UTF-8');

        $postId = (int) Request::post('post_id');
        if ($postId <= 0) {
            echo json_encode(['ok' => false, 'error' => '无效的文章 ID']);
            exit;
        }

        $post = Database::fetch('SELECT `id`, `likes_count` FROM `' . Database::table('posts') . '` WHERE `id` = ? AND `status` = ?', [$postId, 'published']);
        if ($post === null) {
            echo json_encode(['ok' => false, 'error' => '文章不存在']);
            exit;
        }

        // 用 Cookie 判断是否已赞过
        $cookieName = 'eira_liked_' . $postId;
        $alreadyLiked = isset($_COOKIE[$cookieName]);

        if ($alreadyLiked) {
            // 取消点赞
            $newCount = max(0, (int) $post['likes_count'] - 1);
            Database::run('UPDATE `' . Database::table('posts') . '` SET `likes_count` = ? WHERE `id` = ?', [$newCount, $postId]);
            setcookie($cookieName, '', time() - 3600, '/');
            echo json_encode(['ok' => true, 'likes' => $newCount, 'liked' => false]);
        } else {
            // 点赞
            $newCount = (int) $post['likes_count'] + 1;
            Database::run('UPDATE `' . Database::table('posts') . '` SET `likes_count` = ? WHERE `id` = ?', [$newCount, $postId]);
            setcookie($cookieName, '1', time() + 86400 * 365, '/'); // 一年
            echo json_encode(['ok' => true, 'likes' => $newCount, 'liked' => true]);
        }
        exit;
    }
}
