<?php

declare(strict_types=1);

namespace Eira\Http\Admin;

use Eira\Core\Auth;
use Eira\Core\Database;
use Eira\Core\Markdown;
use Eira\Core\Pager;
use Eira\Core\Request;
use Eira\Core\Session;
use Eira\Core\Text;
use Eira\Core\View;
use Eira\Models\Category;
use Eira\Models\Meta;
use Eira\Models\Post;
use Eira\Models\PostTag;
use Eira\Models\Setting;
use Eira\Models\Tag;

/** 文章：列表、撰写与编辑、预览、置顶、删除 */
final class PostController extends Controller
{
    /** 文章列表：按状态、分类、关键词、标签筛选；贡献者只看到自己的文章 */
    public function index(): string
    {
        $this->guardView();

        $status = Request::query('status');
        if (!in_array($status, ['published', 'draft'], true)) {
            $status = '';
        }
        $categoryId = (int) Request::query('category');
        $q = Request::query('q');
        $tag = Request::query('tag');

        // 一条带 LEFT JOIN 的查询完成全部筛选，置顶优先，再按 id 倒序
        $sql = 'SELECT DISTINCT p.*, c.`name` AS `category_name`'
            . ' FROM `' . Database::table('posts') . '` p'
            . ' LEFT JOIN `' . Database::table('categories') . '` c ON c.`id` = p.`category_id`'
            . ' LEFT JOIN `' . Database::table('post_tags') . '` pt ON pt.`post_id` = p.`id`'
            . ' LEFT JOIN `' . Database::table('tags') . '` t ON t.`id` = pt.`tag_id`';
        $where = [];
        $params = [];
        // 贡献者只能查看自己撰写的文章
        if (Auth::isContributor()) {
            $where[] = 'p.`user_id` = ?';
            $params[] = (int) (Auth::user()['id'] ?? 0);
        }
        if ($status !== '') {
            $where[] = 'p.`status` = ?';
            $params[] = $status;
        }
        if ($categoryId > 0) {
            $where[] = 'p.`category_id` = ?';
            $params[] = $categoryId;
        }
        if ($tag !== '') {
            $where[] = 't.`name` = ?';
            $params[] = $tag;
        }
        if ($q !== '') {
            // 关键词模糊匹配标题、别名、标签名；! 用来转义关键词中的 LIKE 通配符
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            $where[] = "(p.`title` LIKE ? ESCAPE '!' OR p.`slug` LIKE ? ESCAPE '!' OR t.`name` LIKE ? ESCAPE '!')";
            array_push($params, $like, $like, $like);
        }
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        // 分页：先查总数，再查当前页
        $total = (int) Database::fetchValue(
            str_replace('SELECT DISTINCT p.*, c.`name` AS `category_name`', 'SELECT COUNT(DISTINCT p.`id`)', $sql),
            $params
        );
        $perPage = 20;
        $currentPage = max(1, (int) Request::query('page'));
        $pager = Pager::make($total, $perPage, $currentPage);

        $posts = Database::fetchAll(
            $sql . ' ORDER BY p.`is_pinned` DESC, p.`id` DESC'
            . ' LIMIT ' . $perPage . ' OFFSET ' . $pager->offset(),
            $params
        );

        // 标签名：一次取出列表中全部文章的标签关联，再在 PHP 里按文章归组
        $tagNames = [];
        if ($posts !== []) {
            $ids = array_map('intval', array_column($posts, 'id'));
            $rows = Database::fetchAll(
                'SELECT pt.`post_id`, t.`name` FROM `' . Database::table('post_tags') . '` pt'
                . ' INNER JOIN `' . Database::table('tags') . '` t ON t.`id` = pt.`tag_id`'
                . ' WHERE pt.`post_id` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')'
                . ' ORDER BY pt.`id` ASC',
                $ids
            );
            foreach ($rows as $row) {
                $tagNames[(int) $row['post_id']][] = $row['name'];
            }
        }

        // 列表地址：筛选条件都保留在查询参数里，切换状态时只替换其中一项
        $buildUrl = static function (array $override = []) use ($status, $categoryId, $q, $tag): string {
            $conditions = array_filter(
                array_merge(['status' => $status, 'category' => $categoryId, 'q' => $q, 'tag' => $tag], $override),
                static fn (int|string $value): bool => $value !== '' && $value !== 0
            );

            return '/admin/posts' . ($conditions === [] ? '' : '?' . http_build_query($conditions));
        };

        return View::render('admin/posts/index', [
            'posts' => $posts,
            'tagNames' => $tagNames,
            'categories' => Category::where([], '`sort_order` ASC, `id` ASC'),
            'status' => $status,
            'categoryId' => $categoryId,
            'q' => $q,
            'tag' => $tag,
            'listUrl' => $buildUrl(),
            'pager' => $pager,
            'statusUrls' => [
                '' => $buildUrl(['status' => '']),
                'published' => $buildUrl(['status' => 'published']),
                'draft' => $buildUrl(['status' => 'draft']),
            ],
            'clearTagUrl' => $buildUrl(['tag' => '']),
        ]);
    }

    /** 撰写新文章 */
    public function create(): string
    {
        $this->guardView();

        return $this->renderEditor(null);
    }

    /** 编辑已有文章：贡献者仅能编辑自己撰写的文章 */
    public function edit(array $params): string
    {
        $this->guardView();

        $post = Post::find((int) ($params['id'] ?? 0));
        if ($post === null) {
            http_response_code(404);

            return View::render('errors/404', ['title' => '文章不存在', 'message' => '这篇文章不存在或已被删除。']);
        }
        if (Auth::isContributor() && (int) $post['user_id'] !== (int) (Auth::user()['id'] ?? 0)) {
            Session::flash('error', '贡献者仅可编辑自己撰写的文章。');
            redirect('/admin/posts');
        }

        return $this->renderEditor($post);
    }

    /** 撰写与编辑共用同一个编辑器模板，$post 为 null 表示新文章 */
    private function renderEditor(?array $post): string
    {
        $tagsText = '';
        $metaValues = [];
        if ($post !== null) {
            $tagNames = array_column(Database::fetchAll(
                'SELECT t.`name` FROM `' . Database::table('post_tags') . '` pt'
                . ' INNER JOIN `' . Database::table('tags') . '` t ON t.`id` = pt.`tag_id`'
                . ' WHERE pt.`post_id` = ? ORDER BY pt.`id` ASC',
                [$post['id']]
            ), 'name');
            $tagsText = implode(', ', $tagNames);
            $metaValues = Meta::of('post', (int) $post['id']);
        }

        // 固定链接结构 /archives/{slug}.html 拆成 {slug} 前后的两段，显示在别名输入框两侧
        $permalink = (string) Setting::get('permalink_pattern', '/archives/{slug}.html');
        [$permalinkPrefix, $permalinkSuffix] = array_pad(explode('{slug}', $permalink, 2), 2, '');

        return View::render('admin/posts/editor', [
            'post' => $post,
            'isNew' => $post === null,
            'categories' => Category::where([], '`sort_order` ASC, `id` ASC'),
            'tagsText' => $tagsText,
            // 没有自定义字段时也给出一空行
            'metaRows' => $metaValues === [] ? [['key' => '', 'value' => '']] : array_map(
                static fn ($key, $value): array => ['key' => $key, 'value' => $value],
                array_keys($metaValues),
                array_values($metaValues)
            ),
            'permalinkPrefix' => $permalinkPrefix,
            'permalinkSuffix' => $permalinkSuffix,
        ]);
    }

    /** 保存文章：新建或更新；贡献者越权修改他人文章时拦截 */
    public function store(): never
    {
        $this->guard();

        $id = (int) Request::post('id');
        $post = $id > 0 ? Post::find($id) : null;
        if ($id > 0 && $post === null) {
            $this->redirectBack('文章不存在或已被删除', '/admin/posts', 'error');
        }
        // 贡献者只可更新自己撰写的文章
        if ($post !== null && Auth::isContributor() && (int) $post['user_id'] !== (int) (Auth::user()['id'] ?? 0)) {
            $this->redirectBack('贡献者仅可编辑自己撰写的文章', '/admin/posts', 'error');
        }

        $title = Request::post('title');
        if ($title === '') {
            Session::flash('error', '请填写文章标题');
            redirect($id > 0 ? '/admin/posts/' . $id . '/edit' : '/admin/posts/write');
        }

        $content = Request::post('content');
        // 状态只允许这两个值，其它情况一律按草稿保存，避免误发布
        $status = Request::post('status') === 'published' ? 'published' : 'draft';
        $categoryId = (int) Request::post('category_id');
        if ($categoryId > 0 && Category::find($categoryId) === null) {
            $categoryId = null;
        }

        // 别名留空时由标题生成；标题也生成不出（如纯中文）时用时间戳兜底
        $slug = Text::slug(Request::post('slug')) ?: Text::slug($title);
        $slug = Text::uniqueSlug('posts', $slug === '' ? 'post-' . time() : $slug, 'slug', $id);

        // 首次发布时记录发布时间，之后保持不变
        $publishedAt = (int) ($post['published_at'] ?? 0);
        if ($status === 'published' && $publishedAt === 0) {
            $publishedAt = time();
        }

        $isNew = $post === null;
        $data = [
            'title' => $title,
            'slug' => $slug,
            'content' => $content,
            'excerpt' => Text::excerpt($content),
            'status' => $status,
            'category_id' => $categoryId,
            'is_pinned' => Request::post('is_pinned') === '1' ? 1 : 0,
            'published_at' => $publishedAt > 0 ? $publishedAt : null,
            'updated_at' => time(),
        ];
        $userId = (int) (Auth::user()['id'] ?? 0);

        // 标签：按英文逗号、中文逗号、顿号拆分，去空白、去重
        $tagNames = array_values(array_unique(array_filter(
            array_map('trim', preg_split('/[,，、]/u', Request::post('tags')) ?: []),
            static fn (string $name): bool => $name !== ''
        )));

        // 自定义字段：cf_key[] 与 cf_value[] 按行配对，键为空的行跳过
        $cfKeys = self::postArray('cf_key');
        $cfValues = self::postArray('cf_value');
        $metaValues = [];
        foreach ($cfKeys as $index => $key) {
            if ($key !== '') {
                $metaValues[$key] = $cfValues[$index] ?? '';
            }
        }

        Database::transaction(function () use ($data, $post, $userId, $tagNames, $metaValues): void {
            if ($post === null) {
                $postId = Post::create($data + ['user_id' => $userId, 'views' => 0, 'created_at' => time()]);
            } else {
                $postId = (int) $post['id'];
                Post::update($postId, $data);
            }

            // 整体替换该文章的标签关联：先清空，再逐个写入；不存在的标签顺手创建
            Database::delete(Database::table('post_tags'), '`post_id` = ?', [$postId]);
            foreach ($tagNames as $name) {
                $tag = Tag::first(['name' => $name]);
                if ($tag === null) {
                    $tagSlug = Text::slug($name);
                    $tagId = Tag::create([
                        'name' => $name,
                        'slug' => Text::uniqueSlug('tags', $tagSlug === '' ? 'tag-' . time() . '-' . random_int(1000, 9999) : $tagSlug),
                    ]);
                } else {
                    $tagId = (int) $tag['id'];
                }
                PostTag::create(['post_id' => $postId, 'tag_id' => $tagId]);
            }

            Meta::sync('post', $postId, $metaValues);
        });

        $this->redirectWith($isNew ? ($status === 'draft' ? '新草稿已保存' : '新文章已发布') : '文章已更新', '/admin/posts');
    }

    /** 正文预览：把 Markdown 转成 HTML，以 JSON 返回给编辑器 */
    public function preview(): never
    {
        $this->guardView();

        header('Content-Type: application/json; charset=utf-8');

        // 编辑器通过请求头携带令牌
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!is_string($token) || !Session::validateToken($token)) {
            http_response_code(419);
            echo json_encode(['error' => '页面已过期，请刷新后重试。'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode(['html' => Markdown::toHtml(Request::post('content'))], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /** 切换置顶 */
    public function togglePin(array $params): never
    {
        $this->guard();

        $post = Post::find((int) ($params['id'] ?? 0));
        if ($post === null) {
            $this->redirectBack('文章不存在或已被删除', '/admin/posts', 'error');
        }
        // 置顶、删除等批量操作越权校验：贡献者仅可操作自己的文章
        if (Auth::isContributor() && (int) $post['user_id'] !== (int) (Auth::user()['id'] ?? 0)) {
            $this->redirectBack('贡献者仅可管理自己撰写的文章', '/admin/posts', 'error');
        }
        $pinned = empty($post['is_pinned']);
        Post::update((int) $post['id'], ['is_pinned' => $pinned ? 1 : 0]);

        $this->redirectBack($pinned ? '文章已置顶' : '已取消置顶', '/admin/posts');
    }

    /** 批量删除勾选的文章；贡献者只能删除自己的文章 */
    public function bulkDelete(): never
    {
        $this->guard();

        $ids = array_values(array_unique(array_filter(
            array_map('intval', self::postArray('ids')),
            static fn (int $id): bool => $id > 0
        )));
        if ($ids === []) {
            $this->redirectBack('请先选择要删除的文章', '/admin/posts', 'error');
        }
        if (Auth::isContributor()) {
            $owned = Database::fetchAll(
                'SELECT `id` FROM `' . Database::table('posts') . '` WHERE `id` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ') AND `user_id` = ?',
                array_merge($ids, [(int) (Auth::user()['id'] ?? 0)])
            );
            $ids = array_map('intval', array_column($owned, 'id'));
            if ($ids === []) {
                $this->redirectBack('贡献者仅可删除自己撰写的文章', '/admin/posts', 'error');
            }
        }

        $this->redirectBack('已删除 ' . self::deletePosts($ids) . ' 篇文章', '/admin/posts');
    }

    /** 删除一篇文章；贡献者只能删除自己的文章 */
    public function delete(array $params): never
    {
        $this->guard();

        $id = (int) ($params['id'] ?? 0);
        $post = Post::find($id);
        if ($post === null) {
            $this->redirectBack('文章不存在或已被删除', '/admin/posts', 'error');
        }
        if (Auth::isContributor() && (int) $post['user_id'] !== (int) (Auth::user()['id'] ?? 0)) {
            $this->redirectBack('贡献者仅可删除自己撰写的文章', '/admin/posts', 'error');
        }
        self::deletePosts([$id]);

        $this->redirectBack('文章已删除', '/admin/posts');
    }

    /** 删除文章及其标签关联、自定义字段、评论，返回删除的文章数
     *
     * @param array<int, int> $ids 文章 id
     */
    private static function deletePosts(array $ids): int
    {
        return Database::transaction(static function () use ($ids): int {
            $placeholders = implode(', ', array_fill(0, count($ids), '?'));
            Database::delete(Database::table('post_tags'), '`post_id` IN (' . $placeholders . ')', $ids);
            Database::delete(Database::table('metas'), "`target_type` = 'post' AND `target_id` IN (" . $placeholders . ')', $ids);
            Database::delete(Database::table('comments'), "`target_type` = 'post' AND `target_id` IN (" . $placeholders . ')', $ids);

            return Database::delete(Database::table('posts'), '`id` IN (' . $placeholders . ')', $ids);
        });
    }

    /** 表单中 name="xxx[]" 的多值字段：只保留文本值并去除首尾空白，键保持不变
     *
     * @return array<int|string, string>
     */
    private static function postArray(string $key): array
    {
        $values = $_POST[$key] ?? [];
        if (!is_array($values)) {
            return [];
        }
        $result = [];
        foreach ($values as $index => $value) {
            $result[$index] = is_string($value) ? trim($value) : '';
        }

        return $result;
    }
}
