<?php

declare(strict_types=1);

namespace Eira\Core;

/** 文本处理：固定链接别名、摘要 */
final class Text
{
    /** 生成固定链接用的别名：小写字母、数字与连字符；无法生成时返回空字符串 */
    public static function slug(string $text): string
    {
        $slug = strtolower(trim($text));
        $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);

        return trim($slug, '-');
    }

    /** 确保别名在某张表的某个字段上唯一，重复时追加 -2、-3 */
    public static function uniqueSlug(string $table, string $slug, string $column = 'slug', int $excludeId = 0): string
    {
        $table = Database::table($table);
        $candidate = $slug;
        $n = 2;
        while (true) {
            $row = Database::fetch(
                sprintf('SELECT `id` FROM `%s` WHERE `%s` = ?', $table, $column),
                [$candidate]
            );
            if ($row === null || (int) $row['id'] === $excludeId) {
                return $candidate;
            }
            $candidate = $slug . '-' . $n;
            $n++;
        }
    }

    /** 从正文生成纯文字摘要 */
    public static function excerpt(string $content, int $length = 160): string
    {
        $text = (string) preg_replace('/```.*?```/s', ' ', $content);
        $text = (string) preg_replace('/!\[[^\]]*\]\([^)]*\)/', ' ', $text);
        $text = (string) preg_replace('/\[([^\]]*)\]\([^)]*\)/', '$1', $text);
        $text = (string) preg_replace('/<[^>]*>/', ' ', $text);
        // 去掉行首的标题、引用、列表标记，以及成对的强调、删除线、行内代码标记（保留其中的文字）
        $text = (string) preg_replace('/^\s{0,3}(#{1,6}\s+|>\s?|[-*+]\s+|\d+\.\s+)/m', '', $text);
        foreach (['/\*\*(?=\S)(.+?)(?<=\S)\*\*/su' => '$1', '/__(?=\S)(.+?)(?<=\S)__/su' => '$1', '/\*(?=\S)(.+?)(?<=\S)\*/su' => '$1', '/(?<![\w])_(?=\S)(.+?)(?<=\S)_(?![\w])/su' => '$1', '/~~(?=\S)(.+?)(?<=\S)~~/su' => '$1', '/(`{1,3})(.+?)\1/su' => '$2'] as $pattern => $replacement) {
            $text = (string) preg_replace($pattern, $replacement, $text);
        }
        $text = (string) preg_replace('/[|]+/', ' ', $text);
        $text = (string) preg_replace('/\s+/u', ' ', $text);
        $text = trim($text);

        if (mb_strlen($text) <= $length) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, $length)) . '…';
    }
}
