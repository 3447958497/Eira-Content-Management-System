<?php

declare(strict_types=1);

namespace Eira\Core;

use Eira\Models\Setting;

/** 模板渲染。模板为 PHP 文件，通过 render() 的第二个参数接收数据 */
final class View
{
    /** @var array<string, mixed> 所有模板都能使用的数据 */
    private static array $shared = [];

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    /**
     * 渲染模板并返回内容。
     * 模板写在 app/Views/ 下；以 theme/ 开头的模板取自当前主题目录。
     * 模板顶部可以写 $layout = 'admin/layout'; 指定外层布局。
     */
    public static function render(string $template, array $data = []): string
    {
        $file = str_starts_with($template, 'theme/')
            ? eira_path('content/themes/' . Setting::get('theme', 'mono') . '/' . substr($template, 6) . '.php')
            : eira_path('app/Views/' . $template . '.php');
        if (!is_file($file)) {
            throw new \RuntimeException('模板不存在：' . $template);
        }

        $vars = array_merge(self::$shared, $data);

        $layout = $vars['layout'] ?? null;
        extract($vars, EXTR_SKIP);
        ob_start();
        try {
            require $file;
            $content = (string) ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        if ($layout === null) {
            return $content;
        }

        // 模板里定义的变量（如页面标题）在布局中同样可用
        $layoutVars = get_defined_vars();
        unset($layoutVars['template'], $layoutVars['data'], $layoutVars['file'], $layoutVars['layout'], $layoutVars['e']);

        return self::capture(eira_path('app/Views/' . $layout . '.php'), $layoutVars);
    }

    /** 输出一段模板，供主题模板引入页头、页脚等片段 */
    public static function fetch(string $template, array $data = []): string
    {
        return self::render($template, $data);
    }

    /** @param array<string, mixed> $vars */
    private static function capture(string $file, array $vars): string
    {
        extract($vars, EXTR_SKIP);
        ob_start();
        try {
            require $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return (string) ob_get_clean();
    }
}
