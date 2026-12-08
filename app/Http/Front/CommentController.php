<?php

declare(strict_types=1);

namespace Eira\Http\Front;

use Eira\Core\Database;
use Eira\Core\Request;
use Eira\Core\Session;
use Eira\Models\Comment;
use Eira\Models\Page;
use Eira\Models\Post;
use Eira\Models\Setting;

/** 前台评论：访客提交文章或页面的评论 */
final class CommentController
{
    /** 接收并保存一条评论 */
    public function store(): never
    {
        $targetType = Request::post('target_type') === 'page' ? 'page' : 'post';
        $targetId = (int) Request::post('target_id');
        $content = Request::post('content');

        // 登录用户：自动填充昵称/邮箱/用户ID；访客：读表单
        $authUser = \Eira\Core\Auth::user();
        if ($authUser !== null) {
            $userId = (int) $authUser['id'];
            $nickname = (string) ($authUser['display_name'] ?? $authUser['username']);
            $email = (string) ($authUser['email'] ?? '');
            $website = '';
        } else {
            $userId = null;
            $nickname = Request::post('nickname');
            $email = Request::post('email');
            $website = Request::post('website');
        }

        // 校验：昵称与内容必填；设置要求时邮箱也必填
        if ($nickname === '' || $content === '') {
            Session::flash('error', '请填写昵称和评论内容');
            redirect(self::backUrl());
        }
        if ($authUser === null && Setting::get('require_name_email', '1') === '1' && $email === '') {
            Session::flash('error', '请填写邮箱地址');
            redirect(self::backUrl());
        }

        // 评论对象必须真实存在，防止对不存在的内容刷评论
        $target = $targetType === 'page' ? Page::find($targetId) : Post::first(['id' => $targetId, 'status' => 'published']);
        if ($target === null) {
            Session::flash('error', '评论的内容不存在');
            redirect(self::backUrl());
        }

        // 开启「首次评论先审」时，该邮箱没有任何过往评论则先进入待审状态
        $status = 'approved';
        if (Setting::get('moderate_first_time', '1') === '1' && $email !== '') {
            $previous = (int) Database::fetchValue(
                'SELECT COUNT(*) FROM `' . Database::table('comments') . '` WHERE `email` = ?',
                [$email]
            );
            if ($previous === 0) {
                $status = 'pending';
            }
        }

        // 处理回复：访客通过 parent_id 回复某条评论
        $parentId = (int) Request::post('parent_id');
        if ($parentId > 0) {
            $parent = Comment::find($parentId);
            // 只有目标评论存在、且是同一篇文章/页面、且不是垃圾评论时才允许回复
            if ($parent !== null
                && (int) $parent['target_id'] === $targetId
                && $parent['target_type'] === $targetType
                && $parent['status'] !== 'spam'
            ) {
                // 回复已有评论的访客，其评论直接公开（不再走首次审核）
                $status = 'approved';
            } else {
                $parentId = 0; // 无效的 parent_id，当作顶层评论
            }
        }

        Comment::create([
            'target_type' => $targetType,
            'target_id' => $targetId,
            'parent_id' => $parentId > 0 ? $parentId : null,
            'user_id' => $userId,
            'nickname' => $nickname,
            'email' => $email,
            'website' => $website,
            'content' => $content,
            'status' => $status,
            'created_at' => time(),
        ]);

        // 新评论时通知博主（待审评论才通知，避免打扰）
        if ($status === 'pending') {
            self::notifyBlogger($targetType, $target, $nickname, $content);
        }

        // 提交成功后回到评论所属的文章或页面，带上成功提示标记
        $url = ($targetType === 'page' ? '/pages/' : '/posts/') . $target['slug'];
        $url .= (str_contains($url, '?') ? '&' : '?') . 'comment=1';
        redirect($url);
    }

    /** 新评论通知博主（邮件通知，失败静默） */
    private static function notifyBlogger(string $targetType, array $target, string $nickname, string $content): void
    {
        $bloggerEmail = Setting::get('blogger_email', '');
        if ($bloggerEmail === '') {
            // 默认用管理员邮箱
            $admin = Database::fetch('SELECT `email` FROM `' . Database::table('users') . '` WHERE `role` = ? LIMIT 1', ['admin']);
            if ($admin === null) {
                return;
            }
            $bloggerEmail = (string) $admin['email'];
        }

        $siteTitle = Setting::get('site_title', 'Eira');
        $title = $target['title'] ?? '';
        $typeLabel = $targetType === 'page' ? '页面' : '文章';

        $subject = '[' . $siteTitle . '] 新评论待审核：' . $title;
        $body = "你好，\n\n"
            . "有一条新评论等待审核：\n\n"
            . "{$typeLabel}：{$title}\n"
            . "访客：{$nickname}\n"
            . "内容：{$content}\n\n"
            . "请登录后台审核：\n"
            . Setting::get('site_url', '') . "/admin/comments\n";

        // 用 PHP 内置 mail()，失败不影响评论提交
        @mail($bloggerEmail, $subject, $body, "Content-Type: text/plain; charset=UTF-8\r\nFrom: no-reply@" . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    }

    /** 出错时返回的来源页：优先用表单里的 back 字段，只允许站内相对地址 */
    private static function backUrl(): string
    {
        $back = Request::post('back');
        if ($back === '' || !str_starts_with($back, '/') || str_starts_with($back, '//')) {
            $back = '/';
        }

        return $back;
    }
}
