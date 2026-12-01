<?php
/**
 * Application service container & bootstrap.
 *
 * @package NuraPortfolio\Core
 */

declare(strict_types=1);

namespace Core;

use RuntimeException;
use Throwable;

final class App
{
    private static ?self $instance = null;

    /** @var array<string, mixed> */
    private array $config;

    /** @var array<string, object> */
    private array $services = [];

    /** @var array<string, mixed> */
    private array $resolved = [];

    private bool $booted = false;

    private function __construct(array $config)
    {
        $this->config = $config;
    }

    public static function boot(string $basePath): self
    {
        if (self::$instance instanceof self) {
            return self::$instance;
        }

        if (!defined('BASE_PATH')) {
            define('BASE_PATH', $basePath);
        }

        $config = require $basePath . '/config/config.php';

        // Machine-specific overrides written by install.php (DB credentials,
        // APP_KEY, site URL) are merged over the defaults.
        $local = $basePath . '/config/config.local.php';
        if (is_file($local)) {
            $overrides = require $local;
            if (is_array($overrides)) {
                $config = self::mergeDeep($config, $overrides);
            }
        }

        $app = new self($config);
        self::$instance = $app;
        $app->initialize();

        return $app;
    }

    /**
     * Recursive array merge where scalar/list values from $overrides win and
     * associative arrays are merged key by key.
     */
    private static function mergeDeep(array $base, array $overrides): array
    {
        foreach ($overrides as $key => $value) {
            if (is_array($value) && isset($base[$key]) && is_array($base[$key]) && !array_is_list($value)) {
                $base[$key] = self::mergeDeep($base[$key], $value);
                continue;
            }
            $base[$key] = $value;
        }
        return $base;
    }

    public static function instance(): self
    {
        if (!self::$instance instanceof self) {
            throw new RuntimeException('Application has not been booted. Include includes/bootstrap.php first.');
        }
        return self::$instance;
    }

    public static function hasInstance(): bool
    {
        return self::$instance instanceof self;
    }

    private function initialize(): void
    {
        // ---- Error handling --------------------------------------------------
        error_reporting(E_ALL);
        ini_set('display_errors', $this->debug() ? '1' : '0');
        ini_set('log_errors', '1');
        ini_set('error_log', $this->path('storage') . '/logs/php-error.log');

        set_error_handler(static function (int $severity, string $message, string $file = '', int $line = 0): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler(function (Throwable $e): void {
            $this->handleUncaught($e);
        });

        register_shutdown_function(function (): void {
            $error = error_get_last();
            if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                $this->log('FATAL: ' . $error['message'] . ' in ' . $error['file'] . ':' . $error['line'], 'error');
            }
        });

        date_default_timezone_set((string) ($this->config['app']['timezone'] ?? 'UTC'));

        // mbstring fallbacks for hosts without the extension
        if (!function_exists('mb_strlen')) {
            require_once __DIR__ . '/mb_polyfill.php';
        }

        // ---- PSR-4 autoloader for app namespaces -----------------------------
        spl_autoload_register(static function (string $class): void {
            $prefixes = [
                'Core\\'        => __DIR__ . '/',
                'Models\\'      => BASE_PATH . '/models/',
                'Services\\'    => BASE_PATH . '/services/',
                'Controllers\\' => BASE_PATH . '/controllers/',
            ];
            foreach ($prefixes as $prefix => $dir) {
                if (str_starts_with($class, $prefix)) {
                    $file = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                    if (is_file($file)) {
                        require_once $file;
                    }
                    return;
                }
            }
        });

        $vendorAutoload = BASE_PATH . '/vendor/autoload.php';
        if (is_file($vendorAutoload)) {
            require_once $vendorAutoload;
        }

        // ---- Core services ---------------------------------------------------
        $this->services['config']  = new Config($this->config);
        $this->services['log']     = new Log($this->path('storage') . '/logs');
        $this->services['db']      = fn () => Database::connection($this->config['database']);
        $this->services['request'] = fn () => new Request();
        $this->services['response'] = fn () => new Response();
        $this->services['view']    = fn () => new View($this->path('views'));
        $this->services['security'] = fn () => new Security($this->config);
        $this->services['sanitizer'] = fn () => new Sanitizer();
        $this->services['session'] = fn () => new Session($this->config['security']);
        $this->services['auth']    = fn () => new Auth($this->get('db'), $this->get('security'), $this->get('session'), $this->get('request'), $this->config['security']);
        $this->services['settings'] = fn () => new Settings($this->get('db'));
        $this->services['translator'] = fn () => new Translator($this->get('db'), $this->config['app']['locale'] ?? 'en');
        $this->services['router']  = fn () => new Router();
        $this->services['mailer']  = fn () => new Mailer($this->config['mail']);
        $this->services['cache']   = fn () => new Cache($this->path('storage') . '/cache', (bool) config('cache.enabled', true));

        $this->services['audit'] = fn () => new Audit($this->get('db'));

        $this->booted = true;
    }

    // -------------------------------------------------------------------
    // Container access
    // -------------------------------------------------------------------

    public function get(string $service): mixed
    {
        if (isset($this->resolved[$service])) {
            return $this->resolved[$service];
        }

        if (!isset($this->services[$service])) {
            if (str_contains($service, '\\') && class_exists($service)) {
                return $this->resolved[$service] = new $service();
            }
            throw new RuntimeException('Unknown service: ' . $service);
        }

        $definition = $this->services[$service];
        $value = $definition instanceof \Closure ? $definition($this) : $definition;

        // Most services are stateless singletons; request objects are not cached
        // because tests and CLI tools may construct several requests.
        if (!in_array($service, ['request', 'response'], true)) {
            $this->resolved[$service] = $value;
        }

        return $value;
    }

    public function set(string $service, mixed $value): void
    {
        $this->resolved[$service] = $value;
    }

    // ---------------------------------------------------------------------
    // Convenience accessors
    // ---------------------------------------------------------------------

    public function config(?string $key = null, mixed $default = null): mixed
    {
        return $this->services['config']->get($key, $default);
    }

    public function db(): Database
    {
        return $this->get('db');
    }

    public function request(): Request
    {
        return $this->get('request');
    }

    public function response(): Response
    {
        return $this->get('response');
    }

    public function view(): View
    {
        return $this->get('view');
    }

    public function security(): Security
    {
        return $this->get('security');
    }

    public function sanitizer(): Sanitizer
    {
        return $this->get('sanitizer');
    }

    public function session(): Session
    {
        return $this->get('session');
    }

    public function auth(): Auth
    {
        return $this->get('auth');
    }

    public function settings(): Settings
    {
        return $this->get('settings');
    }

    public function translator(): Translator
    {
        return $this->get('translator');
    }

    public function router(): Router
    {
        return $this->get('router');
    }

    public function log(): Log
    {
        return $this->get('log');
    }

    public function mailer(): Mailer
    {
        return $this->get('mailer');
    }

    public function cache(): Cache
    {
        return $this->get('cache');
    }

    public function audit(): Audit
    {
        return $this->get('audit');
    }

    public function path(string $key): string
    {
        return (string) ($this->config['paths'][$key] ?? $key);
    }

    public function debug(): bool
    {
        return (bool) ($this->config['app']['debug'] ?? false);
    }

    public function isInstalled(): bool
    {
        return (bool) ($this->config['app']['installed'] ?? false);
    }

    public function setInstalled(bool $installed): void
    {
        $this->config['app']['installed'] = $installed;
        $this->services['config']->set('app.installed', $installed);
    }

    /** Primary app secret used for hashing and CSRF signing. */
    public function appKey(): string
    {
        $key = (string) ($this->config['security']['app_key'] ?? '');
        if ($key !== '') {
            return $key;
        }
        $file = $this->path('storage') . '/app.key';
        if (is_file($file)) {
            $stored = trim((string) file_get_contents($file));
            if ($stored !== '') {
                return $stored;
            }
        }
        $generated = bin2hex(random_bytes(32));
        @file_put_contents($file, $generated);
        @chmod($file, 0640);
        return $generated;
    }

    public function baseUrl(): string
    {
        $configured = trim((string) ($this->config['app']['url'] ?? ''));
        if ($configured !== '') {
            return rtrim($configured, '/');
        }
        return $this->detectBaseUrl();
    }

    public function detectBaseUrl(): string
    {
        $scheme = $this->request()->scheme();
        $host = $this->request()->host();
        $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        // When the entry point lives in a sub-directory (e.g. /public), and the
        // front controller is a rewrite target, SCRIPT_NAME is the directory.
        $dir = $scriptDir === '' || $scriptDir === '/' ? '' : $scriptDir;
        $known = ['/public', '/index.php', '/admin', '/admin/index.php', '/api', '/api/index.php'];
        if (in_array($dir, $known, true)) {
            $dir = $dir === '/public' ? '' : '';
        }
        return $scheme . '://' . $host . $dir;
    }

    public function url(string $path = ''): string
    {
        $path = ltrim($path, '/');
        $base = $this->baseUrl();
        // Support installation in a sub-directory: public assets live under
        // {base}/assets while uploads are referenced as uploads/{file}.
        if ($path === '') {
            return $base . '/';
        }
        return $base . '/' . $path;
    }

    public function currentPath(): string
    {
        return $this->request()->path();
    }

    public function redirect(string $path, int $status = 302, bool $absolute = false): never
    {
        $location = $absolute || preg_match('#^(https?:)?//#i', $path) === 1 ? $path : $this->url($path);
        $this->response()->redirect($location, $status);
    }

    // ---------------------------------------------------------------------
    // Caching helpers used by models
    // ---------------------------------------------------------------------

    public function remember(string $key, callable $callback, ?int $ttl = null): mixed
    {
        return $this->cache()->remember($key, $callback, $ttl ?? (int) config('cache.ttl', 300));
    }

    public function forget(string $key): void
    {
        $this->cache()->forget($key);
    }

    public function flushCache(): void
    {
        $this->cache()->flush();
    }

    // ---------------------------------------------------------------------
    // Logging / errors
    // ---------------------------------------------------------------------

    public function log(string $message, string $level = 'info'): void
    {
        $this->log()->write($level, $message);
    }

    public function handleUncaught(Throwable $e): void
    {
        $this->get('log')->error($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString());

        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, 'ERROR: ' . $e->getMessage() . "\n");
            exit(1);
        }

        $isJson = str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
            || str_starts_with($this->request()->path(), '/api/')
            || (($this->request()->header('X-Requested-With') ?? '') === 'XMLHttpRequest');

        if ($isJson) {
            if (!headers_sent()) {
                http_response_code(500);
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode(['ok' => false, 'error' => 'Server error', 'message' => $this->debug() ? $e->getMessage() : 'An unexpected error occurred.']);
            exit;
        }

        if (!headers_sent()) {
            http_response_code(500);
        }

        try {
            echo $this->view()->render('errors/500', ['exception' => $this->debug() ? $e : null]);
        } catch (Throwable) {
            echo '<h1>500 — Server error</h1>';
            if ($this->debug()) {
                echo '<pre>' . htmlspecialchars($e->getMessage() . "\n" . $e->getTraceAsString()) . '</pre>';
            }
        }
        exit;
    }

    public function booted(): bool
    {
        return $this->booted;
    }
}
