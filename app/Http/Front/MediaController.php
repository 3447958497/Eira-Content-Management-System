<?php

declare(strict_types=1);

namespace Eira\Http\Front;

/** 输出附件库中的文件。附件实际存放在 content/uploads/，网站根目录之外，因此统一经由这里访问 */

final class MediaController
{
    private const TYPES = [
        'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'bmp', 'ico'],
        'inline' => ['pdf', 'mp3', 'mp4', 'webm', 'txt', 'md', 'csv'],
        'attachment' => ['zip', 'gz', 'tar', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'],
    ];

    /** 允许上传的扩展名 => 对应的类型 */
    public static function allowedExtensions(): array
    {
        $map = [];
        foreach (self::TYPES as $type => $extensions) {
            foreach ($extensions as $extension) {
                $map[$extension] = $type;
            }
        }

        return $map;
    }

    private static function notFound(): never
    {
        http_response_code(404);
        echo \Eira\Core\View::render('errors/404');
        exit;
    }

    /** @param array<string, string> $params */
    public function show(array $params): never
    {
        $year = $params['year'] ?? '';
        $month = $params['month'] ?? '';
        $file = $params['file'] ?? '';
        if (!ctype_digit($year) || !ctype_digit($month) || preg_match('/^[a-z0-9]+\.[a-z0-9]{1,5}$/', $file) !== 1) {
            self::notFound();
        }

        $dir = eira_path('content/uploads/' . $year . '/' . $month);
        $path = realpath($dir . '/' . $file);
        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if ($path === false || !str_starts_with($path, $dir . '/') || !isset(self::allowedExtensions()[$extension])) {
            self::notFound();
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
        if (str_starts_with($mime, 'text/') && in_array($extension, ['txt', 'md', 'csv'], true)) {
            $mime = 'text/plain; charset=utf-8';
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: public, max-age=31536000, immutable');
        if (!str_starts_with($mime, 'image/') && !in_array($extension, self::TYPES['inline'], true)) {
            header('Content-Disposition: attachment; filename="' . $file . '"');
        }

        readfile($path);
        exit;
    }
}
