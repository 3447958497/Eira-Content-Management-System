<?php
/**
 * 数据导入页
 */
$layout = 'admin/layout';
$nav = 'import';
$pageTitle = '数据导入';
$pageSubtitle = '从 Typecho/WordPress 导入文章';
?>
<div class="max-w-2xl space-y-5">
  <div class="bg-white p-5 rounded-2xl border border-[#EAEAEA] space-y-4 text-xs">
    <h3 class="font-semibold text-zinc-900">导入文章</h3>
    <p class="text-zinc-500 leading-relaxed">
      支持从 Typecho 或 WordPress 导出的 RSS/XML 文件（WXR 格式）导入文章。
      导入时会跳过已存在的文章（按标题匹配），不会重复导入。
    </p>

    <form method="post" action="/admin/import/upload" enctype="multipart/form-data" class="space-y-3">
      <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
      <input type="hidden" name="back" value="/admin/import" />
      <div>
        <label class="block font-medium text-zinc-700 mb-1.5">选择导出文件（.xml）</label>
        <input type="file" name="import_file" accept=".xml,.rss" required class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-700 text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-zinc-100 file:text-zinc-700 hover:file:bg-zinc-200 file:cursor-pointer" />
      </div>
      <button type="submit" class="flex items-center justify-center h-9 px-4 rounded-xl bg-zinc-900 text-white font-medium hover:bg-zinc-800">开始导入</button>
    </form>
  </div>

  <div class="bg-white p-5 rounded-2xl border border-[#EAEAEA] space-y-2 text-xs">
    <h3 class="font-semibold text-zinc-900">如何导出</h3>
    <div class="text-zinc-500 leading-relaxed space-y-1">
      <p><strong>Typecho</strong>：后台 → 管理 → 导出 → 下载 RSS 文件</p>
      <p><strong>WordPress</strong>：后台 → 工具 → 导出 → 所有内容 → 下载导出文件</p>
    </div>
  </div>
</div>
