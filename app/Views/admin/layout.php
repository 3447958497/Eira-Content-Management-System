<?php
/**
 * 后台外层布局，结构沿用后台原型。
 * $content 页面内容；$pageTitle、$pageSubtitle 标题栏文字；$nav 当前所在的菜单项标识
 */
$navGroups = [
    '概览' => [['dashboard', '控制台', '/admin']],
    '内容创作' => [['posts', '所有文章'], ['write', '撰写文章'], ['pages', '独立页面'], ['taxonomies', '分类与标签']],
    '社区与资源' => [['comments', '评论管理'], ['media', '附件库']],
    '外观与系统' => [['themes', '外观'], ['plugins', '插件管理'], ['settings', '系统设置']],
];
$icons = [
    'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
    'posts' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
    'write' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>',
    'pages' => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
    'taxonomies' => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>',
    'comments' => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>',
    'media' => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>',
    'themes' => '<path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>',
    'plugins' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
    'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
];
$roleLabels = ['admin' => '管理员 · Administrator'];
$displayName = $authUser['display_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($pageTitle) ?> · Eira</title>
  <link rel="stylesheet" href="/assets/admin.css" />
</head>
<body class="bg-[#FAFAFA] text-zinc-900 font-sans antialiased selection:bg-zinc-900 selection:text-white overflow-x-hidden">

  <header class="lg:hidden sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-[#EAEAEA] px-4 h-14 flex items-center justify-between gap-2">
    <div class="flex items-center gap-2.5 min-w-0">
      <button type="button" onclick="toggleMobileSidebar()" class="w-9 h-9 -ml-1.5 rounded-xl flex items-center justify-center text-zinc-700 hover:bg-zinc-100 active:bg-zinc-200 transition shrink-0" aria-label="打开导航菜单">
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <div class="w-6 h-6 rounded-md bg-zinc-900 text-white flex items-center justify-center text-xs font-semibold shrink-0">E</div>
      <span class="font-semibold text-sm tracking-tight text-zinc-900 truncate"><?= e($pageTitle) ?></span>
    </div>
  </header>

  <div id="mobile-sidebar-backdrop" onclick="toggleMobileSidebar()" class="fixed inset-0 z-40 bg-zinc-900/25 backdrop-blur-[1px] hidden lg:hidden transition-opacity"></div>

  <div class="min-h-screen flex">
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 lg:w-60 bg-white border-r border-[#EAEAEA] flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out">
      <div class="h-14 lg:h-16 px-5 flex items-center justify-between border-b border-[#EAEAEA] shrink-0">
        <div class="flex items-center gap-2.5">
          <div class="w-7 h-7 rounded-lg bg-zinc-900 text-white flex items-center justify-center text-xs font-semibold">E</div>
          <div>
            <div class="text-sm font-semibold tracking-tight text-zinc-900 leading-none">Eira</div>
            <div class="text-[11px] text-zinc-400 mt-1 font-mono">v<?= e(eira_version()) ?></div>
          </div>
        </div>
        <button type="button" onclick="toggleMobileSidebar()" class="lg:hidden w-8 h-8 rounded-lg flex items-center justify-center text-zinc-400 hover:text-zinc-900" aria-label="关闭菜单">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>

      <nav class="flex-1 px-3 py-4 space-y-5 overflow-y-auto">
        <?php foreach ($navGroups as $groupTitle => $items): ?>
          <div>
            <div class="px-3 mb-1.5 text-[11px] font-medium text-zinc-400 tracking-wider"><?= e($groupTitle) ?></div>
            <div class="space-y-1">
              <?php foreach ($items as $item): ?>
                <?php [$id, $label] = $item; $url = $item[2] ?? null; ?>
                <?php $active = ($nav ?? '') === $id; ?>
                <?php if ($url): ?>
                  <a href="<?= e($url) ?>" class="w-full h-9 flex items-center px-3 rounded-xl text-xs font-medium transition border <?= $active ? 'bg-[#FAFAFA] text-zinc-900 border-[#EAEAEA]' : 'text-zinc-500 hover:text-zinc-900 hover:bg-zinc-50 border-transparent' ?>">
                    <span class="flex items-center gap-2.5">
                      <span class="<?= $active ? 'text-zinc-900' : 'text-zinc-400' ?>"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><?= $icons[$id] ?></svg></span>
                      <span><?= e($label) ?></span>
                    </span>
                  </a>
                <?php else: ?>
                  <span title="后续版本提供" class="w-full h-9 flex items-center justify-between px-3 rounded-xl text-xs font-medium border border-transparent text-zinc-400 cursor-default">
                    <span class="flex items-center gap-2.5">
                      <span class="text-zinc-300"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><?= $icons[$id] ?></svg></span>
                      <span><?= e($label) ?></span>
                    </span>
                    <span class="text-[10px] text-zinc-300">待开发</span>
                  </span>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </nav>

      <div class="p-3.5 border-t border-[#EAEAEA] shrink-0 pb-safe">
        <div class="px-3 py-2.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] flex items-center justify-between gap-2">
          <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-7 h-7 rounded-full bg-zinc-900 text-white flex items-center justify-center text-xs font-medium shrink-0"><?= e(mb_substr($displayName, 0, 1)) ?></div>
            <div class="truncate">
              <div class="text-xs font-medium text-zinc-900 truncate"><?= e($displayName) ?></div>
              <div class="text-[11px] text-zinc-400 truncate"><?= e($roleLabels[$authUser['role'] ?? 'admin'] ?? '管理员') ?></div>
            </div>
          </div>
          <a href="/admin/logout" title="退出登录" class="w-7 h-7 rounded-lg flex items-center justify-center text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 shrink-0">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          </a>
        </div>
      </div>
    </aside>

    <main class="flex-1 lg:pl-60 min-w-0 flex flex-col">
      <div class="hidden lg:flex bg-white border-b border-[#EAEAEA] px-8 h-16 items-center justify-between">
        <div class="flex items-center gap-3 min-w-0">
          <h1 class="text-lg font-semibold tracking-tight text-zinc-900"><?= e($pageTitle) ?></h1>
          <span class="text-xs text-zinc-400 truncate"><?= e($pageSubtitle ?? '') ?></span>
        </div>
      </div>
      <div class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-5 sm:py-8">
<?= $content ?>
      </div>
    </main>
  </div>

  <script>
    function toggleMobileSidebar(forceClose = false) {
      var sidebar = document.getElementById('sidebar');
      var backdrop = document.getElementById('mobile-sidebar-backdrop');
      var isClosed = sidebar.classList.contains('-translate-x-full');
      if (forceClose || !isClosed) {
        sidebar.classList.add('-translate-x-full');
        backdrop.classList.add('hidden');
      } else {
        sidebar.classList.remove('-translate-x-full');
        backdrop.classList.remove('hidden');
      }
    }
  </script>
</body>
</html>
