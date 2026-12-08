<?php
/**
 * 首页：文章列表。
 *
 * 列表规则：
 *   - 只显示 status=published 的文章；
 *   - 置顶（is_pinned=1）在前，其余按 published_at 倒序；
 *   - 每页数量取自 Setting::get('posts_per_page')，默认 10；
 *   - 分页用 GET 参数 ?page=N；
 *   - 搜索用 GET 参数 ?q=关键词，按标题或摘要模糊匹配（站内搜索依赖此参数）。
 *
 * 本模板自包含完整页面（页头 + 列表 + 页脚），数据查询直接在此完成，
 * 因为前台控制器尚未与路由接通。
 */

use Eira\Core\View;
use Eira\Core\Database;
use Eira\Core\Markdown;
use Eira\Core\Text;
use Eira\Models\Category;
use Eira\Models\Post;
use Eira\Models\Setting;

$pageTitle = '首页';
$currentNav = 'home';

// 分页与搜索参数
$perPage = max(1, (int) Setting::get('posts_per_page', '10'));
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;
$q = trim((string) ($_GET['q'] ?? ''));

// 基础查询条件：已发布
$baseWhere = "`status` = 'published' AND `published_at` IS NOT NULL";
$params = [];

// 搜索：标题或摘要包含关键词
if ($q !== '') {
    $baseWhere .= " AND (`title` LIKE ? OR `excerpt` LIKE ? OR `content` LIKE ?)";
    $like = '%' . $q . '%';
    $params = array_merge($params, [$like, $like, $like]);
}

// 统计符合条件的文章总数（用于分页）
$total = (int) Database::fetchValue(
    "SELECT COUNT(*) FROM `" . Database::table('posts') . "` WHERE {$baseWhere}",
    $params,
    0
);
$totalPages = (int) max(1, ceil($total / $perPage));

// 取当前页的文章：置顶在前，其余按发布时间倒序
$posts = Database::fetchAll(
    "SELECT * FROM `" . Database::table('posts') . "`
     WHERE {$baseWhere}
     ORDER BY `is_pinned` DESC, `published_at` DESC
     LIMIT {$perPage} OFFSET {$offset}",
    $params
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

// 文章固定链接：沿用系统的 /archives/{slug}.html 规则
$postUrl = static fn (array $post): string => '/archives/' . rawurlencode((string) $post['slug']) . '.html';

echo View::fetch('theme/header', [
    'pageTitle' => $pageTitle,
    'currentNav' => $currentNav,
    'q' => $q,
]);
?>

<div class="space-y-8">
  <!-- 极简站点引言 -->
  <div class="space-y-5 pb-6 border-b border-[#EAEAEA]">
    <p class="text-xs sm:text-sm text-zinc-500 leading-relaxed">
      <?= e((string) Setting::get('site_subtitle', '记录关于系统架构、界面排版与数字极简主义的长期思考。')) ?>
    </p>
  </div>

  <!-- 搜索结果提示条 -->
  <?php if ($q !== ''): ?>
    <div class="px-3.5 py-2.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] flex items-center justify-between text-xs text-zinc-600">
      <span>关键词 “<strong class="font-medium text-zinc-900"><?= e($q) ?></strong>” 共找到 <?= $total ?> 篇文章</span>
      <a href="/" class="text-zinc-400 hover:text-zinc-900 underline">重置</a>
    </div>
  <?php endif; ?>

  <!-- 文章列表（无封面大图依赖的纯粹排版） -->
  <div class="divide-y divide-[#EAEAEA]">
    <?php if ($posts === []): ?>
      <div class="py-16 text-center space-y-2">
        <div class="text-sm text-zinc-500"><?= $q !== '' ? '没有找到匹配的文章。' : '还没有文章。' ?></div>
        <?php if ($q !== ''): ?>
          <a href="/" class="text-xs text-zinc-400 hover:text-zinc-900 underline">查看全部文章</a>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <?php foreach ($posts as $post): ?>
        <article class="py-7 first:pt-1 last:pb-2 group">
          <div class="space-y-2.5">
            <!-- 顶部元信息：置顶徽章 / 日期 / 分类 -->
            <div class="flex items-center flex-wrap gap-2 text-xs text-zinc-400">
              <?php if ((int) $post['is_pinned'] === 1): ?>
                <span class="px-1.5 py-0.5 rounded bg-zinc-900 text-white text-[10px] font-medium tracking-wide">置顶</span>
              <?php endif; ?>
              <time class="font-mono text-[11px]"><?= e(eira_date($post['published_at'] !== null ? (int) $post['published_at'] : null, 'Y-m-d')) ?></time>
              <?php if (($categoryMap[(int) ($post['category_id'] ?? 0)] ?? '') !== ''): ?>
                <span>·</span>
                <span class="text-zinc-500"><?= e($categoryMap[(int) $post['category_id']]) ?></span>
              <?php endif; ?>
            </div>

            <!-- 文章标题 -->
            <h2 class="text-lg sm:text-xl font-semibold tracking-tight text-zinc-900 leading-snug">
              <a href="<?= e($postUrl($post)) ?>" class="group-hover:text-zinc-600 transition"><?= e($post['title']) ?></a>
            </h2>

            <!-- 摘要：优先取手动填写的 excerpt，否则从正文截取 -->
            <p class="text-xs sm:text-sm text-zinc-500 leading-relaxed line-clamp-2">
              <?php
              $excerpt = trim((string) ($post['excerpt'] ?? ''));
              echo e($excerpt !== '' ? $excerpt : Text::excerpt((string) $post['content'], 160));
              ?>
            </p>

            <!-- 阅读全文轻引导 -->
            <div class="pt-1">
              <a href="<?= e($postUrl($post)) ?>" class="inline-flex items-center gap-1 text-xs font-medium text-zinc-700 hover:text-zinc-900 transition">
                <span>阅读全文</span>
                <span class="group-hover:translate-x-0.5 transition-transform">→</span>
              </a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- 简单的分页：上一页 / 下一页 -->
  <?php if ($totalPages > 1): ?>
    <nav class="pt-6 border-t border-[#EAEAEA] flex items-center justify-between text-xs">
      <?php if ($page > 1): ?>
        <a href="?page=<?= $page - 1 ?><?= $q !== '' ? '&q=' . rawurlencode($q) : '' ?>" class="inline-flex items-center gap-1.5 text-zinc-500 hover:text-zinc-900 transition">
          <span>←</span><span>上一页</span>
        </a>
      <?php else: ?>
        <span class="inline-flex items-center gap-1.5 text-zinc-300"><span>←</span><span>上一页</span></span>
      <?php endif; ?>

      <span class="font-mono text-[11px] text-zinc-400"><?= $page ?> / <?= $totalPages ?></span>

      <?php if ($page < $totalPages): ?>
        <a href="?page=<?= $page + 1 ?><?= $q !== '' ? '&q=' . rawurlencode($q) : '' ?>" class="inline-flex items-center gap-1.5 text-zinc-500 hover:text-zinc-900 transition">
          <span>下一页</span><span>→</span>
        </a>
      <?php else: ?>
        <span class="inline-flex items-center gap-1.5 text-zinc-300"><span>下一页</span><span>→</span></span>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
</div>

<?php
echo View::fetch('theme/footer');
