<?php

declare(strict_types=1);

namespace Eira\Http\Admin;

use Eira\Core\Auth;
use Eira\Core\Extension;
use Eira\Core\Request;
use Eira\Core\View;
use Eira\Models\Setting;

/** 外观：前端主题的切换，以及各主题独立声明的配置项 */
final class ThemeController extends Controller
{
    public function index(): string
    {
        $this->requireAdmin();

        return View::render('admin/themes/index', [
            'themes' => Extension::themes(),
        ]);
    }

    /**
     * 启用主题。
     * @param array<string, string> $params 路由参数
     */
    public function activate(array $params): never
    {
        $this->guard();

        $theme = self::find((string) ($params['name'] ?? ''));
        if ($theme === null) {
            $this->redirectBack('主题不存在或清单文件 theme.json 无效', '/admin/themes', 'error');
        }

        Setting::set('theme', $theme['dir']);

        $this->redirectBack('已切换前端主题为「' . $theme['name'] . '」', '/admin/themes');
    }

    /**
     * 保存主题清单中声明的配置项。
     * @param array<string, string> $params 路由参数
     */
    public function saveOptions(array $params): never
    {
        $this->guard();

        $theme = self::find((string) ($params['name'] ?? ''));
        if ($theme === null) {
            $this->redirectBack('主题不存在或清单文件 theme.json 无效', '/admin/themes', 'error');
        }

        $options = $_POST['options'] ?? [];
        $options = is_array($options) ? $options : [];
        foreach ($theme['options'] as $option) {
            // 只保存清单里声明的配置键
            $key = (string) ($option['key'] ?? '');
            if ($key === '' || !array_key_exists($key, $options) || !is_scalar($options[$key])) {
                continue;
            }

            $value = (string) $options[$key];
            if (($option['type'] ?? '') === 'checkbox') {
                $value = $value === '1' ? '1' : '0';
            }
            Setting::set('theme.' . $theme['dir'] . '.' . $key, $value);
        }

        $this->redirectBack('已保存「' . $theme['name'] . '」的配置', '/admin/themes');
    }

    /**
     * 按目录名查找主题；目录不存在或 theme.json 无效时返回 null。
     * @return array<string, mixed>|null
     */
    private static function find(string $dir): ?array
    {
        foreach (Extension::themes() as $theme) {
            if ($theme['dir'] === $dir) {
                return $theme;
            }
        }

        return null;
    }

    /**
     * 上传主题压缩包（zip），解压到 content/themes/。
     */
    public function upload(): never
    {
        $this->guard();

        $uploaded = $_FILES['theme_zip'] ?? null;
        if ($uploaded === null || ($uploaded['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->redirectBack('请选择要上传的 zip 主题压缩包', '/admin/themes', 'error');
        }

        // 校验文件类型
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($uploaded['tmp_name']);
        if ($mime !== 'application/zip' && $mime !== 'application/x-zip-compressed') {
            $this->redirectBack('请上传有效的 zip 压缩包', '/admin/themes', 'error');
        }

        // 校验文件大小（最大 10MB）
        if ($uploaded['size'] > 10 * 1024 * 1024) {
            $this->redirectBack('主题压缩包不能超过 10MB', '/admin/themes', 'error');
        }

        // 解压到临时目录
        $tmpDir = sys_get_temp_dir() . '/eira-theme-' . bin2hex(random_bytes(4));
        if (!mkdir($tmpDir, 0755, true)) {
            $this->redirectBack('创建临时目录失败', '/admin/themes', 'error');
        }

        $zip = new \ZipArchive();
        if ($zip->open($uploaded['tmp_name']) !== true) {
            $this->redirectBack('无法打开 zip 压缩包', '/admin/themes', 'error');
        }

        // 安全检查：拒绝路径穿越
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = $zip->getNameIndex($i);
            if (str_contains($entry, '..') || str_starts_with($entry, '/') || str_starts_with($entry, '\\')) {
                $zip->close();
                self::removeDir($tmpDir);
                $this->redirectBack('压缩包包含不安全的路径（路径穿越）', '/admin/themes', 'error');
            }
        }

        $zip->extractTo($tmpDir);
        $zip->close();

        // 找到解压后的主题目录（找含 theme.json 的目录）
        $themeDir = self::findThemeDir($tmpDir);
        if ($themeDir === null) {
            self::removeDir($tmpDir);
            $this->redirectBack('压缩包里没有找到 theme.json，请确认这是一个有效的 Eira 主题', '/admin/themes', 'error');
        }

        // 读取主题名作为目录名
        $themeJson = json_decode((string) file_get_contents($themeDir . '/theme.json'), true);
        $dirName = isset($themeJson['dir']) && is_string($themeJson['dir']) ? $themeJson['dir'] : '';
        if ($dirName === '') {
            // 用目录名
            $dirName = basename($themeDir);
        }
        // 清洗目录名：只允许小写字母、数字、短横线
        $dirName = preg_replace('/[^a-z0-9\-]/', '', strtolower($dirName));
        if ($dirName === '') {
            $dirName = 'theme-' . time();
        }

        $targetDir = eira_path('content/themes/' . $dirName);

        // 如果目标目录已存在，先删除旧的
        if (is_dir($targetDir)) {
            self::removeDir($targetDir);
        }

        // 移动到 themes 目录
        if (!@rename($themeDir, $targetDir)) {
            self::removeDir($tmpDir);
            $this->redirectBack('无法安装主题到 content/themes/' . $dirName, '/admin/themes', 'error');
        }

        self::removeDir($tmpDir);

        $themeName = $themeJson['name'] ?? $dirName;
        $this->redirectWith('已安装主题「' . $themeName . '」，可以在下方列表中启用', '/admin/themes');
    }

    /** 在解压目录里递归找含 theme.json 的目录 */
    private static function findThemeDir(string $dir): ?string
    {
        // 直接在根目录找
        if (is_file($dir . '/theme.json')) {
            return $dir;
        }

        // 在一级子目录找
        foreach (glob($dir . '/*', GLOB_ONLYDIR) ?: [] as $subDir) {
            if (is_file($subDir . '/theme.json')) {
                return $subDir;
            }
            // 在二级子目录找（有些 zip 会套一层目录）
            foreach (glob($subDir . '/*', GLOB_ONLYDIR) ?: [] as $subSubDir) {
                if (is_file($subSubDir . '/theme.json')) {
                    return $subSubDir;
                }
            }
        }

        return null;
    }

    /** 递归删除目录 */
    private static function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir);
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                self::removeDir($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}
