<?php
/** 控制台（后台首页）。后台各功能模块将在后续版本加入 */
?>
<div class="bg-white rounded-2xl border border-[#EAEAEA] p-6 sm:p-8 space-y-4">
  <div class="flex items-center gap-2.5">
    <span class="px-1.5 py-0.5 rounded text-[10px] font-medium bg-zinc-900 text-white">v<?= e(eira_version()) ?></span>
    <h2 class="text-sm font-semibold text-zinc-900">Eira 已安装成功</h2>
  </div>
  <p class="text-xs text-zinc-600 leading-relaxed">
    这是 Eira 的第一个可安装版本，目前包含安装向导、登录和后台框架。左侧菜单中标有"待开发"的功能模块会按阶段陆续加入。
  </p>
  <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 text-xs">
    <div class="p-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA]">
      <dt class="text-zinc-400">站点名称</dt>
      <dd class="mt-1.5 font-medium text-zinc-900"><?= e(Eira\Models\Setting::get('site_title')) ?></dd>
    </div>
    <div class="p-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA]">
      <dt class="text-zinc-400">数据库</dt>
      <dd class="mt-1.5 font-medium text-zinc-900"><?= e(strtoupper((string) Eira\Core\Config::get('db.driver'))) ?></dd>
    </div>
    <div class="p-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA]">
      <dt class="text-zinc-400">当前登录</dt>
      <dd class="mt-1.5 font-medium text-zinc-900"><?= e($authUser['username']) ?></dd>
    </div>
  </dl>
</div>
