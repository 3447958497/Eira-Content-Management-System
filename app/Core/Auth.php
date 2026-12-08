<?php

declare(strict_types=1);

namespace Eira\Core;

use Eira\Models\User;

/** 登录状态与登录保护 */
final class Auth
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_SECONDS = 900;

    private static ?array $user = null;
    private static bool $loaded = false;

    /** 当前登录的用户，未登录时为 null（不含密码） */
    public static function user(): ?array
    {
        if (!self::$loaded) {
            $id = (int) Session::get('user_id', 0);
            self::$user = $id > 0 ? User::find($id) : null;
            if (self::$user !== null) {
                unset(self::$user['password']);
            } else {
                Session::forget('user_id');
            }
            self::$loaded = true;
        }

        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    /** 当前用户角色，未登录返回 null */
    public static function role(): ?string
    {
        $user = self::user();
        return $user['role'] ?? null;
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    public static function isContributor(): bool
    {
        return self::role() === 'contributor';
    }

    public static function isSubscriber(): bool
    {
        return self::role() === 'subscriber';
    }

    /** 贡献者或更高（可进入后台发布文章） */
    public static function canPublish(): bool
    {
        return in_array(self::role(), ['admin', 'contributor'], true);
    }

    /** 未登录时跳转到登录页 */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            redirect('/admin/login');
        }
    }

    /** 用用户名或邮箱加密码登录 */
    public static function attempt(string $login, string $password): bool
    {
        $user = Database::fetch(
            'SELECT * FROM `' . Database::table('users') . '` WHERE `username` = ? OR `email` = ?',
            [$login, $login]
        );

        if ($user === null || !password_verify($password, $user['password'])) {
            return false;
        }

        self::login($user);

        return true;
    }

    /** @param array<string, mixed> $user */
    public static function login(array $user): void
    {
        Session::regenerate();
        Session::set('user_id', (int) $user['id']);
        User::update((int) $user['id'], ['last_login_at' => time()]);
    }

    public static function logout(): void
    {
        Session::forget('user_id');
        self::$user = null;
        self::$loaded = false;
        Session::regenerate();
    }

    /** 连续失败次数过多时，暂时禁止登录 */
    public static function isLocked(): bool
    {
        $throttle = Session::get('login_throttle');

        return is_array($throttle)
            && (int) $throttle['count'] >= self::MAX_ATTEMPTS
            && time() - (int) $throttle['first_at'] < self::LOCK_SECONDS;
    }

    public static function recordFailure(): void
    {
        $throttle = Session::get('login_throttle');
        if (!is_array($throttle) || time() - (int) $throttle['first_at'] >= self::LOCK_SECONDS) {
            $throttle = ['count' => 0, 'first_at' => time()];
        }
        $throttle['count']++;
        Session::set('login_throttle', $throttle);
    }

    public static function clearFailures(): void
    {
        Session::forget('login_throttle');
    }
}
