<?php
/**
 * 评论管理：左侧是评论列表与回复弹窗，右侧是用户头衔面板。
 * $comments 顶层评论，每条带有 badge（头衔）、target_title（所在内容的标题）、replies（博主回复）；
 * $counts 各状态的顶层评论数量；$badges 全部头衔，rule 为规则说明文字；
 * $status 当前筛选的状态，空字符串表示全部；$currentUrl 当前页面地址，用作各表单的返回地址
 */
$layout = 'admin/layout';
$nav = 'comments';
$pageTitle = '评论管理';
$pageSubtitle = '访客评论审核与用户头衔规则';

// 顶部状态切换：全部与待审显示数量，其余只显示文字
$tabs = [
    ['status' => '', 'label' => '全部 (' . $counts['all'] . ')'],
    ['status' => 'pending', 'label' => '待审 (' . $counts['pending'] . ')'],
    ['status' => 'approved', 'label' => '已批准'],
    ['status' => 'spam', 'label' => '垃圾评论'],
];
?>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6">
  <div class="lg:col-span-8 space-y-4">
    <div class="inline-flex p-1 rounded-xl bg-white border border-[#EAEAEA] max-w-full overflow-x-auto no-scrollbar">
      <?php foreach ($tabs as $tab): ?>
        <?php $tabUrl = $tab['status'] === '' ? '/admin/comments' : '/admin/comments?status=' . $tab['status']; ?>
        <a href="<?= e($tabUrl) ?>" class="flex items-center h-7 px-3 rounded-lg text-xs font-medium whitespace-nowrap shrink-0 <?= $status === $tab['status'] ? 'bg-zinc-900 text-white' : 'text-zinc-500' ?>"><?= e($tab['label']) ?></a>
      <?php endforeach; ?>
    </div>

    <!-- 批量操作工具栏（独立 form，用 id 与勾选框关联） -->
    <form id="bulk-form" method="post" action="/admin/comments/bulk" class="space-y-3">
      <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
      <input type="hidden" name="back" value="<?= e($currentUrl) ?>" />
      <div class="bg-white p-3 rounded-2xl border border-[#EAEAEA] flex flex-wrap items-center gap-2">
        <select name="bulk_action" class="h-8 px-2 rounded-lg bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-700 focus:outline-none">
          <option value="approve">批量批准</option>
          <option value="spam">标记垃圾</option>
          <option value="delete">批量删除</option>
        </select>
        <button type="submit" onclick="return confirm('确定对勾选的评论执行操作？')" class="h-8 px-3 rounded-lg bg-zinc-900 text-white text-xs font-medium hover:bg-zinc-800">应用</button>
        <label class="flex items-center gap-1.5 text-[11px] text-zinc-500 cursor-pointer">
          <input type="checkbox" id="comment-select-all" onchange="toggleCommentSelectAll(this)" class="w-3.5 h-3.5 rounded border-zinc-300 text-zinc-900 focus:ring-0" />
          全选
        </label>
        <button type="button" onclick="invertCommentSelection()" class="text-[11px] text-zinc-400 hover:text-zinc-700">反选</button>
        <span class="text-[11px] text-zinc-400">勾选评论后批量操作</span>
      </div>
    </form>

      <?php if ($comments === []): ?>
        <div class="bg-white p-10 sm:p-12 rounded-2xl border border-[#EAEAEA] text-center">
          <p class="text-xs text-zinc-400"><?= e($status === '' ? '还没有评论。' : '暂无该状态的评论。') ?></p>
        </div>
      <?php endif; ?>

      <?php foreach ($comments as $comment): ?>
        <?php $isSpam = $comment['status'] === 'spam'; ?>
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EAEAEA] space-y-3">
          <div class="flex items-start justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
              <!-- 勾选框独立放在批量 form 里，用 form 属性关联 -->
              <input type="checkbox" name="ids[]" value="<?= (int) $comment['id'] ?>" form="bulk-form" class="w-4 h-4 rounded border-zinc-300 text-zinc-900 focus:ring-0 shrink-0 mt-0.5" />
              <div class="w-8 h-8 rounded-full bg-[#FAFAFA] border border-[#EAEAEA] flex items-center justify-center text-xs font-semibold text-zinc-700 shrink-0">
                <?= e(mb_substr($comment['nickname'], 0, 1)) ?>
              </div>
              <div class="min-w-0">
                <div class="flex items-center gap-1.5 flex-wrap">
                  <span class="text-xs font-semibold text-zinc-900"><?= e($comment['nickname']) ?></span>
                  <?= eira_badge_pill($comment['badge']) ?>
                </div>
                <div class="text-[11px] text-zinc-400 mt-0.5 truncate">
                  <?php if (!empty($comment['email'])): ?><span class="font-mono"><?= e($comment['email']) ?></span> · <?php endif; ?><?= e(eira_date((int) $comment['created_at'])) ?>
                </div>
              </div>
            </div>
            <div class="shrink-0"><?= eira_comment_status_badge($comment['status']) ?></div>
          </div>

          <p class="text-xs sm:text-sm text-zinc-700 leading-relaxed break-words"><?= e($comment['content']) ?></p>

          <?php foreach ($comment['replies'] as $reply): ?>
            <div class="p-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-600 leading-relaxed break-words">
              <span class="font-medium text-zinc-900">博主回复：</span><?= e($reply['content']) ?>
            </div>
          <?php endforeach; ?>

          <div class="pt-2 border-t border-[#F1F5F9] flex flex-wrap items-center justify-between gap-2 text-xs">
            <span class="text-[11px] text-zinc-400 truncate max-w-[200px] sm:max-w-[280px]">评于《<?= e($comment['target_title']) ?>》</span>
            <div class="flex items-center gap-2 shrink-0">
              <?php if ($comment['status'] === 'pending'): ?>
                <form method="post" action="/admin/comments/<?= (int) $comment['id'] ?>/approve">
                  <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
                  <input type="hidden" name="back" value="<?= e($currentUrl) ?>" />
                  <button type="submit" class="flex items-center justify-center h-8 px-2.5 rounded-lg bg-emerald-50 text-emerald-700 font-medium">批准</button>
                </form>
              <?php endif; ?>
              <button type="button" onclick="openReplyModal(this)" data-id="<?= (int) $comment['id'] ?>" data-nickname="<?= e($comment['nickname']) ?>" data-content="<?= e($comment['content']) ?>" class="h-8 px-2.5 rounded-lg bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-700">回复</button>
              <?php if ($isSpam): ?>
                <form method="post" action="/admin/comments/<?= (int) $comment['id'] ?>/approve">
                  <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
                  <input type="hidden" name="back" value="<?= e($currentUrl) ?>" />
                  <button type="submit" class="flex items-center justify-center h-8 px-2.5 rounded-lg bg-emerald-50 text-emerald-700 font-medium">移出垃圾</button>
                </form>
              <?php else: ?>
                <form method="post" action="/admin/comments/<?= (int) $comment['id'] ?>/spam">
                  <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
                  <input type="hidden" name="back" value="<?= e($currentUrl) ?>" />
                  <button type="submit" class="flex items-center justify-center h-8 px-2 rounded-lg text-zinc-400 hover:text-rose-600">标记垃圾</button>
                </form>
              <?php endif; ?>
              <form method="post" action="/admin/comments/<?= (int) $comment['id'] ?>/delete" onsubmit="return confirm('确定删除这条评论及其全部回复？')">
                <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
                <input type="hidden" name="back" value="<?= e($currentUrl) ?>" />
                <button type="submit" class="flex items-center justify-center h-8 px-2 rounded-lg text-zinc-400 hover:text-rose-600">删除</button>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>

    <!-- 分页导航 -->
    <?= $pager->toHtml('/admin/comments', ['status' => $status]) ?>
  </div>

  <!-- 右侧：用户头衔 -->
  <div class="lg:col-span-4">
    <div class="bg-white p-5 rounded-2xl border border-[#EAEAEA] space-y-4">
      <div>
        <h3 class="text-xs font-semibold text-zinc-900">用户头衔</h3>
        <p class="text-[11px] text-zinc-400 mt-1">按规则自动为评论者佩戴头衔徽章。</p>
      </div>
      <div class="space-y-2">
        <?php foreach ($badges as $badge): ?>
          <div class="p-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] flex items-center justify-between gap-2">
            <div class="min-w-0">
              <?= eira_badge_pill($badge) ?>
              <div class="text-[11px] text-zinc-500 mt-1 break-words"><?= e($badge['rule']) ?></div>
            </div>
            <form method="post" action="/admin/badges/<?= (int) $badge['id'] ?>/delete" onsubmit="return confirm('确定删除该头衔？')" class="shrink-0">
              <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
              <input type="hidden" name="back" value="<?= e($currentUrl) ?>" />
              <button type="submit" class="flex items-center justify-center h-8 px-2.5 rounded-lg text-xs text-zinc-400 hover:text-rose-600">删除</button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
      <form method="post" action="/admin/badges/store" class="pt-3 border-t border-[#F1F5F9] space-y-2">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
        <input type="hidden" name="back" value="<?= e($currentUrl) ?>" />
        <input name="name" type="text" placeholder="新头衔名称" aria-label="头衔名称" required class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-900 focus:outline-none focus:bg-white" />
        <input name="email" type="email" placeholder="匹配邮箱" aria-label="匹配邮箱" required class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-900 focus:outline-none focus:bg-white" />
        <div class="flex items-center justify-between gap-2">
          <p class="text-[11px] text-zinc-400">填写该邮箱的访客将佩戴此头衔</p>
          <button type="submit" class="flex items-center justify-center h-9 px-3.5 rounded-xl bg-zinc-900 text-white text-xs font-medium shrink-0">添加</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- 回复评论的弹窗：提交地址由脚本按所回复的评论设置 -->
<div id="reply-modal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="reply-modal-title">
  <div class="absolute inset-0 bg-zinc-900/25 backdrop-blur-[1px]" onclick="closeReplyModal()"></div>
  <div class="relative z-10 w-full max-w-md mx-auto mt-16 sm:mt-24 px-3 sm:px-4">
    <form id="reply-form" method="post" action="" class="bg-white rounded-2xl border border-[#EAEAEA] shadow-xl overflow-hidden">
      <input type="hidden" id="reply-target-id" name="id" value="" />
      <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
      <input type="hidden" name="back" value="<?= e($currentUrl) ?>" />
      <div class="px-5 py-4 border-b border-[#EAEAEA] flex items-center justify-between">
        <h3 id="reply-modal-title" class="text-sm font-semibold text-zinc-900">回复访客评论</h3>
        <button type="button" onclick="closeReplyModal()" class="w-8 h-8 rounded-lg flex items-center justify-center text-zinc-400 hover:text-zinc-900">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>
      <div class="p-5 space-y-3 text-xs">
        <div id="reply-quote" class="p-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-500 leading-relaxed line-clamp-3"></div>
        <textarea id="reply-modal-textarea" name="content" rows="4" required placeholder="输入回复内容，发送后原评论将自动公开" class="w-full p-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white focus:border-zinc-400"></textarea>
      </div>
      <div class="px-5 py-3.5 bg-[#FAFAFA] border-t border-[#EAEAEA] flex justify-end gap-2">
        <button type="button" onclick="closeReplyModal()" class="flex items-center justify-center h-9 px-4 rounded-xl border border-[#EAEAEA] bg-white text-xs font-medium text-zinc-600">取消</button>
        <button type="submit" class="flex items-center justify-center h-9 px-4 rounded-xl bg-zinc-900 text-white text-xs font-medium">发送回复</button>
      </div>
    </form>
  </div>
</div>

<script>
  // 打开回复弹窗：标题、引用与提交地址随所回复的评论变化
  function openReplyModal(button) {
    var id = button.dataset.id;
    document.getElementById('reply-target-id').value = id;
    document.getElementById('reply-modal-title').textContent = '回复 @' + button.dataset.nickname;
    document.getElementById('reply-quote').textContent = button.dataset.content;
    document.getElementById('reply-form').action = '/admin/comments/' + id + '/reply';
    document.getElementById('reply-modal-textarea').value = '';
    document.getElementById('reply-modal').classList.remove('hidden');
    document.getElementById('reply-modal-textarea').focus();
  }

  function closeReplyModal() {
    document.getElementById('reply-modal').classList.add('hidden');
  }

  // 评论批量全选/反选
  function toggleCommentSelectAll(master) {
    document.querySelectorAll('input[name="ids[]"][form="bulk-form"]').forEach(cb => { cb.checked = master.checked; });
  }
  function invertCommentSelection() {
    document.querySelectorAll('input[name="ids[]"][form="bulk-form"]').forEach(cb => { cb.checked = !cb.checked; });
  }
</script>
