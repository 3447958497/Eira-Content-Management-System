<?php
/**
 * 安装向导首页。
 * $checks 环境检查结果；$passed 是否全部通过；$errors 错误信息；$values 表单的当前值
 */
$layout = 'install/layout';
$pageTitle = '安装 Eira';
?>
<div class="bg-white rounded-2xl border border-[#EAEAEA] overflow-hidden">
  <div class="px-5 py-4 border-b border-[#EAEAEA]">
    <h1 class="text-sm font-semibold">欢迎使用 Eira</h1>
    <p class="mt-0.5 text-[11px] text-zinc-400">几步设置之后，你就可以开始写作。</p>
  </div>

  <div class="p-5 space-y-5 text-xs">
    <div>
      <h2 class="font-semibold pb-2 border-b border-[#F1F5F9]">环境检查</h2>
      <ul class="mt-3 divide-y divide-[#F1F5F9]">
        <?php foreach ($checks as $check): ?>
          <li class="flex items-center justify-between gap-3 py-2">
            <span class="inline-flex items-center gap-2">
              <span class="w-1.5 h-1.5 rounded-full <?= $check['ok'] ? 'bg-emerald-500' : 'bg-rose-500' ?>"></span>
              <span class="text-zinc-700"><?= e($check['label']) ?></span>
            </span>
            <span class="text-zinc-400"><?= e($check['note']) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php if (!$passed): ?>
        <p class="mt-3 text-rose-600 leading-relaxed">以上标红的项目未通过，请先解决后再刷新本页。</p>
      <?php endif; ?>
    </div>

    <?php if ($errors): ?>
      <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 space-y-1">
        <?php foreach ($errors as $error): ?>
          <p><?= e($error) ?></p>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" action="install.php" class="space-y-5">
      <input type="hidden" name="_token" value="<?= e($csrf) ?>" />

      <div>
        <h2 class="font-semibold pb-2 border-b border-[#F1F5F9]">站点信息</h2>
        <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block font-medium text-zinc-700 mb-1.5" for="site_title">站点名称</label>
            <input id="site_title" name="site_title" type="text" value="<?= e($values['site_title']) ?>" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] focus:outline-none focus:bg-white focus:border-zinc-400" />
          </div>
          <div>
            <label class="block font-medium text-zinc-700 mb-1.5" for="site_subtitle">站点副标题</label>
            <input id="site_subtitle" name="site_subtitle" type="text" value="<?= e($values['site_subtitle']) ?>" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] focus:outline-none focus:bg-white focus:border-zinc-400" />
          </div>
        </div>
      </div>

      <div>
        <h2 class="font-semibold pb-2 border-b border-[#F1F5F9]">管理员账号</h2>
        <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block font-medium text-zinc-700 mb-1.5" for="username">用户名</label>
            <input id="username" name="username" type="text" value="<?= e($values['username']) ?>" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] focus:outline-none focus:bg-white focus:border-zinc-400" />
          </div>
          <div>
            <label class="block font-medium text-zinc-700 mb-1.5" for="email">邮箱</label>
            <input id="email" name="email" type="text" value="<?= e($values['email']) ?>" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] focus:outline-none focus:bg-white focus:border-zinc-400" />
          </div>
          <div>
            <label class="block font-medium text-zinc-700 mb-1.5" for="password">密码</label>
            <input id="password" name="password" type="password" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] focus:outline-none focus:bg-white focus:border-zinc-400" />
          </div>
          <div>
            <label class="block font-medium text-zinc-700 mb-1.5" for="password_confirm">确认密码</label>
            <input id="password_confirm" name="password_confirm" type="password" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] focus:outline-none focus:bg-white focus:border-zinc-400" />
          </div>
        </div>
      </div>

      <div>
        <h2 class="font-semibold pb-2 border-b border-[#F1F5F9]">数据库</h2>
        <div class="mt-3 space-y-4">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block font-medium text-zinc-700 mb-1.5" for="db_driver">数据库类型</label>
              <select id="db_driver" name="db_driver" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] focus:outline-none focus:bg-white">
                <option value="sqlite" <?= $values['db_driver'] === 'sqlite' ? 'selected' : '' ?>>SQLite（无需配置，推荐）</option>
                <option value="mysql" <?= $values['db_driver'] === 'mysql' ? 'selected' : '' ?>>MySQL</option>
              </select>
            </div>
            <div>
              <label class="block font-medium text-zinc-700 mb-1.5" for="table_prefix">数据表前缀</label>
              <input id="table_prefix" name="table_prefix" type="text" value="<?= e($values['table_prefix']) ?>" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] font-mono text-zinc-800 focus:outline-none focus:bg-white focus:border-zinc-400" />
            </div>
          </div>
          <div id="mysql-fields" class="grid grid-cols-1 sm:grid-cols-2 gap-4 <?= $values['db_driver'] === 'sqlite' ? 'hidden' : '' ?>">
            <div>
              <label class="block font-medium text-zinc-700 mb-1.5" for="db_host">主机地址</label>
              <input id="db_host" name="db_host" type="text" value="<?= e($values['db_host']) ?>" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] focus:outline-none focus:bg-white focus:border-zinc-400" />
            </div>
            <div>
              <label class="block font-medium text-zinc-700 mb-1.5" for="db_port">端口</label>
              <input id="db_port" name="db_port" type="text" value="<?= e($values['db_port']) ?>" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] font-mono text-zinc-800 focus:outline-none focus:bg-white focus:border-zinc-400" />
            </div>
            <div>
              <label class="block font-medium text-zinc-700 mb-1.5" for="db_name">数据库名</label>
              <input id="db_name" name="db_name" type="text" value="<?= e($values['db_name']) ?>" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] font-mono text-zinc-800 focus:outline-none focus:bg-white focus:border-zinc-400" />
            </div>
            <div>
              <label class="block font-medium text-zinc-700 mb-1.5" for="db_user">用户名</label>
              <input id="db_user" name="db_user" type="text" value="<?= e($values['db_user']) ?>" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] focus:outline-none focus:bg-white focus:border-zinc-400" />
            </div>
            <div class="sm:col-span-2">
              <label class="block font-medium text-zinc-700 mb-1.5" for="db_pass">密码</label>
              <input id="db_pass" name="db_pass" type="password" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] focus:outline-none focus:bg-white focus:border-zinc-400" />
            </div>
          </div>
        </div>
      </div>

      <div class="pt-3 border-t border-[#F1F5F9] flex justify-end">
        <button type="submit" <?= $passed ? '' : 'disabled' ?> class="h-9 px-5 rounded-xl bg-zinc-900 hover:bg-zinc-800 disabled:opacity-40 text-white font-medium transition">开始安装</button>
      </div>
    </form>
  </div>
</div>

<script>
  document.getElementById('db_driver').addEventListener('change', function () {
    document.getElementById('mysql-fields').classList.toggle('hidden', this.value !== 'mysql');
  });
</script>
