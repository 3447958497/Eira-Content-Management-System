<?php
/**
 * 公共页脚：左侧页脚文字，右侧 Powered by 标识。
 *
 * 模板约定：本片段由各页面通过 `View::fetch('theme/footer')` 引入，
 * 位于 header.php 之后、各页面 </main> 之后。
 * 页脚文字取自主题配置 `theme.mono.footer_text`，允许换行。
 */

use Eira\Core\Extension;
use Eira\Models\Setting;

// 页脚文字（主题配置）；未配置时给出默认值
$footerText = (string) Extension::option('theme', 'mono', 'footer_text', '© ' . date('Y') . ' ' . Setting::get('site_title', 'Eira'));
?>
  </main>

  <!-- 底部极简页脚 -->
  <footer class="border-t border-[#EAEAEA] bg-white mt-12">
    <div class="max-w-[720px] mx-auto px-4 sm:px-6 py-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-zinc-400">
      <!-- 左：页脚文字（可换行） -->
      <div class="leading-relaxed">
        <?php foreach (preg_split('/\r\n|\r|\n/', $footerText) ?: [] as $line): ?>
          <?php if (trim($line) === '') continue; ?>
          <div><?= e($line) ?></div>
        <?php endforeach; ?>
      </div>
      <!-- 右：Powered by 标识 -->
      <div class="font-mono text-[11px] text-zinc-400 shrink-0">Powered by Eira · 默认主题 Mono</div>
    </div>
  </footer>

  <script>
    // 顶栏搜索条的展开与收起
    function toggleSearchBar(forceState) {
      var panel = document.getElementById('search-bar-panel');
      var input = document.getElementById('global-search-input');
      if (panel === null) return;
      var open = forceState !== undefined ? forceState : panel.classList.contains('hidden');
      if (open) {
        panel.classList.remove('hidden');
        if (input) input.focus();
      } else {
        panel.classList.add('hidden');
      }
    }

    // 清空搜索关键词并返回首页
    function clearSearch() {
      window.location.href = '/';
    }
  </script>
</body>
</html>
