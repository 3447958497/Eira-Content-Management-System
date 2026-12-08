<?php

declare(strict_types=1);

namespace Eira\Core;

/** 当前这次 HTTP 请求 */
final class Request
{
    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    /** 请求的路径，统一为以 / 开头的形式，例如 /admin/login */
    public static function path(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        return '/' . trim($path, '/');
    }

    public static function isPost(): bool
    {
        return self::method() === 'POST';
    }

    public static function isHttps(): bool
    {
        $forwarded = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';

        return strtolower($_SERVER['HTTPS'] ?? '') === 'on'
            || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443
            || strtolower(explode(',', $forwarded)[0]) === 'https';
    }

    /** 访问地址中的协议与主机部分，例如 https://example.com */
    public static function origin(): string
    {
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

        return (self::isHttps() ? 'https' : 'http') . '://' . $host;
    }

    /** 表单字段的文本值，自动去除首尾空白 */
    public static function post(string $key, string $default = ''): string
    {
        $value = $_POST[$key] ?? $default;

        return is_string($value) ? trim($value) : $default;
    }

    /** 地址参数的文本值 */
    public static function query(string $key, string $default = ''): string
    {
        $value = $_GET[$key] ?? $default;

        return is_string($value) ? trim($value) : $default;
    }
}
