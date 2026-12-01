<?php
/**
 * HTTP response helpers.
 *
 * @package NuraPortfolio\Core
 */

declare(strict_types=1);

namespace Core;

final class Response
{
    private int $status = 200;

    /** @var array<string, string> */
    private array $headers = [];

    private bool $sent = false;

    public function status(int $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function header(string $name, string $value, bool $replace = true): self
    {
        if (!$replace && isset($this->headers[$name])) {
            $this->headers[$name] .= ', ' . $value;
            return $this;
        }
        $this->headers[$name] = $value;
        return $this;
    }

    public function html(string $content, int $status = 200): never
    {
        $this->emit($content, 'text/html; charset=utf-8', $status);
    }

    public function text(string $content, int $status = 200): never
    {
        $this->emit($content, 'text/plain; charset=utf-8', $status);
    }

    public function json(mixed $data, int $status = 200): never
    {
        $this->emit(
            json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            'application/json; charset=utf-8',
            $status
        );
    }

    public function file(string $path, string $downloadName = '', string $contentType = '', bool $inline = false): never
    {
        if (!is_file($path) || !is_readable($path)) {
            $this->emit('File not found', 'text/plain; charset=utf-8', 404);
        }
        $contentType = $contentType !== '' ? $contentType : (mime_content_type($path) ?: 'application/octet-stream');
        $name = $downloadName !== '' ? $downloadName : basename($path);
        $this->emitHeaders($contentType, 200);
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . rawurlencode($name) . '"; filename*=UTF-8\'\'' . rawurlencode($name));
        header('X-Content-Type-Options: nosniff');
        $fp = fopen($path, 'rb');
        if ($fp !== false) {
            while (!feof($fp)) {
                echo (string) fread($fp, 8192);
            }
            fclose($fp);
        }
        exit;
    }

    public function pdf(string $binary, string $filename = 'document.pdf', bool $inline = false): never
    {
        $this->emitHeaders('application/pdf', 200);
        header('Content-Length: ' . (string) strlen($binary));
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . rawurlencode($filename) . '"');
        header('X-Content-Type-Options: nosniff');
        echo $binary;
        exit;
    }

    public function stream(callable $callback, string $contentType = 'text/html; charset=utf-8', int $status = 200): never
    {
        $this->emitHeaders($contentType, $status);
        $callback();
        exit;
    }

    public function redirect(string $location, int $status = 302): never
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Location: ' . $location);
        }
        exit;
    }

    public function setCookie(string $name, string $value, array $options = []): void
    {
        if (headers_sent()) {
            return;
        }
        $defaults = [
            'expires'  => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => (bool) config('security.session_secure', 'auto') === true || (config('security.session_secure', 'auto') === 'auto' && ($_SERVER['HTTPS'] ?? '') !== ''),
            'httponly' => true,
            'samesite' => 'Lax',
        ];
        setcookie($name, $value, $options + $defaults);
        $_COOKIE[$name] = $value;
    }

    public function noContent(): never
    {
        http_response_code(204);
        exit;
    }

    private function emit(string $content, string $contentType, int $status): never
    {
        $this->emitHeaders($contentType, $status);
        echo $content;
        exit;
    }

    private function emitHeaders(string $contentType, int $status): void
    {
        if ($this->sent || headers_sent()) {
            return;
        }
        http_response_code($status);
        header('Content-Type: ' . $contentType);
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        $this->sent = true;
    }

    public function hasHeader(string $name): bool
    {
        return isset($this->headers[$name]);
    }
}
