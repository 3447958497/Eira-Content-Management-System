<?php
/**
 * 前台注册页（独立布局，不使用后台 layout）
 */
$pageTitle = '注册';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>注册 · Eira</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#FAFAFA] text-zinc-900 font-sans antialiased min-h-screen flex items-center justify-center px-4">
  <div class="w-full max-w-sm bg-white rounded-2xl border border-[#EAEAEA] p-8">
    <div class="text-center mb-6">
      <h1 class="text-lg font-semibold">注册</h1>
      <p class="text-xs text-zinc-500 mt-1">注册后可以发表评论</p>
    </div>

    <?php if (!empty($flash['error'])): ?>
      <div class="mb-4 p-3 rounded-xl bg-rose-50 text-rose-700 text-xs"><?= e($flash['error']) ?></div>
    <?php endif; ?>
    <?php if (!empty($flash['success'])): ?>
      <div class="mb-4 p-3 rounded-xl bg-emerald-50 text-emerald-700 text-xs"><?= e($flash['success']) ?></div>
    <?php endif; ?>

    <form method="post" action="/register" class="space-y-4">
      <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
      <div>
        <label class="block text-xs font-medium text-zinc-700 mb-1.5">用户名</label>
        <input name="username" type="text" required maxlength="20" pattern="[a-zA-Z0-9_]{3,20}" placeholder="3-20 位字母、数字或下划线" class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white" />
      </div>
      <div>
        <label class="block text-xs font-medium text-zinc-700 mb-1.5">邮箱</label>
        <input name="email" type="email" required maxlength="255" class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white" />
      </div>
      <div>
        <label class="block text-xs font-medium text-zinc-700 mb-1.5">密码</label>
        <input name="password" type="password" required minlength="8" autocomplete="new-password" class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white" />
      </div>
      <div>
        <label class="block text-xs font-medium text-zinc-700 mb-1.5">确认密码</label>
        <input name="password_confirm" type="password" required minlength="8" autocomplete="new-password" class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white" />
      </div>
      <button type="submit" class="w-full h-10 rounded-xl bg-zinc-900 text-white text-sm font-medium hover:bg-zinc-800 transition">注册</button>
    </form>

    <p class="mt-4 text-center text-xs text-zinc-500">
      已有账号？<a href="/login" class="text-zinc-900 font-medium hover:underline">直接登录</a>
    </p>
    <p class="mt-2 text-center text-xs">
      <a href="/" class="text-zinc-400 hover:text-zinc-600">返回首页</a>
    </p>
  </div>
</body>
</html>
