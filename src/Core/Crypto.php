<?php

declare(strict_types=1);

/**
 * Criptografia autenticada AES-256-GCM para armazenamento seguro de API Tokens.
 */
final class Crypto
{
    private const CIPHER = 'aes-256-gcm';

    private static function key(): string
    {
        $raw = Env::get('TOKEN_ENC_KEY', '');
        if (str_starts_with($raw, 'base64:')) {
            $decoded = base64_decode(substr($raw, 7), true);
            if ($decoded !== false && strlen($decoded) === 32) {
                return $decoded;
            }
        }

        if (ctype_xdigit($raw) && strlen($raw) === 64) {
            $decoded = hex2bin($raw);
            if ($decoded !== false) {
                return $decoded;
            }
        }

        if (strlen($raw) === 32) {
            return $raw;
        }

        throw new RuntimeException('TOKEN_ENC_KEY inválida no .env. Configure 64 caracteres hex (32 bytes) ou base64:.');
    }

    public static function encrypt(string $plaintext): string
    {
        $key = self::key();
        $iv = random_bytes(12);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            16
        );

        if ($ciphertext === false || strlen($tag) !== 16) {
            throw new RuntimeException('Falha ao criptografar token.');
        }

        return base64_encode($iv . $tag . $ciphertext);
    }

    public static function decrypt(string $encoded): string
    {
        $key = self::key();
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) < 29) {
            throw new RuntimeException('Payload criptografado inválido.');
        }

        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $ciphertext = substr($raw, 28);

        $plaintext = openssl_decrypt(
            $ciphertext,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($plaintext === false) {
            throw new RuntimeException('Falha ao descriptografar token (chave incorreta ou dado corrompido).');
        }

        return $plaintext;
    }

    public static function maskLast4(string $token): string
    {
        $clean = trim($token);
        if ($clean === '') {
            return '';
        }
        $last4 = substr($clean, -4);
        return 'tok_••••••••' . $last4;
    }
}
