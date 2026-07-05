<?php

declare(strict_types=1);

final class AeadAuthenticationException extends RuntimeException
{
}

final class CryptoVault
{
    private const CIPHER = 'aes-256-gcm';
    private const IV_LENGTH = 12;  
    private const TAG_LENGTH = 16; 
    private const KEY_LENGTH = 32; 

    private string $key;

    public function __construct(string $base64Key)
    {
        $key = base64_decode($base64Key, true);
        if ($key === false || strlen($key) !== self::KEY_LENGTH) {
            throw new InvalidArgumentException(
                'CRYPTO_VAULT_KEY must be base64 and decode to exactly 32 bytes (AES-256).'
            );
        }
        $this->key = $key;
    }

    public function encrypt(string $plaintext): string
    {
        $iv = random_bytes(self::IV_LENGTH);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            $this->key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            self::TAG_LENGTH
        );

        if ($ciphertext === false) {
            throw new RuntimeException('Encryption failed at the OpenSSL engine boundary.');
        }

        return base64_encode($iv . $tag . $ciphertext);
    }

    public function decrypt(string $packagedPayload): string
    {
        $raw = base64_decode($packagedPayload, true);
        $minimumLength = self::IV_LENGTH + self::TAG_LENGTH;

        if ($raw === false || strlen($raw) < $minimumLength) {
            throw new AeadAuthenticationException(
                'Malformed payload: insufficient length for IV/Tag envelope.'
            );
        }

        $iv = substr($raw, 0, self::IV_LENGTH);
        $tag = substr($raw, self::IV_LENGTH, self::TAG_LENGTH);
        $ciphertext = substr($raw, $minimumLength);

        $plaintext = openssl_decrypt(
            $ciphertext,
            self::CIPHER,
            $this->key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($plaintext === false) {
            throw new AeadAuthenticationException(
                'AEAD authentication failed: ciphertext or tag has been tampered with.'
            );
        }

        return $plaintext;
    }

    public static function generateKey(): string
    {
        return base64_encode(random_bytes(self::KEY_LENGTH));
    }
}
