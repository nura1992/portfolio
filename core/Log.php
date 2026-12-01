<?php
/**
 * File based logger.
 *
 * @package NuraPortfolio\Core
 */

declare(strict_types=1);

namespace Core;

final class Log
{
    private string $dir;

    public function __construct(string $dir)
    {
        $this->dir = rtrim($dir, '/');
        if (!is_dir($this->dir)) {
            @mkdir($this->dir, 0775, true);
        }
    }

    public function write(string $level, string $message, array $context = []): void
    {
        $file = $this->dir . '/app-' . date('Y-m-d') . '.log';
        $line = sprintf(
            "[%s] %s: %s%s\n",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            $message,
            $context !== [] ? ' ' . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) : ''
        );
        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }

    public function info(string $message, array $context = []): void
    {
        $this->write('info', $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->write('warning', $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->write('error', $message, $context);
    }

    /** @return array<int, string> */
    public function recent(int $lines = 200): array
    {
        $file = $this->dir . '/app-' . date('Y-m-d') . '.log';
        if (!is_file($file)) {
            return [];
        }
        $content = (string) file_get_contents($file);
        $all = explode("\n", trim($content));
        return array_slice($all, -$lines);
    }

    /** @return array<int, string> */
    public function files(): array
    {
        $files = glob($this->dir . '/app-*.log') ?: [];
        rsort($files);
        return $files;
    }

    public function purgeOlderThan(int $days = 30): int
    {
        $count = 0;
        foreach ($this->files() as $file) {
            if (filemtime($file) < time() - ($days * 86400)) {
                @unlink($file);
                $count++;
            }
        }
        return $count;
    }
}
