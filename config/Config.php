<?php

declare(strict_types=1);

/**
 * Configuration helper
 * Loads environment variables from /config/.env
 */
class Config
{
    private static array $variables = [];
    private static bool $loaded = false;

    public static function load(string $envFile = __DIR__ . '/.env'): void
    {
        if (self::$loaded) {
            return;
        }

        if (!file_exists($envFile)) {
            throw new RuntimeException("Environment file not found: {$envFile}");
        }

        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $parts = explode('=', $line, 2);
            if (count($parts) === 2) {
                self::$variables[trim($parts[0])] = trim($parts[1]);
            }
        }

        self::$loaded = true;
    }

    public static function get(string $key, string $default = ''): string
    {
        self::load();
        return self::$variables[$key] ?? $default;
    }
}
