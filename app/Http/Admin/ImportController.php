<?php

declare(strict_types=1);

namespace Eira\Http\Admin;

use Eira\Core\Auth;
use Eira\Core\Database;
use Eira\Core\Request;
use Eira\Core\Text;
use Eira\Core\View;

/** 数据导入：从 Typecho/WordPress 导出的 XML (WXR) 或 JSON 文件导入 */
final class ImportController extends Controller
{
    public function index(): string
    {
        $this->requireAdmin();

        return View::render('admin/import/index', []);
    }

    /**
     * 处理上传的导入文件。
     * 支持 Typecho 的 RSS 导出（WXR 格式 XML）。
     */
    public function upload(): never
    {
        $this->guard();

        $uploaded = $_FILES['import_file'] ?? null;
        if ($uploaded === null || ($uploaded['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->redirectBack('请选择要导入的文件', '/admin/import', 'error');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($uploaded['tmp_name']);

        // 只接受 XML 文件（Typecho/WordPress WXR）
        if ($mime !== 'text/xml' && $mime !== 'application/xml' && $mime !== 'text/plain') {
            $this->redirectBack('请上传有效的 XML 导出文件（Typecho 或 WordPress 的 WXR 格式）', '/admin/import', 'error');
        }

        $content = file_get_contents($uploaded['tmp_name']);
        if ($content === false || trim($content) === '') {
            $this->redirectBack('导入文件为空', '/admin/import', 'error');
        }

        // 解析 XML
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($content);
        if ($xml === false) {
            $this->redirectBack('XML 解析失败，请确认文件格式正确', '/admin/import', 'error');
        }

        $imported = 0;
        $skipped = 0;

        // Typecho/WordPress WXR 格式：rss/channel/item
        $items = $xml->channel->item ?? [];
        foreach ($items as $item) {
            $title = trim((string) $item->title);
            $content = trim((string) ($item->children('content', true)->encoded ?? $item->description ?? ''));
            $slug = trim((string) ($item->children('wp', true)->post_name ?? ''));
            $status = trim((string) ($item->children('wp', true)->status ?? 'publish'));

            if ($title === '' && $content === '') {
                $skipped++;
                continue;
            }

            // 跳过已存在的文章（按标题匹配）
            $existing = Database::fetch('SELECT `id` FROM `' . Database::table('posts') . '` WHERE `title` = ? LIMIT 1', [$title]);
            if ($existing !== null) {
                $skipped++;
                continue;
            }

            if ($slug === '') {
                $slug = Text::slug($title);
            }
            $slug = Text::uniqueSlug('posts', $slug);

            // 状态映射：publish -> published，其余 -> draft
            $postStatus = $status === 'publish' ? 'published' : 'draft';

            $publishedAt = time();
            if (isset($item->pubDate)) {
                $ts = strtotime((string) $item->pubDate);
                if ($ts !== false) {
                    $publishedAt = $ts;
                }
            }

            Database::insert(Database::table('posts'), [
                'user_id' => (int) (Auth::user()['id'] ?? 1),
                'title' => $title,
                'slug' => $slug,
                'content' => $content,
                'excerpt' => Text::excerpt($content),
                'status' => $postStatus,
                'category_id' => null,
                'is_pinned' => 0,
                'views' => 0,
                'published_at' => $publishedAt,
                'created_at' => $publishedAt,
                'updated_at' => time(),
            ]);

            $imported++;
        }

        $this->redirectWith(
            sprintf('导入完成：%d 篇文章已导入，%d 篇跳过（已存在或为空）', $imported, $skipped),
            '/admin/import'
        );
    }
}
