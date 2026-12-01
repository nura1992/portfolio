<?php
/**
 * Secure PHP session wrapper.
 *
 * @package NuraPortfolio\Core
 */

declare(strict_types=1);

namespace Core;

final class Session
{
    /** @var array<string, mixed> */
    private array $config;

    private bool $started = false;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function start(): void
    {
        if ($this->started || session_status() === PHP_SESSION_ACTIVE) {
            $this->started = true;
            return;
        }

        if (headers_sent()) {
            return;
        }

        $path = (string) config('paths.storage') . '/sessions';
        if (!is_dir($path)) {
            @mkdir($path, 0775, true);
        }

        $secure = $this->config['session_secure'] ?? 'auto';
        $useSecure = $secure === true || ($secure === 'auto' && (($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off'));

        session_name((string) ($this->config['session_name'] ?? 'nura_sid'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $useSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_save_path($path);

        // Use a fixed ID across the app when provided by the embedder.
        if (session_id() === '' && isset($_COOKIE[(string) $this->config['session_name']])) {
            $candidate = (string) $_COOKIE[(string) $this->config['session_name']];
            if (preg_match('/^[A-Za-z0-9,\-]{22,128}$/', $candidate)) {
                session_id($candidate);
            }
        }

        @session_start();
        $this->started = true;

        // Enforce idle timeout
        $lifetime = (int) ($this->config['session_lifetime'] ?? 7200);
        $now = time();
        if (isset($_SESSION['_last_activity']) && ($now - (int) $_SESSION['_last_activity']) > $lifetime) {
            $this->invalidate();
            @session_start();
        }
        $_SESSION['_last_activity'] = $now;
    }

    public function regenerate(bool $deleteOld = true): void
    {
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id($deleteOld);
        }
    }

    public function invalidate(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'],
                    'domain'   => $params['domain'],
                    'secure'   => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => 'Lax',
                ]);
            }
            session_destroy();
        }
        $this->started = false;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function put(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public function pull(string $key, mixed $default = null): mixed
    {
        $value = $_SESSION[$key] ?? $default;
        unset($_SESSION[$key]);
        return $value;
    }

    public function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public function regenerateCsrf(): void
    {
        unset($_SESSION['_csrf_token']);
    }

    /** Store submitted form data so forms can be refilled after validation errors. */
    public function flashOldInput(array $input, array $except = ['_token', '_method', 'password', 'password_confirmation']): void
    {
        $clean = [];
        foreach ($input as $key => $value) {
            if (in_array($key, $except, true)) {
                continue;
            }
            $clean[$key] = is_scalar($value) || $value === null ? $value : null;
        }
        $_SESSION['_old'] = $clean;
    }

    public function pullOldInput(): array
    {
        $old = $_SESSION['_old'] ?? [];
        unset($_SESSION['_old']);
        return is_array($old) ? $old : [];
    }

    public function flashErrors(array $errors): void
    {
        $_SESSION['_errors'] = $errors;
    }

    public function pullErrors(): array
    {
        $errors = $_SESSION['_errors'] ?? [];
        unset($_SESSION['_errors']);
        return is_array($errors) ? $errors : [];
    }

    public function id(): string
    {
        return session_id();
    }

    public function started(): bool
    {
        return $this->started;
    }

    public function save(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }
    }
}
