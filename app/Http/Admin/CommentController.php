<?php

declare(strict_types=1);

namespace Eira\Http\Admin;

use Eira\Core\Auth;
use Eira\Core\Database;
use Eira\Core\Pager;
use Eira\Core\Request;
use Eira\Core\View;
use Eira\Models\Badge;
use Eira\Models\Comment;
use Eira\Models\Page;
use Eira\Models\Post;

/** 评论管理：评论审核、博主回复与评论者头衔 */
final class CommentController extends Controller
{
    /** 评论列表与用户头衔面板 */
    public function index(): string
    {
        $this->requireAdmin();

        // 状态筛选：空或 all 表示全部，其余只接受待审、已批准、垃圾评论三种
        $status = Request::query('status');
        if (!in_array($status, ['pending', 'approved', 'spam'], true)) {
            $status = '';
        }

        $commentsTable = Database::table('comments');
        // 只列出顶层评论
        $sql = 'SELECT * FROM `' . $commentsTable . '` WHERE `parent_id` IS NULL';
        $params = [];
        if ($status !== '') {
            $sql .= ' AND `status` = ?';
            $params[] = $status;
        }

        // 分页
        $total = (int) Database::fetchValue('SELECT COUNT(*) FROM `' . $commentsTable . '` WHERE `parent_id` IS NULL' . ($status !== '' ? ' AND `status` = ?' : ''), $params);
        $perPage = 20;
        $currentPage = max(1, (int) Request::query('page'));
        $pager = Pager::make($total, $perPage, $currentPage);

        $comments = Database::fetchAll(
            $sql . ' ORDER BY `id` DESC LIMIT ' . $perPage . ' OFFSET ' . $pager->offset(),
            $params
        );

        // 回复数量不多，全部取出后按所属评论归组
        $replies = [];
        foreach (Database::fetchAll('SELECT * FROM `' . $commentsTable . '` WHERE `parent_id` IS NOT NULL ORDER BY `id` ASC') as $reply) {
            $replies[(int) $reply['parent_id']][] = $reply;
        }

        foreach ($comments as &$comment) {
            $comment['badge'] = Badge::forComment($comment);
            $comment['target_title'] = self::targetTitle($comment);
            $comment['replies'] = $replies[(int) $comment['id']] ?? [];
        }
        unset($comment);

        // 顶部切换按钮上的数量，同样只统计顶层评论
        $counts = ['all' => 0, 'pending' => 0, 'approved' => 0, 'spam' => 0];
        $rows = Database::fetchAll('SELECT `status`, COUNT(*) AS `total` FROM `' . $commentsTable . '` WHERE `parent_id` IS NULL GROUP BY `status`');
        foreach ($rows as $row) {
            $counts[$row['status']] = (int) $row['total'];
            $counts['all'] += (int) $row['total'];
        }

        $badges = Badge::all();
        foreach ($badges as &$badge) {
            $badge['rule'] = self::ruleText($badge);
        }
        unset($badge);

        return View::render('admin/comments/index', [
            'comments' => $comments,
            'counts' => $counts,
            'badges' => $badges,
            'status' => $status,
            'pager' => $pager,
            'currentUrl' => $status === '' ? '/admin/comments' : '/admin/comments?status=' . $status,
        ]);
    }

    /**
     * 批准评论，连同它下面的回复一起公开
     *
     * @param array<string, string> $params 路由参数
     */
    public function approve(array $params): never
    {
        $this->guard();
        $id = (int) $params['id'];

        Database::update(Database::table('comments'), ['status' => 'approved'], '`id` = :w_id OR `parent_id` = :w_parent', ['w_id' => $id, 'w_parent' => $id]);

        $this->redirectBack('评论已批准公开', '/admin/comments');
    }

    /**
     * 移入垃圾评论
     *
     * @param array<string, string> $params 路由参数
     */
    public function markSpam(array $params): never
    {
        $this->guard();
        Comment::update((int) $params['id'], ['status' => 'spam']);

        $this->redirectBack('已移入垃圾评论', '/admin/comments');
    }

    /**
     * 删除评论及其全部回复
     *
     * @param array<string, string> $params 路由参数
     */
    public function delete(array $params): never
    {
        $this->guard();
        $id = (int) $params['id'];

        Database::delete(Database::table('comments'), '`id` = ? OR `parent_id` = ?', [$id, $id]);

        $this->redirectBack('评论已删除', '/admin/comments');
    }

    /**
     * 批量操作评论：批准 / 标记垃圾 / 删除。
     * 通过 POST 的 ids 数组（复选框）传递评论 ID 列表。
     */
    public function bulk(): never
    {
        $this->guard();

        $ids = Request::post('ids');
        if (!is_array($ids) || $ids === []) {
            $this->redirectBack('请先勾选要操作的评论', '/admin/comments', 'error');
        }

        // 清洗 ID，只保留正整数
        $ids = array_values(array_filter(array_map('intval', $ids), static fn (int $v): bool => $v > 0));
        if ($ids === []) {
            $this->redirectBack('没有有效的评论 ID', '/admin/comments', 'error');
        }

        $action = Request::post('bulk_action');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $count = count($ids);
        $message = match ($action) {
            'approve' => Database::update(
                Database::table('comments'),
                ['status' => 'approved'],
                '`id` IN (' . $placeholders . ') OR `parent_id` IN (' . $placeholders . ')',
                array_merge($ids, $ids)
            ) . ' 条评论已批准公开',
            'spam' => Database::update(
                Database::table('comments'),
                ['status' => 'spam'],
                '`id` IN (' . $placeholders . ')',
                $ids
            ) . ' 条评论已标记为垃圾',
            'delete' => Database::delete(
                Database::table('comments'),
                '`id` IN (' . $placeholders . ') OR `parent_id` IN (' . $placeholders . ')',
                array_merge($ids, $ids)
            ) . ' 条评论已删除',
            default => null,
        };

        if ($message === null) {
            $this->redirectBack('未知的批量操作', '/admin/comments', 'error');
        }

        $this->redirectBack($message, '/admin/comments');
    }

    /**
     * 以博主身份回复评论：回复本身直接公开，被回复的评论也随之公开
     *
     * @param array<string, string> $params 路由参数
     */
    public function reply(array $params): never
    {
        $this->guard();
        $comment = Comment::find((int) $params['id']);
        if ($comment === null) {
            $this->redirectBack('评论不存在', '/admin/comments', 'error');
        }
        if ($comment['status'] === 'spam') {
            $this->redirectBack('垃圾评论不能回复', '/admin/comments', 'error');
        }
        $content = Request::post('content');
        if ($content === '') {
            $this->redirectBack('请输入回复内容', '/admin/comments', 'error');
        }

        $user = Auth::user() ?? redirect('/admin/login');
        Database::transaction(function () use ($comment, $content, $user): void {
            Comment::create([
                'target_type' => $comment['target_type'],
                'target_id' => (int) $comment['target_id'],
                'parent_id' => (int) $comment['id'],
                'user_id' => (int) $user['id'],
                'nickname' => $user['display_name'] ?: $user['username'],
                'email' => $user['email'],
                'website' => '',
                'content' => $content,
                'status' => 'approved',
                'created_at' => time(),
            ]);
            if ($comment['status'] !== 'approved') {
                Comment::update((int) $comment['id'], ['status' => 'approved']);
            }
        });

        $this->redirectBack('回复已发送', '/admin/comments');
    }

    /** 新增按邮箱匹配的头衔 */
    public function storeBadge(): never
    {
        $this->guard();
        $name = Request::post('name');
        $email = strtolower(Request::post('email'));

        if ($name === '') {
            $this->redirectBack('请输入头衔名称', '/admin/comments', 'error');
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->redirectBack('请输入正确的邮箱地址', '/admin/comments', 'error');
        }
        // 不区分大小写判断重名，两种数据库下表现一致
        $duplicates = Database::fetchValue('SELECT COUNT(*) FROM `' . Database::table('badges') . '` WHERE LOWER(`name`) = LOWER(?)', [$name]);
        if ((int) $duplicates > 0) {
            $this->redirectBack('该头衔名称已存在', '/admin/comments', 'error');
        }

        $styles = Badge::styles();
        Badge::create([
            'name' => $name,
            'style' => $styles[Badge::count() % count($styles)],
            'rule_type' => 'email',
            'rule_value' => $email,
            'sort_order' => 5,
        ]);

        $this->redirectBack('已新增头衔「' . $name . '」', '/admin/comments');
    }

    /**
     * 删除头衔
     *
     * @param array<string, string> $params 路由参数
     */
    public function deleteBadge(array $params): never
    {
        $this->guard();
        Badge::delete((int) $params['id']);

        $this->redirectBack('头衔已删除', '/admin/comments');
    }

    /** 评论所在的文章或页面标题，内容已被删除时给出提示 */
    private static function targetTitle(array $comment): string
    {
        $target = $comment['target_type'] === 'page'
            ? Page::find((int) $comment['target_id'])
            : Post::find((int) $comment['target_id']);

        return $target['title'] ?? '内容已删除';
    }

    /** 头衔规则的说明文字 */
    private static function ruleText(array $badge): string
    {
        $value = (string) ($badge['rule_value'] ?? '');

        return match ($badge['rule_type']) {
            'admin' => '管理员身份的评论自动佩戴',
            'email' => '邮箱为 ' . $value . ' 的评论者',
            'website' => '留言时填写了个人站点的评论者',
            'comments_gte' => '已有 ' . $value . ' 条以上被批准评论的邮箱',
            'old_friend' => '邮箱匹配已批准友链站长，且评论数 ≥ ' . $value . ' 条',
            'default' => '以上规则都不匹配的访客',
            default => '自定义规则',
        };
    }
}
