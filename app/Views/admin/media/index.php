<?php
/**
 * 附件库。$attachments 为当前页附件，每项附带 url（前台访问地址）；$accept 为文件选择框可接受的类型
 * $mediaSettings 为附件库设置
 */
$layout = 'admin/layout';
$nav = 'media';
$pageTitle = '附件库';
$pageSubtitle = '已托管 ' . count($attachments) . ' 个媒体资源';
$pageActions = '<button type="button" onclick="document.getElementById(\'media-upload-input\').click()" class="flex items-center justify-center h-9 px-4 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-medium transition">+ 上传附件</button>';
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
  <!-- 左侧：附件列表 -->
  <div class="lg:col-span-2 space-y-4">
    <div class="bg-white p-4 sm:p-6 rounded-2xl border border-[#EAEAEA] space-y-4">
      <div class="text-xs text-zinc-500">点击缩略图可预览大图。勾选附件后可批量操作。</div>

      <?php if ($attachments === []): ?>
        <div class="py-14 text-center text-xs text-zinc-400">附件库还是空的，点击"+ 上传附件"上传第一个文件。</div>
      <?php else: ?>
        <!-- 批量操作工具栏（浅色轻量风格） -->
        <div id="bulk-toolbar" class="flex items-center justify-between gap-3 px-3 py-2 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs">
          <div class="flex items-center gap-3 shrink-0">
            <span id="bulk-count" class="font-medium text-zinc-600">已选 0 项</span>
            <span class="text-zinc-300">|</span>
            <label class="flex items-center gap-1.5 cursor-pointer text-zinc-500 hover:text-zinc-900">
              <input type="checkbox" id="media-select-all" onchange="toggleSelectAll(this)" class="w-3.5 h-3.5 rounded border-zinc-300 text-zinc-900 focus:ring-0" />
              全选
            </label>
            <button type="button" onclick="invertSelection()" class="text-zinc-400 hover:text-zinc-700">反选</button>
          </div>
          <div class="flex items-center gap-2 flex-wrap justify-end">
            <button type="button" onclick="copySelectedUrls()" class="h-7 px-2.5 rounded-lg bg-white border border-[#EAEAEA] text-[11px] font-medium text-zinc-700 hover:border-zinc-400 transition">复制外链</button>
            <form method="post" action="/admin/media/batch-compress" onsubmit="return confirm('确定压缩选中的图片？超限图片将等比缩小。')" class="shrink-0">
              <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
              <div class="bulk-ids-container"></div>
              <button type="submit" class="h-7 px-2.5 rounded-lg bg-blue-50 text-blue-600 border border-blue-100 text-[11px] font-medium hover:bg-blue-100 transition">压缩图片</button>
            </form>
            <form method="post" action="/admin/media/batch-convert-webp" onsubmit="return confirm('确定将选中的 JPG/PNG 转为 WebP？原文件将被替换。')" class="shrink-0">
              <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
              <div class="bulk-ids-container"></div>
              <button type="submit" class="h-7 px-2.5 rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 text-[11px] font-medium hover:bg-emerald-100 transition">转 WebP</button>
            </form>
            <form method="post" action="/admin/media/batch-delete" onsubmit="return confirm('确定删除选中的附件？删除后无法恢复。')" class="shrink-0">
              <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
              <div class="bulk-ids-container"></div>
              <button type="submit" class="h-7 px-2.5 rounded-lg bg-rose-50 text-rose-600 border border-rose-100 text-[11px] font-medium hover:bg-rose-100 transition">删除</button>
            </form>
          </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3">
          <?php foreach ($attachments as $item): ?>
            <?php
            $mime = (string) $item['mime_type'];
            $isImage = str_starts_with($mime, 'image/');
            $isVideo = str_starts_with($mime, 'video/');
            $isAudio = str_starts_with($mime, 'audio/');
            $copyCall = 'copyText(' . json_encode((string) $item['url']) . ', "外链地址已复制到剪贴板")';
            $pathParts = explode('/', (string) $item['path']);
            $thumbFilename = 'thumb-' . end($pathParts);
            $thumbUrl = preg_replace('#/[^/]+$#', '/' . $thumbFilename, (string) $item['url']);
            $lbData = [
              'id' => (int) $item['id'],
              'url' => (string) $item['url'],
              'type' => $isImage ? 'image' : ($isVideo ? 'video' : ($isAudio ? 'audio' : 'file')),
              'filename' => (string) $item['filename'],
              'size' => eira_size((int) $item['size']),
            ];
            ?>
            <div class="relative group rounded-xl border border-[#EAEAEA] bg-[#FAFAFA] overflow-hidden flex flex-col justify-between attachment-card" data-id="<?= (int) $item['id'] ?>">
              <label class="absolute top-1.5 left-1.5 z-10 w-4 h-4 bg-white rounded shadow-sm flex items-center justify-center cursor-pointer">
                <input type="checkbox" class="attachment-checkbox w-3 h-3 rounded border-zinc-300 text-zinc-900 focus:ring-0" value="<?= (int) $item['id'] ?>" onchange="updateBulkToolbar()" />
              </label>

              <div class="aspect-video bg-zinc-900 border-b border-[#EAEAEA] flex items-center justify-center overflow-hidden cursor-pointer" onclick='openLightbox(<?= json_encode($lbData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>)'>
                <?php if ($isImage): ?>
                  <img src="<?= e($thumbUrl) ?>" data-original="<?= e($item['url']) ?>" alt="<?= e($item['filename']) ?>" loading="lazy" class="w-full h-full object-cover" />
                <?php elseif ($isVideo): ?>
                  <video src="<?= e($item['url']) ?>" preload="metadata" class="w-full h-full object-contain" muted></video>
                <?php elseif ($isAudio): ?>
                  <div class="text-center p-3">
                    <svg class="w-8 h-8 mx-auto text-zinc-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19V6l12-3v13M9 19c0 1.66-1.34 3-3 3s-3-1.34-3-3 1.34-3 3-3 3 1.34 3 3zm12-3c0 1.66-1.34 3-3 3s-3-1.34-3-3 1.34-3 3-3 3 1.34 3 3z"/></svg>
                    <div class="text-[10px] text-zinc-500 mt-1 truncate px-2">音频</div>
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
  </div>

  <!-- 右侧：附件库独立设置面板 -->
  <div class="space-y-4">
    <form method="post" action="/admin/media/settings" class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EAEAEA] space-y-4">
      <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
      <input type="hidden" name="back" value="/admin/media" />

      <div>
        <h3 class="text-sm font-semibold text-zinc-900">附件库设置</h3>
        <p class="text-[11px] text-zinc-400 mt-0.5">独立于系统设置，仅影响附件库</p>
      </div>

      <!-- 允许的扩展名（自定义输入） -->
      <div>
        <label class="block text-xs font-medium text-zinc-700 mb-1.5">允许上传的扩展名（逗号分隔）</label>
        <input type="text" name="allowed_extensions" value="<?= e((string) ($mediaSettings['allowed_extensions'] ?? 'jpg,jpeg,png,gif,webp,pdf,mp3,mp4,zip,doc,docx')) ?>" placeholder="jpg,png,gif,webp,pdf,mp4" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-900 focus:outline-none focus:border-zinc-400" />
        <p class="text-[10px] text-zinc-400 mt-1">例如：jpg,png,gif,webp,pdf,mp3,mp4,zip</p>
      </div>

      <!-- 大小限制 -->
      <div>
        <label class="block text-xs font-medium text-zinc-700 mb-1.5">单文件大小上限（MB）</label>
        <input type="number" name="max_size_mb" min="1" max="500" value="<?= (int) ($mediaSettings['max_size_mb'] ?? 20) ?>" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-900 focus:outline-none focus:border-zinc-400" />
        <p class="text-[10px] text-zinc-400 mt-1">与 PHP 服务器上传限制两者取小</p>
      </div>

      <!-- 图片压缩 -->
      <div>
        <label class="block text-xs font-medium text-zinc-700 mb-1.5">图片最大宽度（px）</label>
        <input type="number" name="image_max_width" min="100" max="10000" step="100" value="<?= (int) ($mediaSettings['image_max_width'] ?? 1920) ?>" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-900 focus:outline-none focus:border-zinc-400" />
        <p class="text-[10px] text-zinc-400 mt-1">超过此宽度的图片批量压缩时将等比缩小</p>
      </div>

      <!-- 转 WebP -->
      <label class="flex items-center gap-2 text-xs text-zinc-600">
        <input type="checkbox" name="convert_webp" value="1" <?= !empty($mediaSettings['convert_webp']) ? 'checked' : '' ?> class="rounded border-[#EAEAEA]" />
        上传时将 JPG/PNG 转为 WebP
      </label>

      <!-- 命名规则 -->
      <div>
        <label class="block text-xs font-medium text-zinc-700 mb-1.5">文件命名规则</label>
        <select name="naming_rule" id="naming-rule-select" onchange="toggleNamingTemplate()" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-900 focus:outline-none focus:border-zinc-400">
          <option value="hash" <?= ($mediaSettings['naming_rule'] ?? 'hash') === 'hash' ? 'selected' : '' ?>>随机哈希（默认）</option>
          <option value="original" <?= ($mediaSettings['naming_rule'] ?? '') === 'original' ? 'selected' : '' ?>>保留原文件名</option>
          <option value="date" <?= ($mediaSettings['naming_rule'] ?? '') === 'date' ? 'selected' : '' ?>>按日期路径</option>
          <option value="custom" <?= ($mediaSettings['naming_rule'] ?? '') === 'custom' ? 'selected' : '' ?>>自定义模板</option>
        </select>
      </div>

      <!-- 自定义命名模板（仅当规则为 custom 时显示） -->
      <div id="naming-template-wrap" class="hidden">
        <label class="block text-xs font-medium text-zinc-700 mb-1.5">自定义模板</label>
        <input type="text" name="naming_template" value="<?= e((string) ($mediaSettings['naming_template'] ?? '{y}/{m}/{rand}')) ?>" placeholder="{y}/{m}/{rand}" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-900 font-mono focus:outline-none focus:border-zinc-400" />
        <p class="text-[10px] text-zinc-400 mt-1 leading-relaxed">
          可用占位符：<code>{y}</code>年 <code>{m}</code>月 <code>{d}</code>日 <code>{time}</code>时间戳 <code>{rand}</code>随机串 <code>{original}</code>原文件名<br />
          例：<code>{y}/{m}/{original}-{time}</code>
        </p>
      </div>

      <button type="submit" class="w-full h-9 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-medium transition">保存附件库设置</button>
    </form>
  </div>
</div>

<!-- 上传表单 -->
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

<!-- 灯箱预览 -->
<div id="lightbox" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center" onclick="closeLightboxOnBg(event)">
  <!-- 关闭按钮（白底圆形，醒目） -->
  <button type="button" onclick="closeLightbox()" class="absolute top-4 right-4 w-10 h-10 bg-white rounded-full shadow-lg flex items-center justify-center text-zinc-700 hover:bg-zinc-100 hover:text-zinc-900 transition z-20">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
  </button>

  <!-- 左右切换（白底圆形按钮） -->
  <button type="button" id="lightbox-prev" onclick="navLightbox(-1)" class="absolute left-4 top-1/2 -translate-y-1/2 w-11 h-11 bg-white rounded-full shadow-lg flex items-center justify-center text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 transition z-20">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
  </button>
  <button type="button" id="lightbox-next" onclick="navLightbox(1)" class="absolute right-4 top-1/2 -translate-y-1/2 w-11 h-11 bg-white rounded-full shadow-lg flex items-center justify-center text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 transition z-20">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
  </button>

  <!-- 预览内容区：图片留白圆角，不直接扑脸上 -->
  <div class="flex flex-col items-center gap-4 px-16 max-h-full" onclick="event.stopPropagation()">
    <div id="lightbox-content" class="flex items-center justify-center" style="max-height:82vh;">
      <!-- 动态填充 -->
    </div>
    <!-- 底部信息栏（半透明黑底白字） -->
    <div class="bg-black/60 rounded-xl px-4 py-2 text-center space-y-0.5">
      <div id="lightbox-filename" class="text-white text-xs font-medium truncate max-w-md"></div>
      <div id="lightbox-size" class="text-white/50 text-[10px]"></div>
    </div>
  </div>
</div>

<script>
function toggleNamingTemplate() {
  const rule = document.getElementById('naming-rule-select').value;
  document.getElementById('naming-template-wrap').classList.toggle('hidden', rule !== 'custom');
}
// 页面加载时初始化
toggleNamingTemplate();

function showUploadOverlay(fileCount) {
  const overlay = document.getElementById('upload-overlay');
  document.getElementById('upload-overlay-text').textContent = '正在上传 ' + fileCount + ' 个文件，请稍候…';
  overlay.classList.remove('hidden');
}

// ===== 批量操作 =====
function getSelectedIds() {
  return Array.from(document.querySelectorAll('.attachment-checkbox:checked')).map(cb => parseInt(cb.value, 10));
}

function updateBulkToolbar() {
  const ids = getSelectedIds();
  const toolbar = document.getElementById('bulk-toolbar');
  const count = document.getElementById('bulk-count');
  const containers = document.querySelectorAll('.bulk-ids-container');

  if (ids.length > 0) {
    toolbar.classList.remove('hidden');
    toolbar.classList.add('flex');
    count.textContent = '已选 ' + ids.length + ' 项';
    containers.forEach(c => { c.innerHTML = ids.map(id => '<input type="hidden" name="ids[]" value="' + id + '" />').join(''); });
  } else {
    count.textContent = '勾选后可批量操作';
    containers.forEach(c => { c.innerHTML = ''; });
  }
}

function toggleSelectAll(master) {
  document.querySelectorAll('.attachment-checkbox').forEach(cb => { cb.checked = master.checked; });
  updateBulkToolbar();
}

function invertSelection() {
  document.querySelectorAll('.attachment-checkbox').forEach(cb => { cb.checked = !cb.checked; });
  updateBulkToolbar();
}

function copySelectedUrls() {
  const cards = document.querySelectorAll('.attachment-card');
  const urls = [];
  getSelectedIds().forEach(id => {
    const card = document.querySelector('.attachment-card[data-id="' + id + '"]');
    if (card) {
      const img = card.querySelector('img');
      const video = card.querySelector('video');
      if (img) urls.push(img.src);
      else if (video) urls.push(video.src);
    }
  });
  if (urls.length === 0) {
    copyText('', '没有可复制的外链');
    return;
  }
  copyText(urls.join('\n'), '已复制 ' + urls.length + ' 个外链');
}

// ===== 灯箱（重做版） =====
let lightboxItems = [];
let lightboxIndex = 0;

function openLightbox(data) {
  lightboxItems = [];
  document.querySelectorAll('.attachment-card').forEach((card) => {
    const img = card.querySelector('img');
    const video = card.querySelector('video');
    const filename = card.querySelector('.text-xs.font-medium').textContent;
    const sizeText = card.querySelector('.font-mono span').textContent;
    if (img) {
      const original = img.getAttribute('data-original') || img.src;
      lightboxItems.push({ type: 'image', url: original, filename: filename, size: sizeText });
    } else if (video) {
      lightboxItems.push({ type: 'video', url: video.src, filename: filename, size: sizeText });
    } else {
      lightboxItems.push({ type: 'file', url: '', filename: filename, size: sizeText });
    }
  });

  lightboxIndex = lightboxItems.findIndex(item => item.filename === data.filename);
  if (lightboxIndex < 0) lightboxIndex = 0;

  renderLightbox();
  document.getElementById('lightbox').classList.remove('hidden');
  document.body.style.overflow = 'hidden';
}

function renderLightbox() {
  const item = lightboxItems[lightboxIndex];
  const content = document.getElementById('lightbox-content');
  document.getElementById('lightbox-filename').textContent = item.filename;
  document.getElementById('lightbox-size').textContent = item.size;

  if (item.type === 'image') {
    content.innerHTML = '<img src="' + item.url + '" style="max-width:100%; max-height:82vh; width:auto; height:auto; object-contain; border-radius:0.75rem; box-shadow:0 25px 50px -12px rgba(0,0,0,0.5);" />';
  } else if (item.type === 'video') {
    content.innerHTML = '<video src="' + item.url + '" controls autoplay style="max-width:100%; max-height:82vh;" class="w-full"></video>';
  } else {
    content.innerHTML = '<div class="text-white/60 text-sm text-center p-8">此类型不支持预览<br><a href="' + item.url + '" target="_blank" class="text-white underline mt-2 inline-block">在新窗口打开</a></div>';
  }

  document.getElementById('lightbox-prev').style.visibility = lightboxItems.length > 1 ? 'visible' : 'hidden';
  document.getElementById('lightbox-next').style.visibility = lightboxItems.length > 1 ? 'visible' : 'hidden';
}

function navLightbox(dir) {
  lightboxIndex = (lightboxIndex + dir + lightboxItems.length) % lightboxItems.length;
  renderLightbox();
}

function closeLightbox() {
  document.getElementById('lightbox').classList.add('hidden');
  document.body.style.overflow = '';
}

function closeLightboxOnBg(e) {
  if (e.target === document.getElementById('lightbox')) {
    closeLightbox();
  }
}

document.addEventListener('keydown', function(e) {
  if (document.getElementById('lightbox').classList.contains('hidden')) return;
  if (e.key === 'Escape') closeLightbox();
  if (e.key === 'ArrowLeft') navLightbox(-1);
  if (e.key === 'ArrowRight') navLightbox(1);
});
</script>
