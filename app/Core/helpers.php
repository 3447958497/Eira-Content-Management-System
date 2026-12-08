<?php

declare(strict_types=1);

/** 系统自带的公共函数，位于全局命名空间，模板中可直接使用 */

/** HTML 转义，所有输出到页面的文本都要经过它 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** 项目根目录下的绝对路径 */
function eira_path(string $relative = ''): string
{
    return dirname(__DIR__, 2) . ($relative === '' ? '' : '/' . ltrim($relative, '/'));
}

/** 跳转到另一个地址并结束当前请求 */
function redirect(string $location, int $status = 302): never
{
    header('Location: ' . $location, true, $status);
    exit;
}

/** 当前系统版本 */
function eira_version(): string
{
    return '1.0.0';
}
