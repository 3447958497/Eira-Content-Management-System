<?php
/**
 * 归档页：按年份分组列出所有已发布文章（标题 + 日期）。
 *
 * 数据：status=published、published_at 非空的全部文章，按 published_at 倒序，
 * 在 PHP 内按年份（Y）分组渲染。
 */

use Eira\Core\View;
use Eira\Core\Database;
use Eira\Models\Setting;

$pageTitle = '文章归档';
$currentNav = 'archives';

// 取全部已发布文章，按发布时间倒序
$posts = Database::fetchAll(
    "SELECT `id`, `title`, `slug`, `category_id`, `published_at`
     FROM `" . Database::table('posts') . "`
     WHERE `status` = 'published' AND `published_at` IS NOT NULL
     ORDER BY `published_at` DESC"
);

// 一次性取出本页文章涉及的分类（id => 名称）
$categoryMap = [];
$categoryIds = array_values(array_unique(array_filter(array_map(
    static fn (array $row): int => (int) ($row['category_id'] ?? 0),
    $posts
))));
if ($categoryIds !== []) {
    $placeholders = implode(',', array_fill(0, count($categoryIds), '?'));
    foreach (Database::fetchAll(
        "SELECT `id`, `name` FROM `" . Database::table('categories') . "` WHERE `id` IN ({$placeholders})",
        $categoryIds
    ) as $cat) {
        $categoryMap[(int) $cat['id']] = (string) $cat['name'];
    }
}

// 按年份分组（文章已按时间倒序，分组后组内天然倒序）
$grouped = [];
foreach ($posts as $post) {
    $year = date('Y', (int) $post['published_at']);
    $grouped[$year][] = $post;
}
krsort($grouped); // 年份从新到旧

$postUrl = static fn (array $post): string => '/archives/' . rawurlencode((string) $post['slug']) . '.html';

echo View::fetch('theme/header', [
    'pageTitle' => $pageTitle,
    'currentNav' => $currentNav,
]);
?>

<div class="space-y-8">
  <header class="pb-5 border-b border-[#EAEAEA] space-y-1.5">
    <h1 class="text-lg sm:text-xl font-semibold tracking-tight text-zinc-900">文章归档</h1>
    <p class="text-xs text-zinc-400">共收录 <?= count($posts) ?> 篇公开发布的文章，按时间倒序索引。</p>
  </header>

  <?php if ($grouped === []): ?>
    <div class="py-16 text-center space-y-2">
      <div class="text-sm text-zinc-500">还没有文章。</div>
    </div>
  <?php else: ?>
    <div class="space-y-8">
      <?php foreach ($grouped as $year => $items): ?>
        <section class="space-y-3">
          <div class="flex items-center gap-3">
            <h2 class="text-sm font-mono font-semibold text-zinc-900"><?= e($year) ?></h2>
            <div class="h-[1px] flex-1 bg-[#EAEAEA]"></div>
            <span class="text-[11px] font-mono text-zinc-400"><?= count($items) ?> 篇</span>
          </div>
          <ul class="divide-y divide-[#F4F4F5]">
            <?php foreach ($items as $post): ?>
              <li class="py-3 flex items-baseline justify-between gap-4 group">
                <a href="<?= e($postUrl($post)) ?>" class="text-xs sm:text-sm text-zinc-800 group-hover:text-zinc-500 text-left transition truncate">
                  <?= e($post['title']) ?>
                </a>
                <div class="flex items-center gap-2.5 shrink-0 text-[11px] text-zinc-400">
                  <?php if (($categoryMap[(int) ($post['category_id'] ?? 0)] ?? '') !== ''): ?>
                    <span class="hidden sm:inline px-2 py-0.5 rounded bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-500"><?= e($categoryMap[(int) $post['category_id']]) ?></span>
                  <?php endif; ?>
                  <time class="font-mono"><?= e(date('m-d', (int) $post['published_at'])) ?></time>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        </section>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php
echo View::fetch('theme/footer');
