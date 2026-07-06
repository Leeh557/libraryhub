<?php

declare(strict_types=1);

/**
 * Validator class for form inputs
 * Demonstrates encapsulation
 */
class Validator
{
    private array $errors = [];

    /**
     * Validate required field
     */
    public function required(string $field, mixed $value, string $message = null): self
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            $this->errors[$field] = $message ?? "{$field} is required.";
        }
        return $this;
    }

    /**
     * Validate email format
     */
    public function email(string $field, string $value, string $message = null): self
    {
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = $message ?? "{$field} must be a valid email address.";
        }
        return $this;
    }

    /**
     * Validate minimum length
     */
    public function minLength(string $field, string $value, int $min, string $message = null): self
    {
        if (strlen($value) < $min) {
            $this->errors[$field] = $message ?? "{$field} must be at least {$min} characters.";
        }
        return $this;
    }

    /**
     * Validate maximum length
     */
    public function maxLength(string $field, string $value, int $max, string $message = null): self
    {
        if (strlen($value) > $max) {
            $this->errors[$field] = $message ?? "{$field} must not exceed {$max} characters.";
        }
        return $this;
    }

    /**
     * Validate numeric value
     */
    public function numeric(string $field, mixed $value, string $message = null): self
    {
        if (!is_numeric($value)) {
            $this->errors[$field] = $message ?? "{$field} must be a number.";
        }
        return $this;
    }

    /**
     * Validate date format
     */
    public function date(string $field, string $value, string $format = 'Y-m-d', string $message = null): self
    {
        $date = DateTime::createFromFormat($format, $value);
        if ($date === false || $date->format($format) !== $value) {
            $this->errors[$field] = $message ?? "{$field} must be a valid date.";
        }
        return $this;
    }

    /**
     * Validate that value is in allowed list
     */
    public function inArray(string $field, mixed $value, array $allowed, string $message = null): self
    {
        if (!in_array($value, $allowed, true)) {
            $this->errors[$field] = $message ?? "{$field} contains an invalid value.";
        }
        return $this;
    }

    /**
     * Check if validation passed
     */
    public function passes(): bool
    {
        return empty($this->errors);
    }

    /**
     * Check if validation failed
     */
    public function fails(): bool
    {
        return !empty($this->errors);
    }

    /**
     * Get all errors
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Get first error message
     */
    public function getFirstError(): ?string
    {
        return $this->errors ? reset($this->errors) : null;
    }
}
