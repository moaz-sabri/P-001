<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int,array{0:string,1:string,2:callable,3:array}> */
    private array $routes = [];

    public function add(string $method, string $pattern, callable $handler, array $middleware = []): void
    {
        $this->routes[] = [$method, $pattern, $handler, $middleware];
    }

    public function get(string $p, callable $h, array $m = []): void
    {
        $this->add('GET', $p, $h, $m);
    }

    public function post(string $p, callable $h, array $m = []): void
    {
        $this->add('POST', $p, $h, $m);
    }

    public function dispatch(Request $req): Response
    {
        foreach ($this->routes as [$method, $pattern, $handler, $mw]) {
            if ($method !== $req->method) {
                continue;
            }
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#u';
            if (!preg_match($regex, $req->path, $m)) {
                continue;
            }
            $args = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            $run = fn (Request $r): Response => $handler($r, ...$args);
            foreach (array_reverse($mw) as $middleware) {
                $next = $run;
                $run = fn (Request $r): Response => $middleware($r, $next);
            }
            return $run($req);
        }
        return new Response(View::render('pages/404', ['seo' => \App\Services\SeoService::noindex()]), 404);
    }
}
