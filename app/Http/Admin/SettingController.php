<?php

declare(strict_types=1);

namespace Eira\Http\Admin;

use Eira\Core\Auth;
use Eira\Core\Database;
use Eira\Core\Request;
use Eira\Core\View;
use Eira\Models\Setting;

/** 系统设置：站点基础配置与评论审核策略 */
final class SettingController extends Controller
{
    public function index(): string
    {
        Auth::requireLogin();

        return View::render('admin/settings/index', [
            'settings' => [
                'site_title' => (string) Setting::get('site_title', ''),
                'site_subtitle' => (string) Setting::get('site_subtitle', ''),
                'site_url' => (string) Setting::get('site_url', ''),
                'posts_per_page' => (string) Setting::get('posts_per_page', '10'),
                'comments_per_page' => (string) Setting::get('comments_per_page', '20'),
                'timezone' => (string) Setting::get('timezone', 'Asia/Shanghai'),
                'date_format' => (string) Setting::get('date_format', 'Y-m-d'),
                'require_name_email' => Setting::get('require_name_email', '1') === '1',
                'moderate_first_time' => Setting::get('moderate_first_time', '1') === '1',
                'avatar_mirror' => (string) Setting::get('avatar_mirror', 'https://weavatar.com/avatar/'),
                'upload_max_size_mb' => (string) Setting::get('upload_max_size_mb', '20'),
            ],
            'authUser' => Auth::user(),
        ]);
    }

    public function save(): never
    {
        $this->guard();

        $title = Request::post('site_title');
        $subtitle = Request::post('site_subtitle');
        $url = Request::post('site_url');
        $perPage = Request::post('posts_per_page');
        if ($perPage === '') {
            $perPage = '10';
        }
        $commentsPerPage = Request::post('comments_per_page');
        if ($commentsPerPage === '') {
            $commentsPerPage = '20';
        }
        $timezone = Request::post('timezone');
        $dateFormat = Request::post('date_format');
        $uploadMaxMb = Request::post('upload_max_size_mb');
        if ($uploadMaxMb === '') {
            $uploadMaxMb = '20';
        }

        $error = match (true) {
            $title === '' => '请填写站点名称',
            $url !== '' && !self::isHttpUrl($url) => '站点地址必须是以 http:// 或 https:// 开头的合法地址',
            !ctype_digit($perPage) || (int) $perPage < 1 || (int) $perPage > 100 => '每页文章显示数必须是 1 到 100 的整数',
            !ctype_digit($commentsPerPage) || (int) $commentsPerPage < 1 || (int) $commentsPerPage > 100 => '每页评论显示数必须是 1 到 100 的整数',
            !ctype_digit($uploadMaxMb) || (int) $uploadMaxMb < 1 || (int) $uploadMaxMb > 200 => '附件上传上限必须是 1 到 200 的整数（MB）',
            $dateFormat === '' => '请填写日期格式',
            default => null,
        };
        if ($error !== null) {
            $this->redirectBack($error, '/admin/settings', 'error');
        }

        Setting::set('site_title', $title);
        Setting::set('site_subtitle', $subtitle);
        Setting::set('site_url', rtrim($url, '/'));
        Setting::set('posts_per_page', (string) (int) $perPage);
        Setting::set('comments_per_page', (string) (int) $commentsPerPage);
        Setting::set('timezone', $timezone !== '' ? $timezone : 'Asia/Shanghai');
        Setting::set('date_format', $dateFormat);
        Setting::set('require_name_email', Request::post('require_name_email') === '1' ? '1' : '0');
        Setting::set('moderate_first_time', Request::post('moderate_first_time') === '1' ? '1' : '0');
        Setting::set('upload_max_size_mb', (string) (int) $uploadMaxMb);

        // 头像镜像源：默认 WeAvatar，允许自定义其他镜像
        $avatarMirror = Request::post('avatar_mirror');
        if ($avatarMirror !== '' && self::isHttpUrl($avatarMirror)) {
            Setting::set('avatar_mirror', rtrim($avatarMirror, '/') . '/');
        } else {
            Setting::set('avatar_mirror', 'https://weavatar.com/avatar/');
        }

        $this->redirectWith('系统设置已保存', '/admin/settings');
    }

    /** 是否为以 http:// 或 https:// 开头的合法地址 */
    private static function isHttpUrl(string $url): bool
    {
        return preg_match('#^https?://#i', $url) === 1
            && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * 保存个人资料：昵称、邮箱、可选修改密码。
     */
    public function saveProfile(): never
    {
        $this->guard();

        $user = Auth::user();
        if ($user === null) {
            $this->redirectWith('请先登录', '/admin/login', 'error');
        }

        $displayName = Request::post('display_name');
        $email = Request::post('email');
        $oldPassword = Request::post('old_password');
        $newPassword = Request::post('new_password');
        $newPasswordConfirm = Request::post('new_password_confirm');

        // 校验
        if ($displayName === '') {
            $this->redirectBack('请填写昵称', '/admin/settings', 'error');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->redirectBack('邮箱格式不正确', '/admin/settings', 'error');
        }

        // 检查邮箱是否被其他用户占用
        $existing = Database::fetch(
            'SELECT `id` FROM `' . Database::table('users') . '` WHERE `email` = ? AND `id` != ?',
            [$email, $user['id']]
        );
        if ($existing !== null) {
            $this->redirectBack('该邮箱已被其他账号使用', '/admin/settings', 'error');
        }

        // 修改密码（可选）
        if ($newPassword !== '' || $newPasswordConfirm !== '') {
            // 从数据库重新读取完整用户记录（含 password 字段）
            $fullUser = Database::fetch('SELECT * FROM `' . Database::table('users') . '` WHERE `id` = ?', [$user['id']]);
            if ($fullUser === null || !password_verify($oldPassword, (string) $fullUser['password'])) {
                $this->redirectBack('当前密码不正确', '/admin/settings', 'error');
            }
            if (strlen($newPassword) < 8) {
                $this->redirectBack('新密码至少 8 位', '/admin/settings', 'error');
            }
            if ($newPassword !== $newPasswordConfirm) {
                $this->redirectBack('两次输入的新密码不一致', '/admin/settings', 'error');
            }
        }

        // 更新用户资料
        $update = [
            'display_name' => $displayName,
            'email' => $email,
        ];
        if ($newPassword !== '') {
            $update['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        Database::update(Database::table('users'), $update, '`id` = :w_id', ['w_id' => $user['id']]);

        $this->redirectWith('个人资料已保存', '/admin/settings');
    }
}
