<?php

declare(strict_types=1);

namespace Eira\Http\Admin;

use Eira\Core\Auth;
use Eira\Core\Request;
use Eira\Core\Session;
use Eira\Core\View;

/** 后台登录 */
final class AuthController
{
    public function login(): string
    {
        if (Auth::check()) {
            redirect('/admin');
        }

        return View::render('admin/login');
    }

    public function authenticate(): never
    {
        $login = Request::post('login');
        Session::flash('old_login', $login);

        if (!Session::validateToken(Request::post('_token'))) {
            Session::flash('error', '页面已过期，请刷新后重试。');
            redirect('/admin/login');
        }
        if (Auth::isLocked()) {
            Session::flash('error', '登录失败次数过多，请 15 分钟后再试。');
            redirect('/admin/login');
        }
        if (!Auth::attempt($login, Request::post('password'))) {
            Auth::recordFailure();
            Session::flash('error', Auth::isLocked()
                ? '登录失败次数过多，请 15 分钟后再试。'
                : '用户名或密码不正确。');
            redirect('/admin/login');
        }

        Auth::clearFailures();
        Session::flash('success', '欢迎回来。');
        redirect('/admin');
    }

    public function logout(): never
    {
        Auth::logout();
        Session::flash('success', '已退出登录。');
        redirect('/admin/login');
    }
}
