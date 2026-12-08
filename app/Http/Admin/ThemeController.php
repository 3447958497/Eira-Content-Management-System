<?php

declare(strict_types=1);

namespace Eira\Http\Admin;

use Eira\Core\Auth;
use Eira\Core\Extension;
use Eira\Core\View;
use Eira\Models\Setting;

/** 外观：前端主题的切换，以及各主题独立声明的配置项 */
final class ThemeController extends Controller
{
    public function index(): string
    {
        Auth::requireLogin();

        return View::render('admin/themes/index', [
            'themes' => Extension::themes(),
        ]);
    }

    /**
     * 启用主题。
     * @param array<string, string> $params 路由参数
     */
    public function activate(array $params): never
    {
        $this->guard();

        $theme = self::find((string) ($params['name'] ?? ''));
        if ($theme === null) {
            $this->redirectBack('主题不存在或清单文件 theme.json 无效', '/admin/themes', 'error');
        }

        Setting::set('theme', $theme['dir']);

        $this->redirectBack('已切换前端主题为「' . $theme['name'] . '」', '/admin/themes');
    }

    /**
     * 保存主题清单中声明的配置项。
     * @param array<string, string> $params 路由参数
     */
    public function saveOptions(array $params): never
    {
        $this->guard();

        $theme = self::find((string) ($params['name'] ?? ''));
        if ($theme === null) {
            $this->redirectBack('主题不存在或清单文件 theme.json 无效', '/admin/themes', 'error');
        }

        $options = $_POST['options'] ?? [];
        $options = is_array($options) ? $options : [];
        foreach ($theme['options'] as $option) {
            // 只保存清单里声明的配置键
            $key = (string) ($option['key'] ?? '');
            if ($key === '' || !array_key_exists($key, $options) || !is_scalar($options[$key])) {
                continue;
            }

            $value = (string) $options[$key];
            if (($option['type'] ?? '') === 'checkbox') {
                $value = $value === '1' ? '1' : '0';
            }
            Setting::set('theme.' . $theme['dir'] . '.' . $key, $value);
        }

        $this->redirectBack('已保存「' . $theme['name'] . '」的配置', '/admin/themes');
    }

    /**
     * 按目录名查找主题；目录不存在或 theme.json 无效时返回 null。
     * @return array<string, mixed>|null
     */
    private static function find(string $dir): ?array
    {
        foreach (Extension::themes() as $theme) {
            if ($theme['dir'] === $dir) {
                return $theme;
            }
        }

        return null;
    }
}
