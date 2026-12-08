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

        // 保存到 content/uploads/年/月/，文件名随机生成，不沿用原始文件名
        $month = date('Y/m');
        $dir = eira_path('content/uploads/' . $month);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $filename = bin2hex(random_bytes(8)) . '.' . $extension;
        if (!@move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
            return '保存文件失败';
        }

        // 图片上传成功后生成 200px 缩略图（不超过 200x200，保持比例）
        $thumbPath = null;
        if ($allowed[$extension] === 'image' && $width !== null && $height !== null) {
            $thumbPath = self::makeThumbnail($dir . '/' . $filename, $extension, $width, $height, $dir);
        }

        Attachment::create([
            'user_id' => $userId,
            'filename' => mb_strcut($file['name'], 0, 255),
            'path' => $month . '/' . $filename,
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

    /** 单个文件的大小上限（字节）：站点设置值与 PHP 配置上传上限两者取小 */
    private static function maxUploadSize(): int
    {
        // 站点自定义上限（MB），默认 20MB
        $settingMb = (int) \Eira\Models\Setting::get('upload_max_size_mb', '20');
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
