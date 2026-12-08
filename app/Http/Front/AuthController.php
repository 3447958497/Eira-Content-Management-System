<?php

declare(strict_types=1);

namespace Eira\Http\Front;

use Eira\Core\Auth;
use Eira\Core\Database;
use Eira\Core\Markdown;
use Eira\Core\Request;
use Eira\Core\Session;
use Eira\Core\Text;
use Eira\Core\View;
use Eira\Models\User;

/** 前台访客注册与登录 */
final class AuthController
{
    /** 注册页 */
    public function register(): string
    {
        if (Auth::check()) {
            redirect('/');
        }

        return View::render('auth/register', []);
    }

    /** 提交注册 */
    public function storeRegister(): never
    {
        $username = Request::post('username');
        $email = Request::post('email');
        $password = Request::post('password');
        $passwordConfirm = Request::post('password_confirm');

        // 校验
        if ($username === '' || !preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
            Session::flash('error', '用户名需 3-20 位字母、数字或下划线');
            redirect('/register');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', '邮箱格式不正确');
            redirect('/register');
        }
        if (strlen($password) < 8) {
            Session::flash('error', '密码至少 8 位');
            redirect('/register');
        }
        if ($password !== $passwordConfirm) {
            Session::flash('error', '两次输入的密码不一致');
            redirect('/register');
        }

        // 检查用户名/邮箱是否已占用
        $existing = Database::fetch(
            'SELECT `id` FROM `' . Database::table('users') . '` WHERE `username` = ? OR `email` = ?',
            [$username, $email]
        );
        if ($existing !== null) {
            Session::flash('error', '用户名或邮箱已被注册');
            redirect('/register');
        }

        // 创建用户（角色默认 subscriber，不能登录后台）
        User::create([
            'username' => $username,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'display_name' => $username,
            'role' => 'subscriber',
            'created_at' => time(),
        ]);

        // 自动登录
        $user = Database::fetch(
            'SELECT * FROM `' . Database::table('users') . '` WHERE `username` = ?',
            [$username]
        );
        if ($user !== null) {
            Auth::login($user);
        }

        Session::flash('success', '注册成功，已自动登录');
        redirect('/');
    }

    /** 登录页 */
    public function login(): string
    {
        if (Auth::check()) {
            redirect('/');
        }

        return View::render('auth/login', []);
    }

    /** 提交登录 */
    public function storeLogin(): never
    {
        if (Auth::isLocked()) {
            Session::flash('error', '登录尝试过多，请 15 分钟后再试');
            redirect('/login');
        }

        $login = Request::post('login');
        $password = Request::post('password');

        if (Auth::attempt($login, $password)) {
            Auth::clearFailures();
            Session::flash('success', '登录成功');
            redirect('/');
        }

        Auth::recordFailure();
        Session::flash('error', '用户名或密码不正确');
        redirect('/login');
    }

    /** 退出登录 */
    public function logout(): never
    {
        Auth::logout();
        Session::flash('success', '已退出登录');
        redirect('/');
    }
}
