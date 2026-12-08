<?php
/**
 * 控制台（后台首页）。
 * $stats 统计数字；$categories 全部分类；$categoryNames 分类 id => 名称；$comments 最新评论（post_title 为所在内容的标题）；$posts 近期文章
 */
$layout = 'admin/layout';
$nav = 'dashboard';
$pageTitle = '控制台';
$pageSubtitle = '站点运行概览与草稿便签';
$pageActions = '<a href="/admin/posts/write" class="flex items-center justify-center h-9 px-4 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-medium transition">+ 撰写文章</a>';
?>

<div class="space-y-6">
  <!-- 统计卡片 -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
    <a href="/admin/posts" class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EAEAEA] hover:border-zinc-300 transition">
      <div class="text-xs text-zinc-400">已发布文章</div>
      <div class="mt-2 flex items-baseline justify-between gap-1">
        <span class="text-xl sm:text-2xl font-semibold tracking-tight text-zinc-900"><?= e($stats['published']) ?></span>
        <span class="text-[11px] text-zinc-400 truncate"><?= e($stats['drafts']) ?> 篇草稿</span>
      </div>
    </a>

    <a href="/admin/comments" class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EAEAEA] hover:border-zinc-300 transition">
      <div class="text-xs text-zinc-400">待审评论</div>
      <div class="mt-2 flex items-baseline justify-between gap-1">
        <span class="text-xl sm:text-2xl font-semibold tracking-tight <?= $stats['pendingComments'] > 0 ? 'text-amber-600' : 'text-zinc-900' ?>"><?= e($stats['pendingComments']) ?></span>
        <span class="text-[11px] text-zinc-400 truncate">共 <?= e($stats['comments']) ?> 条</span>
      </div>
    </a>

    <a href="/admin/pages" class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EAEAEA] hover:border-zinc-300 transition">
      <div class="text-xs text-zinc-400">独立页面</div>
      <div class="mt-2 flex items-baseline justify-between gap-1">
        <span class="text-xl sm:text-2xl font-semibold tracking-tight text-zinc-900"><?= e($stats['pages']) ?></span>
        <span class="text-[11px] text-zinc-400 truncate">单页模板</span>
      </div>
    </a>

    <a href="/admin/posts" class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EAEAEA] hover:border-zinc-300 transition">
      <div class="text-xs text-zinc-400">全站浏览量</div>
      <div class="mt-2 flex items-baseline justify-between gap-1">
        <span class="text-xl sm:text-2xl font-semibold tracking-tight text-zinc-900"><?= e(number_format((int) $stats['views'])) ?></span>
        <span class="text-[11px] text-zinc-400 truncate">文章浏览量合计</span>
      </div>
    </a>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6">
    <!-- 快速草稿：保存后进入文章草稿箱 -->
    <div class="lg:col-span-5 bg-white p-5 rounded-2xl border border-[#EAEAEA]">
      <form method="post" action="/admin/quick-draft" class="space-y-3">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
        <input type="hidden" name="back" value="/admin" />
        <div class="flex items-center justify-between">
          <h2 class="text-xs font-semibold text-zinc-900">快速草稿</h2>
          <span class="text-[11px] text-zinc-400">保存进入草稿箱</span>
        </div>
        <input name="title" type="text" placeholder="拟定文章标题..." class="w-full h-9 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:bg-white focus:border-zinc-400" />
        <textarea name="content" rows="4" placeholder="记录文章灵感、大纲或参考资料片段..." class="w-full p-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs leading-relaxed text-zinc-800 placeholder:text-zinc-400 focus:outline-none focus:bg-white focus:border-zinc-400 resize-none"></textarea>
        <div class="flex items-center justify-end gap-2 pt-1">
          <?php if ($categories !== []): ?>
          <select name="category_id" aria-label="草稿分类" class="h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-600 focus:outline-none max-w-[140px] mr-auto">
            <option value="">未分类</option>
            <?php foreach ($categories as $categoryItem): ?>
            <option value="<?= e($categoryItem['id']) ?>"><?= e($categoryItem['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <?php endif; ?>
          <button type="submit" class="flex items-center justify-center h-9 px-4 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-medium transition shrink-0">存入草稿箱</button>
        </div>
      </form>
    </div>

    <!-- 最新评论：待审的可以直接批准 -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-[#EAEAEA] overflow-hidden flex flex-col">
      <div class="px-5 py-4 border-b border-[#EAEAEA] flex items-center justify-between">
        <h2 class="text-xs font-semibold text-zinc-900">最新评论</h2>
        <a href="/admin/comments" class="text-xs text-zinc-400 hover:text-zinc-900">全部评论 →</a>
      </div>
      <div class="divide-y divide-[#F1F5F9] flex-1">
        <?php if ($comments === []): ?>
        <p class="px-5 py-10 text-center text-xs text-zinc-400">还没有评论</p>
        <?php endif; ?>
        <?php foreach ($comments as $comment): ?>
        <?php $commentId = (int) $comment['id']; ?>
        <div class="p-4 sm:px-5 hover:bg-[#FAFAFA]/70 transition space-y-2">
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0 flex-wrap">
              <span class="text-xs font-medium text-zinc-900"><?= e($comment['nickname']) ?></span>
              <?= eira_badge_pill(Eira\Models\Badge::forComment($comment)) ?>
            </div>
            <span class="text-[11px] font-mono text-zinc-400 shrink-0"><?= e(eira_date((int) $comment['created_at'], 'm-d H:i')) ?></span>
          </div>
          <p class="text-xs text-zinc-600 leading-relaxed line-clamp-2"><?= e($comment['content']) ?></p>
          <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5 text-[11px]">
            <span class="text-zinc-400 truncate max-w-[200px] sm:max-w-[260px]">《<?= e($comment['post_title'] ?: '原内容已删除') ?>》</span>
            <div class="flex items-center gap-3 shrink-0">
              <?= eira_comment_status_badge($comment['status']) ?>
              <?php if ($comment['status'] === 'pending'): ?>
              <form method="post" action="/admin/comments/<?= $commentId ?>/approve" class="inline">
                <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
                <input type="hidden" name="back" value="/admin" />
                <button type="submit" class="flex items-center justify-center h-7 px-2.5 rounded-lg bg-emerald-50 text-emerald-700 font-medium">批准</button>
              </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- 近期文章 -->
  <div class="bg-white rounded-2xl border border-[#EAEAEA] overflow-hidden">
    <div class="px-5 py-4 border-b border-[#EAEAEA] flex items-center justify-between">
      <h2 class="text-xs font-semibold text-zinc-900">近期文章</h2>
      <a href="/admin/posts" class="text-xs text-zinc-400 hover:text-zinc-900">所有文章 →</a>
    </div>
    <div class="divide-y divide-[#F1F5F9]">
      <?php if ($posts === []): ?>
      <p class="px-5 py-10 text-center text-xs text-zinc-400">还没有文章</p>
      <?php endif; ?>
      <?php foreach ($posts as $item): ?>
      <div class="px-4 sm:px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-[#FAFAFA]/70 transition">
        <div class="min-w-0 flex items-center gap-2">
          <?php if (!empty($item['is_pinned'])): ?>
          <span class="px-1.5 py-0.5 rounded text-[10px] font-medium bg-zinc-900 text-white shrink-0">置顶</span>
          <?php endif; ?>
          <?= eira_post_status_badge($item['status']) ?>
          <a href="/admin/posts/<?= e((int) $item['id']) ?>/edit" class="text-xs font-medium text-zinc-900 hover:underline truncate text-left"><?= e($item['title']) ?></a>
        </div>
        <div class="flex items-center gap-3 text-[11px] text-zinc-400 shrink-0 pl-0.5 sm:pl-0">
          <span><?= e($categoryNames[(int) $item['category_id']] ?? '未分类') ?></span>
          <span>·</span>
          <span class="font-mono"><?= e(eira_date((int) ($item['published_at'] ?: $item['updated_at']), 'Y-m-d')) ?></span>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- 热门文章（按浏览量） -->
  <div class="bg-white rounded-2xl border border-[#EAEAEA] overflow-hidden">
    <div class="px-5 py-4 border-b border-[#EAEAEA]">
      <h2 class="text-xs font-semibold text-zinc-900">热门文章</h2>
    </div>
    <?php if ($hotPosts === []): ?>
      <div class="px-5 py-10 text-center text-xs text-zinc-400">还没有文章浏览数据。</div>
    <?php else: ?>
      <div class="divide-y divide-[#F1F5F9]">
        <?php foreach ($hotPosts as $index => $post): ?>
          <a href="/admin/posts/<?= (int) $post['id'] ?>/edit" class="px-5 py-3 flex items-center gap-3 hover:bg-[#FAFAFA]/70 transition">
            <span class="w-5 h-5 rounded-lg bg-zinc-100 text-zinc-600 text-[10px] font-semibold flex items-center justify-center shrink-0"><?= $index + 1 ?></span>
            <span class="flex-1 text-xs text-zinc-800 truncate"><?= e($post['title']) ?></span>
            <span class="text-[11px] font-mono text-zinc-400 shrink-0"><?= e($post['views']) ?> 次浏览</span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
