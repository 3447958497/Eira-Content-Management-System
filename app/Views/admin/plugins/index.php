<?php
/**
 * 插件管理。$plugins 为全部插件，每项包含 name、version、description、dir（目录名）、enabled、options（配置项）
 */
$layout = 'admin/layout';
$nav = 'plugins';
$pageTitle = '插件管理';
$pageSubtitle = '按需启停模块化功能扩展';
?>
<div class="bg-white rounded-2xl border border-[#EAEAEA] divide-y divide-[#F1F5F9]">
  <?php if ($plugins === []): ?>
    <div class="p-4 sm:p-5 text-xs text-zinc-400">content/plugins 目录下还没有插件。</div>
  <?php endif; ?>

  <?php foreach ($plugins as $i => $plugin): ?>
    <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-[#FAFAFA]/60 transition">
      <div class="space-y-1 min-w-0">
        <div class="flex items-center gap-2 flex-wrap">
          <span class="text-sm font-semibold text-zinc-900"><?= e($plugin['name']) ?></span>
          <span class="text-[11px] font-mono text-zinc-400">v<?= e($plugin['version'] ?? '') ?></span>
        </div>
        <p class="text-xs text-zinc-500 leading-relaxed"><?= e($plugin['description']) ?></p>
      </div>
      <div class="flex items-center justify-between sm:justify-end gap-3 pt-2 sm:pt-0 border-t sm:border-t-0 border-[#F1F5F9] shrink-0">
        <button type="button" onclick="openPluginOptions(<?= $i ?>)" class="h-8 px-3 rounded-xl border border-[#EAEAEA] bg-white hover:bg-zinc-50 text-xs font-medium text-zinc-700">参数配置</button>
        <!-- 开关本身是提交按钮：提交后翻转启用状态 -->
        <form method="post" action="/admin/plugins/<?= e($plugin['dir']) ?>/toggle">
          <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
          <input type="hidden" name="back" value="/admin/plugins" />
          <button type="submit" aria-label="启停插件" class="w-10 h-5.5 rounded-full p-0.5 transition <?= $plugin['enabled'] ? 'bg-zinc-900' : 'bg-zinc-200' ?>">
            <span class="block w-4.5 h-4.5 rounded-full bg-white transition-transform <?= $plugin['enabled'] ? 'translate-x-4.5' : 'translate-x-0' ?>"></span>
          </button>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php foreach ($plugins as $i => $plugin): ?>
  <?php
  // 当前插件的配置项；声明了哪些键，表单里就只有哪些键
  $hasOptions = $plugin['options'] !== [];
  ?>
  <!-- 插件配置弹窗：每个插件各一个，点击按钮时显示 -->
  <div id="plugin-options-<?= $i ?>" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-zinc-900/25 backdrop-blur-[1px]" onclick="closePluginOptions(<?= $i ?>)"></div>
    <div class="relative z-10 w-full max-w-lg mx-auto mt-10 sm:mt-20 px-3 sm:px-4">
      <form method="post" action="/admin/plugins/<?= e($plugin['dir']) ?>/options" class="bg-white rounded-2xl border border-[#EAEAEA] shadow-xl overflow-hidden flex flex-col max-h-[85vh]">
        <input type="hidden" name="_token" value="<?= e($csrf) ?>" />
        <input type="hidden" name="back" value="/admin/plugins" />
        <div class="px-5 py-4 border-b border-[#EAEAEA] flex items-center justify-between shrink-0">
          <div class="min-w-0 pr-2">
            <h3 class="text-sm font-semibold text-zinc-900 truncate"><?= e($plugin['name']) ?> · 设置</h3>
            <p class="text-[11px] text-zinc-400 mt-0.5 truncate">以下配置项由插件自己声明，与系统核心分离</p>
          </div>
          <button type="button" onclick="closePluginOptions(<?= $i ?>)" aria-label="关闭" class="w-8 h-8 rounded-lg flex items-center justify-center text-zinc-400 hover:text-zinc-900 hover:bg-zinc-100 shrink-0">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
          </button>
        </div>
        <div class="p-5 space-y-4 text-xs overflow-y-auto">
          <?php if (!$hasOptions): ?>
            <p class="text-zinc-400">该插件没有声明任何配置项。</p>
          <?php endif; ?>
          <?php foreach ($plugin['options'] as $option): ?>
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
          <button type="button" onclick="closePluginOptions(<?= $i ?>)" class="h-9 px-4 rounded-xl border border-[#EAEAEA] bg-white text-xs font-medium text-zinc-600">取消</button>
          <?php if ($hasOptions): ?>
            <button type="submit" class="flex items-center justify-center h-9 px-4 rounded-xl bg-zinc-900 text-white text-xs font-medium hover:bg-zinc-800">保存配置</button>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>
<?php endforeach; ?>

<script>
  // 显示第 index 个插件的配置弹窗
  function openPluginOptions(index) {
    document.getElementById('plugin-options-' + index).classList.remove('hidden');
  }

  function closePluginOptions(index) {
    document.getElementById('plugin-options-' + index).classList.add('hidden');
  }
</script>
