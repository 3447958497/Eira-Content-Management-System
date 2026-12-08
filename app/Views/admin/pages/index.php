<?php
/**
 * 独立页面。桌面端为表格、移动端为卡片，新建与编辑共用一个弹窗表单。
 * $pages 全部页面（按排序权重、ID 升序）；$templates 当前主题提供的页面模板（文件名 => 名称）
 */
$layout = 'admin/layout';
$nav = 'pages';
$pageTitle = '独立页面';
$pageSubtitle = '单页内容与主题模板映射';
$pageActions = '<button type="button" onclick="openPageModal()" class="flex items-center justify-center h-8 lg:h-9 px-3 lg:px-4 rounded-lg lg:rounded-xl bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-medium transition">+ 新建页面</button>';

// 页面数据输出到脚本中，供弹窗在编辑时填充；HEX_* 把尖括号与引号转义成 \uXXXX，避免页面内容截断脚本
$pagesJson = json_encode($pages, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
?>
<div class="space-y-4">
  <!-- 桌面端表格 -->
  <div class="hidden md:block bg-white rounded-2xl border border-[#EAEAEA] overflow-hidden">
    <table class="w-full text-left border-collapse">
      <thead>
        <tr class="border-b border-[#EAEAEA] bg-[#FAFAFA] text-[11px] font-medium text-zinc-500">
          <th class="py-3 px-5">排序</th>
          <th class="py-3 px-4">页面标题</th>
          <th class="py-3 px-4">固定路径</th>
          <th class="py-3 px-4">主题模板文件</th>
          <th class="py-3 px-4">导航显示</th>
          <th class="py-3 px-5 text-right">操作</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-[#F1F5F9] text-xs">
        <?php if ($pages === []): ?>
          <tr>
            <td colspan="6" class="py-12 text-center text-zinc-400">还没有独立页面，点击"+ 新建页面"创建第一个页面。</td>
          </tr>
        <?php else: ?>
          <?php foreach ($pages as $page): ?>
            <?php $inNav = (int) $page['in_nav'] === 1; ?>
            <tr class="hover:bg-[#FAFAFA]/70 transition">
              <td class="py-3.5 px-5 font-mono text-zinc-400">#<?= e($page['sort_order']) ?></td>
              <td class="py-3.5 px-4 font-medium text-zinc-900"><?= e($page['title']) ?></td>
              <td class="py-3.5 px-4 font-mono text-zinc-500">/<?= e($page['slug']) ?>.html</td>
              <td class="py-3.5 px-4 font-mono text-[11px] text-zinc-600"><?= e($page['template']) ?></td>
              <td class="py-3.5 px-4">
                <span class="px-2 py-0.5 rounded-full text-[11px] <?= $inNav ? 'bg-emerald-50 text-emerald-700' : 'bg-zinc-100 text-zinc-500' ?>">
                  <?= $inNav ? '显示中' : '已隐藏' ?>
                </span>
              </td>
              <td class="py-3.5 px-5 text-right space-x-3">
                <button type="button" onclick="openPageModal(<?= (int) $page['id'] ?>)" class="text-zinc-700 hover:text-zinc-900 font-medium">编辑</button>
                <form method="post" action="/admin/pages/<?= (int) $page['id'] ?>/delete" class="inline" data-title="<?= e($page['title']) ?>" onsubmit="return confirm('确定删除独立页面「' + this.getAttribute('data-title') + '」？')">
                  <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
                  <input type="hidden" name="back" value="/admin/pages" />
                  <button type="submit" class="text-zinc-400 hover:text-rose-600">删除</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- 移动端卡片 -->
  <div class="md:hidden space-y-3">
    <?php if ($pages === []): ?>
      <div class="bg-white px-4 py-12 rounded-2xl border border-[#EAEAEA] text-center text-xs text-zinc-400">还没有独立页面，点击"+ 新建页面"创建第一个页面。</div>
    <?php endif; ?>
    <?php foreach ($pages as $page): ?>
      <?php $inNav = (int) $page['in_nav'] === 1; ?>
      <div class="bg-white p-4 rounded-2xl border border-[#EAEAEA] space-y-3">
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <div class="flex items-center gap-2">
              <span class="text-xs font-mono text-zinc-400 shrink-0">#<?= e($page['sort_order']) ?></span>
              <span class="text-sm font-semibold text-zinc-900"><?= e($page['title']) ?></span>
            </div>
            <div class="text-[11px] font-mono text-zinc-500 mt-1 break-all">/<?= e($page['slug']) ?>.html · <?= e($page['template']) ?></div>
          </div>
          <span class="px-2 py-0.5 rounded-full text-[10px] shrink-0 <?= $inNav ? 'bg-emerald-50 text-emerald-700' : 'bg-zinc-100 text-zinc-500' ?>">
            <?= $inNav ? '显示中' : '已隐藏' ?>
          </span>
        </div>
        <div class="pt-2.5 border-t border-[#F1F5F9] flex justify-end gap-2">
          <button type="button" onclick="openPageModal(<?= (int) $page['id'] ?>)" class="h-8 px-3 rounded-lg bg-[#FAFAFA] border border-[#EAEAEA] text-xs font-medium text-zinc-800">编辑</button>
          <form method="post" action="/admin/pages/<?= (int) $page['id'] ?>/delete" class="inline" data-title="<?= e($page['title']) ?>" onsubmit="return confirm('确定删除独立页面「' + this.getAttribute('data-title') + '」？')">
            <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
            <input type="hidden" name="back" value="/admin/pages" />
            <button type="submit" class="flex items-center justify-center h-8 px-2.5 rounded-lg text-xs text-zinc-400 hover:text-rose-600">删除</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- 新建 / 编辑独立页面弹窗 -->
<div id="page-modal" class="fixed inset-0 z-50 hidden">
  <div class="absolute inset-0 bg-zinc-900/25 backdrop-blur-[1px]" onclick="closePageModal()"></div>
  <div class="relative z-10 w-full max-w-2xl mx-auto mt-6 sm:mt-14 px-3 sm:px-4">
    <form method="post" action="/admin/pages/store" class="bg-white rounded-2xl border border-[#EAEAEA] shadow-xl overflow-hidden flex flex-col max-h-[88vh]">
      <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
      <input type="hidden" name="back" value="/admin/pages" />
      <div class="px-5 py-4 border-b border-[#EAEAEA] flex items-center justify-between shrink-0">
        <h3 id="page-modal-heading" class="text-sm font-semibold text-zinc-900">新建独立页面</h3>
        <button type="button" onclick="closePageModal()" class="w-8 h-8 rounded-lg flex items-center justify-center text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>
      <div class="p-5 space-y-4 text-xs overflow-y-auto">
        <input type="hidden" name="id" id="pg-id" value="" />
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="pg-title" class="block font-medium text-zinc-700 mb-1.5">页面标题</label>
            <input id="pg-title" name="title" type="text" maxlength="255" required placeholder="例如：关于我 / 友人帐" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white focus:border-zinc-400" />
          </div>
          <div>
            <label for="pg-slug" class="block font-medium text-zinc-700 mb-1.5">固定路径 (别名)</label>
            <input id="pg-slug" name="slug" type="text" maxlength="255" placeholder="about，留空则自动生成" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] font-mono text-zinc-800 focus:outline-none focus:bg-white focus:border-zinc-400" />
          </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <div>
            <label for="pg-template" class="block font-medium text-zinc-700 mb-1.5">页面模板 (主题提供)</label>
            <select id="pg-template" name="template" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-800 focus:outline-none focus:bg-white leading-none">
              <?php foreach ($templates as $file => $name): ?>
                <option value="<?= e($file) ?>"><?= e($name) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="pg-order" class="block font-medium text-zinc-700 mb-1.5">导航排序权重</label>
            <input id="pg-order" name="sort_order" type="number" min="0" step="1" value="0" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-800 focus:outline-none focus:bg-white" />
          </div>
          <div class="flex items-center sm:items-end pb-1">
            <label class="inline-flex items-center gap-2 text-zinc-700 cursor-pointer select-none h-9">
              <input id="pg-visible" name="in_nav" type="checkbox" value="1" checked class="w-4 h-4 rounded border-zinc-300 text-zinc-900 focus:ring-0" />
              <span>显示在导航中</span>
            </label>
          </div>
        </div>
        <div>
          <label for="pg-content" class="block font-medium text-zinc-700 mb-1.5">页面正文 (Markdown)</label>
          <textarea id="pg-content" name="content" rows="6" placeholder="输入独立页面的正文内容..." class="w-full p-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] leading-relaxed text-zinc-800 focus:outline-none focus:bg-white focus:border-zinc-400"></textarea>
        </div>
      </div>
      <div class="px-5 py-3.5 bg-[#FAFAFA] border-t border-[#EAEAEA] flex justify-end gap-2 shrink-0">
        <button type="button" onclick="closePageModal()" class="flex items-center justify-center h-9 px-4 rounded-xl border border-[#EAEAEA] bg-white text-xs font-medium text-zinc-600 hover:text-zinc-900">取消</button>
        <button type="submit" class="flex items-center justify-center h-9 px-4 rounded-xl bg-zinc-900 text-white text-xs font-medium hover:bg-zinc-800">保存页面</button>
      </div>
    </form>
  </div>
</div>

<script>
  // 控制器传来的全部页面数据，编辑时按 ID 取出填入弹窗
  var eiraPages = <?= $pagesJson ?>;

  // 打开弹窗：带 id 时为编辑该页面，否则为新建
  function openPageModal(id) {
    var page = null;
    if (id) {
      for (var i = 0; i < eiraPages.length; i++) {
        if (Number(eiraPages[i].id) === Number(id)) {
          page = eiraPages[i];
          break;
        }
      }
    }

    var templateSelect = document.getElementById('pg-template');
    if (page) {
      document.getElementById('page-modal-heading').textContent = '编辑独立页面';
      document.getElementById('pg-id').value = page.id;
      document.getElementById('pg-title').value = page.title || '';
      document.getElementById('pg-slug').value = page.slug || '';
      document.getElementById('pg-order').value = page.sort_order;
      document.getElementById('pg-visible').checked = Number(page.in_nav) === 1;
      document.getElementById('pg-content').value = page.content || '';
      templateSelect.value = page.template;
    } else {
      document.getElementById('page-modal-heading').textContent = '新建独立页面';
      document.getElementById('pg-id').value = '';
      document.getElementById('pg-title').value = '';
      document.getElementById('pg-slug').value = '';
      document.getElementById('pg-order').value = eiraPages.length + 1;
      document.getElementById('pg-visible').checked = true;
      document.getElementById('pg-content').value = '';
      templateSelect.value = 'default.php';
    }
    // 页面当前使用的模板不在主题提供的列表中时，改为选中第一项
    if (templateSelect.selectedIndex < 0) {
      templateSelect.selectedIndex = 0;
    }

    document.getElementById('page-modal').classList.remove('hidden');
  }

  function closePageModal() {
    document.getElementById('page-modal').classList.add('hidden');
  }
</script>
