<?php
/**
 * 系统设置。$settings 为当前设置：site_title、site_subtitle、site_url、posts_per_page 为字符串，
 * require_name_email、moderate_first_time 表示对应的复选框是否勾选
 */
$layout = 'admin/layout';
$nav = 'settings';
$pageTitle = '系统设置';
$pageSubtitle = '站点基础参数与评论审核规则';
?>
<form method="post" action="/admin/settings" class="max-w-2xl space-y-5">
  <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
  <input type="hidden" name="back" value="/admin/settings" />

  <div class="bg-white p-5 sm:p-6 rounded-2xl border border-[#EAEAEA] space-y-4 text-xs">
    <h3 class="text-sm font-semibold text-zinc-900 pb-2 border-b border-[#F1F5F9]">站点基础配置</h3>
    <label class="block">
      <span class="block font-medium text-zinc-700 mb-1.5">站点名称</span>
      <input name="site_title" type="text" maxlength="255" required value="<?= e($settings['site_title']) ?>" class="w-full h-9 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white focus:border-zinc-400" />
    </label>
    <label class="block">
      <span class="block font-medium text-zinc-700 mb-1.5">站点副标题</span>
      <input name="site_subtitle" type="text" maxlength="255" value="<?= e($settings['site_subtitle']) ?>" class="w-full h-9 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white focus:border-zinc-400" />
    </label>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <label class="block">
        <span class="block font-medium text-zinc-700 mb-1.5">站点地址 (URL)</span>
        <input name="site_url" type="text" maxlength="255" placeholder="https://example.com" value="<?= e($settings['site_url']) ?>" class="w-full h-9 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] font-mono text-zinc-800 focus:outline-none focus:bg-white" />
      </label>
      <label class="block">
        <span class="block font-medium text-zinc-700 mb-1.5">每页文章显示数</span>
        <input name="posts_per_page" type="number" min="1" max="100" step="1" value="<?= e($settings['posts_per_page']) ?>" class="w-full h-9 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] font-mono text-zinc-800 focus:outline-none focus:bg-white" />
      </label>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <label class="block">
        <span class="block font-medium text-zinc-700 mb-1.5">每页评论显示数</span>
        <input name="comments_per_page" type="number" min="1" max="100" step="1" value="<?= e($settings['comments_per_page']) ?>" class="w-full h-9 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] font-mono text-zinc-800 focus:outline-none focus:bg-white" />
      </label>
      <label class="block">
        <span class="block font-medium text-zinc-700 mb-1.5">时区</span>
        <select name="timezone" class="w-full h-9 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white">
          <?php
          $tzChoices = [
            'Asia/Shanghai' => '中国标准时间 (Asia/Shanghai)',
            'Asia/Hong_Kong' => '香港 (Asia/Hong_Kong)',
            'Asia/Taipei' => '台北 (Asia/Taipei)',
            'Asia/Tokyo' => '东京 (Asia/Tokyo)',
            'Asia/Singapore' => '新加坡 (Asia/Singapore)',
            'Asia/Seoul' => '首尔 (Asia/Seoul)',
            'Australia/Sydney' => '悉尼 (Australia/Sydney)',
            'Europe/London' => '伦敦 (Europe/London)',
            'Europe/Paris' => '巴黎 (Europe/Paris)',
            'America/New_York' => '纽约 (America/New_York)',
            'America/Chicago' => '芝加哥 (America/Chicago)',
            'America/Los_Angeles' => '洛杉矶 (America/Los_Angeles)',
            'UTC' => 'UTC 协调世界时',
          ];
          foreach ($tzChoices as $val => $label):
          ?>
            <option value="<?= e($val) ?>"<?= $settings['timezone'] === $val ? ' selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="block">
        <span class="block font-medium text-zinc-700 mb-1.5">日期格式</span>
        <select name="date_format" class="w-full h-9 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white">
          <?php
          $dfChoices = [
            'Y-m-d' => '2026-12-09 (Y-m-d)',
            'Y-m-d H:i' => '2026-12-09 14:30 (Y-m-d H:i)',
            'm/d/Y' => '12/09/2026 (m/d/Y)',
            'd/m/Y' => '09/12/2026 (d/m/Y)',
            'Y年m月d日' => '2026年12月09日',
            'Y年m月d日 H:i' => '2026年12月09日 14:30',
          ];
          foreach ($dfChoices as $val => $label):
          ?>
            <option value="<?= e($val) ?>"<?= $settings['date_format'] === $val ? ' selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
    <p class="text-[11px] text-zinc-400">日期格式参考 PHP date() 语法，如 <code>Y-m-d H:i</code>、<code>m/d/Y</code>。时区参考 PHP 时区列表，如 <code>Asia/Shanghai</code>、<code>Asia/Tokyo</code>。</p>
  </div>

  <div class="bg-white p-5 sm:p-6 rounded-2xl border border-[#EAEAEA] space-y-4 text-xs">
    <h3 class="text-sm font-semibold text-zinc-900 pb-2 border-b border-[#F1F5F9]">评论审核策略</h3>
    <label class="flex items-center justify-between gap-3 py-1 cursor-pointer">
      <div>
        <div class="font-medium text-zinc-800">强制访客填写昵称与有效邮箱</div>
        <div class="text-[11px] text-zinc-400 mt-0.5">用于防垃圾校验及自动关联用户头衔</div>
      </div>
      <span class="shrink-0">
        <!-- 未勾选时由这个隐藏域提交 0 -->
        <input type="hidden" name="require_name_email" value="0" />
        <input type="checkbox" name="require_name_email" value="1"<?= $settings['require_name_email'] ? ' checked' : '' ?> class="w-4 h-4 rounded border-zinc-300 text-zinc-900 focus:ring-0" />
      </span>
    </label>
    <label class="flex items-center justify-between gap-3 py-1 cursor-pointer">
      <div>
        <div class="font-medium text-zinc-800">新访客首次评论必须经过审核</div>
        <div class="text-[11px] text-zinc-400 mt-0.5">已有历史批准记录的邮箱再次留言将直接公开</div>
      </div>
      <span class="shrink-0">
        <input type="hidden" name="moderate_first_time" value="0" />
        <input type="checkbox" name="moderate_first_time" value="1"<?= $settings['moderate_first_time'] ? ' checked' : '' ?> class="w-4 h-4 rounded border-zinc-300 text-zinc-900 focus:ring-0" />
      </span>
    </label>

    <!-- 头像镜像源 -->
    <div class="pt-3 border-t border-[#F1F5F9]">
      <label class="block text-xs font-medium text-zinc-700 mb-1.5">头像镜像源</label>
      <input type="url" name="avatar_mirror" value="<?= e($settings['avatar_mirror']) ?>" placeholder="https://weavatar.com/avatar/" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-900 focus:outline-none focus:bg-white" />
      <p class="text-[11px] text-zinc-400 mt-1">默认 WeAvatar（QQ 邮箱自动取 QQ 头像），可改为其他镜像如 <code>https://cravatar.cn/avatar/</code></p>
    </div>

    <div class="pt-3 border-t border-[#F1F5F9] flex justify-end">
      <button type="submit" class="flex items-center justify-center w-full sm:w-auto h-9 px-5 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-white font-medium transition">保存系统设置</button>
    </div>
  </div>
</form>

<!-- 个人资料修改 -->
<form method="post" action="/admin/settings/profile" class="max-w-2xl space-y-5">
  <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
  <input type="hidden" name="back" value="/admin/settings" />

  <div class="bg-white p-5 sm:p-6 rounded-2xl border border-[#EAEAEA] space-y-4 text-xs">
    <h3 class="text-sm font-semibold text-zinc-900 pb-2 border-b border-[#F1F5F9]">个人资料</h3>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <label class="block">
        <span class="block font-medium text-zinc-700 mb-1.5">登录用户名</span>
        <input type="text" value="<?= e((string) ($authUser['username'] ?? '')) ?>" disabled class="w-full h-9 px-3.5 rounded-xl bg-[#F5F5F5] border border-[#EAEAEA] text-zinc-400 cursor-not-allowed" />
      </label>
      <label class="block">
        <span class="block font-medium text-zinc-700 mb-1.5">昵称</span>
        <input name="display_name" type="text" maxlength="100" required value="<?= e((string) ($authUser['display_name'] ?? '')) ?>" class="w-full h-9 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white focus:border-zinc-400" />
      </label>
    </div>
    <label class="block">
      <span class="block font-medium text-zinc-700 mb-1.5">邮箱</span>
      <input name="email" type="email" maxlength="255" required value="<?= e((string) ($authUser['email'] ?? '')) ?>" class="w-full h-9 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white focus:border-zinc-400" />
    </label>

    <div class="pt-4 border-t border-[#F1F5F9] space-y-3">
      <h4 class="font-medium text-zinc-800">修改密码（留空则不修改）</h4>
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <label class="block">
          <span class="block font-medium text-zinc-700 mb-1.5">当前密码</span>
          <input name="old_password" type="password" maxlength="255" autocomplete="current-password" class="w-full h-9 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white" />
        </label>
        <label class="block">
          <span class="block font-medium text-zinc-700 mb-1.5">新密码</span>
          <input name="new_password" type="password" maxlength="255" autocomplete="new-password" class="w-full h-9 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white" />
        </label>
        <label class="block">
          <span class="block font-medium text-zinc-700 mb-1.5">确认新密码</span>
          <input name="new_password_confirm" type="password" maxlength="255" autocomplete="new-password" class="w-full h-9 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white" />
        </label>
      </div>
      <p class="text-[11px] text-zinc-400">新密码至少 8 位。只填昵称和邮箱也可以单独保存资料，不修改密码。</p>
    </div>

    <div class="pt-3 border-t border-[#F1F5F9] flex justify-end">
      <button type="submit" class="flex items-center justify-center w-full sm:w-auto h-9 px-5 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-white font-medium transition">保存个人资料</button>
    </div>
  </div>
</form>
