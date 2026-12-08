<?php
/**
 * 外观：前端主题的切换与各主题独立声明的配置项。
 * $themes 为全部主题，每项包含 name、version、author、description、preview_text、dir（目录名）、active、options（配置项）
 */
$layout = 'admin/layout';
$nav = 'themes';
$pageTitle = '外观';
$pageSubtitle = '前端主题切换与独立配置（与核心系统解耦）';
?>
<div class="space-y-4 sm:space-y-5">
  <div class="p-4 rounded-2xl bg-white border border-[#EAEAEA] text-xs text-zinc-600 leading-relaxed space-y-1">
    <p>系统核心与前端主题完全解耦：切换主题不会改动文章、独立页面、自定义字段或评论数据。</p>
    <p>安装新主题：上传 zip 压缩包（内含 theme.json），系统会自动解压到 content/themes/ 目录。</p>
  </div>

  <!-- 上传主题 -->
  <form method="post" action="/admin/themes/upload" enctype="multipart/form-data" class="bg-white p-4 sm:p-5 rounded-2xl border border-[#EAEAEA] space-y-3 text-xs">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
    <input type="hidden" name="back" value="/admin/themes" />
    <h3 class="font-semibold text-zinc-900">上传新主题</h3>
    <div class="flex flex-col sm:flex-row gap-2">
      <input type="file" name="theme_zip" accept=".zip" required class="flex-1 h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-700 text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-zinc-100 file:text-zinc-700 hover:file:bg-zinc-200 file:cursor-pointer" />
      <button type="submit" class="flex items-center justify-center h-9 px-4 rounded-xl bg-zinc-900 text-white font-medium hover:bg-zinc-800 shrink-0">上传安装</button>
    </div>
    <p class="text-[11px] text-zinc-400">支持 zip 格式，最大 10MB。压缩包需包含 theme.json 清单文件。</p>
  </form>

  <?php if ($themes === []): ?>
    <div class="bg-white rounded-2xl border border-[#EAEAEA] p-4 text-xs text-zinc-400">content/themes 目录下还没有主题。</div>
  <?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-5">
      <?php foreach ($themes as $i => $theme): ?>
        <?php $activateConfirm = '确定启用主题「' . $theme['name'] . '」？'; ?>
        <div class="bg-white rounded-2xl border <?= $theme['active'] ? 'border-zinc-900' : 'border-[#EAEAEA]' ?> overflow-hidden flex flex-col justify-between">
          <div>
            <div class="h-32 sm:h-36 bg-[#FAFAFA] border-b border-[#EAEAEA] flex flex-col items-center justify-center p-4">
              <div class="text-xs font-semibold tracking-wide text-zinc-800"><?= e($theme['preview_text'] ?? '') ?></div>
              <div class="text-[11px] font-mono text-zinc-400 mt-1">v<?= e($theme['version'] ?? '') ?> · <?= e($theme['author'] ?? '') ?></div>
            </div>
            <div class="p-4 sm:p-5 space-y-2">
              <div class="flex items-center justify-between gap-2">
                <h3 class="text-sm font-semibold text-zinc-900"><?= e($theme['name']) ?></h3>
                <?php if ($theme['active']): ?>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-zinc-900 text-white shrink-0">当前启用</span>
                <?php endif; ?>
              </div>
              <p class="text-xs text-zinc-500 leading-relaxed"><?= e($theme['description']) ?></p>
            </div>
          </div>

          <div class="px-4 sm:px-5 py-3.5 bg-[#FAFAFA] border-t border-[#EAEAEA] flex items-center gap-2">
            <?php if ($theme['active']): ?>
              <button type="button" onclick="openThemeOptions(<?= $i ?>)" class="w-full h-9 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-medium transition">主题设置</button>
            <?php else: ?>
              <form method="post" action="/admin/themes/<?= e($theme['dir']) ?>/activate" onsubmit="return confirm(<?= e(json_encode($activateConfirm)) ?>)" class="flex-1">
                <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
                <input type="hidden" name="back" value="/admin/themes" />
                <button type="submit" class="flex items-center justify-center w-full h-9 rounded-xl border border-[#EAEAEA] bg-white hover:bg-zinc-50 text-xs font-medium text-zinc-800 transition">启用主题</button>
              </form>
              <button type="button" onclick="openThemeOptions(<?= $i ?>)" class="h-9 px-3 rounded-xl border border-[#EAEAEA] bg-white hover:bg-zinc-50 text-xs text-zinc-600">选项</button>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php foreach ($themes as $i => $theme): ?>
  <?php
  // 当前主题的配置项；声明了哪些键，表单里就只有哪些键
  $hasOptions = $theme['options'] !== [];
  ?>
  <!-- 主题配置弹窗：每个主题各一个，点击按钮时显示 -->
  <div id="theme-options-<?= $i ?>" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-zinc-900/25 backdrop-blur-[1px]" onclick="closeThemeOptions(<?= $i ?>)"></div>
    <div class="relative z-10 w-full max-w-lg mx-auto mt-10 sm:mt-20 px-3 sm:px-4">
      <form method="post" action="/admin/themes/<?= e($theme['dir']) ?>/options" class="bg-white rounded-2xl border border-[#EAEAEA] shadow-xl overflow-hidden flex flex-col max-h-[85vh]">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
        <input type="hidden" name="back" value="/admin/themes" />
        <div class="px-5 py-4 border-b border-[#EAEAEA] flex items-center justify-between shrink-0">
          <div class="min-w-0 pr-2">
            <h3 class="text-sm font-semibold text-zinc-900 truncate"><?= e($theme['name']) ?> · 设置</h3>
            <p class="text-[11px] text-zinc-400 mt-0.5 truncate">以下配置项由主题自己声明，与系统核心分离</p>
          </div>
          <button type="button" onclick="closeThemeOptions(<?= $i ?>)" aria-label="关闭" class="w-8 h-8 rounded-lg flex items-center justify-center text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 shrink-0">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
          </button>
        </div>
        <div class="p-5 space-y-4 text-xs overflow-y-auto">
          <?php if (!$hasOptions): ?>
            <p class="text-zinc-400">该主题没有声明任何配置项。</p>
          <?php endif; ?>
          <?php foreach ($theme['options'] as $option): ?>
            <?php
            $type = $option['type'] ?? 'text';
            $label = (string) ($option['label'] ?? $option['key'] ?? '');
            $field = 'options[' . (string) ($option['key'] ?? '') . ']';
            $value = (string) ($option['value'] ?? '');
            $choices = is_array($option['choices'] ?? null) ? $option['choices'] : [];
            ?>
            <?php if ($type === 'checkbox'): ?>
              <label class="flex items-center justify-between gap-3 py-2 border-b border-[#F1F5F9] cursor-pointer">
                <span class="font-medium text-zinc-800"><?= e($label) ?></span>
                <span class="shrink-0">
                  <!-- 未勾选时由这个隐藏域提交 0 -->
                  <input type="hidden" name="<?= e($field) ?>" value="0" />
                  <input type="checkbox" name="<?= e($field) ?>" value="1"<?= $value === '1' ? ' checked' : '' ?> class="w-4 h-4 rounded border-zinc-300 text-zinc-900 focus:ring-0" />
                </span>
              </label>
            <?php elseif ($type === 'select' && $choices !== []): ?>
              <label class="block">
                <span class="block font-medium text-zinc-700 mb-1.5"><?= e($label) ?></span>
                <select name="<?= e($field) ?>" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-800 focus:outline-none">
                  <?php foreach ($choices as $choice): ?>
                    <option value="<?= e($choice['v'] ?? '') ?>"<?= (string) ($choice['v'] ?? '') === $value ? ' selected' : '' ?>><?= e($choice['l'] ?? '') ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
            <?php elseif ($type === 'textarea'): ?>
              <label class="block">
                <span class="block font-medium text-zinc-700 mb-1.5"><?= e($label) ?></span>
                <textarea name="<?= e($field) ?>" rows="4" class="w-full p-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-900 focus:outline-none focus:bg-white focus:border-zinc-400"><?= e($value) ?></textarea>
              </label>
            <?php else: ?>
              <label class="block">
                <span class="block font-medium text-zinc-700 mb-1.5"><?= e($label) ?></span>
                <input type="text" name="<?= e($field) ?>" value="<?= e($value) ?>" class="w-full h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] text-zinc-800 focus:outline-none focus:bg-white" />
              </label>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
        <div class="px-5 py-3.5 bg-[#FAFAFA] border-t border-[#EAEAEA] flex justify-end gap-2 shrink-0">
          <button type="button" onclick="closeThemeOptions(<?= $i ?>)" class="h-9 px-4 rounded-xl border border-[#EAEAEA] bg-white text-xs font-medium text-zinc-600">取消</button>
          <?php if ($hasOptions): ?>
            <button type="submit" class="flex items-center justify-center h-9 px-4 rounded-xl bg-zinc-900 text-white text-xs font-medium hover:bg-zinc-800">保存配置</button>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>
<?php endforeach; ?>

<script>
  // 显示第 index 个主题的配置弹窗
  function openThemeOptions(index) {
    document.getElementById('theme-options-' + index).classList.remove('hidden');
  }

  function closeThemeOptions(index) {
    document.getElementById('theme-options-' + index).classList.add('hidden');
  }
</script>
