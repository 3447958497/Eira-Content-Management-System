<?php
/** 后台登录页。$flash 为一次性提示 */
$flash = $flash ?? [];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>登录 · Eira</title>
  <link rel="stylesheet" href="/assets/admin.css" />
</head>
<body class="bg-[#FAFAFA] text-zinc-900 font-sans antialiased min-h-screen flex items-center justify-center px-4">
  <div class="w-full max-w-sm bg-white rounded-2xl border border-[#EAEAEA] p-8">
    <div class="text-center">
      <div class="mx-auto w-10 h-10 rounded-xl bg-zinc-900 text-white flex items-center justify-center text-sm font-semibold">E</div>
      <h1 class="mt-5 text-lg font-semibold tracking-tight">Eira</h1>
      <p class="mt-1 text-xs text-zinc-400">雪落无声，文字有声。</p>
    </div>

    <?php if (!empty($flash['error'])): ?>
      <p class="mt-5 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs leading-relaxed"><?= e($flash['error']) ?></p>
    <?php endif; ?>
    <?php if (!empty($flash['success'])): ?>
      <p class="mt-5 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs leading-relaxed"><?= e($flash['success']) ?></p>
    <?php endif; ?>

    <form method="post" action="/admin/login" class="mt-6 space-y-4 text-xs">
      <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
      <div>
        <label class="block font-medium text-zinc-700 mb-1.5" for="login">用户名或邮箱</label>
        <input id="login" name="login" type="text" value="<?= e($flash['old_login'] ?? '') ?>" required class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white focus:border-zinc-400" />
      </div>
      <div>
        <label class="block font-medium text-zinc-700 mb-1.5" for="password">密码</label>
        <input id="password" name="password" type="password" required class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white focus:border-zinc-400" />
      </div>
      <button type="submit" class="flex items-center justify-center w-full h-9 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-white font-medium transition">登录</button>
    </form>
  </div>
</body>
</html>
