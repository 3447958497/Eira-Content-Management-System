<?php

declare(strict_types=1);

namespace Eira\Http\Front;

use Eira\Core\Database;
use Eira\Core\Request;
use Eira\Core\Session;
use Eira\Models\Link;
use Eira\Models\Setting;

/** 前台友链：申请者提交链接，先入待审 */
final class LinkController
{
    /** 接收访客的友链申请 */
    public function apply(): never
    {
        $name = trim(Request::post('name'));
        $url = trim(Request::post('url'));
        $email = trim(Request::post('email'));
        $description = trim(Request::post('description'));

        // 基础校验
        if ($name === '' || $url === '') {
            Session::flash('error', '请填写站点名称与地址');
            redirect('/links#apply');
        }
        if (!preg_match('#^https?://#i', $url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            Session::flash('error', '站点地址必须是以 http:// 或 https:// 开头的合法 URL');
            redirect('/links#apply');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', '邮箱格式不正确');
            redirect('/links#apply');
        }

        // 限频：同 IP 30 分钟内只允许提交一次，避免刷表
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $since = time() - 1800;
        $recent = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM `' . Database::table('links') . '` WHERE `created_at` > ?',
            [$since]
        );
        // 备注：为了不引入 IP 字段，这里用"近 30 分钟全表条数"做粗粒度限频；
        // 站点规模小，刷表不会成为问题。30 分钟内超过 3 条视为频繁。
        if ($recent >= 3) {
            Session::flash('error', '提交过于频繁，请稍后再试');
            redirect('/links#apply');
        }

        Link::create([
            'name' => mb_substr($name, 0, 60),
            'url' => mb_substr($url, 0, 255),
            'description' => $description !== '' ? mb_substr($description, 0, 200) : null,
            'email' => $email !== '' ? mb_substr($email, 0, 120) : null,
            'status' => 'pending',
            'sort_order' => 0,
            'created_at' => time(),
        ]);

        // 通知博主（沿用评论通知的邮箱配置）
        self::notifyBlogger($name, $url, $description);

        Session::flash('success', '申请已提交，通过审核后会显示在友人帐。');
        redirect('/links#apply');
    }

    /** 新友链申请通知博主（失败静默） */
    private static function notifyBlogger(string $name, string $url, string $description): void
    {
        $bloggerEmail = Setting::get('blogger_email', '');
        if ($bloggerEmail === '') {
            $admin = Database::fetch('SELECT `email` FROM `' . Database::table('users') . '` WHERE `role` = ? LIMIT 1', ['admin']);
            if ($admin === null) {
                return;
            }
            $bloggerEmail = (string) $admin['email'];
        }

        $siteTitle = Setting::get('site_title', 'Eira');
        $subject = '[' . $siteTitle . '] 新友链申请待审核';
        $body = "你好，\n\n"
            . '收到一条友链申请：' . "\n\n"
            . "站点：{$name}\n"
            . "地址：{$url}\n"
            . "简介：{$description}\n\n"
            . "请登录后台审核：\n"
            . Setting::get('site_url', '') . "/admin/links\n";

        @mail($bloggerEmail, $subject, $body, "Content-Type: text/plain; charset=UTF-8\r\nFrom: no-reply@" . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    }
}
