<?php
/**
 * 所有文章列表。
 * $posts 文章列表（category_name 为分类名）；$tagNames 文章 id => 标签名数组；$categories 全部分类；
 * $status、$categoryId、$q、$tag 当前筛选条件；$listUrl 当前列表地址（含查询参数）
 */
$layout = 'admin/layout';
$nav = 'posts';
$pageTitle = '所有文章';
$pageSubtitle = '共 ' . count($posts) . ' 篇文章';
$pageActions = '<a href="/admin/posts/write" class="flex items-center justify-center h-9 px-4 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-medium transition">+ 撰写文章</a>';
$statusTabs = [['value' => '', 'label' => '全部'], ['value' => 'published', 'label' => '已发布'], ['value' => 'draft', 'label' => '草稿']];

// 置顶开关：每篇文章一个独立的 POST 表单，提交后跳回当前列表
$pinToggle = function (array $postItem) use ($csrf, $listUrl): string {
    $pinned = !empty($postItem['is_pinned']);

    return '<form method="post" action="/admin/posts/' . (int) $postItem['id'] . '/pin" class="inline">'
        . '<input type="hidden" name="_token" value="' . e($csrf) . '" />'
        . '<input type="hidden" name="back" value="' . e($listUrl) . '" />'
        . '<button type="submit" class="w-9 h-5 rounded-full p-0.5 transition flex ' . ($pinned ? 'bg-zinc-900 justify-end' : 'bg-zinc-200 justify-start') . '" aria-label="切换置顶" title="' . ($pinned ? '取消置顶' : '设为置顶') . '">'
        . '<span class="block w-4 h-4 rounded-full bg-white"></span>'
        . '</button></form>';
};

// 删除：确认后提交的 POST 表单
$deleteForm = function (array $postItem, string $buttonClass) use ($csrf, $listUrl): string {
    return '<form method="post" action="/admin/posts/' . (int) $postItem['id'] . '/delete" class="inline" onsubmit="return confirm(\'确定删除这篇文章？删除后无法恢复。\')">'
        . '<input type="hidden" name="_token" value="' . e($csrf) . '" />'
        . '<input type="hidden" name="back" value="' . e($listUrl) . '" />'
        . '<button type="submit" class="' . $buttonClass . '">删除</button>'
        . '</form>';
};
?>
<form id="filter-form" method="get" action="/admin/posts" onsubmit="return submitFilters(this)">
  <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>" /><?php endif; ?>
  <?php if ($tag !== ''): ?><input type="hidden" name="tag" value="<?= e($tag) ?>" /><?php endif; ?>
</form>

<form id="bulk-form" method="post" action="/admin/posts/bulk-delete" onsubmit="return confirm('确定删除已选的文章？删除后无法恢复。')">
  <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
  <input type="hidden" name="back" value="<?= e($listUrl) ?>" />
</form>

<div class="space-y-4">
  <!-- 筛选与搜索工具栏 -->
  <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-2">
      <div class="inline-flex p-1 rounded-xl bg-white border border-[#EAEAEA]">
        <?php foreach ($statusTabs as $tab): ?>
        <a href="<?= e($statusUrls[$tab['value']]) ?>" class="h-7 px-3 rounded-lg text-xs font-medium transition <?= $status === $tab['value'] ? 'bg-zinc-900 text-white' : 'text-zinc-500 hover:text-zinc-900' ?>"><?= e($tab['label']) ?></a>
        <?php endforeach; ?>
      </div>

      <select name="category" form="filter-form" onchange="return submitFilters(document.getElementById('filter-form'))" aria-label="按分类筛选" class="h-9 px-3 rounded-xl bg-white border border-[#EAEAEA] text-xs text-zinc-700 focus:outline-none">
        <option value="" <?= $categoryId === 0 ? 'selected' : '' ?>>全部分类</option>
        <?php foreach ($categories as $categoryItem): ?>
        <option value="<?= e($categoryItem['id']) ?>" <?= $categoryId === (int) $categoryItem['id'] ? 'selected' : '' ?>><?= e($categoryItem['name']) ?></option>
        <?php endforeach; ?>
      </select>

      <?php if ($tag !== ''): ?>
      <a href="<?= e($clearTagUrl) ?>" title="移除标签筛选" class="inline-flex items-center gap-1 h-9 px-3 rounded-xl bg-white border border-[#EAEAEA] text-xs text-zinc-600 hover:text-zinc-900">#<?= e($tag) ?> ×</a>
      <?php endif; ?>

      <button type="submit" form="bulk-form" id="bulk-delete-btn" class="flex items-center justify-center hidden h-9 px-3.5 rounded-xl bg-rose-50 text-rose-600 border border-rose-200 text-xs font-medium">删除已选 (<span id="bulk-count">0</span>)</button>
    </div>

    <div class="relative w-full md:w-64">
      <input type="text" name="q" form="filter-form" value="<?= e($q) ?>" placeholder="搜索标题、别名或标签..." class="w-full h-9 pl-8 pr-3 rounded-xl bg-white border border-[#EAEAEA] text-xs text-zinc-800 placeholder:text-zinc-400 focus:outline-none focus:border-zinc-400" />
      <svg class="w-3.5 h-3.5 text-zinc-400 absolute left-2.5 top-1/2 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
    </div>
  </div>

  <!-- 桌面端：数据表格 -->
  <div class="hidden md:block bg-white rounded-2xl border border-[#EAEAEA] overflow-hidden">
    <table class="w-full text-left border-collapse">
      <thead>
        <tr class="border-b border-[#EAEAEA] bg-[#FAFAFA] text-[11px] font-medium text-zinc-500">
          <th class="py-3 pl-5 pr-2 w-8"><input type="checkbox" id="check-all" aria-label="全选" class="w-4 h-4 rounded border-zinc-300 text-zinc-900 focus:ring-0" /></th>
          <th class="py-3 px-3">文章标题</th>
          <th class="py-3 px-3">分类</th>
          <th class="py-3 px-3">状态</th>
          <th class="py-3 px-3">置顶</th>
          <th class="py-3 px-3">发布时间</th>
          <th class="py-3 pl-3 pr-5 text-right">操作</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-[#F1F5F9] text-xs">
        <?php if ($posts === []): ?>
        <tr><td colspan="7" class="py-12 text-center text-zinc-400">未找到匹配的文章</td></tr>
        <?php endif; ?>
        <?php foreach ($posts as $item): ?>
        <?php $postId = (int) $item['id']; $editUrl = '/admin/posts/' . $postId . '/edit'; ?>
        <tr class="hover:bg-[#FAFAFA]/70 transition">
          <td class="py-3.5 pl-5 pr-2">
            <input type="checkbox" name="ids[]" value="<?= e($postId) ?>" form="bulk-form" aria-label="选择这篇文章" class="w-4 h-4 rounded border-zinc-300 text-zinc-900 focus:ring-0" />
          </td>
          <td class="py-3.5 px-3 max-w-md">
            <a href="<?= e($editUrl) ?>" class="font-medium text-zinc-900 hover:underline line-clamp-1"><?= e($item['title']) ?></a>
            <div class="flex flex-wrap items-center gap-2 mt-1 text-[11px] text-zinc-400">
              <span class="font-mono"><?= e($item['slug']) ?></span>
              <?php foreach ($tagNames[$postId] ?? [] as $tagName): ?>
              <span class="px-1.5 py-0.5 rounded bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-500">#<?= e($tagName) ?></span>
              <?php endforeach; ?>
            </div>
          </td>
          <td class="py-3.5 px-3 text-zinc-600 whitespace-nowrap"><?= e($item['category_name'] ?: '未分类') ?></td>
          <td class="py-3.5 px-3 whitespace-nowrap"><?= eira_post_status_badge($item['status']) ?></td>
          <td class="py-3.5 px-3 whitespace-nowrap"><?= $pinToggle($item) ?></td>
          <td class="py-3.5 px-3 font-mono text-[11px] text-zinc-400 whitespace-nowrap"><?= e(eira_date((int) $item['published_at'])) ?></td>
          <td class="py-3.5 pl-3 pr-5 text-right whitespace-nowrap space-x-3">
            <a href="<?= e($editUrl) ?>" class="text-zinc-700 hover:text-zinc-900 font-medium">编辑</a>
            <?= $deleteForm($item, 'text-zinc-400 hover:text-rose-600') ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- 分页导航 -->
  <?= $pager->toHtml('/admin/posts', ['status' => $status, 'category' => $categoryId, 'q' => $q, 'tag' => $tag]) ?>

  <!-- 移动端：堆叠卡片 -->
  <div class="md:hidden space-y-3">
    <?php if ($posts === []): ?>
    <div class="bg-white rounded-2xl border border-[#EAEAEA] py-12 text-center text-xs text-zinc-400">未找到匹配的文章</div>
    <?php endif; ?>
    <?php foreach ($posts as $item): ?>
    <?php $postId = (int) $item['id']; $editUrl = '/admin/posts/' . $postId . '/edit'; ?>
    <div data-post-card class="bg-white p-4 rounded-2xl border border-[#EAEAEA] space-y-3">
      <div class="flex items-start gap-3">
        <input type="checkbox" name="ids[]" value="<?= e($postId) ?>" form="bulk-form" aria-label="选择这篇文章" class="mt-0.5 w-4 h-4 rounded border-zinc-300 text-zinc-900 focus:ring-0 shrink-0" />
        <div class="min-w-0 flex-1">
          <div class="flex items-center gap-1.5 flex-wrap mb-1.5">
            <?php if (!empty($item['is_pinned'])): ?>
            <span class="px-1.5 py-0.5 rounded text-[10px] font-medium bg-zinc-900 text-white">置顶</span>
            <?php endif; ?>
            <?= eira_post_status_badge($item['status']) ?>
            <span class="text-[11px] text-zinc-400"><?= e($item['category_name'] ?: '未分类') ?></span>
          </div>
          <a href="<?= e($editUrl) ?>" class="block w-full text-left text-sm font-semibold text-zinc-900 leading-snug"><?= e($item['title']) ?></a>
          <div class="mt-1.5 text-[11px] font-mono text-zinc-400 truncate"><?= e($item['slug']) ?> · <?= e(eira_date((int) $item['published_at'], 'Y-m-d')) ?></div>
        </div>
      </div>

      <div class="pt-2.5 border-t border-[#F1F5F9] flex items-center justify-between gap-2">
        <div class="inline-flex items-center gap-2 text-xs text-zinc-600">
          <?= $pinToggle($item) ?>
          <span>置顶</span>
        </div>
        <div class="flex items-center gap-2">
          <a href="<?= e($editUrl) ?>" class="h-8 px-3 rounded-lg bg-[#FAFAFA] border border-[#EAEAEA] text-xs font-medium text-zinc-800">编辑</a>
          <?= $deleteForm($item, 'h-8 px-2.5 rounded-lg text-xs text-zinc-400 hover:text-rose-600') ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<script>
  // 提交筛选：只把有值的字段拼进地址栏
  function submitFilters(form) {
    var params = new URLSearchParams();
    Array.prototype.forEach.call(form.elements, function (field) {
      if (field.value !== '') {
        params.append(field.name, field.value);
      }
    });
    var query = params.toString();
    location.href = '/admin/posts' + (query === '' ? '' : '?' + query);
    return false;
  }

  // 批量选择：控制"删除已选"按钮的显隐与计数
  (function () {
    var button = document.getElementById('bulk-delete-btn');
    var countEl = document.getElementById('bulk-count');
    var checkAll = document.getElementById('check-all');
    var boxes = document.querySelectorAll('input[name="ids[]"]');
    var total = <?= count($posts) ?>;

    // 桌面端表格与移动端卡片各有一组复选框，按文章 id 去重后统计
    function selectedCount() {
      var ids = {};
      boxes.forEach(function (box) { if (box.checked) { ids[box.value] = true; } });
      return Object.keys(ids).length;
    }

    function highlight(box) {
      var card = box.closest('[data-post-card]');
      if (card) {
        card.classList.toggle('border-zinc-900', box.checked);
        card.classList.toggle('border-[#EAEAEA]', !box.checked);
      }
    }

    function refresh() {
      var count = selectedCount();
      button.classList.toggle('hidden', count === 0);
      countEl.textContent = count;
      checkAll.checked = total > 0 && count === total;
      checkAll.indeterminate = count > 0 && count < total;
    }

    boxes.forEach(function (box) {
      box.addEventListener('change', function () { highlight(box); refresh(); });
    });
    checkAll.addEventListener('change', function () {
      boxes.forEach(function (box) { box.checked = checkAll.checked; highlight(box); });
      refresh();
    });
  })();
</script>
