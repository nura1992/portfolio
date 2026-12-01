<?php
/**
 * HTTP router with parameterised routes, named routes and middleware.
 *
 * @package NuraPortfolio\Core
 */

declare(strict_types=1);

namespace Core;

use RuntimeException;

final class Router
{
    /** @var array<string, array<int, array{pattern: string, regex: string, handler: mixed, name: ?string, middleware: array<int, string>}>> */
    private array $routes = [];

    /** @var array<string, string> */
    private array $names = [];

    /** @var array<string, string> */
    private array $patterns = [
        'id'    => '[0-9]+',
        'slug'  => '[a-zA-Z0-9\-_\.]+',
        'any'   => '.+',
        'uuid'  => '[0-9a-fA-F\-]{36}',
    ];

    private string $prefix = '';

    /** @var array<int, string> */
    private array $middleware = [];

    private ?string $namePrefix = null;

    /** @var array<string, mixed> Last matched route info (for middleware). */
    private array $matched = [];

    /** @var callable|null Global 404 fallback */
    private $fallback = null;

    public function __construct()
    {
    }

    /** Register a parameter pattern, e.g. ->pattern('locale', 'en|fr'). */
    public function pattern(string $key, string $regex): self
    {
        $this->patterns[$key] = $regex;
        return $this;
    }

    public function get(string $path, mixed $handler, ?string $name = null): self
    {
        return $this->add(['GET', 'HEAD'], $path, $handler, $name);
    }

    public function post(string $path, mixed $handler, ?string $name = null): self
    {
        return $this->add(['POST'], $path, $handler, $name);
    }

    public function put(string $path, mixed $handler, ?string $name = null): self
    {
        return $this->add(['PUT'], $path, $handler, $name);
    }

    public function patch(string $path, mixed $handler, ?string $name = null): self
    {
        return $this->add(['PATCH'], $path, $handler, $name);
    }

    public function delete(string $path, mixed $handler, ?string $name = null): self
    {
        return $this->add(['DELETE'], $path, $handler, $name);
    }

    public function match(array $methods, string $path, mixed $handler, ?string $name = null): self
    {
        return $this->add(array_map('strtoupper', $methods), $path, $handler, $name);
    }

    public function any(string $path, mixed $handler, ?string $name = null): self
    {
        return $this->add(['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE'], $path, $handler, $name);
    }

    /** Group routes under a URL prefix with middleware. */
    public function group(string $prefix, callable $callback, array $middleware = []): void
    {
        $previousPrefix = $this->prefix;
        $previousMiddleware = $this->middleware;
        $this->prefix = $previousPrefix . '/' . trim($prefix, '/');
        $this->prefix = rtrim($this->prefix, '/');
        $this->middleware = array_merge($previousMiddleware, $middleware);

        $callback($this);

        $this->prefix = $previousPrefix;
        $this->middleware = $previousMiddleware;
    }

    public function add(array $methods, string $path, mixed $handler, ?string $name = null, array $middleware = []): self
    {
        $full = $this->prefix . ($path === '/' ? '/' : '/' . ltrim($path, '/'));
        $full = $full === '//' ? '/' : $full;
        if ($full !== '/' && str_ends_with($full, '/')) {
            $full = rtrim($full, '/');
        }
        $regex = $this->compile($full);
        $routeName = $name !== null ? ($this->namePrefix ?? '') . $name : null;

        foreach ($methods as $method) {
            $this->routes[$method][] = [
                'pattern' => $full,
                'regex' => $regex,
                'handler' => $handler,
                'name' => $routeName,
                'middleware' => array_merge($this->middleware, $middleware),
            ];
        }
        if ($routeName !== null) {
            $this->names[$routeName] = $full;
        }
        return $this;
    }

    public function name(string $name): self
    {
        $lastKeys = array_keys($this->routes);
        $lastMethod = end($lastKeys);
        if ($lastMethod === false) {
            return $this;
        }
        $index = array_key_last($this->routes[$lastMethod]);
        $this->routes[$lastMethod][$index]['name'] = $name;
        $this->names[$name] = $this->routes[$lastMethod][$index]['pattern'];
        return $this;
    }

    /** Build a URL for a named route. */
    public function route(string $name, array $params = []): string
    {
        if (!isset($this->names[$name])) {
            throw new RuntimeException('Unknown route: ' . $name);
        }
        $path = $this->names[$name];
        $path = preg_replace_callback('/\{([a-zA-Z0-9_]+)(\?)?\}/', static function ($m) use ($params) {
            if (isset($params[$m[1]])) {
                return rawurlencode((string) $params[$m[1]]);
            }
            return '';
        }, $path);
        $path = preg_replace('#/+#', '/', (string) $path);
        return app()->url(ltrim((string) $path, '/'));
    }

    public function has(string $name): bool
    {
        return isset($this->names[$name]);
    }

    public function fallback(callable $callback): void
    {
        $this->fallback = $callback;
    }

    /**
     * Dispatch the current request.
     *
     * @return mixed
     */
    public function dispatch(Request $request): mixed
    {
        $method = $request->method();
        $path = $request->path();

        foreach ($this->routes[$method] ?? [] as $route) {
            if (preg_match($route['regex'], $path, $matches)) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = $value;
                    }
                }
                $this->matched = $route + ['params' => $params];
                $this->runMiddleware($route['middleware']);
                return $this->invoke($route['handler'], $params, $route['middleware']);
            }
        }

        if ($method === 'HEAD') {
            return $this->dispatch(new class extends Request {
            });
        }

        if ($this->fallback !== null) {
            return ($this->fallback)($path);
        }

        throw new HttpException(404, 'Page not found');
    }

    /** @param array<int, string> $middleware */
    private function invoke(mixed $handler, array $params, array $middleware): mixed
    {
        if (is_callable($handler)) {
            return $handler(...array_values($params));
        }
        if (is_string($handler) && str_contains($handler, '@')) {
            [$class, $method] = explode('@', $handler, 2);
            if (!class_exists($class)) {
                throw new RuntimeException('Controller not found: ' . $class);
            }
            $controller = new $class();
            if (!method_exists($controller, $method)) {
                throw new RuntimeException('Controller method not found: ' . $class . '::' . $method);
            }
            if (method_exists($controller, 'boot')) {
                $controller->boot($this->matched);
            }
            return $controller->$method(...array_values($params));
        }
        throw new RuntimeException('Invalid route handler');
    }

    /** @param array<int, string> $middleware */
    private function runMiddleware(array $middleware): void
    {
        foreach ($middleware as $item) {
            if (str_starts_with($item, 'can:')) {
                $permission = substr($item, 4);
                if (!can($permission)) {
                    if (app()->request()->wantsJson()) {
                        app()->response()->json(['ok' => false, 'error' => 'Forbidden', 'message' => 'You do not have permission for this action.'], 403);
                    }
                    if (auth()->guest()) {
                        app()->redirect('/admin/login');
                    }
                    app()->response()->html(app()->view()->render('errors/403'), 403);
                }
                continue;
            }
            switch ($item) {
                case 'admin':
                    if (auth()->guest()) {
                        $intended = app()->request()->path();
                        $_SESSION['_intended'] = $intended;
                        flash('warning', 'Please sign in to continue.');
                        app()->redirect('/admin/login');
                    }
                    break;
                case 'super-admin':
                    if (!auth()->isSuperAdmin()) {
                        app()->response()->html(app()->view()->render('errors/403'), 403);
                    }
                    break;
                case 'guest-admin':
                    if (auth()->check()) {
                        app()->redirect('/admin');
                    }
                    break;
                case 'csrf':
                    if (!app()->security()->validateCsrf(app()->request())) {
                        if (app()->request()->wantsJson()) {
                            app()->response()->json(['ok' => false, 'error' => 'CSRF', 'message' => 'Your session has expired. Please refresh the page and try again.'], 419);
                        }
                        flash('error', 'Your session has expired. Please refresh the page and try again.');
                        $fallback = str_starts_with(app()->request()->path(), '/admin') ? '/admin' : '/';
                        back($fallback);
                    }
                    break;
                default:
                    if (class_exists($item)) {
                        $mw = new $item();
                        if (method_exists($mw, 'handle')) {
                            $mw->handle(app()->request());
                        }
                    }
                    break;
            }
        }
    }

    private function compile(string $path): string
    {
        $regex = preg_replace_callback('/\{([a-zA-Z0-9_]+)(\?)?\}/', function ($m) {
            $pattern = $this->patterns[$m[1]] ?? '[^/]+';
            $optional = ($m[2] ?? '') === '?';
            return $optional ? '(?:/(' . $pattern . '))?' : '(' . $pattern . ')';
        }, $path);
        return '#^' . $regex . '$#';
    }

    public function matchedRoute(): array
    {
        return $this->matched;
    }

    /** @return array<int, array<string, mixed>> */
    public function routes(): array
    {
        return $this->routes;
    }
}
