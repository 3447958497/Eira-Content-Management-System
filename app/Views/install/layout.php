<?php
/** 安装向导的外层页面。$pageTitle、$content 为必需变量 */
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($pageTitle) ?> · Eira</title>
  <link rel="stylesheet" href="/assets/admin.css" />
</head>
<body class="bg-[#FAFAFA] text-zinc-900 font-sans antialiased min-h-screen py-8 sm:py-12 px-4">
  <div class="max-w-2xl mx-auto space-y-5">
    <div class="flex items-center justify-center gap-2.5">
      <div class="w-8 h-8 rounded-lg bg-zinc-900 text-white flex items-center justify-center text-sm font-semibold">E</div>
      <div class="text-base font-semibold tracking-tight">Eira</div>
      <div class="text-[11px] text-zinc-400 font-mono mt-0.5">v<?= e(eira_version()) ?></div>
    </div>
    <p class="text-center text-xs text-zinc-400">雪落无声，文字有声。</p>

<?= $content ?>
  </div>
</body>
</html>
