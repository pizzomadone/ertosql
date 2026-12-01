<?php
declare(strict_types=1);

namespace App;

/**
 * Router minimale. Esempio:
 *   $router->get('/editor/{id}', [EditorController::class, 'edit'], ['name' => 'editor', 'track' => true]);
 * I segmenti {id} accettano solo numeri, {token} lettere e numeri.
 */
final class Router
{
    /** @var array<int,array<string,mixed>> */
    private $routes = [];

    /** @param callable|array{0:string,1:string} $handler */
    public function get(string $pattern, $handler, array $opts = []): void
    {
        $this->add(['GET', 'HEAD'], $pattern, $handler, $opts);
    }

    /** @param callable|array{0:string,1:string} $handler */
    public function post(string $pattern, $handler, array $opts = []): void
    {
        $this->add(['POST'], $pattern, $handler, $opts);
    }

    /** @param callable|array{0:string,1:string} $handler */
    public function any(string $pattern, $handler, array $opts = []): void
    {
        $this->add(['GET', 'HEAD', 'POST'], $pattern, $handler, $opts);
    }

    /**
     * @param string[] $methods
     * @param callable|array{0:string,1:string} $handler
     */
    private function add(array $methods, string $pattern, $handler, array $opts): void
    {
        $regex = preg_replace_callback('#\{(\w+)\}#', function ($m) {
            $name = $m[1];
            if ($name === 'id') {
                return '(?P<id>\d+)';
            }
            if ($name === 'token') {
                return '(?P<token>[A-Za-z0-9]{6,64})';
            }
            return '(?P<' . $name . '>[^/]+)';
        }, str_replace('.', '\\.', $pattern));
        $this->routes[] = array_merge($opts, [
            'methods' => $methods,
            'pattern' => $pattern,
            'regex' => '#^' . $regex . '$#',
            'handler' => $handler,
        ]);
    }

    /** @return array{route:array<string,mixed>,params:array<string,string>}|null */
    public function match(string $method, string $path): ?array
    {
        foreach ($this->routes as $route) {
            if (!in_array($method, $route['methods'], true)) {
                continue;
            }
            if (preg_match($route['regex'], $path, $m)) {
                $params = [];
                foreach ($m as $k => $v) {
                    if (is_string($k)) {
                        $params[$k] = $v;
                    }
                }
                return ['route' => $route, 'params' => $params];
            }
        }
        return null;
    }

    public function pathExists(string $path): bool
    {
        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $path)) {
                return true;
            }
        }
        return false;
    }
}
