<?php

declare(strict_types=1);

namespace Eira\Core;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * 轻量 HTML 白名单过滤器。
 *
 * 用途：Markdown 渲染后、用户手写 HTML 输出前，过滤掉危险标签与危险属性。
 * 不引入外部依赖，基于 PHP 内置 DOMDocument 实现。
 *
 * 白名单标签见 $allowedTags；白名单属性见 $allowedAttributes。
 * 危险协议（javascript:、vbscript:）在 href/src 中会被剥除。
 */
final class HtmlPurifier
{
    /** 允许的标签（小写）；不在表内的标签会被移除，但其文本子节点保留 */
    private const ALLOWED_TAGS = [
        'p', 'br', 'hr', 'span', 'div', 'strong', 'b', 'em', 'i', 'u', 's', 'del', 'ins',
        'blockquote', 'pre', 'code', 'kbd', 'samp', 'mark', 'sub', 'sup',
        'ul', 'ol', 'li', 'dl', 'dt', 'dd',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'a', 'img',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption', 'colgroup', 'col',
        'figure', 'figcaption',
    ];

    /** 每个标签允许的属性；'*' 表示所有标签都允许的通用属性 */
    private const ALLOWED_ATTRIBUTES = [
        '*' => ['class', 'id', 'title'],
        'a' => ['href', 'target', 'rel', 'name'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'blockquote' => ['cite'],
        'q' => ['cite'],
        'td' => ['align', 'valign', 'colspan', 'rowspan'],
        'th' => ['align', 'valign', 'colspan', 'rowspan', 'scope'],
        'col' => ['span', 'width'],
        'colgroup' => ['span'],
    ];

    /** 允许的 URL 协议；不在表内的协议会被剥除 */
    private const ALLOWED_PROTOCOLS = ['', 'http', 'https', 'mailto', 'tel'];

    /**
     * 过滤一段 HTML 字符串。
     *
     * @param string $html 待过滤的 HTML（通常是 Markdown 渲染结果）
     * @return string 过滤后的安全 HTML
     */
    public static function purify(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        // DOMDocument 需要包裹一层才能正确解析 HTML5 片段；MB 兜底编码
        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $wrap = '<html><body><div id="eira-root">' . $html . '</div></body></html>';
        // 强制以 UTF-8 加载，避免中文被转成实体
        $dom->loadHTML('<?xml encoding="UTF-8"?>' . $wrap, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('eira-root');
        if ($root === null) {
            return '';
        }

        // 深度优先遍历，就地清理
        self::cleanNode($root);

        // 取出根容器内部的 HTML
        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    /**
     * 递归清理节点：不在白名单的标签 unwrap（保留子文本）；危险属性删除；危险 URL 剥除。
     */
    private static function cleanNode(DOMNode $node): void
    {
        // 先拷贝子节点列表，因为后面可能会修改 DOM
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                    // 不允许的标签：unwrap（把它的子节点提到当前位置），然后移除节点本身
                    self::unwrap($child);
                    // unwrap 后这些子节点已经在 $node 下，但 $children 里的引用已经失效
                    // 不再递归它（它已经被删除），继续处理下一个
                    continue;
                }

                // 清理属性
                self::cleanAttributes($child, $tag);

                // 递归处理子节点
                self::cleanNode($child);
            }
            // DOMText / DOMComment 等：注释直接删除
            if ($child instanceof \DOMComment) {
                $child->parentNode?->removeChild($child);
            }
        }
    }

    /** 清理节点上的属性：只保留白名单内的，并对 URL 类属性做协议校验 */
    private static function cleanAttributes(DOMElement $element, string $tag): void
    {
        $allowed = self::ALLOWED_ATTRIBUTES['*'];
        if (isset(self::ALLOWED_ATTRIBUTES[$tag])) {
            $allowed = array_merge($allowed, self::ALLOWED_ATTRIBUTES[$tag]);
        }

        // 用属性名数组快照，避免边遍历边删除
        $attrs = [];
        foreach ($element->attributes as $attr) {
            $attrs[] = $attr->nodeName;
        }

        foreach ($attrs as $name) {
            $lower = strtolower($name);
            if (!in_array($lower, $allowed, true)) {
                $element->removeAttribute($name);
                continue;
            }

            // URL 类属性：校验协议
            if (in_array($lower, ['href', 'src', 'cite', 'action', 'formaction'], true)) {
                $value = trim($element->getAttribute($name));
                if (!self::isSafeUrl($value)) {
                    $element->removeAttribute($name);
                }
                continue;
            }

            // target="_blank" 自动补 rel="noopener noreferrer"
            if ($tag === 'a' && $lower === 'target' && strtolower($element->getAttribute('target')) === '_blank') {
                $element->setAttribute('rel', 'noopener noreferrer');
            }
        }
    }

    /** 判断 URL 是否安全（空、相对路径、或白名单协议） */
    private static function isSafeUrl(string $url): bool
    {
        if ($url === '') {
            return true; // 空属性是安全的（href="" 指向当前页）
        }

        // 相对路径、锚点、协议相对 URL
        if (!str_contains($url, ':')) {
            return true;
        }
        if (str_starts_with($url, '#') || str_starts_with($url, '/') || str_starts_with($url, '?')) {
            return true;
        }
        if (str_starts_with($url, '//')) {
            return true; // 协议相对 URL，交给浏览器
        }

        // 提取协议部分
        $colonPos = strpos($url, ':');
        if ($colonPos === false) {
            return true;
        }
        $protocol = strtolower(substr($url, 0, $colonPos));

        return in_array($protocol, self::ALLOWED_PROTOCOLS, true);
    }

    /** 把一个元素替换为它的子节点（unwrap），保留子文本 */
    private static function unwrap(DOMElement $element): void
    {
        $parent = $element->parentNode;
        if ($parent === null) {
            return;
        }

        // 把子节点逐个移到父节点、当前元素之前
        while ($element->firstChild !== null) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }
}
