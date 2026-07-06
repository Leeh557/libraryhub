<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/Config.php';

/**
 * Encryption class using AES-256-GCM
 * Demonstrates abstraction and encapsulation
 * All sensitive data is encrypted before database storage.
 */
class Encryption
{
    private const CIPHER = 'AES-256-GCM';
    private const KEY_LENGTH = 32;
    private const IV_LENGTH = 12;
    private const TAG_LENGTH = 16;

    /**
     * Encrypt a plain text string
     */
    public static function encrypt(string $plaintext): string
    {
        if ($plaintext === '') {
            return '';
        }

        $key = self::getKey();
        $iv = random_bytes(self::IV_LENGTH);

        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($ciphertext === false) {
            throw new RuntimeException('Encryption failed');
        }

        return base64_encode($iv . $ciphertext . $tag);
    }

    /**
     * Decrypt an encrypted string
     */
    public static function decrypt(string $ciphertext): string
    {
        if ($ciphertext === '') {
            return '';
        }

        $key = self::getKey();
        $data = base64_decode($ciphertext, true);

        if ($data === false || strlen($data) < (self::IV_LENGTH + self::TAG_LENGTH)) {
            throw new RuntimeException('Invalid encrypted data');
        }

        $iv = substr($data, 0, self::IV_LENGTH);
        $tag = substr($data, -self::TAG_LENGTH);
        $encrypted = substr($data, self::IV_LENGTH, -self::TAG_LENGTH);

        $plaintext = openssl_decrypt(
            $encrypted,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($plaintext === false) {
            throw new RuntimeException('Decryption failed');
        }

        return $plaintext;
    }

    /**
     * Get the encryption key from environment configuration
     */
    private static function getKey(): string
    {
        Config::load();
        $key = Config::get('ENCRYPTION_KEY');

        if ($key === '') {
            throw new RuntimeException('Encryption key is not configured');
        }

        $decoded = base64_decode($key, true);

        if ($decoded === false || strlen($decoded) !== self::KEY_LENGTH) {
            throw new RuntimeException('Encryption key must be a base64-encoded 32-byte string');
        }

        return $decoded;
    }
}
