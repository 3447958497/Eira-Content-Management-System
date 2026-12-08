<?php
/**
 * 后台外层布局，结构沿用后台原型。
 * $content 页面内容；$pageTitle、$pageSubtitle 标题栏文字；$nav 当前所在的菜单项标识；
 * $pageActions 标题栏右侧的操作按钮（HTML）
 */
$roleLabels = ['admin' => '管理员 · Administrator', 'contributor' => '贡献者 · Contributor', 'subscriber' => '订阅者 · Subscriber'];
$currentRole = $authUser['role'] ?? 'admin';
// 角色白名单：哪些菜单项对哪些角色可见（默认对所有非订阅者角色可见，下方表逐条覆盖）
$navVisibility = [
    'dashboard' => ['admin'],
    'posts' => ['admin', 'contributor'],
    'write' => ['admin', 'contributor'],
    'pages' => ['admin'],
    'taxonomies' => ['admin'],
    'comments' => ['admin'],
    'links' => ['admin'],
    'media' => ['admin', 'contributor'],
    'themes' => ['admin'],
    'plugins' => ['admin'],
    'settings' => ['admin', 'contributor'],
    'users' => ['admin'],
    'import' => ['admin'],
];
$allNavGroups = [
    '概览' => [['dashboard', '控制台', '/admin']],
    '内容创作' => [['posts', '所有文章', '/admin/posts'], ['write', '撰写文章', '/admin/posts/write'], ['pages', '独立页面', '/admin/pages'], ['taxonomies', '分类与标签', '/admin/taxonomies']],
    '社区与资源' => [['comments', '评论管理', '/admin/comments'], ['links', '友链管理', '/admin/links'], ['media', '附件库', '/admin/media']],
    '外观与系统' => [['themes', '外观', '/admin/themes'], ['plugins', '插件管理', '/admin/plugins'], ['settings', '系统设置', '/admin/settings'], ['users', '用户管理', '/admin/users'], ['import', '数据导入', '/admin/import']],
];
// 按当前角色过滤：只保留可见项，整组为空的去掉
$navGroups = [];
foreach ($allNavGroups as $groupTitle => $items) {
    $visible = [];
    foreach ($items as $item) {
        [$id] = $item;
        $allowed = $navVisibility[$id] ?? ['admin', 'contributor'];
        if (in_array($currentRole, $allowed, true)) {
            $visible[] = $item;
        }
    }
    if ($visible !== []) {
        $navGroups[$groupTitle] = $visible;
    }
}
$pendingComments = Eira\Models\Comment::count(['status' => 'pending']);
$icons = [
    'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
    'posts' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
    'write' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>',
    'pages' => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
    'taxonomies' => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>',
    'comments' => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>',
    'links' => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
    'media' => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>',
    'themes' => '<path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>',
    'plugins' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
    'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
    'import' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
    'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.74"/>',
];
$displayName = $authUser['display_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($pageTitle) ?> · <?= e(Eira\Models\Setting::get('site_title')) ?></title>
  <meta name="csrf-token" content="<?= e($csrf) ?>" />
  <link rel="stylesheet" href="/assets/admin.css" />
  <style>
    /* 后台深色模式覆盖（集中式，避免逐组件打 dark: 前缀） */
    html.dark body { background: #18181B; color: #E4E4E7; }
    html.dark .bg-white { background-color: #27272A !important; }
    html.dark .bg-\[\#FAFAFA\] { background-color: #1F1F23 !important; }
    html.dark .bg-\[\#F5F5F5\] { background-color: #1F1F23 !important; }
    html.dark .border-\[\#EAEAEA\] { border-color: #3F3F46 !important; }
    html.dark .border-\[\#EAEAEA\] { border-color: #3F3F46 !important; }
    html.dark .text-zinc-900 { color: #E4E4E7 !important; }
    html.dark .text-zinc-800 { color: #D4D4D8 !important; }
    html.dark .text-zinc-700 { color: #C4C4C8 !important; }
    html.dark .text-zinc-600 { color: #A1A1AA !important; }
    html.dark .text-zinc-500 { color: #8E8E93 !important; }
    html.dark .text-zinc-400 { color: #71717A !important; }
    html.dark input, html.dark select, html.dark textarea { background-color: #27272A !important; border-color: #3F3F46 !important; color: #E4E4E7 !important; }
    html.dark .hover\:bg-zinc-100:hover { background-color: #3F3F46 !important; }
    html.dark .hover\:bg-zinc-50:hover { background-color: #27272A !important; }
    html.dark .bg-white\/95 { background-color: #27272A !important; }
  </style>
  <script>
    // 后台黑白模式偏好初始化
    (function() {
      var saved = localStorage.getItem('eira-admin-theme') || 'light';
      if (saved === 'dark') {
        document.documentElement.classList.add('dark');
      }
    })();
  </script>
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
                <a href="<?= e($url) ?>" class="w-full h-9 flex items-center justify-between px-3 rounded-xl text-xs font-medium transition border <?= $active ? 'bg-[#FAFAFA] text-zinc-900 border-[#EAEAEA]' : 'text-zinc-500 hover:text-zinc-900 hover:bg-zinc-50 border-transparent' ?>">
                  <span class="flex items-center gap-2.5">
                    <span class="<?= $active ? 'text-zinc-900' : 'text-zinc-400' ?>"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><?= $icons[$id] ?></svg></span>
                    <span><?= e($label) ?></span>
                  </span>
                  <?php if ($id === 'comments' && $pendingComments > 0): ?>
                    <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded-full bg-amber-50 text-amber-700 border border-amber-200/80 leading-none"><?= $pendingComments ?></span>
                  <?php endif; ?>
                </a>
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
          <div class="flex items-center gap-1 shrink-0">
            <button type="button" onclick="toggleAdminTheme()" title="切换黑白模式" class="w-7 h-7 rounded-lg flex items-center justify-center text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100">
              <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
            </button>
            <a href="/admin/logout" title="退出登录" class="w-7 h-7 rounded-lg flex items-center justify-center text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100">
              <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            </a>
          </div>
        </div>
      </div>
    </aside>

    <main class="flex-1 lg:pl-60 min-w-0 flex flex-col">
      <div class="hidden lg:flex bg-white border-b border-[#EAEAEA] px-8 h-16 items-center justify-between">
        <div class="flex items-center gap-3 min-w-0">
          <h1 class="text-lg font-semibold tracking-tight text-zinc-900"><?= e($pageTitle) ?></h1>
          <span class="text-xs text-zinc-400 truncate"><?= e($pageSubtitle ?? '') ?></span>
        </div>
        <div class="flex items-center gap-2.5 shrink-0">
          <?php if (!empty($pageActions)): ?>
            <div class="hidden sm:flex items-center gap-2.5"><?= $pageActions ?></div>
          <?php endif; ?>
          <a href="/" target="_blank" rel="noopener" class="flex items-center justify-center h-9 px-3.5 rounded-xl border border-[#EAEAEA] bg-white hover:bg-zinc-50 text-xs font-medium text-zinc-600 transition">查看站点</a>
        </div>
      </div>
      <?php if (!empty($pageActions)): ?>
        <div class="lg:hidden bg-white border-b border-[#EAEAEA] px-4 py-2.5 flex items-center justify-end gap-2">
          <div class="flex items-center gap-2"><?= $pageActions ?></div>
        </div>
      <?php endif; ?>
      <div class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-5 sm:py-8">
<?= $content ?>
      </div>
    </main>
  </div>

  <div id="toast-container" class="fixed bottom-5 right-4 left-4 sm:left-auto sm:right-5 z-[60] flex flex-col items-center sm:items-end gap-2 pointer-events-none"></div>

  <script>
    // 后台黑白模式切换
    function toggleAdminTheme() {
      var html = document.documentElement;
      var isDark = html.classList.toggle('dark');
      localStorage.setItem('eira-admin-theme', isDark ? 'dark' : 'light');
    }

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

    function showToast(msg, type) {
      var container = document.getElementById('toast-container');
      var el = document.createElement('div');
      el.className = 'pointer-events-auto bg-zinc-900 text-white text-xs font-medium px-4 py-2.5 rounded-xl shadow-lg border border-zinc-800 flex items-center gap-2 transition-all duration-200 translate-y-2 opacity-0 max-w-full';
      var dot = type === 'error' ? 'bg-rose-400' : 'bg-emerald-400';
      el.innerHTML = '<span class="w-1.5 h-1.5 rounded-full ' + dot + ' shrink-0"></span><span class="truncate"></span>';
      el.querySelector('span:last-child').textContent = msg;
      container.appendChild(el);
      requestAnimationFrame(function () { el.classList.remove('translate-y-2', 'opacity-0'); });
      setTimeout(function () {
        el.classList.add('opacity-0');
        setTimeout(function () { el.remove(); }, 220);
      }, 2400);
    }

    // 把文本复制到剪贴板
    function copyText(text, doneMsg) {
      var fallback = function () {
        var input = document.createElement('textarea');
        input.value = text;
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        input.remove();
        showToast(doneMsg || '已复制到剪贴板');
      };
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(function () { showToast(doneMsg || '已复制到剪贴板'); }, fallback);
      } else {
        fallback();
      }
    }

    // 服务器传来的一次性提示
<?php if (!empty($flash['success'])): ?>
    showToast(<?= json_encode((string) $flash['success'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
<?php endif; ?>
<?php if (!empty($flash['error'])): ?>
    showToast(<?= json_encode((string) $flash['error'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, 'error');
<?php endif; ?>
  </script>
</body>
</html>
