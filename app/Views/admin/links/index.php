<?php
/**
 * 友链管理：列表、状态筛选、审核 / 驳回 / 删除 / 手动新增。
 *
 * $links 全部友链（已按 status / sort_order / id 排序）；
 * $counts 各状态数量；$status 当前筛选（空 = 全部）。
 */
$layout = 'admin/layout';
$nav = 'links';
$pageTitle = '友链管理';
$pageSubtitle = '审核访客的友链申请，或手动添加常友';

$tabs = [
    ['status' => '', 'label' => '全部 (' . $counts['all'] . ')'],
    ['status' => 'pending', 'label' => '待审 (' . $counts['pending'] . ')'],
    ['status' => 'approved', 'label' => '已通过 (' . $counts['approved'] . ')'],
    ['status' => 'rejected', 'label' => '已驳回 (' . $counts['rejected'] . ')'],
];

$statusLabels = [
    'pending' => ['text-amber-700 bg-amber-50 border-amber-200/80', '待审'],
    'approved' => ['text-emerald-700 bg-emerald-50 border-emerald-200/80', '已通过'],
    'rejected' => ['text-rose-700 bg-rose-50 border-rose-200/80', '已驳回'],
];
?>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6">
  <div class="lg:col-span-8 space-y-4">
    <div class="inline-flex p-1 rounded-xl bg-white border border-[#EAEAEA] max-w-full overflow-x-auto no-scrollbar">
      <?php foreach ($tabs as $tab): ?>
        <?php $tabUrl = $tab['status'] === '' ? '/admin/links' : '/admin/links?status=' . $tab['status']; ?>
        <a href="<?= e($tabUrl) ?>" class="flex items-center h-7 px-3 rounded-lg text-xs font-medium whitespace-nowrap shrink-0 <?= $status === $tab['status'] ? 'bg-zinc-900 text-white' : 'text-zinc-500' ?>"><?= e($tab['label']) ?></a>
      <?php endforeach; ?>
    </div>

    <?php if ($links === []): ?>
      <div class="bg-white p-10 sm:p-12 rounded-2xl border border-[#EAEAEA] text-center">
        <p class="text-xs text-zinc-400"><?= $status === '' ? '还没有友链。' : '暂无该状态的友链。' ?></p>
      </div>
    <?php endif; ?>

    <?php foreach ($links as $link): ?>
      <?php [$badgeClass, $badgeLabel] = $statusLabels[$link['status']] ?? ['text-zinc-500 bg-zinc-50 border-zinc-200', $link['status']]; ?>
      <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EAEAEA] space-y-3">
        <div class="flex items-start justify-between gap-3">
          <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] flex items-center justify-center text-xs font-semibold text-zinc-700 shrink-0">
              <?= e(mb_substr($link['name'], 0, 1)) ?>
            </div>
            <div class="min-w-0">
              <div class="flex items-center gap-2 flex-wrap">
                <span class="text-sm font-semibold text-zinc-900 truncate"><?= e($link['name']) ?></span>
                <span class="px-1.5 py-0.5 text-[10px] font-medium rounded border leading-none <?= e($badgeClass) ?>"><?= e($badgeLabel) ?></span>
              </div>
              <a href="<?= e($link['url']) ?>" target="_blank" rel="noopener noreferrer" class="text-[11px] font-mono text-zinc-400 hover:text-zinc-700 break-all"><?= e($link['url']) ?></a>
            </div>
          </div>
        </div>

        <?php if (trim((string) ($link['description'] ?? '')) !== ''): ?>
          <p class="text-xs text-zinc-500 leading-relaxed"><?= e($link['description']) ?></p>
        <?php endif; ?>

        <div class="flex items-center flex-wrap gap-x-4 gap-y-1.5 text-[11px] text-zinc-400">
          <?php if (!empty($link['email'])): ?>
            <span>联系邮箱：<?= e($link['email']) ?></span>
          <?php endif; ?>
          <span>提交于 <?= e(eira_date((int) $link['created_at'], 'Y-m-d H:i')) ?></span>
        </div>

        <!-- 操作按钮：按当前状态给出可用动作 -->
        <div class="flex items-center flex-wrap gap-2 pt-1">
          <button type="button" onclick='openEditModal(<?= json_encode($link, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>)' class="h-8 px-3 rounded-lg bg-white border border-[#EAEAEA] text-zinc-600 text-xs font-medium hover:bg-zinc-50 transition">编辑</button>
          <?php if ($link['status'] !== 'approved'): ?>
            <form method="post" action="/admin/links/<?= (int) $link['id'] ?>/status" class="inline">
              <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
              <input type="hidden" name="status" value="approved" />
              <button type="submit" class="h-8 px-3 rounded-lg bg-zinc-900 text-white text-xs font-medium hover:bg-zinc-800 transition">通过</button>
            </form>
          <?php endif; ?>
          <?php if ($link['status'] !== 'rejected'): ?>
            <form method="post" action="/admin/links/<?= (int) $link['id'] ?>/status" class="inline">
              <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
              <input type="hidden" name="status" value="rejected" />
              <button type="submit" class="h-8 px-3 rounded-lg bg-white border border-[#EAEAEA] text-zinc-600 text-xs font-medium hover:bg-zinc-50 transition">驳回</button>
            </form>
          <?php endif; ?>
          <?php if ($link['status'] !== 'pending'): ?>
            <form method="post" action="/admin/links/<?= (int) $link['id'] ?>/status" class="inline">
              <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
              <input type="hidden" name="status" value="pending" />
              <button type="submit" class="h-8 px-3 rounded-lg bg-white border border-[#EAEAEA] text-zinc-600 text-xs font-medium hover:bg-zinc-50 transition">重置为待审</button>
            </form>
          <?php endif; ?>
          <form method="post" action="/admin/links/<?= (int) $link['id'] ?>/delete" class="inline" onsubmit="return confirm('确定删除这条友链？')">
            <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
            <button type="submit" class="h-8 px-3 rounded-lg text-rose-600 text-xs font-medium hover:bg-rose-50 transition">删除</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- 右侧：手动新增 -->
  <div class="lg:col-span-4">
    <form method="post" action="/admin/links/store" class="bg-white p-5 rounded-2xl border border-[#EAEAEA] space-y-3.5 sticky top-6">
      <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
      <h2 class="text-sm font-semibold text-zinc-900">手动添加友链</h2>
      <p class="text-[11px] text-zinc-400 leading-relaxed">手动添加的友链默认直接通过，不出现在待审列表里。</p>

      <div>
        <label class="block text-[11px] font-medium text-zinc-500 mb-1.5">站点名称 *</label>
        <input type="text" name="name" required maxlength="60" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-900 focus:outline-none focus:border-zinc-400" placeholder="例如：雪落无声" />
      </div>
      <div>
        <label class="block text-[11px] font-medium text-zinc-500 mb-1.5">站点地址 *</label>
        <input type="url" name="url" required maxlength="255" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-900 focus:outline-none focus:border-zinc-400" placeholder="https://example.com" />
      </div>
      <div>
        <label class="block text-[11px] font-medium text-zinc-500 mb-1.5">站长邮箱（用于获取头像）</label>
        <input type="email" name="email" maxlength="255" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-900 focus:outline-none focus:border-zinc-400" placeholder="admin@example.com" />
        <p class="text-[10px] text-zinc-400 mt-1">填写后前台友链卡片将显示该邮箱对应的 WeAvatar 头像</p>
      </div>
      <div>
        <label class="block text-[11px] font-medium text-zinc-500 mb-1.5">简介</label>
        <textarea name="description" rows="3" maxlength="200" class="w-full p-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-900 focus:outline-none focus:border-zinc-400 resize-y" placeholder="一句话介绍这个站点"></textarea>
      </div>
      <div>
        <label class="block text-[11px] font-medium text-zinc-500 mb-1.5">排序值</label>
        <input type="number" name="sort_order" value="0" min="0" max="999" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-900 focus:outline-none focus:border-zinc-400" />
        <p class="text-[10px] text-zinc-400 mt-1">数值越小越靠前</p>
      </div>

      <button type="submit" class="w-full h-9 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-medium transition">添加友链</button>
    </form>
  </div>
</div>

<!-- 编辑友链弹窗 -->
<div id="edit-modal" class="fixed inset-0 z-50 hidden">
  <div class="absolute inset-0 bg-zinc-900/30 backdrop-blur-[1px]" onclick="closeEditModal()"></div>
  <div class="relative z-10 w-full max-w-lg mx-auto mt-10 sm:mt-20 px-3 sm:px-4">
    <form id="edit-form" method="post" action="" class="bg-white rounded-2xl border border-[#EAEAEA] shadow-xl overflow-hidden flex flex-col max-h-[85vh]">
      <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
      <div class="px-5 py-4 border-b border-[#EAEAEA] flex items-center justify-between shrink-0">
        <h3 class="text-sm font-semibold text-zinc-900">编辑友链</h3>
        <button type="button" onclick="closeEditModal()" class="w-8 h-8 rounded-lg flex items-center justify-center text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 shrink-0">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>
      <div class="p-5 space-y-4 text-xs overflow-y-auto">
        <div>
          <label class="block text-[11px] font-medium text-zinc-500 mb-1.5">站点名称 *</label>
          <input name="name" id="edit-name" required maxlength="60" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-900 focus:outline-none focus:border-zinc-400" />
        </div>
        <div>
          <label class="block text-[11px] font-medium text-zinc-500 mb-1.5">站点地址 *</label>
          <input type="url" name="url" id="edit-url" required maxlength="255" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-900 focus:outline-none focus:border-zinc-400" />
        </div>
        <div>
          <label class="block text-[11px] font-medium text-zinc-500 mb-1.5">站长邮箱</label>
          <input type="email" name="email" id="edit-email" maxlength="255" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-900 focus:outline-none focus:border-zinc-400" placeholder="用于获取 WeAvatar 头像" />
        </div>
        <div>
          <label class="block text-[11px] font-medium text-zinc-500 mb-1.5">简介</label>
          <textarea name="description" id="edit-description" rows="3" maxlength="200" class="w-full p-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-900 focus:outline-none focus:border-zinc-400 resize-y"></textarea>
        </div>
        <div>
          <label class="block text-[11px] font-medium text-zinc-500 mb-1.5">排序值</label>
          <input type="number" name="sort_order" id="edit-sort" value="0" min="0" max="999" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-900 focus:outline-none focus:border-zinc-400" />
        </div>
      </div>
      <div class="px-5 py-3.5 bg-[#FAFAFA] border-t border-[#EAEAEA] flex justify-end gap-2 shrink-0">
        <button type="button" onclick="closeEditModal()" class="h-9 px-4 rounded-xl border border-[#EAEAEA] bg-white text-xs font-medium text-zinc-600">取消</button>
        <button type="submit" class="h-9 px-4 rounded-xl bg-zinc-900 text-white text-xs font-medium hover:bg-zinc-800">保存修改</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEditModal(link) {
  document.getElementById('edit-form').action = '/admin/links/' + link.id + '/update';
  document.getElementById('edit-name').value = link.name || '';
  document.getElementById('edit-url').value = link.url || '';
  document.getElementById('edit-email').value = link.email || '';
  document.getElementById('edit-description').value = link.description || '';
  document.getElementById('edit-sort').value = link.sort_order || 0;
  document.getElementById('edit-modal').classList.remove('hidden');
}
function closeEditModal() {
  document.getElementById('edit-modal').classList.add('hidden');
}
</script>
