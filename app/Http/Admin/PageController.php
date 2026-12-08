<?php

declare(strict_types=1);

namespace Eira\Http\Admin;

use Eira\Core\Auth;
use Eira\Core\Extension;
use Eira\Core\Request;
use Eira\Core\Text;
use Eira\Core\View;
use Eira\Models\Page;

/** 独立页面 */
final class PageController extends Controller
{
    public function index(): string
    {
        $this->requireAdmin();

        return View::render('admin/pages/index', [
            'pages' => Page::where([], '`sort_order` ASC, `id` ASC'),
            'templates' => Extension::pageTemplates(),
        ]);
    }

    /** 新建或保存独立页面：表单里的 id 大于 0 表示编辑已有页面 */
    public function store(): never
    {
        $this->guard();

        $id = (int) Request::post('id');
        if ($id > 0 && Page::find($id) === null) {
            $this->redirectWith('页面不存在或已被删除', '/admin/pages', 'error');
        }

        $title = Request::post('title');
        if ($title === '') {
            $this->redirectWith('请填写页面标题', '/admin/pages', 'error');
        }

        // 别名留空时自动生成，并保证在页面表内唯一
        $slug = Text::slug(Request::post('slug'));
        if ($slug === '') {
            $slug = 'page-' . time();
        }
        $slug = Text::uniqueSlug('pages', $slug, 'slug', $id);

        // 模板必须是当前主题提供的文件之一
        $templates = Extension::pageTemplates();
        $template = Request::post('template');
        if (!isset($templates[$template])) {
            $template = 'default.php';
        }

        $sortOrder = (int) Request::post('sort_order');
        if ($sortOrder < 0) {
            $sortOrder = 0;
        }

        $data = [
            'title' => $title,
            'slug' => $slug,
            'template' => $template,
            'sort_order' => $sortOrder,
            'in_nav' => Request::post('in_nav') === '1' ? 1 : 0,
            'content' => Request::post('content'),
            'updated_at' => time(),
        ];
        if ($id > 0) {
            Page::update($id, $data);
        } else {
            $data['created_at'] = $data['updated_at'];
            Page::create($data);
        }

        $this->redirectWith('独立页面已保存', '/admin/pages');
    }

    /** @param array<string, string> $params 路由参数 */
    public function delete(array $params): never
    {
        $this->guard();

        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0 || Page::find($id) === null) {
            $this->redirectBack('页面不存在或已被删除', '/admin/pages', 'error');
        }

        Page::delete($id);

        $this->redirectBack('独立页面已删除', '/admin/pages');
    }
}
