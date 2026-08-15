<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;

final class IdentityTest extends TestCase
{
    public function testPasswordHashingRoundTrip(): void
    {
        $hash = password_hash('secret', PASSWORD_DEFAULT);
        self::assertNotFalse($hash);
        self::assertTrue(password_verify('secret', $hash));
        self::assertFalse(password_verify('wrong', $hash));
    }
}
