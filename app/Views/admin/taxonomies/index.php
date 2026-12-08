<?php
/**
 * 分类与标签。左侧为文章分类目录与新建分类表单，右侧为全站标签云。
 * $categories 全部分类，每项带 total（该分类下的文章数）；$tags 全部标签，每项带 total（使用该标签的文章数）
 */
$layout = 'admin/layout';
$nav = 'taxonomies';
$pageTitle = '分类与标签';
$pageSubtitle = '文章分类目录与标签聚合';
?>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6">
  <div class="lg:col-span-7 space-y-4">
    <!-- 文章分类目录 -->
    <div class="bg-white rounded-2xl border border-[#EAEAEA] overflow-hidden">
      <div class="px-5 py-4 border-b border-[#EAEAEA] flex items-center justify-between">
        <h2 class="text-xs font-semibold text-zinc-900">文章分类目录</h2>
        <span class="text-[11px] text-zinc-400"><?= count($categories) ?> 个分类</span>
      </div>
      <?php if ($categories === []): ?>
        <div class="px-5 py-12 text-center text-xs text-zinc-400">还没有分类，在下方填写分类名称即可创建第一个分类。</div>
      <?php else: ?>
        <div class="divide-y divide-[#F1F5F9]">
          <?php foreach ($categories as $category): ?>
            <?php $description = (string) ($category['description'] ?? ''); ?>
            <div class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-[#FAFAFA]/70">
              <div class="min-w-0">
                <div class="flex items-center gap-2">
                  <span class="text-xs font-semibold text-zinc-900"><?= e($category['name']) ?></span>
                  <span class="text-[11px] font-mono text-zinc-400 truncate">/<?= e($category['slug']) ?></span>
                </div>
                <div class="text-[11px] text-zinc-500 mt-0.5 truncate"><?= e($description !== '' ? $description : '暂无描述') ?></div>
              </div>
              <div class="flex items-center gap-3 shrink-0">
                <span class="px-2 py-0.5 rounded-full bg-zinc-100 text-zinc-700 text-[11px] font-mono"><?= e($category['total']) ?> 篇</span>
                <form method="post" action="/admin/categories/<?= (int) $category['id'] ?>/delete" class="inline" data-name="<?= e($category['name']) ?>" onsubmit="return confirm('确定删除分类「' + this.getAttribute('data-name') + '」？该分类下的文章将变为未分类。')">
                  <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
                  <input type="hidden" name="back" value="/admin/taxonomies" />
                  <button type="submit" class="flex items-center justify-center h-8 px-2 text-xs text-zinc-400 hover:text-rose-600">删除</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- 新建分类 -->
    <form method="post" action="/admin/categories/store" class="bg-white p-5 rounded-2xl border border-[#EAEAEA] space-y-3 text-xs">
      <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
      <input type="hidden" name="back" value="/admin/taxonomies" />
      <h3 class="font-semibold text-zinc-900">新建分类</h3>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <input name="name" type="text" maxlength="255" required aria-label="分类名称" placeholder="分类名称 (如: 读书笔记)" class="h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white" />
        <input name="slug" type="text" maxlength="255" aria-label="缩略名" placeholder="缩略名 (如: reading)，留空则自动生成" class="h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] font-mono text-zinc-900 focus:outline-none focus:bg-white" />
      </div>
      <div class="flex flex-col sm:flex-row gap-2">
        <input name="description" type="text" aria-label="分类描述" placeholder="分类描述 (可选)" class="flex-1 h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white" />
        <button type="submit" class="flex items-center justify-center h-9 px-4 rounded-xl bg-zinc-900 text-white font-medium hover:bg-zinc-800 shrink-0">添加分类</button>
      </div>
    </form>
  </div>

  <!-- 右侧：全站标签聚合 -->
  <div class="lg:col-span-5">
    <div class="bg-white p-5 rounded-2xl border border-[#EAEAEA] space-y-4">
      <div class="flex items-center justify-between">
        <h2 class="text-xs font-semibold text-zinc-900">全站标签云</h2>
        <span class="text-[11px] text-zinc-400"><?= count($tags) ?> 个标签</span>
      </div>
      <p class="text-xs text-zinc-500 leading-relaxed">标签在撰写文章时自动建立索引关联，点击任意标签可快速检索对应文章。</p>
      <?php if ($tags === []): ?>
        <p class="text-xs text-zinc-400 py-6 text-center">还没有标签，撰写文章时填写的标签会出现在这里。</p>
      <?php else: ?>
        <div class="flex flex-wrap gap-2">
          <?php foreach ($tags as $tag): ?>
            <span class="group inline-flex items-center gap-1 h-8 pl-3 pr-1 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-700 transition hover:bg-zinc-100">
              <a href="/admin/posts?tag=<?= e(rawurlencode((string) $tag['name'])) ?>" class="flex items-center gap-1.5">
                <span>#<?= e($tag['name']) ?></span>
                <span class="text-[10px] font-mono text-zinc-400"><?= e($tag['total']) ?></span>
              </a>
              <form method="post" action="/admin/tags/<?= (int) $tag['id'] ?>/delete" class="inline" data-name="<?= e($tag['name']) ?>" onsubmit="return confirm('确定删除标签「' + this.getAttribute('data-name') + '」？该标签与所有文章的关联将被移除。')">
                <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
                <input type="hidden" name="back" value="/admin/taxonomies" />
                <button type="submit" title="删除标签" class="flex items-center justify-center w-5 h-5 rounded-md text-zinc-300 hover:text-rose-600 hover:bg-rose-50 transition">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-3 h-3"><path d="M18 6L6 18M6 6l12 12"/></svg>
                </button>
              </form>
            </span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
