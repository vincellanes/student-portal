<?php
declare(strict_types=1);

namespace App\Core;

/** Collects field errors while coercing input values. */
final class Validator
{
    /** @var array<string,string> */
    public array $errors = [];

    private array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function string(string $field, int $min = 1, int $max = 255, bool $required = true, ?string $label = null): ?string
    {
        $label ??= ucfirst(str_replace('_', ' ', $field));
        $v = $this->data[$field] ?? null;
        if ($v === null || (is_string($v) && trim($v) === '')) {
            if ($required) {
                $this->errors[$field] = "$label is required.";
            }
            return null;
        }
        if (!is_string($v) && !is_int($v)) {
            $this->errors[$field] = "$label is invalid.";
            return null;
        }
        $v = trim((string) $v);
        $len = mb_strlen($v);
        if ($len < $min || $len > $max) {
            $this->errors[$field] = "$label must be {$min}–{$max} characters.";
            return null;
        }
        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $v)) {
            $this->errors[$field] = "$label contains invalid characters.";
            return null;
        }
        return $v;
    }

    public function int(string $field, int $min, int $max, bool $required = true, ?string $label = null): ?int
    {
        $label ??= ucfirst(str_replace('_', ' ', $field));
        $v = $this->data[$field] ?? null;
        if ($v === null || $v === '') {
            if ($required) {
                $this->errors[$field] = "$label is required.";
            }
            return null;
        }
        $i = self::toInt($v);
        if ($i === null || $i < $min || $i > $max) {
            $this->errors[$field] = "$label must be a whole number from $min to $max.";
            return null;
        }
        return $i;
    }

    public function id(string $field, bool $required = true, ?string $label = null): ?int
    {
        return $this->int($field, 1, PHP_INT_MAX, $required, $label);
    }

    public function bool(string $field, ?string $label = null): ?bool
    {
        $v = $this->data[$field] ?? null;
        if (!is_bool($v)) {
            $this->errors[$field] = ($label ?? ucfirst($field)) . ' must be true or false.';
            return null;
        }
        return $v;
    }

    public function in(string $field, array $allowed, ?string $label = null): ?string
    {
        $v = $this->data[$field] ?? null;
        if (!is_string($v) || !in_array($v, $allowed, true)) {
            $this->errors[$field] = ($label ?? ucfirst($field)) . ' is invalid.';
            return null;
        }
        return $v;
    }

    public function date(string $field, ?string $label = null): ?string
    {
        $v = $this->data[$field] ?? null;
        $d = is_string($v) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $v) : false;
        if (!$d || $d->format('Y-m-d') !== $v) {
            $this->errors[$field] = ($label ?? ucfirst($field)) . ' must be a valid date (YYYY-MM-DD).';
            return null;
        }
        return $v;
    }

    /**
     * Strict integer coercion: accepts ints and digit-only strings.
     * @param mixed $v
     */
    public static function toInt($v): ?int
    {
        if (is_int($v)) {
            return $v;
        }
        if (is_string($v) && preg_match('/^-?\d{1,18}$/', trim($v))) {
            return (int) trim($v);
        }
        return null;
    }

    public function throwIfInvalid(): void
    {
        if ($this->errors) {
            throw HttpException::invalid($this->errors);
        }
    }
}
