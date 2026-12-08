<?php

declare(strict_types=1);

namespace Eira\Http\Admin;

use Eira\Core\Auth;
use Eira\Core\Request;
use Eira\Core\Session;

/** 后台控制器的公共能力：登录与表单令牌校验、带提示的跳转 */
abstract class Controller
{
    /** 写操作入口调用：要求已登录，并校验表单中的 _token */
    protected function guard(): void
    {
        Auth::requireLogin();
        if (!Session::validateToken(Request::post('_token'))) {
            Session::flash('error', '页面已过期，请刷新后重试。');
            redirect('/admin');
        }
    }

    /** 表单里携带的返回地址，只接受后台内的相对地址 */
    protected function backUrl(string $fallback = '/admin'): string
    {
        $back = Request::post('back', $fallback);

        return str_starts_with($back, '/admin') ? $back : $fallback;
    }

    /** 带一条提示跳回表单来源页 */
    protected function redirectBack(string $message, string $fallback = '/admin', string $type = 'success'): never
    {
        Session::flash($type, $message);
        redirect(self::backUrl($fallback));
    }

    /** 操作成功后带一条提示跳转到指定地址 */
    protected function redirectWith(string $message, string $url, string $type = 'success'): never
    {
        Session::flash($type, $message);
        redirect($url);
    }
}
