<?php
/**
 * 默认独立页面模板。
 *
 * 变量：
 *   - $page：页面数组，含 title、content、slug 等字段
 */

use Eira\Core\Markdown;
use Eira\Core\View;

$pageTitle = $page['title'] ?? '';
$currentNav = '';
?>
<?php echo View::fetch('theme/header', ['pageTitle' => $pageTitle, 'currentNav' => $currentNav]); ?>

<main class="mx-auto max-w-[720px] px-6 py-12">
    <article class="prose prose-neutral max-w-none">
        <h1 class="text-3xl font-bold text-neutral-900 mb-8"><?php echo e($page['title'] ?? ''); ?></h1>
        <div class="text-neutral-700 leading-relaxed">
            <?php echo Markdown::toHtml((string) ($page['content'] ?? '')); ?>
        </div>
    </article>
</main>

<?php echo View::fetch('theme/footer'); ?>
