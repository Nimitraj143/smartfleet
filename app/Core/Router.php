<?php
namespace App\Core;

/**
 * Tiny router. Routes look like:  $router->add('GET', '/vehicles/{id}', [VehicleController::class, 'edit'], ['auth']);
 * Middleware names: auth, admin, staff (admin or manager), csrf
 */
final class Router
{
    private array $routes = [];

    public function add(string $method, string $pattern, array $handler, array $middleware = []): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
        $this->routes[] = compact('method', 'regex', 'handler', 'middleware');
    }

    public function dispatch(Request $req): void
    {
        $pathMatched = false;
        foreach ($this->routes as $r) {
            if (!preg_match($r['regex'], $req->path, $m)) continue;
            $pathMatched = true;
            if ($r['method'] !== $req->method) continue;

            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            foreach ($r['middleware'] as $name) $this->runMiddleware($name, $req);

            [$class, $action] = $r['handler'];
            (new $class())->$action($req, $params);
            return;
        }
        $pathMatched
            ? ($req->isApi() ? Response::json(['error' => 'Method not allowed'], 405) : Response::abort(405, 'Method not allowed'))
            : ($req->isApi() ? Response::json(['error' => 'Not found'], 404) : Response::abort(404, 'Page not found'));
    }

    private function runMiddleware(string $name, Request $req): void
    {
        $api = $req->isApi();
        switch ($name) {
            case 'auth':
                if (!Auth::user()) {
                    $api ? Response::json(['error' => 'Unauthenticated'], 401) : Response::redirect('/login');
                }
                break;
            case 'admin':
            case 'staff':
                $roles = $name === 'admin' ? ['admin'] : ['admin', 'manager'];
                if (!Auth::hasRole(...$roles)) {
                    $api ? Response::json(['error' => 'Forbidden'], 403) : Response::abort(403, 'You do not have permission to view this page.');
                }
                break;
            case 'csrf':
                if (!Csrf::valid($req)) {
                    $api ? Response::json(['error' => 'Invalid CSRF token'], 419) : Response::abort(419, 'Session expired. Please go back and try again.');
                }
                break;
        }
    }
}
