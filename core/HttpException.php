<?php
/**
 * HTTP exception used to signal status codes from controllers.
 */

declare(strict_types=1);

namespace Core;

use RuntimeException;

class HttpException extends RuntimeException
{
    private int $statusCode;

    /** @var array<string, string> */
    private array $headers;

    public function __construct(int $statusCode, string $message = '', array $headers = [])
    {
        parent::__construct($message !== '' ? $message : self::defaultMessage($statusCode));
        $this->statusCode = $statusCode;
        $this->headers = $headers;
    }

    public static function defaultMessage(int $status): string
    {
        return match ($status) {
            400 => 'Bad request',
            401 => 'Unauthenticated',
            403 => 'Forbidden',
            404 => 'Page not found',
            405 => 'Method not allowed',
            419 => 'Page expired',
            422 => 'Validation failed',
            429 => 'Too many requests',
            500 => 'Server error',
            503 => 'Service unavailable',
            default => 'Request failed',
        };
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }
}
