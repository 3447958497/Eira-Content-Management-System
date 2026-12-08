<?php

declare(strict_types=1);

namespace Eira\Http\Front;

use Eira\Core\View;
use Eira\Models\Page;

/** 前台独立页面：通用单页与友链页 */
final class PageController
{
    /**
     * 按别名展示独立页面。页面指定了自定义模板（如 about.php）时使用对应模板，否则使用默认单页模板。
     *
     * @param array<string, string> $params 路由参数
     */
    public function show(array $params): string
    {
        $page = Page::first(['slug' => $params['slug'] ?? '']);
        if ($page === null) {
            http_response_code(404);

            return View::render('errors/404', ['title' => '页面不存在', 'message' => '这个页面不存在或已被删除。']);
        }

        // 模板存为 about.php 的形式，对应 theme/about；default.php 表示默认模板
        $template = (string) ($page['template'] ?? 'default.php');
        $name = $template === 'default.php' ? 'page' : substr($template, 0, -4);

        return View::render('theme/' . $name, ['page' => $page]);
    }

    /** 友链页：模板由主题自行决定展示哪些链接 */
    public function links(): string
    {
        return View::render('theme/links');
    }
}
