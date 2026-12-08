<?php
/** 已安装提示页 */
$layout = 'install/layout';
$pageTitle = '安装完成';
?>
<div class="bg-white rounded-2xl border border-[#EAEAEA] p-8 text-center">
  <div class="mx-auto w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
  </div>
  <h1 class="mt-5 text-base font-semibold tracking-tight">Eira 已安装</h1>
  <p class="mt-2 text-xs text-zinc-500 leading-relaxed">如需重新安装，请先删除项目根目录下的 config.php 文件和 storage 目录下的数据库文件。</p>
  <div class="mt-6 flex justify-center gap-2">
    <a href="/admin/login" class="h-9 px-4 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-medium inline-flex items-center transition">进入后台</a>
    <a href="/" class="h-9 px-4 rounded-xl border border-[#EAEAEA] bg-white text-xs font-medium text-zinc-600 hover:text-zinc-900 inline-flex items-center transition">查看首页</a>
  </div>
</div>
