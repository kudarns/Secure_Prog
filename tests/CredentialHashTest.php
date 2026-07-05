<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class CredentialHashTest extends TestCase
{
    private const ARGON2ID_OPTIONS = [
        'memory_cost' => 1 << 17,
        'time_cost' => 4,
        'threads' => 2,
    ];

    private const FAIZAL_HASH = '$argon2id$v=19$m=131072,t=4,p=2$OEFzZWthOXRxbk51Zk9ITQ$vpaMlC21CrrhbK1UurSu0m4oRanJdAZExbAyonKvOLA';
    private const SHARIFAH_HASH = '$argon2id$v=19$m=131072,t=4,p=2$VjBDWTlHRDJDcXVDVlZrUA$j/HNIA181btoloo8FDw7M/jkGO4PVYfwrZxWj7dvXak';

    public function testCorrectCredentialVerifiesAgainstStoredHash(): void
    {
        $this->assertTrue(password_verify('testkey123', self::FAIZAL_HASH));
        $this->assertTrue(password_verify('doctorsecret', self::SHARIFAH_HASH));
    }

    public function testIncorrectCredentialFailsVerification(): void
    {
        $this->assertFalse(password_verify('wrong-key', self::FAIZAL_HASH));
        $this->assertFalse(password_verify('testkey123', self::SHARIFAH_HASH));
    }

    public function testStoredHashesIdentifyAsArgon2idNotMd5(): void
    {
        $this->assertStringStartsWith('$argon2id$', self::FAIZAL_HASH);
        $this->assertStringStartsWith('$argon2id$', self::SHARIFAH_HASH);
        $this->assertSame(PASSWORD_ARGON2ID, password_get_info(self::FAIZAL_HASH)['algo']);
    }

    public function testFreshlyGeneratedHashRoundTrips(): void
    {
        $secret = 'freshly-generated-secret-' . bin2hex(random_bytes(4));
        $hash = password_hash($secret, PASSWORD_ARGON2ID, self::ARGON2ID_OPTIONS);

        $this->assertTrue(password_verify($secret, $hash));
        $this->assertFalse(password_verify('not-the-secret', $hash));
    }
}
