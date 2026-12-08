<?php

declare(strict_types=1);

namespace Eira\Core;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\MarkdownConverter;

/** Markdown 转为 HTML（支持 GitHub 风格的表格、任务列表、自动链接、删除线） */
final class Markdown
{
    private static ?MarkdownConverter $converter = null;

    public static function toHtml(string $markdown): string
    {
        if (self::$converter === null) {
            $environment = new Environment([
                'html_input' => 'allow',
                'allow_unsafe_links' => false,
                'max_nesting_level' => 50,
            ]);
            $environment->addExtension(new CommonMarkCoreExtension());
            $environment->addExtension(new GithubFlavoredMarkdownExtension());
            self::$converter = new MarkdownConverter($environment);
        }

        $html = (string) self::$converter->convert($markdown);

        // 对渲染结果做白名单过滤，删掉危险标签与危险属性
        return HtmlPurifier::purify($html);
    }
}
