<?php
/**
 * 用户管理：注册用户列表、角色修改、删除
 */
$layout = 'admin/layout';
$nav = 'users';
$pageTitle = '用户管理';
$pageSubtitle = '前台注册的用户列表与角色管理';
?>
<div class="space-y-5">
  <div class="bg-white rounded-2xl border border-[#EAEAEA] overflow-hidden">
    <?php if ($users === []): ?>
      <div class="p-10 text-center text-xs text-zinc-400">还没有注册用户。</div>
    <?php else: ?>
      <table class="w-full text-xs">
        <thead>
          <tr class="bg-[#FAFAFA] border-b border-[#EAEAEA] text-zinc-500">
            <th class="text-left font-medium px-5 py-3">用户</th>
            <th class="text-left font-medium px-5 py-3">邮箱</th>
            <th class="text-left font-medium px-5 py-3">角色</th>
            <th class="text-left font-medium px-5 py-3">注册时间</th>
            <th class="text-right font-medium px-5 py-3">操作</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#F1F5F9]">
          <?php foreach ($users as $user): ?>
            <tr class="hover:bg-[#FAFAFA]/70 transition">
              <td class="px-5 py-3.5">
                <div class="flex items-center gap-2.5">
                  <div class="w-8 h-8 rounded-full bg-zinc-900 text-white flex items-center justify-center text-xs font-semibold shrink-0">
                    <?= e(mb_substr($user['display_name'] ?: $user['username'], 0, 1)) ?>
                  </div>
                  <div>
                    <div class="font-medium text-zinc-900"><?= e($user['display_name'] ?: $user['username']) ?></div>
                    <div class="text-[11px] text-zinc-400 font-mono">@<?= e($user['username']) ?></div>
                  </div>
                </div>
              </td>
              <td class="px-5 py-3.5 text-zinc-600 font-mono"><?= e($user['email']) ?></td>
              <td class="px-5 py-3.5">
                <?php
                  $roleBadge = [
                    'admin' => ['bg-zinc-900 text-white', '管理员'],
                    'contributor' => ['bg-emerald-100 text-emerald-700', '贡献者'],
                    'subscriber' => ['bg-zinc-100 text-zinc-600', '订阅者'],
                  ];
                  [$badgeClass, $badgeText] = $roleBadge[$user['role']] ?? ['bg-zinc-100 text-zinc-600', $user['role']];
                ?>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full <?= e($badgeClass) ?> text-[10px] font-medium"><?= e($badgeText) ?></span>
              </td>
              <td class="px-5 py-3.5 text-zinc-500"><?= e(eira_date((int) $user['created_at'])) ?></td>
              <td class="px-5 py-3.5">
                <div class="flex items-center justify-end gap-2">
                  <!-- 角色切换 -->
                  <form method="post" action="/admin/users/<?= (int) $user['id'] ?>/role" class="flex items-center gap-1">
                    <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
                    <input type="hidden" name="back" value="/admin/users" />
                    <select name="role" class="h-7 px-1.5 rounded-lg bg-[#FAFAFA] border border-[#EAEAEA] text-[11px] text-zinc-700 focus:outline-none" onchange="this.form.submit()">
                      <option value="subscriber" <?= $user['role'] === 'subscriber' ? 'selected' : '' ?>>订阅者</option>
                      <option value="contributor" <?= $user['role'] === 'contributor' ? 'selected' : '' ?>>贡献者</option>
                      <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>管理员</option>
                    </select>
                  </form>
                  <!-- 删除 -->
                  <form method="post" action="/admin/users/<?= (int) $user['id'] ?>/delete" onsubmit="return confirm('确定删除该用户？删除后不可恢复。')">
                    <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
                    <input type="hidden" name="back" value="/admin/users" />
                    <button type="submit" class="h-7 px-2 rounded-lg text-[11px] text-zinc-400 hover:text-rose-600">删除</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

  <!-- 分页导航 -->
  <?= $pager->toHtml('/admin/users', []) ?>
</div>
