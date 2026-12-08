<?php

declare(strict_types=1);

namespace Eira\Core;

use Eira\Models\Category;
use Eira\Models\Setting;
use Eira\Models\User;

/** 安装向导 */
final class Installer
{
    public static function run(): void
    {
        App::prepare();
        View::share('csrf', Session::token());

        if (is_file(eira_path('config.php'))) {
            echo View::render('install/installed');

            return;
        }

        $checks = self::checkEnvironment();
        $passed = !in_array(false, array_column($checks, 'ok'), true);
        $errors = [];
        $values = [
            'site_title' => 'Eira',
            'site_subtitle' => '雪落无声，文字有声。',
            'username' => '',
            'email' => '',
            'db_driver' => 'sqlite',
            'db_host' => 'localhost',
            'db_port' => '3306',
            'db_name' => '',
            'db_user' => '',
            'table_prefix' => 'eira_',
        ];

        if (Request::isPost() && $passed) {
            foreach (array_keys($values) as $field) {
                $values[$field] = Request::post($field, $values[$field]);
            }

            if (!Session::validateToken(Request::post('_token'))) {
                $errors[] = '页面已过期，请刷新后重新提交。';
            } else {
                $errors = self::validate($values);
                if ($errors === []) {
                    try {
                        self::install($values, Request::post('password'));
                        redirect('/install.php');
                    } catch (\Throwable $e) {
                        error_log('安装失败：' . (string) $e);
                        $errors[] = '安装失败：' . $e->getMessage();
                    }
                }
            }
        }

        echo View::render('install/index', [
            'checks' => $checks,
            'passed' => $passed,
            'errors' => $errors,
            'values' => $values,
        ]);
    }

    /** @return array<int, array{label: string, ok: bool, note: string}> */
    private static function checkEnvironment(): array
    {
        $databaseOk = extension_loaded('pdo_sqlite') || extension_loaded('pdo_mysql');

        return [
            ['label' => 'PHP 版本不低于 8.1', 'ok' => PHP_VERSION_ID >= 80100, 'note' => '当前 ' . PHP_VERSION],
            ['label' => '数据库扩展（SQLite 或 MySQL）', 'ok' => $databaseOk, 'note' => $databaseOk ? '已启用' : '未启用'],
            ['label' => 'mbstring 扩展', 'ok' => extension_loaded('mbstring'), 'note' => extension_loaded('mbstring') ? '已启用' : '未启用'],
            ['label' => '运行数据目录可写入', 'ok' => is_writable(eira_path('storage')), 'note' => 'storage/'],
            ['label' => '可写入配置文件', 'ok' => is_writable(eira_path()), 'note' => 'config.php'],
        ];
    }

    /** @return array<int, string> 错误信息，为空表示通过 */
    private static function validate(array &$values): array
    {
        $errors = [];

        if ($values['site_title'] === '') {
            $errors[] = '请填写站点名称。';
        }
        if (!preg_match('/^[A-Za-z0-9_]{3,32}$/', $values['username'])) {
            $errors[] = '管理员用户名需为 3 到 32 位字母、数字或下划线。';
        }
        if (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = '请填写有效的管理员邮箱。';
        }

        $password = Request::post('password');
        if (mb_strlen($password) < 8) {
            $errors[] = '密码至少 8 位。';
        } elseif ($password !== Request::post('password_confirm')) {
            $errors[] = '两次输入的密码不一致。';
        }

        if ($values['db_driver'] === 'mysql') {
            if ($values['db_host'] === '' || $values['db_name'] === '' || $values['db_user'] === '') {
                $errors[] = '请完整填写 MySQL 连接信息。';
            }
            if (!ctype_digit($values['db_port']) || (int) $values['db_port'] < 1) {
                $errors[] = 'MySQL 端口应为正整数。';
            }
        }

        if (!preg_match('/^[a-z0-9_]*$/', $values['table_prefix'])) {
            $errors[] = '数据表前缀只能包含小写字母、数字和下划线。';
        }

        return $errors;
    }

    /** @param array<string, string> $values */
    private static function install(array $values, string $password): void
    {
        $db = ['driver' => $values['db_driver'], 'prefix' => $values['table_prefix']];
        if ($db['driver'] === 'sqlite') {
            $db['path'] = 'storage/eira.sqlite';
        } else {
            $db += [
                'host' => $values['db_host'],
                'port' => (int) $values['db_port'],
                'name' => $values['db_name'],
                'user' => $values['db_user'],
                'pass' => $_POST['db_pass'] ?? '',
            ];
        }

        // 先确认能连上，再写配置文件
        Config::load(['db' => $db]);
        Database::connect($db);

        file_put_contents(eira_path('config.php'), self::configFile($db), LOCK_EX);

        Migrator::run();

        User::create([
            'username' => $values['username'],
            'email' => $values['email'],
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'display_name' => $values['username'],
            'role' => 'admin',
            'created_at' => time(),
            'last_login_at' => null,
        ]);

        Setting::seedDefaults();
        Setting::set('site_title', $values['site_title']);
        Setting::set('site_subtitle', $values['site_subtitle']);
        Setting::set('site_url', rtrim(Request::origin(), '/'));

        Category::create(['name' => '未分类', 'slug' => 'uncategorized', 'description' => '', 'sort_order' => 0]);

        // 创建 public/uploads 软链接，让 Nginx 能直接访问上传文件
        $linkPath = eira_path('public/uploads');
        $targetPath = eira_path('content/uploads');
        if (!file_exists($linkPath)) {
            symlink($targetPath, $linkPath);
        }
    }

    /** @param array<string, mixed> $db */
    private static function configFile(array $db): string
    {
        $config = [
            'db' => $db,
            'key' => bin2hex(random_bytes(32)),
            'url' => rtrim(Request::origin(), '/'),
            'timezone' => 'Asia/Shanghai',
            'installed_at' => time(),
        ];

        return "<?php\n\n// 由安装向导生成，包含数据库密码，请勿公开或提交到代码仓库。\n\nreturn " . var_export($config, true) . ";\n";
    }
}
