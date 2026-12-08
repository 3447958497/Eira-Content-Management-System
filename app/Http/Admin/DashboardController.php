<?php

declare(strict_types=1);

namespace Eira\Http\Admin;

use Eira\Core\Auth;
use Eira\Core\Database;
use Eira\Core\Request;
use Eira\Core\Text;
use Eira\Core\View;
use Eira\Models\Category;
use Eira\Models\Comment;
use Eira\Models\Page;
use Eira\Models\Post;

/** 后台首页（控制台） */
final class DashboardController extends Controller
{
    public function index(): string
    {
        Auth::requireLogin();

        // 最近 5 条非垃圾评论，同时带出所在文章（或独立页面）的标题
        $comments = Database::fetchAll(
            'SELECT c.*, COALESCE(p.`title`, pg.`title`) AS `post_title`'
            . ' FROM `' . Database::table('comments') . '` c'
            . ' LEFT JOIN `' . Database::table('posts') . '` p ON p.`id` = c.`target_id` AND c.`target_type` = \'post\''
            . ' LEFT JOIN `' . Database::table('pages') . '` pg ON pg.`id` = c.`target_id` AND c.`target_type` = \'page\''
            . ' WHERE c.`status` <> ? ORDER BY c.`id` DESC LIMIT 5',
            ['spam']
        );
        $categories = Category::where([], '`sort_order` ASC, `id` ASC');

        return View::render('admin/dashboard', [
            'stats' => [
                'published' => Post::count(['status' => 'published']),
                'drafts' => Post::count(['status' => 'draft']),
                'pendingComments' => Comment::count(['status' => 'pending']),
                'comments' => Comment::count(),
                'pages' => Page::count(),
                // 全站文章浏览量合计
                'views' => (int) Database::fetchValue('SELECT COALESCE(SUM(`views`), 0) FROM `' . Database::table('posts') . '`'),
            ],
            'categories' => $categories,
            'categoryNames' => array_column($categories, 'name', 'id'),
            'comments' => $comments,
            'posts' => Post::where([], '`id` DESC', 5),
            // 热门文章：按浏览量倒序前 5 篇
            'hotPosts' => Database::fetchAll(
                'SELECT `id`, `title`, `slug`, `views` FROM `' . Database::table('posts') . '`'
                . ' WHERE `status` = ? ORDER BY `views` DESC, `id` DESC LIMIT 5',
                ['published']
            ),
        ]);
    }

    /** 控制台的快速草稿：存入一篇草稿文章 */
    public function quickDraft(): never
    {
        $this->guard();

        $title = Request::post('title');
        $content = Request::post('content');
        if ($title === '' && $content === '') {
            $this->redirectBack('请先输入草稿标题或内容', '/admin', 'error');
        }

        $categoryId = (int) Request::post('category_id');
        if ($categoryId > 0 && Category::find($categoryId) === null) {
            $categoryId = null;
        }

        Post::create([
            'user_id' => (int) (Auth::user()['id'] ?? 0),
            // 只填了正文时沿用原型里的占位标题
            'title' => $title !== '' ? $title : '未命名草稿',
            'slug' => Text::uniqueSlug('posts', 'draft-' . time()),
            'content' => $content,
            'excerpt' => Text::excerpt($content),
            'status' => 'draft',
            'category_id' => $categoryId,
            'is_pinned' => 0,
            'views' => 0,
            'published_at' => null,
            'created_at' => time(),
            'updated_at' => time(),
        ]);

        $this->redirectWith('已存入文章草稿箱', '/admin');
    }
}
