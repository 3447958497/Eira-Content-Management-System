<?php
/** 前台占位首页，默认主题完成后会被替换 */
$siteTitle = Eira\Models\Setting::get('site_title');
$siteSubtitle = Eira\Models\Setting::get('site_subtitle');
$description = Eira\Models\Setting::get('description');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($siteTitle) ?> · <?= e($siteSubtitle) ?></title>
  <meta name="description" content="<?= e($description) ?>" />
  <link rel="stylesheet" href="/assets/admin.css" />
</head>
<body class="bg-white text-zinc-900 font-sans antialiased min-h-screen flex flex-col">
  <main class="flex-1 w-full max-w-[720px] mx-auto px-4 sm:px-6 py-12 sm:py-20">
    <div class="w-10 h-10 rounded-xl bg-zinc-900 text-white flex items-center justify-center text-sm font-semibold">E</div>
    <h1 class="mt-6 text-2xl sm:text-3xl font-semibold tracking-tight"><?= e($siteTitle) ?></h1>
    <p class="mt-3 text-sm text-zinc-500"><?= e($siteSubtitle) ?></p>
    <p class="mt-6 text-sm text-zinc-700 leading-relaxed"><?= e($description) ?></p>
    <p class="mt-10 text-xs text-zinc-400">默认主题正在开发中，稍后回来查看。</p>
  </main>
  <footer class="border-t border-[#EAEAEA]">
    <div class="max-w-[720px] mx-auto px-4 sm:px-6 py-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-zinc-400">
      <div>© <?= e(date('Y')) ?> <?= e($siteTitle) ?></div>
      <div class="font-mono text-[11px]">由 Eira 驱动</div>
    </div>
  </footer>
</body>
</html>
