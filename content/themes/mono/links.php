<?php
/**
 * 友链页：从主题配置 `theme.mono.friend_links` 读取文本并渲染。
 *
 * 每行一条，格式为：名称 | 地址 | 描述。
 * 空状态：还没有友链。
 */

use Eira\Core\View;
use Eira\Core\Extension;

$pageTitle = '友人帐';
$currentNav = 'links';

// 读取主题配置中的友链文本（每行一条）
$rawText = (string) Extension::option('theme', 'mono', 'friend_links', '');

// 解析每行：按 "|" 切成三段（名称 / 地址 / 描述）
$links = [];
foreach (preg_split('/\r\n|\r|\n/', $rawText) ?: [] as $line) {
    $line = trim($line);
    if ($line === '' || !str_contains($line, '|')) {
        continue;
    }
    $parts = array_map('trim', explode('|', $line, 3));
    [$name, $url, $desc] = [$parts[0], $parts[1] ?? '', $parts[2] ?? ''];
    if ($name === '' || $url === '') {
        continue;
    }
    $links[] = ['name' => $name, 'url' => $url, 'desc' => $desc];
}

echo View::fetch('theme/header', [
    'pageTitle' => $pageTitle,
    'currentNav' => $currentNav,
]);
?>

<div class="space-y-8">
  <header class="pb-5 border-b border-[#EAEAEA] space-y-1.5">
    <h1 class="text-lg sm:text-xl font-semibold tracking-tight text-zinc-900">友人帐</h1>
    <p class="text-xs sm:text-sm text-zinc-500 leading-relaxed">
      那些在互联网角落里坚持独立写作与思考的朋友们。
    </p>
  </header>

  <?php if ($links === []): ?>
    <div class="py-16 text-center space-y-2">
      <div class="text-sm text-zinc-500">还没有友链。</div>
    </div>
  <?php else: ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
      <?php foreach ($links as $link): ?>
        <a href="<?= e($link['url']) ?>" target="_blank" rel="noopener noreferrer" class="p-4 rounded-2xl bg-white hover:bg-[#FAFAFA] border border-[#EAEAEA] hover:border-zinc-300 transition flex items-start gap-3 group">
          <div class="w-9 h-9 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] flex items-center justify-center text-xs font-semibold text-zinc-800 shrink-0 group-hover:bg-zinc-900 group-hover:text-white transition">
            <?= e(mb_substr($link['name'], 0, 1)) ?>
          </div>
          <div class="min-w-0 space-y-1">
            <div class="flex items-center gap-1.5">
              <span class="text-xs sm:text-sm font-semibold text-zinc-900 truncate"><?= e($link['name']) ?></span>
              <span class="text-[11px] text-zinc-400 group-hover:translate-x-0.5 transition-transform">↗</span>
            </div>
            <?php if ($link['desc'] !== ''): ?>
              <p class="text-xs text-zinc-500 leading-relaxed line-clamp-2"><?= e($link['desc']) ?></p>
            <?php endif; ?>
          </div>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="p-4 rounded-2xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-500 space-y-1.5">
      <div class="font-medium text-zinc-800">申请交换友链</div>
      <p class="leading-relaxed">欢迎保持长期原创更新的独立博客交换链接，请确保站点支持 HTTPS 且无侵入式广告。</p>
    </div>
  <?php endif; ?>
</div>

<?php
echo View::fetch('theme/footer');
