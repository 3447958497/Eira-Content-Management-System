<?php
/**
 * 友链页：从 eira_links 表读取 status=approved 的友链展示，并提供自助申请入口。
 *
 * 申请流程：访客在下方表单填写站点信息，POST /links/apply；
 * 提交后进入 status=pending，管理员在后台「友链管理」审核通过后才展示。
 */

use Eira\Core\View;
use Eira\Models\Link;

$pageTitle = '友人帐';
$currentNav = 'links';

// 已通过审核的友链（统一通过辅助函数获取，主题不直接查数据库）
$links = eira_links();

// flash 信息（App.php 已 share $flash 数组）
$flashSuccess = $flash['success'] ?? null;
$flashError = $flash['error'] ?? null;
?>
<?php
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

  <?php if ($flashSuccess !== null): ?>
    <div class="px-4 py-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800"><?= e($flashSuccess) ?></div>
  <?php endif; ?>
  <?php if ($flashError !== null): ?>
    <div class="px-4 py-3 rounded-2xl bg-rose-50 border border-rose-200 text-xs text-rose-800"><?= e($flashError) ?></div>
  <?php endif; ?>

  <?php if ($links === []): ?>
    <div class="py-16 text-center space-y-2">
      <div class="text-sm text-zinc-500">还没有友链。</div>
    </div>
  <?php else: ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
      <?php foreach ($links as $link): ?>
        <a href="<?= e($link['url']) ?>" target="_blank" rel="noopener noreferrer" class="p-4 rounded-2xl bg-white hover:bg-[#FAFAFA] border border-[#EAEAEA] hover:border-zinc-300 transition flex items-start gap-3 group">
          <?php if (!empty($link['avatar_url'])): ?>
            <img src="<?= e($link['avatar_url']) ?>" alt="<?= e($link['name']) ?>" loading="lazy" class="w-9 h-9 rounded-xl border border-[#EAEAEA] object-cover shrink-0" />
          <?php else: ?>
            <div class="w-9 h-9 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] flex items-center justify-center text-xs font-semibold text-zinc-800 shrink-0 group-hover:bg-zinc-900 group-hover:text-white transition">
              <?= e(mb_substr($link['name'], 0, 1)) ?>
            </div>
          <?php endif; ?>
          <div class="min-w-0 space-y-1">
            <div class="flex items-center gap-1.5">
              <span class="text-xs sm:text-sm font-semibold text-zinc-900 truncate"><?= e($link['name']) ?></span>
              <span class="text-[11px] text-zinc-400 group-hover:translate-x-0.5 transition-transform">↗</span>
            </div>
            <?php if (trim((string) ($link['description'] ?? '')) !== ''): ?>
              <p class="text-xs text-zinc-500 leading-relaxed line-clamp-2"><?= e($link['description']) ?></p>
            <?php endif; ?>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <!-- 自助申请友链 -->
  <section id="apply" class="p-4 sm:p-5 rounded-2xl bg-[#FAFAFA] border border-[#EAEAEA] space-y-3.5">
    <div class="flex items-center justify-between">
      <h2 class="text-sm font-semibold text-zinc-900">申请交换友链</h2>
      <span class="text-[11px] text-zinc-400">审核通过后展示</span>
    </div>
    <p class="text-xs text-zinc-500 leading-relaxed">
      欢迎保持长期原创更新的独立博客交换链接，请确保站点支持 HTTPS 且无侵入式广告。
    </p>

    <form method="post" action="/links/apply" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
      <input type="hidden" name="_token" value="<?= e($csrf ?? '') ?>" />

      <div>
        <label class="block text-[11px] font-medium text-zinc-500 mb-1.5">站点名称 *</label>
        <input type="text" name="name" required maxlength="60" class="w-full h-9 px-3 rounded-xl bg-white border border-[#EAEAEA] text-xs text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:border-zinc-400" placeholder="例如：雪落无声" />
      </div>
      <div>
        <label class="block text-[11px] font-medium text-zinc-500 mb-1.5">站点地址 *</label>
        <input type="url" name="url" required maxlength="255" class="w-full h-9 px-3 rounded-xl bg-white border border-[#EAEAEA] text-xs text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:border-zinc-400" placeholder="https://example.com" />
      </div>
      <div class="sm:col-span-2">
        <label class="block text-[11px] font-medium text-zinc-500 mb-1.5">联系邮箱（可选）</label>
        <input type="email" name="email" maxlength="120" class="w-full h-9 px-3 rounded-xl bg-white border border-[#EAEAEA] text-xs text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:border-zinc-400" placeholder="用于审核通过 / 驳回时通知" />
      </div>
      <div class="sm:col-span-2">
        <label class="block text-[11px] font-medium text-zinc-500 mb-1.5">站点简介</label>
        <textarea name="description" rows="3" maxlength="200" class="w-full p-3 rounded-xl bg-white border border-[#EAEAEA] text-xs text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:border-zinc-400 resize-y" placeholder="一句话介绍你的站点（不超过 200 字）"></textarea>
      </div>
      <div class="sm:col-span-2 flex justify-end">
        <button type="submit" class="h-9 px-4 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-medium transition">提交申请</button>
      </div>
    </form>
  </section>
</div>

<?php
echo View::fetch('theme/footer');
