<?php

declare(strict_types=1);

namespace Eira\Core;

/**
 * 轻量分页：计算偏移量、总页数，并生成分页链接 HTML。
 *
 * 用法：
 *   $pager = Pager::make($total, $perPage, $currentPage);
 *   $offset = $pager->offset();
 *   // SQL 里加 LIMIT {perPage} OFFSET {offset}
 *   echo $pager->toHtml('/admin/posts', ['status' => 'published']);
 */
final class Pager
{
    public int $total;
    public int $perPage;
    public int $currentPage;
    public int $totalPages;

    private function __construct(int $total, int $perPage, int $currentPage)
    {
        $this->total = max(0, $total);
        $this->perPage = max(1, $perPage);
        $this->totalPages = (int) max(1, ceil($this->total / $this->perPage));
        $this->currentPage = max(1, min($currentPage, $this->totalPages));
    }

    /**
     * @param int $total 总记录数
     * @param int $perPage 每页条数
     * @param int $currentPage 当前页码（GET 参数 page，从 1 开始）
     */
    public static function make(int $total, int $perPage, int $currentPage): self
    {
        return new self($total, $perPage, $currentPage);
    }

    /** SQL OFFSET 值 */
    public function offset(): int
    {
        return ($this->currentPage - 1) * $this->perPage;
    }

    /** 是否只有一页 */
    public function isSinglePage(): bool
    {
        return $this->totalPages <= 1;
    }

    /**
     * 生成分页导航 HTML。
     *
     * @param string $baseUrl 基础地址，如 /admin/posts
     * @param array<string, string|int> $query 其他查询参数（会自动排除 page）
     */
    public function toHtml(string $baseUrl, array $query = []): string
    {
        if ($this->isSinglePage()) {
            return '';
        }

        // 最多显示 7 个页码窗口，当前页居中
        $window = 3;
        $start = max(1, $this->currentPage - $window);
        $end = min($this->totalPages, $this->currentPage + $window);

        $buildUrl = static function (int $page) use ($baseUrl, $query): string {
            $params = array_filter($query, static fn ($v): bool => $v !== '' && $v !== 0);
            if ($page > 1) {
                $params['page'] = $page;
            }

            return $baseUrl . ($params === [] ? '' : '?' . http_build_query($params));
        };

        $html = '<nav class="flex items-center justify-between gap-3 pt-4 text-xs">'
            . '<div class="text-zinc-400">共 ' . $this->total . ' 条，第 ' . $this->currentPage . ' / ' . $this->totalPages . ' 页</div>'
            . '<div class="flex items-center gap-1">';

        // 上一页
        if ($this->currentPage > 1) {
            $html .= '<a href="' . e($buildUrl($this->currentPage - 1)) . '" class="px-2.5 h-7 inline-flex items-center rounded-lg border border-[#EAEAEA] bg-white text-zinc-600 hover:bg-zinc-50 transition">上一页</a>';
        }

        // 首页
        if ($start > 1) {
            $html .= '<a href="' . e($buildUrl(1)) . '" class="w-7 h-7 inline-flex items-center justify-center rounded-lg border border-[#EAEAEA] bg-white text-zinc-600 hover:bg-zinc-50 transition">1</a>';
            if ($start > 2) {
                $html .= '<span class="px-1 text-zinc-400">…</span>';
            }
        }

        // 中间页码
        for ($i = $start; $i <= $end; $i++) {
            $active = $i === $this->currentPage;
            $html .= '<a href="' . e($buildUrl($i)) . '" class="w-7 h-7 inline-flex items-center justify-center rounded-lg transition '
                . ($active ? 'bg-zinc-900 text-white' : 'border border-[#EAEAEA] bg-white text-zinc-600 hover:bg-zinc-50') . '">'
                . $i . '</a>';
        }

        // 末页
        if ($end < $this->totalPages) {
            if ($end < $this->totalPages - 1) {
                $html .= '<span class="px-1 text-zinc-400">…</span>';
            }
            $html .= '<a href="' . e($buildUrl($this->totalPages)) . '" class="w-7 h-7 inline-flex items-center justify-center rounded-lg border border-[#EAEAEA] bg-white text-zinc-600 hover:bg-zinc-50 transition">' . $this->totalPages . '</a>';
        }

        // 下一页
        if ($this->currentPage < $this->totalPages) {
            $html .= '<a href="' . e($buildUrl($this->currentPage + 1)) . '" class="px-2.5 h-7 inline-flex items-center rounded-lg border border-[#EAEAEA] bg-white text-zinc-600 hover:bg-zinc-50 transition">下一页</a>';
        }

        $html .= '</div></nav>';

        return $html;
    }
}
