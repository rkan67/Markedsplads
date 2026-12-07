<?php
declare(strict_types=1);

final class Router
{
    private array $routes = [];

    public function get(string $pattern, callable $h): void { $this->add('GET', $pattern, $h); }
    public function post(string $pattern, callable $h): void { $this->add('POST', $pattern, $h); }

    private function add(string $method, string $pattern, callable $h): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
        $this->routes[] = [$method, $regex, $h];
    }

    public function dispatch(string $method, string $path): void
    {
        $pathMatched = false;
        foreach ($this->routes as [$m, $regex, $h]) {
            if (preg_match($regex, $path, $mt)) {
                $pathMatched = true;
                if ($m !== $method) {
                    continue;
                }
                if ($method === 'POST') {
                    Csrf::verify();
                }
                $args = array_filter($mt, 'is_string', ARRAY_FILTER_USE_KEY);
                $h(...array_values($args));
                return;
            }
        }
        $pathMatched ? abort(405) : abort(404);
    }
}
