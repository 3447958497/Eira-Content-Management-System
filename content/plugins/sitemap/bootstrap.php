<?php

declare(strict_types=1);

/**
 * 站点地图插件的入口：启用后由系统加载，这里注册前台路由。
 * 文件在 Plugin::bootEnabled() 中被引入，此时 Router、View 等类都已可用。
 */

use Eira\Core\Database;
use Eira\Core\Router;
use Eira\Models\Setting;

Router::get('/sitemap.xml', function (): string {
    // 未填写站点地址时，用本次请求访问所用的协议与域名
    $siteUrl = rtrim((string) Setting::get('site_url', ''), '/');
    if ($siteUrl === '') {
        $siteUrl = \Eira\Core\Request::origin();
    }
    $urls = [['loc' => $siteUrl . '/']];

    $posts = Database::fetchAll(
        'SELECT `slug`, `updated_at` FROM `' . Database::table('posts') . '` WHERE `status` = ? ORDER BY `id` ASC',
        ['published']
    );
    foreach ($posts as $post) {
        $urls[] = ['loc' => $siteUrl . str_replace('{slug}', (string) $post['slug'], (string) Setting::get('permalink_pattern', '/archives/{slug}.html')), 'lastmod' => (int) $post['updated_at']];
    }

    if (Setting::get('plugin.sitemap.include_pages', '1') === '1') {
        foreach (Database::fetchAll('SELECT `slug`, `updated_at` FROM `' . Database::table('pages') . '` WHERE `in_nav` = ? ORDER BY `sort_order` ASC', [1]) as $page) {
            $urls[] = ['loc' => $siteUrl . '/' . $page['slug'] . '.html', 'lastmod' => (int) $page['updated_at']];
        }
    }

    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $url) {
        $xml .= '  <url><loc>' . htmlspecialchars($url['loc'], ENT_XML1) . '</loc>';
        if (!empty($url['lastmod'])) {
            $xml .= '<lastmod>' . date('Y-m-d', (int) $url['lastmod']) . '</lastmod>';
        }
        $xml .= "</url>\n";
    }
    $xml .= '</urlset>';

    header('Content-Type: application/xml; charset=utf-8');

    return $xml;
});
