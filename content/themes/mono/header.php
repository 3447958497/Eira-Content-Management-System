<?php
/**
 * 公共页头：顶栏（站点名、导航、搜索按钮）与可展开搜索栏。
 *
 * 模板约定：本片段由各页面通过 `View::fetch('theme/header', ...)` 引入。
 * 约定可用的页面变量：
 *   - $pageTitle：当前页面标题（用于 <title>，可空）
 *   - $currentNav：当前导航项标识（home/archives/links/about，用于高亮）
 *   - $q：搜索关键词（GET 参数 ?q=，可空）
 *   - $csrf：由 View::share() 注入的 CSRF 令牌
 */

use Eira\Core\Auth;
use Eira\Core\Extension;
use Eira\Models\Setting;

$siteTitle = (string) Setting::get('site_title', 'Eira');
$siteSubtitle = (string) Setting::get('site_subtitle', '');
$description = (string) Setting::get('description', '');
$pageTitle = $pageTitle ?? '';
$currentNav = $currentNav ?? '';
$q = $q ?? '';

// 写死的四个导航项（任务约定）
$navItems = [
    ['url' => '/', 'label' => '首页', 'key' => 'home'],
    ['url' => '/archives', 'label' => '归档', 'key' => 'archives'],
    ['url' => '/links', 'label' => '友链', 'key' => 'links'],
    ['url' => '/about', 'label' => '关于', 'key' => 'about'],
];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($pageTitle !== '' ? $pageTitle . ' · ' . $siteTitle : $siteTitle . ($siteSubtitle !== '' ? ' · ' . $siteSubtitle : '')) ?></title>
  <meta name="description" content="<?= e($description !== '' ? $description : $siteSubtitle) ?>" />
  <meta property="og:title" content="<?= e($pageTitle !== '' ? $pageTitle : $siteTitle) ?>" />
  <meta property="og:description" content="<?= e($description !== '' ? $description : $siteSubtitle) ?>" />
  <meta property="og:type" content="website" />
  <link rel="alternate" type="application/rss+xml" title="<?= e($siteTitle) ?> RSS" href="/feed.xml" />
  <script>
    // 深色模式初始化（避免闪烁）
    (function() {
      const saved = localStorage.getItem('eira-theme');
      if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.documentElement.classList.add('dark');
      }
    })();
  </script>
  <!-- 引入 Tailwind CSS（沿用原型的 CDN 方式） -->
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Noto+Sans+SC:wght@400;500;600&display=swap" rel="stylesheet" />
  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          fontFamily: {
            sans: ['Inter', '"Noto Sans SC"', '-apple-system', 'BlinkMacSystemFont', 'sans-serif'],
            mono: ['ui-monospace', 'SFMono-Regular', 'Menlo', 'Monaco', 'Consolas', 'monospace']
          }
        }
      }
    };
  </script>
  <style>
    /* ============ 主题色板（集中维护，深浅两套） ============ */
    :root {
      --e-bg: #FFFFFF;
      --e-bg-soft: #FAFAFA;
      --e-card: #FFFFFF;
      --e-border: #EAEAEA;
      --e-text: #18181B;
      --e-text-dim: #71717A;
      --e-text-faint: #A1A1AA;
      --e-hover: #F4F4F5;
    }
    html.dark {
      --e-bg: #18181B;
      --e-bg-soft: #1F1F23;
      --e-card: #1F1F23;
      --e-border: #2E2E33;
      --e-text: #F4F4F5;
      --e-text-dim: #A1A1AA;
      --e-text-faint: #71717A;
      --e-hover: #27272A;
    }
    body { background: var(--e-bg); color: var(--e-text); }
    .e-bg { background-color: var(--e-bg); }
    .e-bg-soft { background-color: var(--e-bg-soft); }
    .e-card { background-color: var(--e-card); }
    .e-border { border-color: var(--e-border); }
    .e-text { color: var(--e-text); }
    .e-text-dim { color: var(--e-text-dim); }
    .e-text-faint { color: var(--e-text-faint); }
    .e-hover:hover { background-color: var(--e-hover); }

    /* 隐藏横向滚动条但保持顺滑触摸滚动 */
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    /* 细腻阅读选区配色 */
    ::selection { background-color: #18181B; color: #FFFFFF; }
    .dark ::selection { background-color: #FFFFFF; color: #18181B; }
    /* 代码块横向滚动，避免长代码撑破栏宽 */
    .prose-mono pre { overflow-x: auto; }

    /* ============ 深色模式集中覆盖 ============
       主题模板里大量使用 bg-white / bg-[#FAFAFA] / border-[#EAEAEA] 等
       Tailwind 类。这里统一用 html.dark 选择器覆盖这些类，
       后续新增组件无需单独写 dark: 前缀。 */
    html.dark body { background-color: #18181B; color: #F4F4F5; }
    html.dark .bg-white { background-color: #1F1F23 !important; }
    html.dark .bg-\[\#FAFAFA\] { background-color: #27272A !important; }
    html.dark .border-\[\#EAEAEA\] { border-color: #2E2E33 !important; }
    html.dark .divide-\[\#EAEAEA\] > * + * { border-color: #2E2E33 !important; }
    html.dark .text-zinc-900 { color: #F4F4F5 !important; }
    html.dark .text-zinc-800 { color: #E4E4E7 !important; }
    html.dark .text-zinc-700 { color: #D4D4D8 !important; }
    html.dark .text-zinc-600 { color: #A1A1AA !important; }
    html.dark .text-zinc-500 { color: #A1A1AA !important; }
    html.dark .text-zinc-400 { color: #71717A !important; }
    html.dark .text-zinc-300 { color: #52525B !important; }
    html.dark .placeholder\:text-zinc-400::placeholder { color: #52525B !important; }
    /* hover 态的白色背景在深色下适配 */
    html.dark .hover\:bg-\[\#FAFAFA\]:hover { background-color: #27272A !important; }
    /* 顶栏半透明背景 */
    html.dark header[class*="bg-white/"] { background-color: rgba(31, 31, 35, 0.95) !important; }
  </style>
</head>
<body class="bg-white text-zinc-900 dark:bg-[#18181B] dark:text-zinc-100 font-sans antialiased overflow-x-hidden min-h-screen flex flex-col">

  <!-- 全局极简顶栏 -->
  <header class="sticky top-0 z-30 bg-white/95 dark:bg-[#18181B]/95 backdrop-blur-md border-b border-[#EAEAEA] dark:border-zinc-800">
    <div class="max-w-[720px] mx-auto px-4 sm:px-6 h-14 sm:h-16 flex items-center justify-between gap-3">
      <!-- 左侧站点名称 + 移动端汉堡按钮 -->
      <div class="flex items-center gap-2 min-w-0">
        <button type="button" onclick="toggleMobileMenu()" aria-label="菜单" class="w-8 h-8 rounded-lg flex items-center justify-center text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition shrink-0 sm:hidden">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <a href="/" class="flex items-center gap-2 text-left group shrink-0">
          <span class="text-base sm:text-lg font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 group-hover:opacity-75 transition"><?= e($siteTitle) ?></span>
          <span class="text-xs font-mono text-zinc-400 hidden sm:inline">/ Mono</span>
        </a>
      </div>

      <!-- 右侧导航 + 深色模式 + 搜索按钮 -->
      <div class="flex items-center gap-1 sm:gap-2 min-w-0">
        <nav class="hidden sm:flex items-center gap-0.5 sm:gap-1 overflow-x-auto no-scrollbar">
          <?php foreach ($navItems as $item): ?>
            <?php $active = $currentNav === $item['key']; ?>
            <a href="<?= e($item['url']) ?>" class="h-8 px-2.5 sm:px-3 inline-flex items-center rounded-lg text-xs sm:text-[13px] transition whitespace-nowrap leading-none <?= $active ? 'text-zinc-900 dark:text-zinc-100 font-medium bg-zinc-100 dark:bg-zinc-800' : 'text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100 dark:hover:bg-zinc-800/60' ?>"><?= e($item['label']) ?></a>
          <?php endforeach; ?>
        </nav>

        <div class="h-3.5 w-[1px] bg-[#EAEAEA] dark:bg-zinc-800 mx-1 shrink-0"></div>

        <!-- 深色模式切换按钮 -->
        <button type="button" onclick="toggleDarkMode()" aria-label="切换深色模式" class="w-8 h-8 rounded-lg flex items-center justify-center text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition shrink-0">
          <svg class="w-4 h-4 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
          <svg class="w-4 h-4 hidden dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
        </button>

        <button type="button" onclick="toggleSearchBar()" aria-label="站内搜索" class="w-8 h-8 rounded-lg flex items-center justify-center text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition shrink-0">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        </button>

        <div class="h-3.5 w-[1px] bg-[#EAEAEA] dark:bg-zinc-800 mx-1 shrink-0"></div>

        <?php $authUser = Auth::user(); ?>
        <?php if ($authUser === null): ?>
          <!-- 未登录：显示登录 / 注册入口 -->
          <div class="flex items-center gap-1">
            <a href="/login" class="h-8 px-2.5 sm:px-3 inline-flex items-center rounded-lg text-xs sm:text-[13px] text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100 dark:hover:bg-zinc-800/60 transition whitespace-nowrap">登录</a>
            <a href="/register" class="h-8 px-2.5 sm:px-3 inline-flex items-center rounded-lg text-xs sm:text-[13px] bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900 hover:opacity-85 transition whitespace-nowrap font-medium">注册</a>
          </div>
        <?php else: ?>
          <!-- 已登录：头像下拉（个人资料 / 后台 / 退出） -->
          <div class="relative" id="user-menu-wrap">
            <button type="button" onclick="toggleUserMenu()" aria-label="用户菜单" class="w-8 h-8 rounded-full bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-900 flex items-center justify-center text-xs font-semibold transition hover:opacity-85 shrink-0">
              <?= e(mb_substr((string) ($authUser['display_name'] ?: $authUser['username']), 0, 1)) ?>
            </button>
            <div id="user-menu" class="hidden absolute right-0 top-10 w-44 bg-white dark:bg-[#1F1F23] border border-[#EAEAEA] dark:border-zinc-800 rounded-xl shadow-lg py-1.5 z-40">
              <div class="px-3 py-1.5 border-b border-[#EAEAEA] dark:border-zinc-800 mb-1">
                <div class="text-xs font-medium text-zinc-900 dark:text-zinc-100 truncate"><?= e($authUser['display_name'] ?: $authUser['username']) ?></div>
                <div class="text-[10px] text-zinc-400 font-mono">@<?= e($authUser['username']) ?></div>
              </div>
              <?php if (Auth::canPublish()): ?>
                <a href="/admin/posts" class="block px-3 py-1.5 text-xs text-zinc-600 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition">进入后台</a>
              <?php endif; ?>
              <a href="/admin/settings" class="block px-3 py-1.5 text-xs text-zinc-600 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition">个人资料</a>
              <a href="/logout" class="block px-3 py-1.5 text-xs text-rose-600 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition">退出登录</a>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- 移动端导航菜单（汉堡菜单展开） -->
    <div id="mobile-menu" class="hidden sm:hidden border-t border-[#EAEAEA] dark:border-zinc-800 bg-white dark:bg-[#18181B]">
      <nav class="max-w-[720px] mx-auto px-4 py-2 flex flex-col">
        <?php foreach ($navItems as $item): ?>
          <?php $active = $currentNav === $item['key']; ?>
          <a href="<?= e($item['url']) ?>" class="h-10 px-3 rounded-lg text-sm transition flex items-center <?= $active ? 'text-zinc-900 dark:text-zinc-100 font-medium bg-zinc-100 dark:bg-zinc-800' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100' ?>"><?= e($item['label']) ?></a>
        <?php endforeach; ?>
      </nav>
    </div>

    <!-- 可展开的轻量站内搜索条（GET 参数 ?q= 实现） -->
    <div id="search-bar-panel" class="<?= $q !== '' ? '' : 'hidden' ?> border-t border-[#EAEAEA] dark:border-zinc-800 bg-[#FAFAFA] dark:bg-zinc-900">
      <div class="max-w-[720px] mx-auto px-4 sm:px-6 py-2.5 flex items-center gap-2">
        <svg class="w-3.5 h-3.5 text-zinc-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <form method="get" action="/" class="flex-1 min-w-0 flex items-center gap-2">
          <input id="global-search-input" type="text" name="q" value="<?= e($q) ?>" placeholder="输入关键词实时筛选文章标题或摘要..." class="flex-1 min-w-0 bg-transparent text-xs sm:text-sm text-zinc-900 dark:text-zinc-100 placeholder:text-zinc-400 focus:outline-none" />
          <button type="submit" class="text-xs text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 px-1.5">搜索</button>
        </form>
        <button type="button" onclick="clearSearch()" class="text-xs text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 px-1.5">清空</button>
        <button type="button" onclick="toggleSearchBar(false)" class="text-xs text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 px-1.5">收起</button>
      </div>
    </div>
  </header>

  <!-- 主阅读内容容器（单栏居中） -->
  <main id="app-main" class="flex-1 w-full max-w-[720px] mx-auto px-4 sm:px-6 py-8 sm:py-12">

  <script>
    function toggleDarkMode() {
      const isDark = document.documentElement.classList.toggle('dark');
      localStorage.setItem('eira-theme', isDark ? 'dark' : 'light');
    }
    function toggleMobileMenu() {
      document.getElementById('mobile-menu').classList.toggle('hidden');
    }
    function toggleUserMenu() {
      document.getElementById('user-menu').classList.toggle('hidden');
    }
    // 点击用户菜单外部时收起
    document.addEventListener('click', function (event) {
      const wrap = document.getElementById('user-menu-wrap');
      if (wrap && !wrap.contains(event.target)) {
        document.getElementById('user-menu').classList.add('hidden');
      }
    });
  </script>
