<?php
/**
 * 关于页：显示独立页面表里 template=about.php 或 slug=about 的内容。
 *
 * 数据：从 pages 表查找；优先 template='about.php'，其次 slug='about'。
 * 内容以 Markdown 渲染；找不到时显示空状态提示。
 */

use Eira\Core\View;
use Eira\Core\Database;
use Eira\Core\Markdown;
use Eira\Models\Page;

$pageTitle = '关于';
$currentNav = 'about';

// 查找关于页面：优先 template=about.php，其次 slug=about
$aboutPage = Page::first(['template' => 'about.php'])
    ?? Page::first(['slug' => 'about']);

echo View::fetch('theme/header', [
    'pageTitle' => $pageTitle,
    'currentNav' => $currentNav,
]);
?>

<div class="space-y-8">
  <?php if ($aboutPage === null || trim((string) $aboutPage['content']) === ''): ?>
    <div class="py-16 text-center space-y-2">
      <div class="text-sm text-zinc-500">关于页面还没有内容。</div>
    </div>
  <?php else: ?>
    <header class="pb-5 border-b border-[#EAEAEA] space-y-1.5">
      <h1 class="text-lg sm:text-xl font-semibold tracking-tight text-zinc-900"><?= e($aboutPage['title']) ?></h1>
      <?php if (!empty($aboutPage['updated_at'])): ?>
        <div class="text-[11px] font-mono text-zinc-400">最后更新于 <?= e(eira_date((int) $aboutPage['updated_at'], 'Y-m-d')) ?></div>
      <?php endif; ?>
    </header>

    <!-- 正文：Markdown 渲染 -->
    <div class="space-y-5 text-sm sm:text-[15px] text-zinc-700 leading-[1.85]">
      <?= Markdown::toHtml((string) $aboutPage['content']) ?>
    </div>
  <?php endif; ?>
</div>

<?php
echo View::fetch('theme/footer');
