<?php
/**
 * 前台登录页（独立布局，不使用后台 layout）
 */
$pageTitle = '登录';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>登录 · Eira</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#FAFAFA] text-zinc-900 font-sans antialiased min-h-screen flex items-center justify-center px-4">
  <div class="w-full max-w-sm bg-white rounded-2xl border border-[#EAEAEA] p-8">
    <div class="text-center mb-6">
      <h1 class="text-lg font-semibold">登录</h1>
      <p class="text-xs text-zinc-500 mt-1">登录后可以发表评论</p>
    </div>

    <?php if ($flash = \Eira\Core\Session::pullFlash('error')): ?>
      <div class="mb-4 p-3 rounded-xl bg-rose-50 text-rose-700 text-xs"><?= e($flash) ?></div>
    <?php endif; ?>
    <?php if ($flash = \Eira\Core\Session::pullFlash('success')): ?>
      <div class="mb-4 p-3 rounded-xl bg-emerald-50 text-emerald-700 text-xs"><?= e($flash) ?></div>
    <?php endif; ?>

    <form method="post" action="/login" class="space-y-4">
      <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
      <div>
        <label class="block text-xs font-medium text-zinc-700 mb-1.5">用户名或邮箱</label>
        <input name="login" type="text" required autocomplete="username" class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white" />
      </div>
      <div>
        <label class="block text-xs font-medium text-zinc-700 mb-1.5">密码</label>
        <input name="password" type="password" required autocomplete="current-password" class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white" />
      </div>
      <button type="submit" class="w-full h-10 rounded-xl bg-zinc-900 text-white text-sm font-medium hover:bg-zinc-800 transition">登录</button>
    </form>

    <p class="mt-4 text-center text-xs text-zinc-500">
      还没有账号？<a href="/register" class="text-zinc-900 font-medium hover:underline">立即注册</a>
    </p>
    <p class="mt-2 text-center text-xs">
      <a href="/" class="text-zinc-400 hover:text-zinc-600">返回首页</a>
    </p>
  </div>
</body>
</html>
