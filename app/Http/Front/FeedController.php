<?php

declare(strict_types=1);

namespace Eira\Http\Front;

use Eira\Core\Database;
use Eira\Models\Setting;

/** RSS 订阅输出 */
final class FeedController
{
    /**
     * 输出 RSS 2.0 格式的最新文章列表（最近 20 篇已发布文章）。
     */
    public function index(): void
    {
        header('Content-Type: application/rss+xml; charset=UTF-8');

        $siteTitle = Setting::get('site_title', 'Eira');
        $siteUrl = rtrim(Setting::get('site_url', ''), '/');
        if ($siteUrl === '') {
            $siteUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
                . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        }
        $siteSubtitle = Setting::get('site_subtitle', '');

        $posts = Database::fetchAll(
            'SELECT `id`, `title`, `slug`, `excerpt`, `published_at` FROM `' . Database::table('posts') . '`'
            . ' WHERE `status` = ? ORDER BY `is_pinned` DESC, `published_at` DESC LIMIT 20',
            ['published']
        );

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        ?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
  <title><?= htmlspecialchars((string) $siteTitle, ENT_XML1) ?></title>
  <link><?= htmlspecialchars($siteUrl, ENT_XML1) ?></link>
  <atom:link href="<?= htmlspecialchars($siteUrl . '/feed.xml', ENT_XML1) ?>" rel="self" type="application/rss+xml" />
  <description><?= htmlspecialchars((string) $siteSubtitle, ENT_XML1) ?></description>
  <lastBuildDate><?= date(DATE_RSS) ?></lastBuildDate>
  <language>zh-CN</language>
  <?php foreach ($posts as $post): ?>
  <item>
    <title><?= htmlspecialchars((string) $post['title'], ENT_XML1) ?></title>
    <link><?= htmlspecialchars($siteUrl . '/posts/' . rawurlencode((string) $post['slug']), ENT_XML1) ?></link>
    <guid><?= htmlspecialchars($siteUrl . '/posts/' . rawurlencode((string) $post['slug']), ENT_XML1) ?></guid>
    <description><?= htmlspecialchars((string) ($post['excerpt'] ?? ''), ENT_XML1) ?></description>
    <pubDate><?= date(DATE_RSS, (int) $post['published_at']) ?></pubDate>
  </item>
  <?php endforeach; ?>
</channel>
</rss>
        <?php
    }
}
