<?php

declare(strict_types=1);

namespace Eira\Http\Admin;

use Eira\Core\Auth;
use Eira\Core\Database;
use Eira\Core\Pager;
use Eira\Core\Request;
use Eira\Core\View;
use Eira\Http\Front\MediaController as FrontMediaController;
use Eira\Models\Attachment;

/** 附件库：列表、上传与删除 */
final class MediaController extends Controller
{
    public function index(): string
    {
        Auth::requireLogin();

        // 分页
        $total = (int) Attachment::count();
        $perPage = 24;
        $currentPage = max(1, (int) Request::query('page'));
        $pager = Pager::make($total, $perPage, $currentPage);

        $attachments = [];
        $rows = Database::fetchAll(
            'SELECT * FROM `' . Database::table('attachments') . '` ORDER BY `id` DESC LIMIT ' . $perPage . ' OFFSET ' . $pager->offset()
        );
        foreach ($rows as $attachment) {
            // 附件统一经由前台路由输出，path 形如 年/月/文件名
            $attachment['url'] = '/uploads/' . ltrim((string) $attachment['path'], '/');
            $attachments[] = $attachment;
        }

        return View::render('admin/media/index', [
            'attachments' => $attachments,
            'pager' => $pager,
            'accept' => implode(',', array_map(fn (string $extension): string => '.' . $extension, array_keys(FrontMediaController::allowedExtensions()))),
            'mediaSettings' => FrontMediaController::settings(),
        ]);
    }

    /** 上传一个或多个文件：逐个校验并保存，结束后汇总成功与失败的情况 */
    public function upload(): never
    {
        $this->guard();

        $files = $_FILES['files'] ?? null;
        if (!is_array($files) || !is_array($files['name'] ?? null) || $files['name'] === []) {
            $this->redirectWith('请选择要上传的文件', '/admin/media', 'error');
        }

        $allowed = FrontMediaController::allowedExtensions();
        $maxSize = self::maxUploadSize();
        $userId = (int) Auth::user()['id'];
        $finfo = new \finfo(FILEINFO_MIME_TYPE);

        $uploaded = 0;
        $failed = [];
        foreach (array_keys($files['name']) as $index) {
            $name = (string) ($files['name'][$index] ?? '');
            $reason = self::saveUpload([
                'name' => $name,
                'tmp_name' => (string) ($files['tmp_name'][$index] ?? ''),
                'error' => (int) ($files['error'][$index] ?? UPLOAD_ERR_NO_FILE),
                'size' => (int) ($files['size'][$index] ?? 0),
            ], $allowed, $maxSize, $userId, $finfo);
            if ($reason === null) {
                $uploaded++;
            } else {
                $failed[] = ($name !== '' ? $name . '：' : '') . $reason;
            }
        }

        if ($failed === []) {
            $this->redirectWith('已上传 ' . $uploaded . ' 个附件', '/admin/media');
        }

        $this->redirectWith(
            sprintf('已上传 %d 个，%d 个失败：%s', $uploaded, count($failed), implode('；', $failed)),
            '/admin/media',
            'error'
        );
    }

    /**
     * 删除附件记录，并删除对应的文件。
     * @param array<string, string> $params 路由参数
     */
    public function delete(array $params): never
    {
        $this->guard();

        $id = (int) ($params['id'] ?? 0);
        $attachment = $id > 0 ? Attachment::find($id) : null;
        if ($attachment === null) {
            $this->redirectBack('附件不存在或已被删除', '/admin/media', 'error');
        }

        Attachment::delete($id);

        // 只删除确实位于 uploads 目录内的文件，记录中的路径被改动时不会误删其它文件
        $root = realpath(eira_path('content/uploads'));
        $file = $root === false ? false : realpath($root . '/' . ltrim((string) $attachment['path'], '/'));
        if ($file !== false && str_starts_with($file, $root . '/') && is_file($file)) {
            @unlink($file);
        }

        $this->redirectBack('附件已删除', '/admin/media');
    }

    /**
     * 校验并保存一个上传的文件，成功返回 null，失败返回原因。
     *
     * @param array{name: string, tmp_name: string, error: int, size: int} $file
     * @param array<string, string> $allowed 允许上传的扩展名 => 类别（image / inline / attachment）
     */
    private static function saveUpload(array $file, array $allowed, int $maxSize, int $userId, \finfo $finfo): ?string
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return self::uploadErrorText($file['error']);
        }
        if ($file['size'] > $maxSize) {
            return '超出单个文件大小上限（' . eira_size($maxSize) . '）';
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!isset($allowed[$extension])) {
            return '不支持的文件类型';
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            return '文件不是通过表单上传的';
        }

        // 以文件内容探测出的实际类型为准，不采信浏览器上报的类型
        $mime = $finfo->file($file['tmp_name']);
        if ($mime === false || !self::mimeMatches($extension, $mime, $allowed)) {
            return '文件内容与扩展名不符';
        }

        $width = null;
        $height = null;
        if ($allowed[$extension] === 'image') {
            $info = @getimagesize($file['tmp_name']);
            if ($info !== false) {
                $width = (int) $info[0];
                $height = (int) $info[1];
            }
        }

        // 保存到 content/uploads/ 下，文件名按命名规则生成
        $settings = FrontMediaController::settings();
        $namingRule = (string) ($settings['naming_rule'] ?? 'hash');
        $namingTemplate = (string) ($settings['naming_template'] ?? '');

        // 解析命名模板中的占位符，生成相对路径（含目录）
        $month = date('Y/m');
        $originalBase = pathinfo($file['name'], PATHINFO_FILENAME);
        $random = bin2hex(random_bytes(8));

        $placeholders = [
            '{y}' => date('Y'),
            '{m}' => date('m'),
            '{d}' => date('d'),
            '{time}' => (string) time(),
            '{rand}' => $random,
            '{original}' => preg_replace('/[^\w\x-\x{80}-\x{ffff}]+/u', '-', $originalBase),
        ];

        if ($namingRule === 'custom' && $namingTemplate !== '') {
            // 自定义模板：如 {y}/{m}/{rand} 或 {original}-{time}
            $relPath = strtr($namingTemplate, $placeholders);
            $relPath = trim($relPath, '/');
            // 追加扩展名
            if (!str_ends_with(strtolower($relPath), '.' . $extension)) {
                $relPath .= '.' . $extension;
            }
        } elseif ($namingRule === 'original') {
            // 保留原文件名，放日期目录下避免重名
            $relPath = $month . '/' . ($placeholders['{original}'] !== '' ? $placeholders['{original}'] : $random) . '.' . $extension;
        } elseif ($namingRule === 'date') {
            // 按日期路径，文件名随机
            $relPath = $month . '/' . $random . '.' . $extension;
        } else {
            // hash（默认）
            $relPath = $month . '/' . $random . '.' . $extension;
        }

        // 规范化路径，防目录穿越
        $relPath = ltrim(preg_replace('#/{2,}#', '/', $relPath), '/');
        $dir = eira_path('content/uploads/' . dirname($relPath));
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $filename = basename($relPath);
        if (!@move_uploaded_file($file['tmp_name'], eira_path('content/uploads/' . $relPath))) {
            return '保存文件失败';
        }

        // 图片上传成功后生成 200px 缩略图（不超过 200x200，保持比例）
        $thumbPath = null;
        if ($allowed[$extension] === 'image' && $width !== null && $height !== null) {
            $thumbPath = self::makeThumbnail(eira_path('content/uploads/' . $relPath), $extension, $width, $height, $dir);
        }

        Attachment::create([
            'user_id' => $userId,
            'filename' => mb_strcut($file['name'], 0, 255),
            'path' => $relPath,
            'mime_type' => $mime,
            'size' => $file['size'],
            'width' => $width,
            'height' => $height,
            'created_at' => time(),
        ]);

        return null;
    }

    /**
     * 生成 200px 缩略图。返回相对路径（年/月/thumb-xxx.jpg），失败返回 null。
     */
    private static function makeThumbnail(string $sourcePath, string $extension, int $width, int $height, string $dir): ?string
    {
        // 已经小于 200px 的图片不生成缩略图
        if ($width <= 200 && $height <= 200) {
            return null;
        }

        // 计算缩放比例（最长边 200px）
        $thumbSize = 200;
        $ratio = min($thumbSize / $width, $thumbSize / $height);
        if ($ratio >= 1) {
            return null;
        }
        $newWidth = (int) round($width * $ratio);
        $newHeight = (int) round($height * $ratio);

        // 创建原图资源
        $source = match ($extension) {
            'jpeg', 'jpg' => @imagecreatefromjpeg($sourcePath),
            'png' => @imagecreatefrompng($sourcePath),
            'webp' => @imagecreatefromwebp($sourcePath),
            default => null,
        };
        if ($source === false || $source === null) {
            return null;
        }

        // 创建缩略图画布并复制缩放
        $thumb = imagecreatetruecolor($newWidth, $newHeight);
        // PNG/WebP 保留透明背景
        if ($extension === 'png' || $extension === 'webp') {
            imagealphablending($thumb, false);
            imagesavealpha($thumb, true);
            $transparent = imagecolorallocatealpha($thumb, 0, 0, 0, 127);
            imagefill($thumb, 0, 0, $transparent);
        }
        imagecopyresampled($thumb, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        // 保存缩略图
        $thumbName = 'thumb-' . basename($sourcePath);
        $thumbFullPath = $dir . '/' . $thumbName;
        $saved = match ($extension) {
            'jpeg', 'jpg' => @imagejpeg($thumb, $thumbFullPath, 85),
            'png' => @imagepng($thumb, $thumbFullPath, 6),
            'webp' => @imagewebp($thumb, $thumbFullPath, 85),
            default => false,
        };

        imagedestroy($source);
        imagedestroy($thumb);

        if (!$saved) {
            return null;
        }

        // 返回相对路径（含年月目录）
        $month = date('Y/m');
        return $month . '/' . $thumbName;
    }

    /**
     * 文件的实际类型是否与扩展名所属的类别相符。
     * 附件会被前台直接输出给浏览器，内容与扩展名不符的文件（例如伪装成图片或音视频的网页）可能被当作脚本执行，
     * 所以上传时要求实际类型落在该类别对应的前缀之内。
     *
     * @param array<string, string> $allowed 允许上传的扩展名 => 类别
     */
    private static function mimeMatches(string $extension, string $mime, array $allowed): bool
    {
        $expected = match ($allowed[$extension]) {
            'image' => ['image/'],
            'attachment' => ['application/'],
            default => match ($extension) {
                'pdf' => ['application/pdf'],
                'txt', 'md', 'csv' => ['text/'],
                default => ['audio/', 'video/'],
            },
        };

        // SVG 可以内嵌脚本，不当作图片接受
        if ($mime === 'image/svg+xml') {
            return false;
        }

        foreach ($expected as $prefix) {
            if (str_starts_with($mime, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /** 上传错误码对应的说明 */
    private static function uploadErrorText(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => '文件超出服务器允许的大小',
            UPLOAD_ERR_PARTIAL => '文件只上传了一部分',
            UPLOAD_ERR_NO_FILE => '没有选择文件',
            UPLOAD_ERR_NO_TMP_DIR => '服务器缺少临时目录',
            UPLOAD_ERR_CANT_WRITE => '文件写入磁盘失败',
            UPLOAD_ERR_EXTENSION => '上传被服务器的扩展中断',
            default => '未知错误（代码 ' . $error . '）',
        };
    }

    /** 单个文件的大小上限（字节）：附件库设置值与 PHP 配置上传上限两者取小 */
    private static function maxUploadSize(): int
    {
        $settings = FrontMediaController::settings();
        $settingMb = (int) ($settings['max_size_mb'] ?? 20);
        if ($settingMb < 1) {
            $settingMb = 20;
        }
        $limits = [
            $settingMb * 1024 * 1024,
            self::iniBytes(ini_get('upload_max_filesize')),
            self::iniBytes(ini_get('post_max_size')),
        ];

        // 配置为 0 表示不限制，不参与比较
        return min(array_filter($limits, fn (int $bytes): bool => $bytes > 0));
    }

    /** 批量删除 */
    public function batchDelete(): never
    {
        $this->guard();

        $ids = Request::post('ids', []);
        if (!is_array($ids) || $ids === []) {
            $this->redirectBack('请先勾选要删除的附件', '/admin/media', 'error');
        }

        $root = realpath(eira_path('content/uploads'));
        $deleted = 0;
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id <= 0) continue;
            $attachment = Attachment::find($id);
            if ($attachment === null) continue;
            Attachment::delete($id);
            $file = $root === false ? false : realpath($root . '/' . ltrim((string) $attachment['path'], '/'));
            if ($file !== false && str_starts_with($file, $root . '/') && is_file($file)) {
                @unlink($file);
            }
            $deleted++;
        }
        $this->redirectBack($deleted > 0 ? "已删除 {$deleted} 个附件" : '没有可删除的附件', '/admin/media');
    }

    /** 批量压缩图片（超限图片等比缩小到设置的最大宽度） */
    public function batchCompress(): never
    {
        $this->guard();

        $ids = Request::post('ids', []);
        if (!is_array($ids) || $ids === []) {
            $this->redirectBack('请先勾选要压缩的图片', '/admin/media', 'error');
        }

        $settings = FrontMediaController::settings();
        $maxWidth = (int) ($settings['image_max_width'] ?? 1920);
        $root = realpath(eira_path('content/uploads'));
        $compressed = 0;
        $skipped = 0;

        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id <= 0) continue;
            $attachment = Attachment::find($id);
            if ($attachment === null) continue;
            if (!str_starts_with((string) $attachment['mime_type'], 'image/')) {
                $skipped++;
                continue;
            }

            $filePath = $root . '/' . ltrim((string) $attachment['path'], '/');
            if (!is_file($filePath)) {
                $skipped++;
                continue;
            }

            $width = (int) $attachment['width'];
            $height = (int) $attachment['height'];
            if ($width <= $maxWidth) {
                $skipped++;
                continue;
            }

            // 等比缩小
            $ratio = $maxWidth / $width;
            $newWidth = $maxWidth;
            $newHeight = (int) round($height * $ratio);
            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

            $source = match ($ext) {
                'jpeg', 'jpg' => @imagecreatefromjpeg($filePath),
                'png' => @imagecreatefrompng($filePath),
                'webp' => @imagecreatefromwebp($filePath),
                default => null,
            };
            if ($source === false || $source === null) {
                $skipped++;
                continue;
            }

            $newImg = imagecreatetruecolor($newWidth, $newHeight);
            imagecopyresampled($newImg, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

            match ($ext) {
                'jpeg', 'jpg' => @imagejpeg($newImg, $filePath, 85),
                'png' => @imagepng($newImg, $filePath, 6),
                'webp' => @imagewebp($newImg, $filePath, 85),
                default => false,
            };

            imagedestroy($source);
            imagedestroy($newImg);

            // 更新数据库尺寸和文件大小
            Attachment::update($id, [
                'width' => $newWidth,
                'height' => $newHeight,
                'size' => filesize($filePath),
            ]);
            $compressed++;
        }

        $msg = "压缩完成：成功 {$compressed} 张";
        if ($skipped > 0) $msg .= "，跳过 {$skipped} 张（非图片或无需压缩）";
        $this->redirectBack($msg, '/admin/media');
    }

    /** 批量转 WebP（JPG/PNG 转 WebP 并替换原文件） */
    public function batchConvertWebp(): never
    {
        $this->guard();

        $ids = Request::post('ids', []);
        if (!is_array($ids) || $ids === []) {
            $this->redirectBack('请先勾选要转换的图片', '/admin/media', 'error');
        }

        $root = realpath(eira_path('content/uploads'));
        $converted = 0;
        $skipped = 0;

        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id <= 0) continue;
            $attachment = Attachment::find($id);
            if ($attachment === null) continue;

            $filePath = $root . '/' . ltrim((string) $attachment['path'], '/');
            if (!is_file($filePath)) {
                $skipped++;
                continue;
            }

            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
                $skipped++;
                continue;
            }

            $source = $ext === 'png' ? @imagecreatefrompng($filePath) : @imagecreatefromjpeg($filePath);
            if ($source === false || $source === null) {
                $skipped++;
                continue;
            }

            // 新文件名：xxx.jpg -> xxx.webp
            $newPath = preg_replace('/\.(jpg|jpeg|png)$/i', '.webp', $filePath);
            if (@imagewebp($source, $newPath, 85)) {
                imagedestroy($source);
                @unlink($filePath); // 删除原文件

                // 更新数据库路径和类型
                $newRelPath = ltrim(str_replace($root, '', $newPath), '/');
                Attachment::update($id, [
                    'path' => $newRelPath,
                    'mime_type' => 'image/webp',
                    'size' => filesize($newPath),
                ]);
                $converted++;
            } else {
                imagedestroy($source);
                $skipped++;
            }
        }

        $msg = "转换完成：成功 {$converted} 张";
        if ($skipped > 0) $msg .= "，跳过 {$skipped} 张（非 JPG/PNG）";
        $this->redirectBack($msg, '/admin/media');
    }

    /** 保存附件库设置 */
    public function saveSettings(): never
    {
        $this->guard();

        $allowedExt = trim((string) Request::post('allowed_extensions', ''));
        $maxSizeMb = (int) Request::post('max_size_mb', 20);
        $imageMaxWidth = (int) Request::post('image_max_width', 1920);
        $convertWebp = Request::post('convert_webp') === '1';
        $namingRule = Request::post('naming_rule', 'hash');
        $namingTemplate = trim((string) Request::post('naming_template', ''));

        if ($allowedExt === '') {
            $this->redirectBack('允许的扩展名不能为空', '/admin/media', 'error');
        }
        if ($maxSizeMb < 1 || $maxSizeMb > 500) {
            $this->redirectBack('文件大小上限必须在 1 ~ 500 MB 之间', '/admin/media', 'error');
        }
        if ($imageMaxWidth < 100 || $imageMaxWidth > 10000) {
            $this->redirectBack('图片最大宽度必须在 100 ~ 10000 像素之间', '/admin/media', 'error');
        }
        if (!in_array($namingRule, ['hash', 'original', 'date', 'custom'], true)) {
            $namingRule = 'hash';
        }
        // 自定义模板基本安全校验：禁止目录穿越
        if ($namingRule === 'custom') {
            if ($namingTemplate === '') {
                $this->redirectBack('自定义命名模板不能为空', '/admin/media', 'error');
            }
            if (str_contains($namingTemplate, '..') || str_starts_with($namingTemplate, '/')) {
                $this->redirectBack('自定义模板不能包含 .. 或以 / 开头', '/admin/media', 'error');
            }
        }

        $settings = [
            'allowed_extensions' => $allowedExt,
            'max_size_mb' => $maxSizeMb,
            'image_max_width' => $imageMaxWidth,
            'convert_webp' => $convertWebp,
            'naming_rule' => $namingRule,
            'naming_template' => $namingTemplate,
        ];

        \Eira\Models\Setting::set('media_settings', json_encode($settings, JSON_UNESCAPED_SLASHES));
        $this->redirectBack('附件库设置已保存', '/admin/media');
    }

    /** 把 PHP 配置中 2M、1G 这类写法换算成字节数 */
    private static function iniBytes(string|false $value): int
    {
        $value = trim((string) $value);
        $number = (float) $value;

        return (int) match (strtoupper(substr($value, -1))) {
            'G' => $number * 1024 * 1024 * 1024,
            'M' => $number * 1024 * 1024,
            'K' => $number * 1024,
            default => $number,
        };
    }
}
