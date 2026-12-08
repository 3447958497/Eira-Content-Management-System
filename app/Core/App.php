<?php

declare(strict_types=1);

namespace Eira\Core;

/** 系统启动 */
final class App
{
    public static function run(): void
    {
        self::prepare();

        if (!is_file(eira_path('config.php'))) {
            redirect('/install.php');
        }

        self::boot();
        require eira_path('app/routes.php');

        echo Router::dispatch(Request::method(), Request::path());
    }

    /** 日志、错误处理和会话，安装向导也会调用 */
    public static function prepare(): void
    {
        $logDir = eira_path('storage/logs');
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');
        ini_set('error_log', $logDir . '/php-error.log');

        set_exception_handler(function (\Throwable $e): void {
            error_log((string) $e);
            if (!headers_sent()) {
                http_response_code(500);
                try {
                    echo View::render('errors/500');
                } catch (\Throwable) {
                    echo '服务器内部错误';
                }
            }
        });

        Session::start();
    }

    /** 加载配置、执行数据库迁移、准备模板的公共数据（要求已安装） */
    public static function boot(): void
    {
        Config::load(require eira_path('config.php'));
        date_default_timezone_set((string) Config::get('timezone', 'Asia/Shanghai'));

        Migrator::run();
        Plugin::bootEnabled();

        View::share('csrf', Session::token());
        View::share('flash', Session::pullFlash());
        View::share('authUser', Auth::user());
    }
}
