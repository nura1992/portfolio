<?php
/**
 * Security primitives: CSRF, hashing, encryption, validation helpers.
 *
 * @package NuraPortfolio\Core
 */

declare(strict_types=1);

namespace Core;

use RuntimeException;

final class Security
{
    /** @var array<string, mixed> */
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function csrfToken(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public function csrfField(): string
    {
        $name = (string) ($this->config['csrf_token_name'] ?? '_token');
        return '<input type="hidden" name="' . e($name) . '" value="' . e($this->csrfToken()) . '">';
    }

    /** Validate the CSRF token for the provided request (form or JSON header). */
    public function validateCsrf(Request $request): bool
    {
        $name = (string) ($this->config['csrf_token_name'] ?? '_token');
        $token = $request->input($name);
        if (!is_string($token) || $token === '') {
            $token = $request->header('X-CSRF-Token') ?? '';
        }
        $session = $_SESSION['_csrf_token'] ?? '';
        if ($session === '' || $token === '') {
            return false;
        }
        return hash_equals($session, (string) $token);
    }

    public function regenerateCsrf(): void
    {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    public function hashPassword(string $password): string
    {
        $algo = (int) ($this->config['password_algo'] ?? PASSWORD_DEFAULT);
        $options = (array) ($this->config['password_options'] ?? []);
        return password_hash($password, $algo, $options);
    }

    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public function needsRehash(string $hash): bool
    {
        $algo = (int) ($this->config['password_algo'] ?? PASSWORD_DEFAULT);
        $options = (array) ($this->config['password_options'] ?? []);
        return password_needs_rehash($hash, $algo, $options);
    }

    public function randomToken(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }

    public function randomUrlSafe(int $bytes = 24): string
    {
        return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
    }

    /** Constant time string comparison. */
    public function equals(string $a, string $b): bool
    {
        return hash_equals($a, $b);
    }

    /** Sign an array as a compact tamper-proof token. */
    public function sign(array $payload, int $ttl = 0): string
    {
        $encoded = rtrim(strtr(base64_encode(json_encode($payload, JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
        $exp = $ttl > 0 ? time() + $ttl : 0;
        $data = $encoded . '.' . $exp;
        return $data . '.' . $this->hmac($data);
    }

    /** @return array<string, mixed>|null */
    public function unsign(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        [$encoded, $exp, $signature] = $parts;
        if (!$this->equals($this->hmac($encoded . '.' . $exp), $signature)) {
            return null;
        }
        if ((int) $exp !== 0 && (int) $exp < time()) {
            return null;
        }
        $json = base64_decode(strtr($encoded, '-_', '+/'), true);
        if ($json === false) {
            return null;
        }
        $data = json_decode($json, true);
        return is_array($data) ? $data : null;
    }

    private function hmac(string $data): string
    {
        return rtrim(strtr(base64_encode(hash_hmac('sha256', $data, app()->appKey(), true)), '+/', '-_'), '=');
    }

    /** Reject requests whose Origin/Referer do not match the application host. */
    public function sameOrigin(Request $request): bool
    {
        $origin = $request->header('Origin');
        if ($origin === null || $origin === '') {
            $referer = $request->referer();
            if ($referer === '') {
                return true; // no context available; CSRF still protects POSTs
            }
            $origin = $referer;
        }
        $originHost = parse_url($origin, PHP_URL_HOST) ?? '';
        $selfHost = parse_url(app()->baseUrl(), PHP_URL_HOST) ?? '';
        return $originHost !== '' && strcasecmp((string) $originHost, (string) $selfHost) === 0;
    }

    public function validateEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function validateUrl(string $url, bool $allowRelative = true): bool
    {
        if ($url === '') {
            return false;
        }
        if ($allowRelative && str_starts_with($url, '/')) {
            return !str_starts_with($url, '//'); // avoid protocol relative URLs
        }
        $parts = parse_url($url);
        if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
            return false;
        }
        if (!in_array(strtolower((string) $parts['scheme']), ['http', 'https', 'mailto', 'tel'], true)) {
            return false;
        }
        return true;
    }

    /** Resolve a secret value (env-style string) against the app key. */
    public function decrypt(string $payload): string
    {
        if ($payload === '') {
            return '';
        }
        $raw = base64_decode($payload, true);
        if ($raw === false || strlen($raw) < 40) {
            throw new RuntimeException('Invalid encrypted payload');
        }
        $iv = substr($raw, 0, 16);
        $tag = substr($raw, 16, 16);
        $cipherText = substr($raw, 32);
        $key = hash('sha256', app()->appKey(), true);
        $plain = openssl_decrypt($cipherText, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($plain === false) {
            throw new RuntimeException('Unable to decrypt payload');
        }
        return $plain;
    }

    public function encrypt(string $plain): string
    {
        $key = hash('sha256', app()->appKey(), true);
        $iv = random_bytes(16);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new RuntimeException('Encryption failed');
        }
        return base64_encode($iv . $tag . $cipher);
    }
}
