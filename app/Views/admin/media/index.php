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
  <div class="text-xs text-zinc-500">点击"复制外链"即可在 Markdown 文章中引用图片或附件。图片会自动生成缩略图，视频可直接预览。</div>

  <?php if ($attachments === []): ?>
    <div class="py-14 text-center text-xs text-zinc-400">附件库还是空的，点击"+ 上传附件"上传第一个文件。</div>
  <?php else: ?>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
      <?php foreach ($attachments as $item): ?>
        <?php
        $mime = (string) $item['mime_type'];
        $isImage = str_starts_with($mime, 'image/');
        $isVideo = str_starts_with($mime, 'video/');
        $isAudio = str_starts_with($mime, 'audio/');
        // 地址先转成脚本字符串再输出到属性中，避免引号破坏事件代码
        $copyCall = 'copyText(' . json_encode((string) $item['url']) . ', "外链地址已复制到剪贴板")';
        ?>
        <div class="rounded-xl border border-[#EAEAEA] bg-[#FAFAFA] overflow-hidden flex flex-col justify-between">
          <div class="aspect-video bg-zinc-900 border-b border-[#EAEAEA] flex items-center justify-center overflow-hidden">
            <?php if ($isImage): ?>
              <?php
              // 优先使用缩略图（thumb- 前缀），不存在则回退原图
              $pathParts = explode('/', (string) $item['path']);
              $thumbFilename = 'thumb-' . end($pathParts);
              $thumbUrl = preg_replace('#/[^/]+$#', '/' . $thumbFilename, (string) $item['url']);
              ?>
              <img src="<?= e($thumbUrl) ?>" alt="<?= e($item['filename']) ?>" loading="lazy" class="w-full h-full object-cover" />
            <?php elseif ($isVideo): ?>
              <video src="<?= e($item['url']) ?>" controls preload="metadata" class="w-full h-full object-contain"></video>
            <?php elseif ($isAudio): ?>
              <div class="text-center p-3">
                <svg class="w-8 h-8 mx-auto text-zinc-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19V6l12-3v13M9 19c0 1.66-1.34 3-3 3s-3-1.34-3-3 1.34-3 3-3 3 1.34 3 3zm12-3c0 1.66-1.34 3-3 3s-3-1.34-3-3 1.34-3 3-3 3 1.34 3 3z"/></svg>
                <div class="text-[10px] text-zinc-500 mt-1 truncate px-2">音频文件</div>
              </div>
            <?php else: ?>
              <div class="text-center p-3">
                <svg class="w-8 h-8 mx-auto text-zinc-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V7.414A2 2 0 0018.586 6L15 2.414A2 2 0 0013.586 2H7a2 2 0 00-2 2v16a2 2 0 002 2z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 2v4a2 2 0 002 2h4"/></svg>
                <div class="text-[10px] text-zinc-500 mt-1 truncate px-2"><?= e($item['mime_type']) ?></div>
              </div>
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

<!-- 上传表单：文件选择框不显示，选中文件后自动提交，带上传动画 -->
<form id="media-upload-form" method="post" action="/admin/media/upload" enctype="multipart/form-data">
  <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
  <input type="hidden" name="back" value="/admin/media" />
  <input id="media-upload-input" type="file" name="files[]" multiple accept="<?= e($accept) ?>" class="sr-only" onchange="if (this.files.length > 0) { showUploadOverlay(this.files.length); this.form.submit(); }" />
</form>

<!-- 上传中遮罩层 -->
<div id="upload-overlay" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center">
  <div class="bg-white rounded-2xl p-6 shadow-xl text-center space-y-3 max-w-xs w-full mx-4">
    <div class="mx-auto w-10 h-10 rounded-full border-2 border-zinc-900 border-t-transparent animate-spin"></div>
    <div class="text-sm font-medium text-zinc-900">正在上传文件…</div>
    <div class="text-xs text-zinc-500" id="upload-overlay-text">请稍候，上传完成后会自动刷新页面</div>
  </div>
</div>

<script>
function showUploadOverlay(fileCount) {
  const overlay = document.getElementById('upload-overlay');
  document.getElementById('upload-overlay-text').textContent = '正在上传 ' + fileCount + ' 个文件，请稍候…';
  overlay.classList.remove('hidden');
}
</script>
