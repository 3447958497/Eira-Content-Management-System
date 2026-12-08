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
    return '1.1.6';
}

/** 把时间戳格式化为日期时间，未设置时显示为 — */
function eira_date(int|null $timestamp, string $format = 'Y-m-d H:i'): string
{
    return $timestamp ? date($format, $timestamp) : '—';
}

/** 文件大小的友好显示 */
function eira_size(int|float $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1048576) {
        return round($bytes / 1024, 1) . ' KB';
    }

    return round($bytes / 1048576, 1) . ' MB';
}

/** 文章状态标签 */
function eira_post_status_badge(string $status): string
{
    $map = [
        'published' => '<span class="px-2 py-0.5 rounded-md text-[10px] font-medium bg-emerald-50 text-emerald-700 shrink-0">已发布</span>',
        'draft' => '<span class="px-2 py-0.5 rounded-md text-[10px] font-medium bg-amber-50 text-amber-700 shrink-0">草稿</span>',
    ];

    return $map[$status] ?? '';
}

/** 评论状态标签 */
function eira_comment_status_badge(string $status): string
{
    $map = [
        'approved' => '<span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-emerald-50 text-emerald-700">已批准</span>',
        'pending' => '<span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-amber-50 text-amber-700 border border-amber-200/80">待审</span>',
        'spam' => '<span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-rose-50 text-rose-600">垃圾评论</span>',
    ];

    return $map[$status] ?? '';
}

/** 评论者头衔徽章，没有匹配到头衔时不显示 */
function eira_badge_pill(?array $badge): string
{
    if ($badge === null) {
        return '';
    }

    return '<span class="px-1.5 py-0.5 rounded text-[10px] font-medium border ' . e($badge['style']) . '">' . e($badge['name']) . '</span>';
}

/**
 * 根据邮箱获取 WeAvatar 头像 URL。
 * 镜像源可在后台系统设置中自定义，默认 https://weavatar.com/avatar/
 * QQ 邮箱会自动返回 QQ 头像，其他邮箱依次尝试 Gravatar、社交头像，最后返回默认头像。
 */
function eira_avatar_url(string $email, int $size = 80): string
{
    $mirror = \Eira\Models\Setting::get('avatar_mirror', 'https://weavatar.com/avatar/');
    $mirror = rtrim($mirror, '/') . '/';

    $hash = hash('sha256', strtolower(trim($email)));
    return $mirror . $hash . '?s=' . $size . '&d=identicon';
}

/**
 * 获取所有已通过审核的友链（供主题直接调用，无需关心数据库）。
 * 返回每条包含 name / url / description / email / avatar_url 字段。
 */
function eira_links(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $rows = \Eira\Models\Link::where(['status' => 'approved'], '`sort_order` ASC', 0, 0);
    $cache = [];
    foreach ($rows as $row) {
        $email = trim(isset($row['email']) ? (string) $row['email'] : '');
        $desc = isset($row['description']) ? (string) $row['description'] : '';
        $cache[] = [
            'name' => (string) $row['name'],
            'url' => (string) $row['url'],
            'description' => $desc,
            'email' => $email,
            'avatar_url' => $email !== '' ? eira_avatar_url($email, 64) : '',
        ];
    }
    return $cache;
}
