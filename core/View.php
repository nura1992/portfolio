<?php
/**
 * Template rendering engine with section/shared data support.
 *
 * Views are plain PHP files under /resources/views. Layouts use a buffer
 * capture pattern mirroring a lightweight template inheritance model:
 *
 *   $view->render('layouts/public', ['title' => 'Home', 'content' => $html]);
 *
 * @package NuraPortfolio\Core
 */

declare(strict_types=1);

namespace Core;

use RuntimeException;
use Throwable;

final class View
{
    private string $basePath;

    /** @var array<string, mixed> */
    private array $shared = [];

    /** @var array<string, string> */
    private array $sections = [];

    /** @var array<int, string> */
    private array $stack = [];

    public function __construct(string $basePath)
    {
        $this->basePath = rtrim($basePath, '/');
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    public function shared(): array
    {
        return $this->shared;
    }

    public function exists(string $template): bool
    {
        return is_file($this->resolve($template));
    }

    public function render(string $template, array $data = []): string
    {
        $file = $this->resolve($template);
        if (!is_file($file)) {
            throw new RuntimeException('View not found: ' . $template . ' (' . $file . ')');
        }

        $variables = array_merge($this->shared, $data);
        $variables['__view'] = $this;
        extract($variables, EXTR_SKIP);

        ob_start();
        try {
            include $file;
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }

    /** Render a partial inline (no layout). */
    public function partial(string $template, array $data = []): string
    {
        return $this->render('partials/' . $template, $data);
    }

    public function start(string $section): void
    {
        $this->sections[$section] = '';
        ob_start();
    }

    public function stop(): void
    {
        if ($this->sections === []) {
            return;
        }
        $keys = array_keys($this->sections);
        $key = end($keys);
        $this->sections[$key] = (string) ob_get_clean();
    }

    public function section(string $name): string
    {
        return $this->sections[$name] ?? '';
    }

    public function push(string $stack, string $content): void
    {
        $this->sections['__stack_' . $stack] = ($this->sections['__stack_' . $stack] ?? '') . $content;
    }

    public function stack(string $name): string
    {
        return $this->sections['__stack_' . $name] ?? '';
    }

    private function resolve(string $template): string
    {
        $template = str_replace(['..', '\\', "\0"], '', $template);
        $template = ltrim($template, '/');
        if (str_ends_with($template, '.php')) {
            $template = substr($template, 0, -4);
        }
        return $this->basePath . '/' . str_replace('.', '/', $template) . '.php';
    }

    public function basePath(): string
    {
        return $this->basePath;
    }
}
