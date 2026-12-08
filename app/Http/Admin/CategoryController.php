<?php

declare(strict_types=1);

namespace Eira\Http\Admin;

use Eira\Core\Auth;
use Eira\Core\Database;
use Eira\Core\Request;
use Eira\Core\Text;
use Eira\Core\View;
use Eira\Models\Category;

/** 分类与标签 */
final class CategoryController extends Controller
{
    public function index(): string
    {
        $this->requireAdmin();

        $categories = Category::where([], '`sort_order` ASC, `id` ASC');

        // 每个分类下的文章数（包含全部状态的文章）
        $counts = [];
        $sql = 'SELECT `category_id`, COUNT(*) AS `total` FROM `' . Database::table('posts') . '` GROUP BY `category_id`';
        foreach (Database::fetchAll($sql) as $row) {
            $counts[(int) $row['category_id']] = (int) $row['total'];
        }
        foreach ($categories as &$category) {
            $category['total'] = $counts[(int) $category['id']] ?? 0;
        }
        unset($category);

        // 全部标签及各自被多少篇文章使用，按使用数降序；关联到已不存在文章的记录不计入
        $tags = Database::fetchAll(
            'SELECT t.`id`, t.`name`, COUNT(p.`id`) AS `total`'
            . ' FROM `' . Database::table('tags') . '` t'
            . ' LEFT JOIN `' . Database::table('post_tags') . '` pt ON pt.`tag_id` = t.`id`'
            . ' LEFT JOIN `' . Database::table('posts') . '` p ON p.`id` = pt.`post_id`'
            . ' GROUP BY t.`id`, t.`name`'
            . ' ORDER BY `total` DESC, t.`name` ASC'
        );

        return View::render('admin/taxonomies/index', [
            'categories' => $categories,
            'tags' => $tags,
        ]);
    }

    public function store(): never
    {
        $this->guard();

        $name = Request::post('name');
        if ($name === '') {
            $this->redirectWith('请输入分类名称', '/admin/taxonomies', 'error');
        }

        // 缩略名留空时由名称生成，仍无法生成则用时间戳
        $slug = Text::slug(Request::post('slug'));
        if ($slug === '') {
            $slug = Text::slug($name);
        }
        if ($slug === '') {
            $slug = 'cat-' . time();
        }

        if (Category::first(['name' => $name]) !== null || Category::first(['slug' => $slug]) !== null) {
            $this->redirectWith('分类名称或缩略名已存在', '/admin/taxonomies', 'error');
        }

        $maxOrder = (int) Database::fetchValue('SELECT COALESCE(MAX(`sort_order`), 0) FROM `' . Database::table('categories') . '`');

        Category::create([
            'name' => $name,
            'slug' => $slug,
            'description' => Request::post('description'),
            'sort_order' => $maxOrder + 1,
        ]);

        $this->redirectWith('已添加分类「' . $name . '」', '/admin/taxonomies');
    }

    /**
     * 删除分类，该分类下的文章归为未分类；只剩一个分类时不允许删除。
     * @param array<string, string> $params 路由参数
     */
    public function delete(array $params): never
    {
        $this->guard();

        if (Category::count() <= 1) {
            $this->redirectBack('至少需要保留一个分类', '/admin/taxonomies', 'error');
        }

        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0 || Category::find($id) === null) {
            $this->redirectBack('分类不存在或已被删除', '/admin/taxonomies', 'error');
        }

        Database::transaction(function () use ($id): void {
            Database::update(Database::table('posts'), ['category_id' => null], '`category_id` = :w_id', ['w_id' => $id]);
            Category::delete($id);
        });

        $this->redirectBack('分类已删除', '/admin/taxonomies');
    }

    /**
     * 删除标签：同时移除所有文章与该标签的关联。
     * @param array<string, string> $params 路由参数
     */
    public function deleteTag(array $params): never
    {
        $this->guard();

        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            $this->redirectBack('标签不存在或已被删除', '/admin/taxonomies', 'error');
        }

        // 查标签名（用于提示）
        $tag = Database::fetch('SELECT `name` FROM `' . Database::table('tags') . '` WHERE `id` = ?', [$id]);
        if ($tag === null) {
            $this->redirectBack('标签不存在或已被删除', '/admin/taxonomies', 'error');
        }

        Database::transaction(function () use ($id): void {
            // 移除文章-标签关联
            Database::delete(Database::table('post_tags'), '`tag_id` = :w_id', ['w_id' => $id]);
            // 删除标签本身
            Database::delete(Database::table('tags'), '`id` = :w_id', ['w_id' => $id]);
        });

        $this->redirectBack('已删除标签「' . $tag['name'] . '」', '/admin/taxonomies');
    }
}
