<?php
/** 错误页面：不依赖数据库和登录状态。$title、$message 可由调用处提供 */
$title = $title ?? '页面不存在';
$message = $message ?? '你访问的页面不存在或已被移动。';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($title) ?> · Eira</title>
  <link rel="stylesheet" href="/assets/admin.css" />
</head>
<body class="bg-[#FAFAFA] text-zinc-900 font-sans antialiased min-h-screen flex items-center justify-center px-4">
  <div class="w-full max-w-sm bg-white rounded-2xl border border-[#EAEAEA] p-8 text-center">
    <div class="mx-auto w-10 h-10 rounded-xl bg-zinc-900 text-white flex items-center justify-center text-sm font-semibold">E</div>
    <h1 class="mt-5 text-lg font-semibold tracking-tight"><?= e($title) ?></h1>
    <p class="mt-2 text-xs text-zinc-500 leading-relaxed"><?= e($message) ?></p>
    <a href="/" class="mt-6 inline-flex h-9 px-4 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-medium items-center transition">返回首页</a>
  </div>
</body>
</html>
