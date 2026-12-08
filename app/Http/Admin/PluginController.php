<?php

declare(strict_types=1);

namespace Eira\Http\Admin;

use Eira\Core\Auth;
use Eira\Core\Extension;
use Eira\Core\View;
use Eira\Models\Setting;

/** 插件管理：启用与停用，以及各插件独立声明的配置项 */
final class PluginController extends Controller
{
    public function index(): string
    {
        $this->requireAdmin();

        return View::render('admin/plugins/index', [
            'plugins' => Extension::plugins(),
        ]);
    }

    /**
     * 启用或停用插件。
     * @param array<string, string> $params 路由参数
     */
    public function toggle(array $params): never
    {
        $this->guard();

        $plugin = self::find((string) ($params['name'] ?? ''));
        if ($plugin === null) {
            $this->redirectBack('插件不存在或清单文件 plugin.json 无效', '/admin/plugins', 'error');
        }

        // 已启用的改为停用，其余情况改为启用
        $enabled = Setting::get('plugin.' . $plugin['dir'] . '.enabled', '0') === '1';
        Setting::set('plugin.' . $plugin['dir'] . '.enabled', $enabled ? '0' : '1');

        $this->redirectBack($plugin['name'] . ($enabled ? ' 已禁用' : ' 已启用'), '/admin/plugins');
    }

    /**
     * 保存插件清单中声明的配置项。
     * @param array<string, string> $params 路由参数
     */
    public function saveOptions(array $params): never
    {
        $this->guard();

        $plugin = self::find((string) ($params['name'] ?? ''));
        if ($plugin === null) {
            $this->redirectBack('插件不存在或清单文件 plugin.json 无效', '/admin/plugins', 'error');
        }

        $options = $_POST['options'] ?? [];
        $options = is_array($options) ? $options : [];
        foreach ($plugin['options'] as $option) {
            // 只保存清单里声明的配置键
            $key = (string) ($option['key'] ?? '');
            if ($key === '' || !array_key_exists($key, $options) || !is_scalar($options[$key])) {
                continue;
            }

            $value = (string) $options[$key];
            if (($option['type'] ?? '') === 'checkbox') {
                $value = $value === '1' ? '1' : '0';
            }
            Setting::set('plugin.' . $plugin['dir'] . '.' . $key, $value);
        }

        $this->redirectBack('已保存「' . $plugin['name'] . '」的配置', '/admin/plugins');
    }

    /**
     * 按目录名查找插件；目录不存在或 plugin.json 无效时返回 null。
     * @return array<string, mixed>|null
     */
    private static function find(string $dir): ?array
    {
        foreach (Extension::plugins() as $plugin) {
            if ($plugin['dir'] === $dir) {
                return $plugin;
            }
        }

        return null;
    }
}
