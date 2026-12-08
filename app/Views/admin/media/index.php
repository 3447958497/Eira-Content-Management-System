<?php
/**
 * 附件库。$attachments 为全部附件（按 id 倒序），每项附带 url（前台访问地址）；$accept 为文件选择框可接受的类型
 */
$layout = 'admin/layout';
$nav = 'media';
$pageTitle = '附件库';
$pageSubtitle = '已托管 ' . count($attachments) . ' 个媒体资源';
$pageActions = '<button type="button" onclick="document.getElementById(\'media-upload-input\').click()" class="flex items-center justify-center h-9 px-4 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-medium transition">+ 上传附件</button>';
?>
<div class="bg-white p-4 sm:p-6 rounded-2xl border border-[#EAEAEA] space-y-4">
  <div class="text-xs text-zinc-500">点击“复制外链”即可在 Markdown 文章中引用图片或附件。</div>

  <?php if ($attachments === []): ?>
    <div class="py-14 text-center text-xs text-zinc-400">附件库还是空的，点击“+ 上传附件”上传第一个文件。</div>
  <?php else: ?>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
      <?php foreach ($attachments as $item): ?>
        <?php
        $isImage = str_starts_with((string) $item['mime_type'], 'image/');
        // 地址先转成脚本字符串再输出到属性中，避免引号破坏事件代码
        $copyCall = 'copyText(' . json_encode((string) $item['url']) . ', "外链地址已复制到剪贴板")';
        ?>
        <div class="rounded-xl border border-[#EAEAEA] bg-[#FAFAFA] overflow-hidden flex flex-col justify-between">
          <div class="aspect-video bg-white border-b border-[#EAEAEA] flex items-center justify-center overflow-hidden">
            <?php if ($isImage): ?>
              <?php
              // 优先使用缩略图（thumb- 前缀），不存在则回退原图
              $pathParts = explode('/', (string) $item['path']);
              $thumbFilename = 'thumb-' . end($pathParts);
              $thumbUrl = preg_replace('#/[^/]+$#', '/' . $thumbFilename, (string) $item['url']);
              ?>
              <img src="<?= e($thumbUrl) ?>" alt="<?= e($item['filename']) ?>" loading="lazy" class="w-full h-full object-cover" />
            <?php else: ?>
              <span class="text-[11px] font-mono text-zinc-400 px-2.5 py-1 rounded bg-[#FAFAFA] border border-[#EAEAEA]"><?= e($item['mime_type']) ?></span>
            <?php endif; ?>
          </div>
          <div class="p-3 space-y-2">
            <div class="text-xs font-medium text-zinc-900 truncate" title="<?= e($item['filename']) ?>"><?= e($item['filename']) ?></div>
            <div class="flex items-center justify-between text-[10px] text-zinc-400 font-mono">
              <span><?= e(eira_size((int) $item['size'])) ?></span>
              <span><?= e(date('m-d', (int) $item['created_at'])) ?></span>
            </div>
            <div class="pt-2 border-t border-[#EAEAEA] flex items-center justify-between gap-1">
              <button type="button" onclick="<?= e($copyCall) ?>" class="h-7 px-2 rounded-lg bg-white border border-[#EAEAEA] text-[11px] font-medium text-zinc-800">复制外链</button>
              <form method="post" action="/admin/media/<?= (int) $item['id'] ?>/delete" onsubmit="return confirm('确定删除这个附件？删除后无法恢复。')" class="shrink-0">
                <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
                <input type="hidden" name="back" value="/admin/media" />
                <button type="submit" class="flex items-center justify-center h-7 px-1.5 text-[11px] text-zinc-400 hover:text-rose-600">删除</button>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <!-- 分页导航 -->
  <?= $pager->toHtml('/admin/media') ?>
</div>

<!-- 上传表单：文件选择框不显示，选中文件后自动提交 -->
<form method="post" action="/admin/media/upload" enctype="multipart/form-data">
  <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
  <input type="hidden" name="back" value="/admin/media" />
  <input id="media-upload-input" type="file" name="files[]" multiple accept="<?= e($accept) ?>" class="sr-only" onchange="if (this.files.length > 0) { this.form.submit(); }" />
</form>
