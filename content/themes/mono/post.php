<?php
/**
 * 文章详情页：标题、元信息、正文、自定义字段、评论列表、评论表单。
 *
 * 数据来源：
 *   - 通过 GET 参数 ?slug=文章别名 查找文章（固定链接为 /archives/{slug}.html）；
 *   - 浏览量 +1（仅对已发布文章，且按请求简单累加一次）；
 *   - 自定义字段取自 Meta::of('post', $id)；
 *   - 评论为已批准（status=approved），按 parent_id 分组：
 *     parent_id 为 NULL 是顶层评论，非空是对某条评论的回复（博主回复是子评论）；
 *   - 评论头衔取自 Badge::forComment()。
 *
 * 本模板自包含完整页面，前台路由接通后由控制器传入 $post 亦可直接复用。
 */

use Eira\Core\View;
use Eira\Core\Database;
use Eira\Core\Markdown;
use Eira\Core\Text;
use Eira\Models\Badge;
use Eira\Models\Category;
use Eira\Models\Comment;
use Eira\Models\Meta;
use Eira\Models\Post;
use Eira\Models\Setting;

// 查找文章：优先使用传入的 $post，否则按 slug 查库
if (!isset($post) || !is_array($post)) {
    $slug = (string) ($_GET['slug'] ?? '');
    $post = Post::first(['slug' => $slug, 'status' => 'published']);
}

// 文章不存在时给出 404 提示（模板层兜底）
if ($post === null) {
    http_response_code(404);
    echo View::fetch('theme/header', ['pageTitle' => '文章不存在']);
    echo '<div class="py-16 text-center space-y-3">';
    echo '<h1 class="text-lg font-semibold tracking-tight text-zinc-900">没有找到这篇文章</h1>';
    echo '<p class="text-xs text-zinc-400">它可能已被删除，或链接有误。</p>';
    echo '<a href="/" class="inline-block mt-2 text-xs text-zinc-500 hover:text-zinc-900 underline">返回首页</a>';
    echo '</div>';
    echo View::fetch('theme/footer');
    return;
}

$postId = (int) $post['id'];

// 浏览量 +1（已发布文章才计数）
if (($post['status'] ?? '') === 'published') {
    Database::run(
        'UPDATE `' . Database::table('posts') . '` SET `views` = `views` + 1 WHERE `id` = ?',
        [$postId]
    );
    $post['views'] = (int) $post['views'] + 1;
}

$pageTitle = (string) $post['title'];
$currentNav = 'home';

// 分类名
$categoryName = '';
if (!empty($post['category_id'])) {
    $category = Category::find((int) $post['category_id']);
    $categoryName = (string) ($category['name'] ?? '');
}

// 自定义字段（键 => 值）
$customFields = Meta::of('post', $postId);

// 已批准评论：先取全部，再在内存里按 parent_id 分组（数据量小，避免额外查询）
$allComments = Comment::where(
    ['target_type' => 'post', 'target_id' => $postId, 'status' => 'approved'],
    '`created_at` ASC, `id` ASC'
);

$commentMap = [];       // id => 评论
$childrenMap = [];     // parent_id => [子评论...]
foreach ($allComments as $c) {
    $cid = (int) $c['id'];
    $commentMap[$cid] = $c;
    $pid = (int) ($c['parent_id'] ?? 0);
    if ($pid > 0) {
        $childrenMap[$pid][] = $c;
    }
}
// 顶层评论
$allRootComments = array_values(array_filter($allComments, static fn (array $c): bool => (int) ($c['parent_id'] ?? 0) === 0));

// 评论分页：按 comments_per_page 设置对顶层评论分页
$commentsPerPage = max(1, (int) \Eira\Models\Setting::get('comments_per_page', '20'));
$totalRoot = count($allRootComments);
$totalCommentPages = (int) max(1, ceil($totalRoot / $commentsPerPage));
$commentPage = max(1, (int) ($_GET['comment_page'] ?? 1));
if ($commentPage > $totalCommentPages) {
    $commentPage = $totalCommentPages;
}
$rootComments = array_slice($allRootComments, ($commentPage - 1) * $commentsPerPage, $commentsPerPage);

// 文章固定链接
$postUrl = '/posts/' . rawurlencode((string) $post['slug']);

echo View::fetch('theme/header', [
    'pageTitle' => $pageTitle,
    'currentNav' => $currentNav,
]);
?>

<article class="space-y-8">
  <!-- 返回列表 -->
  <div>
    <a href="/" class="inline-flex items-center gap-1.5 text-xs text-zinc-400 hover:text-zinc-900 transition">
      <span>←</span>
      <span>返回文章列表</span>
    </a>
  </div>

  <!-- 文章头部元信息与大标题 -->
  <header class="space-y-3.5 pb-6 border-b border-[#EAEAEA]">
    <div class="flex items-center flex-wrap gap-2 text-xs text-zinc-400">
      <?php if ((int) $post['is_pinned'] === 1): ?>
        <span class="px-1.5 py-0.5 rounded bg-zinc-900 text-white text-[10px] font-medium">置顶</span>
      <?php endif; ?>
      <time class="font-mono text-[11px]"><?= e(eira_date($post['published_at'] !== null ? (int) $post['published_at'] : null, 'Y-m-d')) ?></time>
      <?php if ($categoryName !== ''): ?>
        <span>·</span>
        <span class="text-zinc-600"><?= e($categoryName) ?></span>
      <?php endif; ?>
      <span>·</span>
      <span class="font-mono text-[11px]"><?= (int) $post['views'] ?> 次阅读</span>
      <span>·</span>
      <button type="button" id="like-btn" onclick="toggleLike()" class="inline-flex items-center gap-1 text-[11px] text-zinc-500 hover:text-rose-600 transition">
        <svg id="like-icon" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
        <span id="like-count"><?= (int) ($post['likes_count'] ?? 0) ?></span> 赞
      </button>
    </div>
    <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-zinc-900 leading-snug">
      <?= e($post['title']) ?>
    </h1>
  </header>

  <!-- 正文：Markdown 渲染 -->
  <div class="space-y-5 text-sm sm:text-[15px] text-zinc-700 leading-[1.85] prose-mono">
    <?= Markdown::toHtml((string) $post['content']) ?>
  </div>

  <!-- 自定义字段（仅当存在时渲染，保持界面纯净） -->
  <?php if ($customFields !== []): ?>
    <aside aria-label="文章扩展元数据" class="p-3.5 sm:px-4 sm:py-3 rounded-xl bg-[#FAFAFA] border border-[#EAEAEA] flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-zinc-500">
      <?php foreach ($customFields as $key => $value): ?>
        <div class="flex items-center gap-1.5">
          <span class="text-zinc-400"><?= e($key) ?>：</span>
          <span class="text-zinc-700 font-medium"><?= e($value) ?></span>
        </div>
      <?php endforeach; ?>
    </aside>
  <?php endif; ?>

  <!-- =============================================================== -->
  <!-- 评论区：列表 + 回复表单 -->
  <!-- =============================================================== -->
  <section id="comments-section" class="pt-8 border-t border-[#EAEAEA] space-y-6">
    <div class="flex items-center justify-between">
      <h2 class="text-sm font-semibold text-zinc-900">读者评论（<?= count($allComments) ?>）</h2>
      <span class="text-[11px] text-zinc-400">文明交流 · 邮箱仅用于识别头衔</span>
    </div>

    <!-- 评论列表（含回复的子评论） -->
    <div class="space-y-4">
      <?php if ($rootComments === []): ?>
        <div class="py-8 text-center rounded-2xl bg-[#FAFAFA] border border-[#EAEAEA] text-xs text-zinc-400">
          暂无评论，欢迎留下你的第一条想法。
        </div>
      <?php else: ?>
        <?php
        // 单条评论卡片的渲染闭包（含子回复），$depth 为嵌套深度（0=顶层）
        $renderComment = static function (array $c, int $depth = 0) use (&$renderComment, $childrenMap): void {
            $badge = Badge::forComment($c);
            $nickname = (string) $c['nickname'];
            $email = (string) ($c['email'] ?? '');
            $avatarUrl = $email !== '' ? eira_avatar_url($email, 56) : '';
            // 缩进：每层用标准 Tailwind 间距，最多缩进 4 层；第 5 层及以后平级显示
            $indentMap = [0 => '', 1 => 'sm:ml-9', 2 => 'sm:ml-12', 3 => 'sm:ml-16', 4 => 'sm:ml-16'];
            $indentClass = $indentMap[min($depth, 4)];
            $isReply = $depth > 0;
            ?>
          <div class="comment-card p-4 sm:p-5 rounded-2xl bg-white border border-[#EAEAEA] space-y-2.5 <?= $indentClass ?><?= $isReply ? ' border-dashed' : '' ?> transition">
            <div class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-2.5 min-w-0">
                <!-- WeAvatar 头像（QQ 邮箱自动取 QQ 头像） -->
                <?php if ($avatarUrl !== ''): ?>
                  <img src="<?= e($avatarUrl) ?>" alt="<?= e($nickname) ?>" loading="lazy" class="w-7 h-7 rounded-full object-cover border border-[#EAEAEA] shrink-0" />
                <?php else: ?>
                  <div class="w-7 h-7 rounded-full bg-[#FAFAFA] border border-[#EAEAEA] flex items-center justify-center text-xs font-semibold text-zinc-700 shrink-0">
                    <?= e(mb_substr($nickname, 0, 1)) ?>
                  </div>
                <?php endif; ?>
                <div class="flex items-center gap-1.5 flex-wrap min-w-0">
                  <span class="text-xs font-semibold text-zinc-900"><?= e($nickname) ?></span>
                  <?php if ($badge !== null): ?>
                    <span class="px-1.5 py-0.2 rounded text-[10px] font-medium border <?= e($badge['style']) ?>"><?= e($badge['name']) ?></span>
                  <?php endif; ?>
                </div>
              </div>
              <div class="flex items-center gap-2.5 shrink-0">
                <time class="text-[11px] font-mono text-zinc-400"><?= e(eira_date(isset($c['created_at']) ? (int) $c['created_at'] : null, 'Y-m-d H:i')) ?></time>
                <!-- 每条评论都可回复（含子评论） -->
                <button type="button" onclick='replyTo(<?= (int) $c['id'] ?>, <?= htmlspecialchars(json_encode($nickname, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>, this)' class="text-[11px] text-zinc-400 hover:text-zinc-700">回复</button>
              </div>
            </div>

            <div class="pl-0 space-y-1.5">
              <p class="text-xs sm:text-[13px] text-zinc-700 leading-relaxed break-words whitespace-pre-wrap"><?= e($c['content']) ?></p>
            </div>

            <!-- 子回复（深度递增，超过 5 级后平级显示） -->
            <?php foreach (($childrenMap[(int) $c['id']] ?? []) as $child): ?>
              <?php $renderComment($child, $depth + 1); ?>
            <?php endforeach; ?>
          </div>
        <?php };
        ?>

        <?php foreach ($rootComments as $c): ?>
          <?php $renderComment($c, 0); ?>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- 评论分页导航 -->
    <?php if ($totalCommentPages > 1): ?>
      <nav class="pt-4 border-t border-[#EAEAEA] flex items-center justify-between text-xs">
        <?php
        $buildPageUrl = static function (int $page): string {
          $query = $_GET;
          $query['comment_page'] = $page;
          return '?' . http_build_query($query) . '#comments-section';
        };
        ?>
        <?php if ($commentPage > 1): ?>
          <a href="<?= e($buildPageUrl($commentPage - 1)) ?>" class="inline-flex items-center gap-1.5 text-zinc-500 hover:text-zinc-900 transition">
            <span>←</span><span>上一页评论</span>
          </a>
        <?php else: ?>
          <span class="inline-flex items-center gap-1.5 text-zinc-300"><span>←</span><span>上一页评论</span></span>
        <?php endif; ?>

        <span class="font-mono text-[11px] text-zinc-400">评论 <?= $commentPage ?> / <?= $totalCommentPages ?></span>

        <?php if ($commentPage < $totalCommentPages): ?>
          <a href="<?= e($buildPageUrl($commentPage + 1)) ?>" class="inline-flex items-center gap-1.5 text-zinc-500 hover:text-zinc-900 transition">
            <span>下一页评论</span><span>→</span>
          </a>
        <?php else: ?>
          <span class="inline-flex items-center gap-1.5 text-zinc-300"><span>下一页评论</span><span>→</span></span>
        <?php endif; ?>
      </nav>
    <?php endif; ?>

    <!-- 发表评论表单：提交到 POST /comments -->
    <form id="comment-form" method="post" action="/comments" class="p-4 sm:p-5 rounded-2xl bg-[#FAFAFA] border border-[#EAEAEA] space-y-3.5">
      <!-- 隐藏字段：目标文章与 CSRF -->
      <input type="hidden" name="target_type" value="post" />
      <input type="hidden" name="target_id" value="<?= $postId ?>" />
      <input type="hidden" name="csrf" value="<?= e($csrf ?? '') ?>" />
      <input type="hidden" name="redirect_to" value="<?= e($postUrl) ?>" />
      <input type="hidden" name="parent_id" id="parent-id" value="" />

      <div class="flex items-center justify-between">
        <h3 class="text-xs font-semibold text-zinc-900" id="comment-form-title">发表新评论</h3>
        <button type="button" id="cancel-reply" class="hidden text-[11px] text-zinc-400 hover:text-zinc-700">取消回复</button>
      </div>

      <?php if ($authUser === null): ?>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="sr-only" for="cmt-nickname">昵称（必填）</label>
          <input id="cmt-nickname" type="text" name="nickname" required placeholder="你的昵称 *" value="" class="w-full h-9 px-3 rounded-xl bg-white border border-[#EAEAEA] text-xs text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:border-zinc-400" />
        </div>
        <div>
          <label class="sr-only" for="cmt-email">邮箱（必填）</label>
          <input id="cmt-email" type="email" name="email" required placeholder="电子邮箱 *（用于匹配头衔）" value="" class="w-full h-9 px-3 rounded-xl bg-white border border-[#EAEAEA] text-xs text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:border-zinc-400" />
        </div>
      </div>

      <div>
        <label class="sr-only" for="cmt-website">网站（可选）</label>
        <input id="cmt-website" type="url" name="website" placeholder="个人网站（可选）" class="w-full h-9 px-3 rounded-xl bg-white border border-[#EAEAEA] text-xs text-zinc-900 placeholder:text-zinc-400 focus:outline-none focus:border-zinc-400" />
      </div>
      <?php else: ?>
      <!-- 登录用户：隐藏昵称/邮箱/网址，后端自动填充 -->
      <input type="hidden" name="nickname" value="<?= e($authUser['display_name'] ?? $authUser['username'] ?? '') ?>" />
      <input type="hidden" name="email" value="<?= e($authUser['email'] ?? '') ?>" />
      <input type="hidden" name="website" value="" />
      <div class="text-[11px] text-zinc-400">以 <span class="text-zinc-600 font-medium"><?= e($authUser['display_name'] ?? $authUser['username']) ?></span> 的身份发表评论</div>
      <?php endif; ?>

      <div>
        <label class="sr-only" for="cmt-content">评论正文</label>
        <textarea id="cmt-content" name="content" rows="3" required placeholder="写下你的思考与建议..." class="w-full p-3 rounded-xl bg-white border border-[#EAEAEA] text-xs sm:text-[13px] text-zinc-900 placeholder:text-zinc-400 leading-relaxed focus:outline-none focus:border-zinc-400 resize-y"></textarea>
      </div>

      <div class="flex items-center justify-between gap-2 pt-0.5">
        <span class="text-[11px] text-zinc-400">支持自动识别友链与老读者头衔</span>
        <button type="submit" class="h-9 px-4 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-medium transition shrink-0">提交评论</button>
      </div>
    </form>

    <script>
    let lastHighlightedCard = null;
    function replyTo(commentId, nickname, btnEl) {
      document.getElementById('parent-id').value = commentId;
      document.getElementById('comment-form-title').textContent = '回复 @' + nickname;
      document.getElementById('cancel-reply').classList.remove('hidden');

      // 高亮被回复的评论卡片
      if (lastHighlightedCard) {
        lastHighlightedCard.classList.remove('ring-2', 'ring-zinc-900');
      }
      if (btnEl) {
        const card = btnEl.closest('.comment-card');
        if (card) {
          card.classList.add('ring-2', 'ring-zinc-900');
          lastHighlightedCard = card;
        }
      }

      document.getElementById('comment-form').scrollIntoView({ behavior: 'smooth', block: 'center' });
      document.getElementById('cmt-content').focus();
    }
    function cancelReply() {
      document.getElementById('parent-id').value = '';
      document.getElementById('comment-form-title').textContent = '发表新评论';
      document.getElementById('cancel-reply').classList.add('hidden');
      if (lastHighlightedCard) {
        lastHighlightedCard.classList.remove('ring-2', 'ring-zinc-900');
        lastHighlightedCard = null;
      }
    }
    document.getElementById('cancel-reply').addEventListener('click', cancelReply);

    // 点赞
    function toggleLike() {
      fetch('/like', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'post_id=<?= $postId ?>&_token=<?= e($csrf ?? '') ?>'
      })
      .then(r => r.json())
      .then(data => {
        if (data.ok) {
          document.getElementById('like-count').textContent = data.likes;
          const icon = document.getElementById('like-icon');
          if (data.liked) {
            icon.setAttribute('fill', 'currentColor');
            document.getElementById('like-btn').classList.add('text-rose-600');
          } else {
            icon.setAttribute('fill', 'none');
            document.getElementById('like-btn').classList.remove('text-rose-600');
          }
        }
      });
    }
    </script>
  </section>
</article>

<?php
echo View::fetch('theme/footer');
