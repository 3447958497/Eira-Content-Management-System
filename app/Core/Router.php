<?php

declare(strict_types=1);

namespace Eira\Core;

/** 路由：把请求的地址交给对应的处理函数 */
final class Router
{
    /** @var array<string, array<int, array{0: string, 1: callable}>> */
    private static array $routes = [];

    /** @param callable|array{class-string, string} $handler */
    public static function get(string $pattern, callable|array $handler): void
    {
        self::add('GET', $pattern, $handler);
    }

    /** @param callable|array{class-string, string} $handler */
    public static function post(string $pattern, callable|array $handler): void
    {
        self::add('POST', $pattern, $handler);
    }

    /** @param callable|array{class-string, string} $handler */
    private static function add(string $method, string $pattern, callable|array $handler): void
    {
        self::$routes[$method][] = [self::toRegex($pattern), $handler];
    }

    /** 把 /archives/{slug}.html 这样的写法转换为正则表达式 */
    private static function toRegex(string $pattern): string
    {
        $regex = preg_replace_callback('/\{(\w+)\}/', fn (array $match) => "\x01" . $match[1] . "\x02", $pattern);
        $regex = preg_quote((string) $regex, '#');
        $regex = preg_replace_callback('/\x01(\w+)\x02/', fn (array $match) => '(?P<' . $match[1] . '>[^/]+)', (string) $regex);

        return '#^' . $regex . '$#u';
    }

    /** @return mixed 处理函数的返回值，通常是页面内容 */
    public static function dispatch(string $method, string $path): mixed
    {
        foreach (self::$routes[$method] ?? [] as [$regex, $handler]) {
            if (preg_match($regex, $path, $matches) === 1) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                // [类名, 方法] 形式的处理函数：按需创建控制器对象
                if (is_array($handler) && is_string($handler[0])) {
                    $handler = [new $handler[0](), $handler[1]];
                }

                return $handler($params);
            }
        }

        http_response_code(404);

        return View::render('errors/404');
    }
}
