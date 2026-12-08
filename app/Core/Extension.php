<?php

declare(strict_types=1);

namespace Eira\Core;

use Eira\Models\Setting;

/**
 * 主题与插件的清单读取。
 * 清单位于 content/themes/{目录}/theme.json 和 content/plugins/{目录}/plugin.json。
 * 配置项以 "主题目录名.配置键" / "插件目录名.配置键" 的名称保存在设置表中。
 */
final class Extension
{
    /** 全部主题，带 active 标记 */
    public static function themes(): array
    {
        $current = (string) Setting::get('theme', 'mono');
        $themes = [];
        foreach (glob(eira_path('content/themes/*'), GLOB_ONLYDIR) ?: [] as $dir) {
            $manifest = self::read($dir . '/theme.json');
            if ($manifest === null) {
                continue;
            }
            $manifest['dir'] = basename($dir);
            $manifest['active'] = $manifest['dir'] === $current;
            $manifest['options'] = self::optionsWithValues('theme', $manifest['dir'], $manifest['options'] ?? []);
            $themes[] = $manifest;
        }
        usort($themes, fn (array $a, array $b): int => strcmp($a['name'], $b['name']));

        return $themes;
    }

    /** 全部插件，带 enabled 标记 */
    public static function plugins(): array
    {
        $plugins = [];
        foreach (glob(eira_path('content/plugins/*'), GLOB_ONLYDIR) ?: [] as $dir) {
            $manifest = self::read($dir . '/plugin.json');
            if ($manifest === null) {
                continue;
            }
            $manifest['dir'] = basename($dir);
            $manifest['enabled'] = Setting::get('plugin.' . $manifest['dir'] . '.enabled', '0') === '1';
            $manifest['options'] = self::optionsWithValues('plugin', $manifest['dir'], $manifest['options'] ?? []);
            $plugins[] = $manifest;
        }
        usort($plugins, fn (array $a, array $b): int => strcmp($a['name'], $b['name']));

        return $plugins;
    }

    /** 读取一项配置的值 */
    public static function option(string $type, string $dir, string $key, mixed $default = ''): mixed
    {
        return Setting::get($type . '.' . $dir . '.' . $key, $default);
    }

    /** 当前主题提供的独立页面模板：文件名 => 名称 */
    public static function pageTemplates(): array
    {
        $theme = Setting::get('theme', 'mono');
        $manifest = self::read(eira_path('content/themes/' . $theme . '/theme.json'));

        return $manifest['page_templates'] ?? ['default.php' => '默认单页 (default.php)'];
    }

    /** @param array<int, array<string, mixed>> $options */
    private static function optionsWithValues(string $type, string $dir, array $options): array
    {
        $result = [];
        foreach ($options as $option) {
            $option['value'] = self::option($type, $dir, $option['key'], $option['default'] ?? '');
            $result[] = $option;
        }

        return $result;
    }

    /** @return array<string, mixed>|null */
    private static function read(string $file): ?array
    {
        if (!is_file($file)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($file), true);
        if (!is_array($data) || !isset($data['name'], $data['version'], $data['description'])) {
            return null;
        }

        return $data;
    }
}
