<?php
/** 服务器错误页面：不依赖数据库和登录状态 */
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>服务器错误 · Eira</title>
  <link rel="stylesheet" href="/assets/admin.css" />
</head>
<body class="bg-[#FAFAFA] text-zinc-900 font-sans antialiased min-h-screen flex items-center justify-center px-4">
  <div class="w-full max-w-sm bg-white rounded-2xl border border-[#EAEAEA] p-8 text-center">
    <div class="mx-auto w-10 h-10 rounded-xl bg-zinc-900 text-white flex items-center justify-center text-sm font-semibold">E</div>
    <h1 class="mt-5 text-lg font-semibold tracking-tight">服务器错误</h1>
    <p class="mt-2 text-xs text-zinc-500 leading-relaxed">页面暂时无法显示，详细信息已记录到 storage/logs/php-error.log。</p>
    <a href="/" class="mt-6 inline-flex h-9 px-4 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-medium items-center transition">返回首页</a>
  </div>
</body>
</html>
