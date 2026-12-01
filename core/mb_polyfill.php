<?php
/**
 * Minimal mbstring polyfill for hosts where the extension is disabled.
 * Only the functions used by the application are provided.
 */

declare(strict_types=1);

if (!function_exists('mb_strlen')) {
    function mb_strlen(string $string, ?string $encoding = null): int
    {
        return (int) preg_match_all('/./us', $string);
    }
}

if (!function_exists('mb_substr')) {
    function mb_substr(string $string, int $start, ?int $length = null, ?string $encoding = null): string
    {
        preg_match_all('/./us', $string, $matches);
        $chars = $matches[0];
        $slice = $length === null ? array_slice($chars, $start) : array_slice($chars, $start, $length);
        return implode('', $slice);
    }
}

if (!function_exists('mb_strtolower')) {
    function mb_strtolower(string $string, ?string $encoding = null): string
    {
        return strtolower($string);
    }
}

if (!function_exists('mb_strtoupper')) {
    function mb_strtoupper(string $string, ?string $encoding = null): string
    {
        return strtoupper($string);
    }
}

if (!function_exists('mb_str_split')) {
    function mb_str_split(string $string, int $length = 1, ?string $encoding = null): array
    {
        preg_match_all('/./us', $string, $matches);
        return array_chunk($matches[0], $length) !== [] ? array_merge(...array_chunk($matches[0], $length)) : [];
    }
}

if (!function_exists('mb_str_pad')) {
    function mb_str_pad(string $string, int $length, string $pad = ' ', int $type = STR_PAD_RIGHT, ?string $encoding = null): string
    {
        return str_pad($string, $length, $pad, $type);
    }
}
