<?php
/**
 * Lightweight validation engine.
 *
 * Usage:
 *   $v = new Validator($data, ['title' => 'required|max:190', 'email' => 'nullable|email']);
 *   if ($v->fails()) { $v->errors(); }
 *
 * @package NuraPortfolio\Core
 */

declare(strict_types=1);

namespace Core;

final class Validator
{
    /** @var array<string, mixed> */
    private array $data;

    /** @var array<string, string> */
    private array $rules;

    /** @var array<string, array<int, string>> */
    private array $errors = [];

    /** @var array<string, string> Field labels for friendlier messages. */
    private array $labels = [];

    public function __construct(array $data, array $rules, array $labels = [])
    {
        $this->data = $data;
        $this->rules = $rules;
        $this->labels = $labels;
        $this->validate();
    }

    public static function make(array $data, array $rules, array $labels = []): self
    {
        return new self($data, $rules, $labels);
    }

    private function validate(): void
    {
        foreach ($this->rules as $field => $ruleString) {
            $rules = explode('|', (string) $ruleString);
            $value = $this->value($field);
            $isNullable = in_array('nullable', $rules, true);
            $isEmpty = $this->isEmpty($value);

            if ($isEmpty && $isNullable) {
                continue;
            }

            foreach ($rules as $rule) {
                if ($rule === '' || $rule === 'nullable') {
                    continue;
                }
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                $this->apply($field, $name, $param, $value);
            }
        }
    }

    private function apply(string $field, string $rule, ?string $param, mixed $value): void
    {
        $label = $this->labels[$field] ?? ucwords(str_replace(['_', '.'], ' ', $field));
        $isEmpty = $this->isEmpty($value);

        switch ($rule) {
            case 'required':
                if ($isEmpty) {
                    $this->add($field, "{$label} is required.");
                }
                break;

            case 'email':
                if (!$isEmpty && !filter_var((string) $value, FILTER_VALIDATE_EMAIL)) {
                    $this->add($field, "{$label} must be a valid email address.");
                }
                break;

            case 'url':
                if (!$isEmpty && app()->security()->validateUrl((string) $value, false) === false) {
                    $this->add($field, "{$label} must be a valid URL.");
                }
                break;

            case 'min':
                if (!$isEmpty && is_string($value) && mb_strlen($value) < (int) $param) {
                    $this->add($field, "{$label} must be at least {$param} characters.");
                } elseif (!$isEmpty && is_numeric($value) && (float) $value < (float) $param) {
                    $this->add($field, "{$label} must be at least {$param}.");
                }
                break;

            case 'max':
                if (!$isEmpty && is_string($value) && mb_strlen($value) > (int) $param) {
                    $this->add($field, "{$label} may not be longer than {$param} characters.");
                } elseif (!$isEmpty && is_numeric($value) && (float) $value > (float) $param) {
                    $this->add($field, "{$label} may not be greater than {$param}.");
                }
                break;

            case 'integer':
                if (!$isEmpty && filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $this->add($field, "{$label} must be a whole number.");
                }
                break;

            case 'numeric':
                if (!$isEmpty && !is_numeric($value)) {
                    $this->add($field, "{$label} must be a number.");
                }
                break;

            case 'in':
                $allowed = explode(',', (string) $param);
                if (!$isEmpty && !in_array((string) $value, $allowed, true)) {
                    $this->add($field, "{$label} is invalid.");
                }
                break;

            case 'boolean':
                if (!$isEmpty && !in_array((string) $value, ['0', '1', 'true', 'false', 'on', 'off', 'yes', 'no'], true)) {
                    $this->add($field, "{$label} must be true or false.");
                }
                break;

            case 'date':
                if (!$isEmpty) {
                    $dt = date_parse((string) $value);
                    if ($dt['error_count'] > 0 || $dt['warning_count'] > 0 || !checkdate($dt['month'] ?? 0, $dt['day'] ?? 0, $dt['year'] ?? 0)) {
                        $this->add($field, "{$label} must be a valid date.");
                    }
                }
                break;

            case 'slug':
                if (!$isEmpty && !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', (string) $value)) {
                    $this->add($field, "{$label} must contain lowercase letters, numbers and dashes only.");
                }
                break;

            case 'confirmed':
                $other = $this->value($field . '_confirmation');
                if (!$isEmpty && (string) $value !== (string) $other) {
                    $this->add($field, "{$label} confirmation does not match.");
                }
                break;

            case 'same':
                if ((string) $value !== (string) $this->value((string) $param)) {
                    $this->add($field, "{$label} does not match.");
                }
                break;

            case 'alpha_dash':
                if (!$isEmpty && !preg_match('/^[A-Za-z0-9_\-]+$/', (string) $value)) {
                    $this->add($field, "{$label} may only contain letters, numbers, dashes and underscores.");
                }
                break;

            case 'regex':
                if (!$isEmpty && $param !== null && @preg_match($param, (string) $value) !== 1) {
                    $this->add($field, "{$label} format is invalid.");
                }
                break;

            case 'array':
                if (!$isEmpty && !is_array($value)) {
                    $this->add($field, "{$label} must be a list.");
                }
                break;
        }
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    /** @return array<string, array<int, string>> */
    public function errors(): array
    {
        return $this->errors;
    }

    /** @return array<int, string> */
    public function errorList(): array
    {
        $list = [];
        foreach ($this->errors as $messages) {
            foreach ($messages as $message) {
                $list[] = $message;
            }
        }
        return $list;
    }

    public function firstError(): ?string
    {
        return $this->errorList()[0] ?? null;
    }

    /**
     * Data that passed validation (only fields that have rules).
     *
     * @return array<string, mixed>
     */
    public function validated(): array
    {
        $data = [];
        foreach (array_keys($this->rules) as $field) {
            if (!$this->has($field)) {
                continue;
            }
            $data[$field] = $this->value($field);
        }
        return $data;
    }

    /** Whether the field was present in the input payload. */
    public function has(string $field): bool
    {
        return array_key_exists($field, $this->data);
    }

    private function add(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    private function value(string $field): mixed
    {
        if (str_contains($field, '.')) {
            $segments = explode('.', $field);
            $value = $this->data;
            foreach ($segments as $segment) {
                if (!is_array($value) || !array_key_exists($segment, $value)) {
                    return null;
                }
                $value = $value[$segment];
            }
            return $value;
        }
        return $this->data[$field] ?? null;
    }

    private function isEmpty(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }
        if (is_string($value)) {
            return trim($value) === '';
        }
        if (is_array($value)) {
            return $value === [];
        }
        return false;
    }
}
