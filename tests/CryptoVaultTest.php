<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class CryptoVaultTest extends TestCase
{
    private CryptoVault $vault;

    protected function setUp(): void
    {
        $this->vault = new CryptoVault(CryptoVault::generateKey());
    }

    public function testUntamperedLifecycleRoundTrips(): void
    {
        $plaintext = 'DIAGNOSIS: Stage-2 Carcinoma. TREATMENT: Chemotherapy cycle 1.';

        $envelope = $this->vault->encrypt($plaintext);
        $recovered = $this->vault->decrypt($envelope);

        $this->assertSame($plaintext, $recovered);
        $this->assertStringNotContainsString('Carcinoma', $envelope);
    }

    public function testTamperedCiphertextThrowsAeadException(): void
    {
        $envelope = $this->vault->encrypt('Sensitive medical payload');

        $raw = base64_decode($envelope, true);
        $tamperedIndex = 12 + 16;
        $raw[$tamperedIndex] = chr(ord($raw[$tamperedIndex]) ^ 0xFF);
        $tamperedEnvelope = base64_encode($raw);

        $this->expectException(AeadAuthenticationException::class);
        $this->vault->decrypt($tamperedEnvelope);
    }

    public function testTamperedTagThrowsAeadException(): void
    {
        $envelope = $this->vault->encrypt('Another sensitive payload');

        $raw = base64_decode($envelope, true);
        $raw[12] = chr(ord($raw[12]) ^ 0xFF);
        $tamperedEnvelope = base64_encode($raw);

        $this->expectException(AeadAuthenticationException::class);
        $this->vault->decrypt($tamperedEnvelope);
    }

    public function testMalformedEnvelopeIsRejectedNotFatal(): void
    {
        $this->expectException(AeadAuthenticationException::class);
        $this->vault->decrypt(base64_encode('too-short'));
    }

    public function testConstructorRejectsWrongLengthKey(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new CryptoVault(base64_encode('short-key'));
    }
}
