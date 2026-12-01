<?php
/**
 * Global helper functions.
 *
 * Small, stateless helpers shared by controllers, views and services.
 * Everything that needs configuration is resolved through the App container.
 *
 * @package NuraPortfolio\Core
 */

declare(strict_types=1);

use Core\App;

if (!function_exists('app')) {
    /** Resolve a service from the application container. */
    function app(?string $service = null): mixed
    {
        return $service === null ? App::instance() : App::instance()->get($service);
    }
}

if (!function_exists('config')) {
    /** Read a dot-notated configuration value. */
    function config(string $key, mixed $default = null): mixed
    {
        return App::instance()->config($key, $default);
    }
}

if (!function_exists('e')) {
    /** Escape a value for safe HTML output (XSS prevention). */
    function e(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_array($value)) {
            $value = implode(', ', array_map(static fn ($v) => is_scalar($v) ? (string) $v : '', $value));
        }
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('nl2br_e')) {
    /** Escape then convert new lines to <br>. */
    function nl2br_e(?string $value): string
    {
        return nl2br(e($value));
    }
}

if (!function_exists('url')) {
    /** Build an absolute application URL from a path. */
    function url(string $path = ''): string
    {
        return App::instance()->url($path);
    }
}

if (!function_exists('asset')) {
    /** URL for an asset in /public/assets with cache-busting query string. */
    function asset(string $path): string
    {
        $path = ltrim($path, '/');
        $file = config('paths.root') . '/public/assets/' . $path;
        $version = is_file($file) ? (string) filemtime($file) : config('app.version', '1');
        return App::instance()->url('assets/' . $path) . '?v=' . $version;
    }
}

if (!function_exists('upload_url')) {
    /** Public URL for a file stored under /public/uploads. */
    function upload_url(?string $path): string
    {
        if (!$path) {
            return '';
        }
        if (preg_match('#^(https?:)?//#i', $path) === 1) {
            return $path;
        }
        $path = ltrim(str_replace('\\', '/', $path), '/');
        if (str_starts_with($path, 'uploads/')) {
            $path = substr($path, 8);
        }
        return App::instance()->url('uploads/' . $path);
    }
}

if (!function_exists('media_url')) {
    /** Resolve a media reference to a usable URL (uploads, assets or absolute). */
    function media_url(?string $path, string $fallback = ''): string
    {
        if (!$path) {
            return $fallback !== '' ? App::instance()->url(ltrim($fallback, '/')) : '';
        }
        if (preg_match('#^(https?:)?//#i', $path) === 1 || str_starts_with($path, 'data:')) {
            return $path;
        }
        $clean = ltrim(str_replace('\\', '/', $path), '/');
        if (str_starts_with($clean, 'assets/')) {
            return App::instance()->url($clean);
        }
        return upload_url($clean);
    }
}

if (!function_exists('redirect')) {
    /** Redirect and terminate the request. */
    function redirect(string $path, int $status = 302): never
    {
        App::instance()->redirect($path, $status);
    }
}

if (!function_exists('back')) {
    /** Redirect back to the referring page (safe fallback). */
    function back(string $fallback = '/'): never
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        $host = parse_url($ref, PHP_URL_HOST);
        $self = parse_url(url('/'), PHP_URL_HOST);
        if ($ref && ($host === null || $host === $self)) {
            App::instance()->redirect($ref, 302, true);
        }
        App::instance()->redirect($fallback);
    }
}

if (!function_exists('old')) {
    /** Retrieve flashed form input from the previous request. */
    function old(string $key, mixed $default = ''): mixed
    {
        $bag = $_SESSION['_old'] ?? [];
        return $bag[$key] ?? $default;
    }
}

if (!function_exists('session_get')) {
    function session_get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }
}

if (!function_exists('session_put')) {
    function session_put(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }
}

if (!function_exists('session_forget')) {
    function session_forget(string $key): void
    {
        unset($_SESSION[$key]);
    }
}

if (!function_exists('flash')) {
    /** Set (or read) a flash message: flash('success', 'Saved'). */
    function flash(string $type, ?string $message = null): mixed
    {
        if ($message === null) {
            $messages = $_SESSION['_flash'][$type] ?? [];
            unset($_SESSION['_flash'][$type]);
            return $messages;
        }
        $_SESSION['_flash'][$type][] = $message;
        return null;
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return App::instance()->security()->csrfToken();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="' . e((string) config('security.csrf_token_name', '_token')) . '" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('method_field')) {
    function method_field(string $method): string
    {
        return '<input type="hidden" name="_method" value="' . e(strtoupper($method)) . '">';
    }
}

if (!function_exists('auth')) {
    /** Currently authenticated admin user (or null). */
    function auth(): ?array
    {
        return App::instance()->auth()->user();
    }
}

if (!function_exists('can')) {
    /** Permission check for the authenticated admin user. */
    function can(string $permission): bool
    {
        return App::instance()->auth()->can($permission);
    }
}

if (!function_exists('setting')) {
    /** Read a presentation/website setting managed by the Super Admin. */
    function setting(string $key, mixed $default = null): mixed
    {
        return App::instance()->settings()->get($key, $default);
    }
}

if (!function_exists('t')) {
    /** Read a UI translation string (language packs). */
    function t(string $key, string $default = ''): string
    {
        return App::instance()->translator()->get($key, $default);
    }
}

if (!function_exists('str_slug')) {
    /** Convert a string to a URL-safe slug. */
    function str_slug(string $value, string $fallback = 'item'): string
    {
        $value = trim($value);
        if (function_exists('iconv')) {
            $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            if ($ascii !== false) {
                $value = $ascii;
            }
        }
        $value = strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
        $value = trim($value, '-');
        $value = preg_replace('/-+/', '-', $value) ?? '';
        return $value !== '' ? $value : $fallback . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
    }
}

if (!function_exists('unique_slug')) {
    /** Ensure slug uniqueness using a callback checker. */
    function unique_slug(string $slug, callable $exists): string
    {
        $base = $slug;
        $i = 2;
        while ($exists($slug)) {
            $slug = $base . '-' . $i++;
            if ($i > 500) {
                $slug = $base . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
                break;
            }
        }
        return $slug;
    }
}

if (!function_exists('truncate_text')) {
    function truncate_text(?string $text, int $limit = 160, string $suffix = '…'): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)) ?? '');
        if (mb_strlen($text) <= $limit) {
            return $text;
        }
        return mb_substr($text, 0, $limit - mb_strlen($suffix)) . $suffix;
    }
}

if (!function_exists('format_date')) {
    function format_date(?string $date, string $format = 'M j, Y'): string
    {
        if (!$date || $date === '0000-00-00') {
            return '';
        }
        try {
            $dt = new DateTimeImmutable($date);
        } catch (Exception) {
            return (string) $date;
        }
        return $dt->format($format);
    }
}

if (!function_exists('date_range')) {
    /** Human readable date range e.g. "Jan 2021 — Present". */
    function date_range(?string $start, ?string $end, bool $current = false, string $format = 'M Y'): string
    {
        $from = format_date($start, $format);
        $to = $current ? 'Present' : format_date($end, $format);
        if ($from === '' && $to === '') {
            return '';
        }
        if ($from === '') {
            return $to;
        }
        if ($to === '' || $to === $from) {
            return $from;
        }
        return $from . ' — ' . $to;
    }
}

if (!function_exists('is_current_url')) {
    /** Whether the current path equals/starts with a nav URL path. */
    function is_current_url(?string $href): bool
    {
        if (!$href) {
            return false;
        }
        $path = parse_url($href, PHP_URL_PATH) ?: '/';
        $current = App::instance()->currentPath();
        $path = '/' . trim($path, '/');
        $current = '/' . trim($current, '/');
        if ($path === '/') {
            return $current === '/';
        }
        return $current === $path || str_starts_with($current, $path . '/');
    }
}

if (!function_exists('view')) {
    /** Render a view. */
    function view(string $template, array $data = []): string
    {
        return App::instance()->view()->render($template, $data);
    }
}

if (!function_exists('json_response')) {
    /** Emit a JSON response and terminate. */
    function json_response(mixed $data, int $status = 200): never
    {
        App::instance()->response()->json($data, $status);
    }
}

if (!function_exists('request_input')) {
    function request_input(string $key, mixed $default = null): mixed
    {
        return App::instance()->request()->input($key, $default);
    }
}

if (!function_exists('str_limit_words')) {
    function str_limit_words(?string $text, int $words = 25): string
    {
        $parts = preg_split('/\s+/', trim(strip_tags((string) $text))) ?: [];
        if (count($parts) <= $words) {
            return implode(' ', $parts);
        }
        return implode(' ', array_slice($parts, 0, $words)) . '…';
    }
}

if (!function_exists('content_html')) {
    /**
     * Render stored rich text content.
     * Content saved from the built-in editor is limited to a safe HTML allowlist.
     */
    function content_html(?string $html): string
    {
        return App::instance()->sanitizer()->clean((string) $html);
    }
}

if (!function_exists('array_get_present')) {
    /** Return only the given keys that exist in the array. */
    function array_get_present(array $array, array $keys): array
    {
        $out = [];
        foreach ($keys as $key) {
            if (array_key_exists($key, $array)) {
                $out[$key] = $array[$key];
            }
        }
        return $out;
    }
}

if (!function_exists('bool_val')) {
    /** Interpret HTML form checkbox values. */
    function bool_val(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        return in_array((string) $value, ['1', 'true', 'on', 'yes'], true);
    }
}

if (!function_exists('money_format_safe')) {
    function money_format_safe(float|int|string $amount, string $symbol = '₦'): string
    {
        return $symbol . number_format((float) $amount, 0);
    }
}

if (!function_exists('tag_list')) {
    /**
     * Split a comma/pipe separated technology or tag string into a limited
     * list of trimmed labels.
     *
     * @return array<int, string>
     */
    function tag_list(?string $list, int $limit = 4): array
    {
        if ($list === null || trim($list) === '') {
            return [];
        }
        $items = preg_split('/[,|]/', $list) ?: [];
        $items = array_values(array_filter(array_map('trim', $items), static fn (string $item): bool => $item !== ''));
        return array_slice($items, 0, max(1, $limit));
    }
}
