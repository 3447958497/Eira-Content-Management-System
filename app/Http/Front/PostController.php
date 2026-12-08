<?php

declare(strict_types=1);

namespace Eira\Http\Front;

use Eira\Core\Database;
use Eira\Core\Request;
use Eira\Core\View;
use Eira\Models\Category;
use Eira\Models\Comment;
use Eira\Models\Meta;
use Eira\Models\Post;
use Eira\Models\Setting;

/** 前台文章：首页列表、单篇文章、按年份归档 */
final class PostController
{
    /** 首页：已发布文章列表，支持页码与关键词搜索 */
    public function home(): string
    {
        // 页码从 1 开始，小于 1 或非数字时都按第一页处理
        $page = max(1, (int) Request::query('page'));
        $perPage = max(1, (int) Setting::get('posts_per_page', '10'));
        $q = Request::query('q');

        $postsTable = Database::table('posts');
        // 一次 LEFT JOIN 带出分类名；只列出已发布的文章
        $sql = 'SELECT p.*, c.`name` AS `category_name` FROM `' . $postsTable . '` p'
            . ' LEFT JOIN `' . Database::table('categories') . '` c ON c.`id` = p.`category_id`'
            . " WHERE p.`status` = 'published'";
        $params = [];
        if ($q !== '') {
            // 关键词模糊匹配标题、别名、正文，! 用来转义关键词中的 LIKE 通配符
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            $sql .= ' AND (p.`title` LIKE ? ESCAPE \'!\' OR p.`slug` LIKE ? ESCAPE \'!\' OR p.`content` LIKE ? ESCAPE \'!\')';
            array_push($params, $like, $like, $like);
        }

        // 符合条件的文章总数，用于计算总页数
        $total = (int) Database::fetchValue(
            str_replace('SELECT p.*, c.`name` AS `category_name`', 'SELECT COUNT(*)', $sql),
            $params
        );
        $totalPages = (int) max(1, ceil($total / $perPage));

        // 置顶在前，其余按发布时间倒序，再补上 id 以保证次序稳定
        $posts = Database::fetchAll(
            $sql . ' ORDER BY p.`is_pinned` DESC, p.`published_at` DESC, p.`id` DESC'
            . ' LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage),
            $params
        );

        return View::render('theme/home', [
            'posts' => $posts,
            'page' => $page,
            'totalPages' => $totalPages,
            'q' => $q,
        ]);
    }

    /**
     * 单篇文章：按别名查找已发布文章，阅读数加一后展示
     *
     * @param array<string, string> $params 路由参数
     */
    public function show(array $params): string
    {
        $post = Post::first(['slug' => $params['slug'] ?? '', 'status' => 'published']);
        if ($post === null) {
            http_response_code(404);

            return View::render('errors/404', ['title' => '文章不存在', 'message' => '这篇文章不存在或已被删除。']);
        }
        $postId = (int) $post['id'];

        // 阅读数 +1，不重写其它字段
        Post::update($postId, ['views' => (int) $post['views'] + 1]);

        // 所属分类名
        $post['category_name'] = $post['category_id'] > 0
            ? (Category::find((int) $post['category_id'])['name'] ?? null)
            : null;
        // 自定义字段与已批准的评论列表一并交给模板
        $post['meta'] = Meta::of('post', $postId);
        $post['comments'] = Comment::where(
            ['target_type' => 'post', 'target_id' => $postId, 'status' => 'approved'],
            '`id` ASC'
        );

        return View::render('theme/post', ['post' => $post]);
    }

    /** 归档页：全部已发布文章按年份分组 */
    public function archives(): string
    {
        $posts = Post::where(['status' => 'published'], '`published_at` DESC, `id` DESC');

        $grouped = [];
        foreach ($posts as $post) {
            // 发布时间为空的文章归入「未知年份」
            $year = (int) ($post['published_at'] ?? 0) > 0 ? date('Y', (int) $post['published_at']) : '未知年份';
            $grouped[$year][] = $post;
        }

        return View::render('theme/archives', ['grouped' => $grouped]);
    }
}
