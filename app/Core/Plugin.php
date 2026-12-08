<?php

declare(strict_types=1);

namespace Eira\Core;

/** 已启用插件的加载：插件目录下如有 bootstrap.php，加载后由它注册路由等功能 */
final class Plugin
{
    public static function bootEnabled(): void
    {
        foreach (Extension::plugins() as $plugin) {
            if (!$plugin['enabled']) {
                continue;
            }
            $file = eira_path('content/plugins/' . $plugin['dir'] . '/bootstrap.php');
            if (is_file($file)) {
                require $file;
            }
        }
    }
}
