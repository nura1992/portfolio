<?php
/**
 * HTTP request wrapper.
 *
 * @package NuraPortfolio\Core
 */

declare(strict_types=1);

namespace Core;

final class Request
{
    private ?array $jsonCache = null;

    public function method(): string
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($method === 'POST') {
            $override = $_POST['_method'] ?? ($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] ?? '');
            if (is_string($override) && $override !== '') {
                $override = strtoupper($override);
                if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                    return $override;
                }
            }
        }
        return $method;
    }

    public function path(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            $path = '/';
        }
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $baseDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        // Strip the front-controller directory when the app runs in a sub-folder.
        if ($baseDir !== '' && $baseDir !== '/' && str_starts_with($path, $baseDir)) {
            $path = substr($path, strlen($baseDir)) ?: '/';
        }
        // Allow ?route= fallback used by some shared hosting rewrites.
        if ($path === '/' && isset($_GET['route']) && is_string($_GET['route'])) {
            $path = '/' . ltrim($_GET['route'], '/');
        }
        $path = '/' . ltrim($path, '/');
        return $path === '/' ? '/' : rtrim($path, '/');
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    public function string(string $key, string $default = ''): string
    {
        $value = $this->input($key, $default);
        return is_scalar($value) ? (string) $value : $default;
    }

    public function int(string $key, int $default = 0): int
    {
        $value = $this->input($key, $default);
        return is_numeric($value) ? (int) $value : $default;
    }

    public function boolean(string $key): bool
    {
        $value = $this->input($key, false);
        return is_bool($value) ? $value : in_array((string) $value, ['1', 'true', 'on', 'yes'], true);
    }

    public function all(): array
    {
        $contentType = strtolower((string) $this->header('Content-Type', ''));
        if (str_contains($contentType, 'application/json')) {
            return $this->json() ?? [];
        }
        return array_merge($_GET, $_POST);
    }

    public function input(string $key, mixed $default = null): mixed
    {
        $contentType = strtolower((string) $this->header('Content-Type', ''));
        if (str_contains($contentType, 'application/json')) {
            $json = $this->json();
            return $json[$key] ?? $default;
        }
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        $all = $this->all();
        return array_key_exists($key, $all);
    }

    public function only(array $keys): array
    {
        $all = $this->all();
        return array_get_present($all, $keys);
    }

    public function file(string $key): ?array
    {
        return $_FILES[$key] ?? null;
    }

    public function hasFile(string $key): bool
    {
        return isset($_FILES[$key]) && (int) ($_FILES[$key]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    /** @return array<int, array<string, mixed>> Normalised list of files for a key. */
    public function files(string $key): array
    {
        if (!isset($_FILES[$key])) {
            return [];
        }
        return self::normalizeFiles($_FILES[$key]);
    }

    /** @return array<int, array<string, mixed>> */
    public function allFiles(): array
    {
        $out = [];
        foreach (array_keys($_FILES) as $key) {
            foreach ($this->files($key) as $file) {
                $file['field'] = $key;
                $out[] = $file;
            }
        }
        return $out;
    }

    /** @return array<int, array<string, mixed>> */
    public static function normalizeFiles(array $file): array
    {
        if (!is_array($file['name'])) {
            return [$file];
        }
        $normalized = [];
        foreach (array_keys($file['name']) as $i) {
            $normalized[] = [
                'name'     => $file['name'][$i],
                'type'     => $file['type'][$i],
                'tmp_name' => $file['tmp_name'][$i],
                'error'    => $file['error'][$i],
                'size'     => $file['size'][$i],
            ];
        }
        return $normalized;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        if (isset($_SERVER[$key])) {
            return (string) $_SERVER[$key];
        }
        return match (strtolower($name)) {
            'content-type' => $_SERVER['CONTENT_TYPE'] ?? $default,
            'content-length' => $_SERVER['CONTENT_LENGTH'] ?? $default,
            default => $default,
        };
    }

    public function ip(): string
    {
        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $trusted = (array) config('security.trusted_proxies', []);
        if (in_array($remote, $trusted, true)) {
            $forwarded = (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '');
            if ($forwarded !== '') {
                $first = trim(explode(',', $forwarded)[0]);
                if (filter_var($first, FILTER_VALIDATE_IP)) {
                    return $first;
                }
            }
            $real = (string) ($_SERVER['HTTP_X_REAL_IP'] ?? '');
            if (filter_var($real, FILTER_VALIDATE_IP)) {
                return $real;
            }
        }
        return $remote;
    }

    public function userAgent(): string
    {
        return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500);
    }

    public function scheme(): string
    {
        $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
        $forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
        if ($forwardedProto === 'https' || $forwardedProto === 'http') {
            return $forwardedProto;
        }
        return ($https !== '' && $https !== 'off') ? 'https' : 'http';
    }

    public function host(): string
    {
        $host = (string) ($_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost');
        // Strip port for validation then re-add if present.
        $host = preg_replace('/[^A-Za-z0-9\.\-:\[\]]/', '', $host) ?? 'localhost';
        return $host;
    }

    public function isAjax(): bool
    {
        return strtolower((string) $this->header('X-Requested-With', '')) === 'xmlhttprequest';
    }

    public function wantsJson(): bool
    {
        return $this->isAjax() || str_contains(strtolower((string) $this->header('Accept', '')), 'application/json')
            || str_starts_with($this->path(), '/api/');
    }

    public function isPost(): bool
    {
        return $this->method() === 'POST';
    }

    public function isSecure(): bool
    {
        return $this->scheme() === 'https';
    }

    public function referer(): string
    {
        return (string) ($_SERVER['HTTP_REFERER'] ?? '');
    }

    public function fullUrl(): string
    {
        return $this->scheme() . '://' . $this->host() . ($_SERVER['REQUEST_URI'] ?? '/');
    }

    /** @return array<string, mixed>|null */
    public function json(): ?array
    {
        if ($this->jsonCache !== null) {
            return $this->jsonCache;
        }
        $body = $this->rawBody();
        if ($body === '') {
            return $this->jsonCache = null;
        }
        $decoded = json_decode($body, true);
        return $this->jsonCache = is_array($decoded) ? $decoded : null;
    }

    /** Raw request body, cached. */
    private ?string $rawCache = null;

    public function rawBody(): string
    {
        if ($this->rawCache !== null) {
            return $this->rawCache;
        }
        $body = '';
        $stream = fopen('php://input', 'rb');
        if (is_resource($stream)) {
            $body = (string) stream_get_contents($stream);
            fclose($stream);
        }
        return $this->rawCache = $body;
    }
}
