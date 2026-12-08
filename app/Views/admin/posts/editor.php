<?php
/**
 * 文章编辑器（撰写与编辑共用）。
 * $post 正在编辑的文章，撰写新文章时为 null；$isNew 是否为新文章；$categories 全部分类；
 * $tagsText 标签，逗号分隔；$metaRows 自定义字段行（key、value）；$permalinkPrefix、$permalinkSuffix 别名前后的固定链接部分
 */
$layout = 'admin/layout';
$nav = $isNew ? 'write' : 'posts';
$pageTitle = $isNew ? '撰写文章' : '编辑文章';
$pageSubtitle = 'Markdown 与自定义字段编辑器';
// 标题栏按钮：桌面端返回列表，移动端提供返回与"属性设置"抽屉的入口
$pageActions = '<a href="/admin/posts" class="hidden lg:inline-flex h-9 px-3.5 rounded-xl border border-[#EAEAEA] bg-white hover:bg-zinc-50 text-xs font-medium text-zinc-600 transition items-center">返回列表</a>'
    . '<a href="/admin/posts" class="lg:hidden h-8 px-2.5 rounded-lg border border-[#EAEAEA] bg-[#FAFAFA] text-xs text-zinc-600 inline-flex items-center gap-1">← 返回</a>'
    . '<button type="button" onclick="togglePropsDrawer(true)" class="lg:hidden h-8 px-2.5 rounded-lg border border-[#EAEAEA] bg-white text-xs font-medium text-zinc-800 inline-flex items-center gap-1">属性设置</button>';

$postStatus = $post['status'] ?? 'published';
$postCategoryId = (int) ($post['category_id'] ?? 0);

// 自定义字段的一行：字段名与字段值，可整行移除
$customFieldRow = function (string $key, string $value): string {
    return '<div class="cf-row flex items-center gap-1.5">'
        . '<input type="text" name="cf_key[]" value="' . e($key) . '" placeholder="字段名" class="cf-key w-2/5 min-w-0 h-8 px-2.5 rounded-lg bg-[#FAFAFA] border border-[#EAEAEA] font-mono text-xs text-zinc-800 focus:outline-none focus:bg-white" />'
        . '<input type="text" name="cf_value[]" value="' . e($value) . '" placeholder="字段值" class="cf-val flex-1 min-w-0 h-8 px-2.5 rounded-lg bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-800 focus:outline-none focus:bg-white" />'
        . '<button type="button" onclick="this.parentElement.remove()" class="w-8 h-8 rounded-lg flex items-center justify-center text-zinc-400 hover:text-rose-600 shrink-0" aria-label="移除字段">×</button>'
        . '</div>';
};
?>
<form id="post-form" method="post" action="/admin/posts/store" onsubmit="return validatePostForm()">
  <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
  <input type="hidden" name="back" value="/admin/posts" />
  <?php if (!$isNew): ?>
  <input type="hidden" name="id" value="<?= e((int) $post['id']) ?>" />
  <?php endif; ?>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- 左侧主编辑区：桌面端占 8 列，移动端占满 -->
    <div class="lg:col-span-8 space-y-4 sm:space-y-5">
      <!-- 标题与固定链接别名 -->
      <div class="bg-white p-4 sm:p-6 rounded-2xl border border-[#EAEAEA] space-y-3">
        <input id="editor-title" name="title" type="text" value="<?= e($post['title'] ?? '') ?>" placeholder="在此输入文章标题..." class="w-full text-base sm:text-xl font-semibold text-zinc-900 placeholder:text-zinc-300 border-none focus:outline-none p-0 bg-transparent" />
        <div class="flex items-center gap-1.5 pt-2.5 border-t border-[#F1F5F9] text-xs text-zinc-400">
          <span class="shrink-0 font-mono text-[11px]"><?= e($permalinkPrefix) ?></span>
          <input id="editor-slug" name="slug" type="text" value="<?= e($post['slug'] ?? '') ?>" placeholder="post-url-slug" class="flex-1 min-w-0 h-8 px-2.5 rounded-lg bg-[#FAFAFA] border border-[#EAEAEA] font-mono text-zinc-700 focus:outline-none focus:border-zinc-400" />
          <span class="shrink-0 font-mono text-[11px]"><?= e($permalinkSuffix) ?></span>
        </div>
      </div>

      <!-- Markdown 编辑器 -->
      <div class="bg-white rounded-2xl border border-[#EAEAEA] overflow-hidden">
        <!-- 工具栏：移动端可横向滚动 -->
        <div class="px-3 sm:px-4 py-2 bg-[#FAFAFA] border-b border-[#EAEAEA] flex items-center justify-between gap-2">
          <div class="flex items-center gap-1 overflow-x-auto no-scrollbar py-0.5">
            <button type="button" onclick="insertMd('**加粗**')" class="flex items-center justify-center h-8 px-2.5 rounded-lg hover:bg-white text-xs font-semibold text-zinc-700 shrink-0">B</button>
            <button type="button" onclick="insertMd('*斜体*')" class="flex items-center justify-center h-8 px-2.5 rounded-lg hover:bg-white text-xs italic text-zinc-700 shrink-0">I</button>
            <button type="button" onclick="insertMd('### 小标题\n')" class="flex items-center justify-center h-8 px-2.5 rounded-lg hover:bg-white text-xs font-mono text-zinc-700 shrink-0">H3</button>
            <button type="button" onclick="insertMd('> 引用段落\n')" class="h-8 px-2.5 rounded-lg hover:bg-white text-xs text-zinc-700 shrink-0">引用</button>
            <button type="button" onclick="insertMd('```js\n// 代码块\n```\n')" class="flex items-center justify-center h-8 px-2.5 rounded-lg hover:bg-white text-xs font-mono text-zinc-700 shrink-0">代码</button>
            <button type="button" onclick="insertMd('[链接名称](https://)')" class="flex items-center justify-center h-8 px-2.5 rounded-lg hover:bg-white text-xs text-zinc-700 shrink-0">链接</button>
            <button type="button" onclick="insertMd('![图片描述](https://)')" class="flex items-center justify-center h-8 px-2.5 rounded-lg hover:bg-white text-xs text-zinc-700 shrink-0">图片</button>
            <button type="button" onclick="insertMd('- 列表项\n')" class="flex items-center justify-center h-8 px-2.5 rounded-lg hover:bg-white text-xs text-zinc-700 shrink-0">列表</button>
            <button type="button" onclick="insertMd('1. 有序列表\n')" class="flex items-center justify-center h-8 px-2.5 rounded-lg hover:bg-white text-xs text-zinc-700 shrink-0">1.</button>
            <button type="button" onclick="insertMd('\n---\n')" class="flex items-center justify-center h-8 px-2.5 rounded-lg hover:bg-white text-xs text-zinc-700 shrink-0">—</button>
          </div>

          <!-- 桌面端：分栏预览开关 -->
          <button type="button" id="toggle-split" onclick="toggleSplitPreview()" class="hidden md:inline-flex h-8 px-3 rounded-lg bg-white border border-[#EAEAEA] text-xs font-medium text-zinc-700 hover:text-zinc-900 items-center shrink-0">分栏预览</button>

          <!-- 移动端：撰写 / 预览 切换 -->
          <div class="md:hidden inline-flex p-0.5 rounded-lg bg-zinc-200/70 shrink-0">
            <button type="button" id="tab-write" onclick="switchMobileTab('write')" class="flex items-center justify-center h-7 px-2.5 rounded-md text-[11px] font-medium transition bg-white text-zinc-900 shadow-xs">撰写</button>
            <button type="button" id="tab-preview" onclick="switchMobileTab('preview')" class="flex items-center justify-center h-7 px-2.5 rounded-md text-[11px] font-medium transition text-zinc-600">预览</button>
          </div>
        </div>

        <!-- 正文与预览区 -->
        <div id="editor-columns" class="grid grid-cols-1">
          <textarea id="editor-body" name="content" rows="15" placeholder="使用 Markdown 开始撰写正文..." class="block w-full p-4 sm:p-5 text-sm leading-relaxed text-zinc-800 placeholder:text-zinc-300 focus:outline-none resize-y"><?= e($post['content'] ?? '') ?></textarea>
          <div id="editor-preview-box" class="hidden p-4 sm:p-5 bg-[#FAFAFA]/40 text-sm leading-relaxed text-zinc-700 overflow-y-auto min-h-[340px] max-h-[480px]"></div>
        </div>
      </div>
    </div>

    <!-- 右侧：发布属性与自定义字段。桌面端常驻 4 列，移动端为底部抽屉 -->
    <div id="editor-props-wrapper" class="hidden lg:block lg:col-span-4">
      <!-- 移动端抽屉的遮罩：点击关闭 -->
      <div id="editor-props-backdrop" onclick="togglePropsDrawer(false)" class="hidden"></div>

      <div class="relative z-10 bg-white lg:bg-transparent rounded-t-3xl lg:rounded-none max-h-[85vh] lg:max-h-none overflow-y-auto p-5 lg:p-0 space-y-5 pb-safe shadow-2xl lg:shadow-none">
        <!-- 移动端抽屉顶部：标题与关闭按钮 -->
        <div class="lg:hidden flex items-center justify-between pb-3 border-b border-[#EAEAEA]">
          <span class="text-sm font-semibold text-zinc-900">文章属性与自定义字段</span>
          <button type="button" onclick="togglePropsDrawer(false)" class="flex items-center justify-center h-8 px-3 rounded-lg bg-zinc-900 text-white text-xs font-medium">完成</button>
        </div>

        <!-- 发布选项 -->
        <div class="bg-white p-0 lg:p-5 lg:rounded-2xl lg:border lg:border-[#EAEAEA] space-y-4 text-xs">
          <h3 class="hidden lg:block font-semibold text-zinc-900 pb-2 border-b border-[#F1F5F9]">发布选项</h3>

          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-3.5">
            <div>
              <label for="editor-status" class="block text-zinc-500 mb-1.5">文章状态</label>
              <select id="editor-status" name="status" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-800 focus:outline-none">
                <option value="published" <?= $postStatus === 'published' ? 'selected' : '' ?>>公开 (Published)</option>
                <option value="draft" <?= $postStatus === 'draft' ? 'selected' : '' ?>>草稿 (Draft)</option>
              </select>
            </div>

            <div>
              <label for="editor-category" class="block text-zinc-500 mb-1.5">所属分类</label>
              <select id="editor-category" name="category_id" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-800 focus:outline-none">
                <option value="" <?= $postCategoryId === 0 ? 'selected' : '' ?>>未分类</option>
                <?php foreach ($categories as $categoryItem): ?>
                <option value="<?= e($categoryItem['id']) ?>" <?= $postCategoryId === (int) $categoryItem['id'] ? 'selected' : '' ?>><?= e($categoryItem['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div>
            <label for="editor-tags" class="block text-zinc-500 mb-1.5">标签 (英文逗号分隔)</label>
            <input id="editor-tags" name="tags" type="text" value="<?= e($tagsText) ?>" placeholder="架构设计, PHP, 随笔" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-800 focus:outline-none" />
          </div>

          <div class="flex items-center justify-between py-1">
            <span class="text-zinc-700 font-medium">设为置顶文章 (Sticky)</span>
            <input id="editor-pinned" name="is_pinned" type="checkbox" value="1" <?= !empty($post['is_pinned']) ? 'checked' : '' ?> class="w-4 h-4 rounded border-zinc-300 text-zinc-900 focus:ring-0" />
          </div>

          <!-- 存草稿按钮自带 status=draft，位置排在状态下拉之后，服务端取到的即为草稿；不依赖脚本也能生效 -->
          <div class="pt-3 border-t border-[#F1F5F9] flex items-center gap-2">
            <button type="submit" name="status" value="draft" class="flex items-center justify-center flex-1 h-9 rounded-xl border border-[#EAEAEA] bg-white hover:bg-zinc-50 font-medium text-zinc-700 transition">存草稿</button>
            <button type="submit" class="flex items-center justify-center flex-1 h-9 rounded-xl bg-zinc-900 hover:bg-zinc-800 font-medium text-white transition"><?= $isNew ? '发布文章' : '更新文章' ?></button>
          </div>
        </div>

        <!-- 自定义字段 -->
        <div class="bg-white p-0 lg:p-5 lg:rounded-2xl lg:border lg:border-[#EAEAEA] space-y-3 text-xs">
          <div class="flex items-center justify-between gap-2">
            <div>
              <h3 class="font-semibold text-zinc-900">自定义字段 (Custom Fields)</h3>
              <p class="text-[11px] text-zinc-400 mt-0.5">供前端主题读取的键值元数据</p>
            </div>
            <button type="button" onclick="addCustomFieldRow()" class="flex items-center justify-center h-8 px-2.5 rounded-lg border border-[#EAEAEA] bg-[#FAFAFA] hover:bg-white text-xs text-zinc-700 shrink-0">+ 新增</button>
          </div>
          <div id="custom-fields-list" class="space-y-2">
            <?php foreach ($metaRows as $metaRow): ?>
            <?= $customFieldRow($metaRow['key'], $metaRow['value']) ?>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</form>

<!-- 新增自定义字段时复制这一行 -->
<template id="cf-row-template"><?= $customFieldRow('', '') ?></template>

<style>
  /* 预览区：为 Markdown 生成的元素补上基础排版 */
  #editor-preview-box h1, #editor-preview-box h2, #editor-preview-box h3, #editor-preview-box h4 { font-weight: 600; color: #18181b; margin: 1.25rem 0 .5rem; line-height: 1.4; }
  #editor-preview-box h1 { font-size: 1.25rem; }
  #editor-preview-box h2 { font-size: 1.125rem; }
  #editor-preview-box h3, #editor-preview-box h4 { font-size: 1rem; }
  #editor-preview-box p, #editor-preview-box ul, #editor-preview-box ol, #editor-preview-box blockquote, #editor-preview-box pre, #editor-preview-box table { margin: 0 0 .75rem; }
  #editor-preview-box ul, #editor-preview-box ol { padding-left: 1.25rem; }
  #editor-preview-box ul { list-style: disc; }
  #editor-preview-box ol { list-style: decimal; }
  #editor-preview-box blockquote { border-left: 2px solid #d4d4d8; padding-left: .75rem; color: #71717a; }
  #editor-preview-box pre { background: #18181b; color: #fafafa; padding: .75rem 1rem; border-radius: .5rem; overflow-x: auto; font-size: .75rem; }
  #editor-preview-box code { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
  #editor-preview-box :not(pre) > code { background: #f4f4f5; padding: .125rem .375rem; border-radius: .25rem; font-size: .75rem; }
  #editor-preview-box a { color: #18181b; text-decoration: underline; }
  #editor-preview-box img { max-width: 100%; border-radius: .5rem; }
  #editor-preview-box table { width: 100%; border-collapse: collapse; font-size: .75rem; }
  #editor-preview-box th, #editor-preview-box td { border: 1px solid #eaeaea; padding: .375rem .625rem; text-align: left; }
  #editor-preview-box hr { border: 0; border-top: 1px solid #eaeaea; margin: 1rem 0; }
</style>

<script>
  var editorState = { split: false, mobileTab: 'write' };
  var editorBody = document.getElementById('editor-body');
  var previewBox = document.getElementById('editor-preview-box');
  var editorColumns = document.getElementById('editor-columns');
  var toggleSplit = document.getElementById('toggle-split');
  var tabWrite = document.getElementById('tab-write');
  var tabPreview = document.getElementById('tab-preview');
  var titleInput = document.getElementById('editor-title');
  var slugInput = document.getElementById('editor-slug');
  var TAB_ACTIVE = 'h-7 px-2.5 rounded-md text-[11px] font-medium transition bg-white text-zinc-900 shadow-xs';
  var TAB_IDLE = 'h-7 px-2.5 rounded-md text-[11px] font-medium transition text-zinc-600';

  // 预览区当前是否可见：移动端切到"预览"，或桌面端开启了分栏
  function previewVisible() {
    return editorState.mobileTab === 'preview' || (editorState.split && window.matchMedia('(min-width: 768px)').matches);
  }

  // 按当前状态调整正文区与预览区的显隐
  function renderEditor() {
    var mobilePreview = editorState.mobileTab === 'preview';
    previewBox.className = 'p-4 sm:p-5 bg-[#FAFAFA]/40 text-sm leading-relaxed text-zinc-700 overflow-y-auto min-h-[340px] max-h-[480px] '
      + (mobilePreview ? 'block' : (editorState.split ? 'hidden md:block' : 'hidden'));
    editorBody.className = 'w-full p-4 sm:p-5 text-sm leading-relaxed text-zinc-800 placeholder:text-zinc-300 focus:outline-none resize-y '
      + (mobilePreview ? 'hidden md:block' : 'block');
    editorColumns.className = 'grid grid-cols-1' + (editorState.split ? ' md:grid-cols-2 md:divide-x md:divide-[#EAEAEA]' : '');
    toggleSplit.textContent = editorState.split ? '关闭分栏' : '分栏预览';
    tabWrite.className = mobilePreview ? TAB_IDLE : TAB_ACTIVE;
    tabPreview.className = mobilePreview ? TAB_ACTIVE : TAB_IDLE;
    if (previewVisible()) {
      requestPreview();
    }
  }

  function toggleSplitPreview() {
    editorState.split = !editorState.split;
    renderEditor();
  }

  function switchMobileTab(tab) {
    editorState.mobileTab = tab;
    renderEditor();
  }

  // 移动端的"属性设置"底部抽屉
  function togglePropsDrawer(open) {
    document.getElementById('editor-props-wrapper').className = open
      ? 'fixed inset-0 z-50 flex flex-col justify-end lg:static lg:block lg:col-span-4'
      : 'hidden lg:block lg:col-span-4';
    document.getElementById('editor-props-backdrop').className = open
      ? 'fixed inset-0 bg-zinc-900/30 backdrop-blur-[1px] lg:hidden'
      : 'hidden';
    document.body.style.overflow = open ? 'hidden' : '';
  }

  var previewTimer = null;
  var previewSeq = 0;

  // 正文改动后防抖 300ms 再请求预览
  editorBody.addEventListener('input', function () {
    clearTimeout(previewTimer);
    previewTimer = setTimeout(requestPreview, 300);
  });

  // 向服务器请求 Markdown 渲染结果；只在预览区可见时请求
  function requestPreview() {
    if (!previewVisible()) {
      return;
    }
    if (editorBody.value.trim() === '') {
      previewBox.innerHTML = '<span class="text-zinc-400">暂无正文内容可预览...</span>';
      return;
    }
    var current = ++previewSeq;
    fetch('/admin/posts/preview', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
        'X-CSRF-Token': document.querySelector('meta[name=csrf-token]').content
      },
      body: 'content=' + encodeURIComponent(editorBody.value)
    }).then(function (response) {
      return response.json();
    }).then(function (data) {
      if (current !== previewSeq) {
        return;
      }
      if (data.error) {
        showToast(data.error, 'error');
        return;
      }
      previewBox.innerHTML = data.html;
    }).catch(function () {
      showToast('预览加载失败，请稍后重试', 'error');
    });
  }

  // 在光标处插入 Markdown 片段
  function insertMd(snippet) {
    var start = editorBody.selectionStart;
    var end = editorBody.selectionEnd;
    editorBody.value = editorBody.value.slice(0, start) + snippet + editorBody.value.slice(end);
    var caret = start + snippet.length;
    editorBody.focus();
    editorBody.setSelectionRange(caret, caret);
    requestPreview();
  }

  function addCustomFieldRow() {
    var template = document.getElementById('cf-row-template');
    document.getElementById('custom-fields-list').appendChild(template.content.cloneNode(true));
  }

<?php if ($isNew): ?>
  // 新文章：根据标题自动生成别名（小写字母、数字转连字符）；用户手动改过别名后不再覆盖
  titleInput.addEventListener('input', function () {
    if (slugInput.dataset.manual) {
      return;
    }
    slugInput.value = titleInput.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
  });
  slugInput.addEventListener('input', function () {
    slugInput.dataset.manual = '1';
  });
<?php endif; ?>

  // 提交前检查标题
  function validatePostForm() {
    if (titleInput.value.trim() === '') {
      showToast('请填写文章标题', 'error');
      titleInput.focus();
      return false;
    }
    return true;
  }

  renderEditor();
</script>
