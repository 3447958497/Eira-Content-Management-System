<?php

declare(strict_types=1);

namespace Eira\Http\Admin;

use Eira\Core\Auth;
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
                'require_name_email' => Setting::get('require_name_email', '1') === '1',
                'moderate_first_time' => Setting::get('moderate_first_time', '1') === '1',
            ],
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

        $error = match (true) {
            $title === '' => '请填写站点名称',
            $url !== '' && !self::isHttpUrl($url) => '站点地址必须是以 http:// 或 https:// 开头的合法地址',
            !ctype_digit($perPage) || (int) $perPage < 1 || (int) $perPage > 100 => '每页文章显示数必须是 1 到 100 的整数',
            default => null,
        };
        if ($error !== null) {
            $this->redirectBack($error, '/admin/settings', 'error');
        }

        Setting::set('site_title', $title);
        Setting::set('site_subtitle', $subtitle);
        Setting::set('site_url', rtrim($url, '/'));
        Setting::set('posts_per_page', (string) (int) $perPage);
        Setting::set('require_name_email', Request::post('require_name_email') === '1' ? '1' : '0');
        Setting::set('moderate_first_time', Request::post('moderate_first_time') === '1' ? '1' : '0');

        $this->redirectWith('系统设置已保存', '/admin/settings');
    }

    /** 是否为以 http:// 或 https:// 开头的合法地址 */
    private static function isHttpUrl(string $url): bool
    {
        return preg_match('#^https?://#i', $url) === 1
            && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
}
