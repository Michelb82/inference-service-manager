<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Application\User\CreateUserHandler;
use App\Application\User\RequestPasswordResetHandler;
use App\Domain\Identity\IdentityRepositoryInterface;
use App\Tests\DatabaseKernelTestCase;

final class PasswordResetTest extends DatabaseKernelTestCase
{
    public function testPasswordResetFlow(): void
    {
        /** @var CreateUserHandler $createHandler */
        $createHandler = static::getContainer()->get(CreateUserHandler::class);
        $createHandler->handle('resetuser', 'oldpass', 'reset@test.local', 'Reset', 'User');

        /** @var RequestPasswordResetHandler $resetHandler */
        $resetHandler = static::getContainer()->get(RequestPasswordResetHandler::class);
        $resetHandler->handle('reset@test.local');

        /** @var IdentityRepositoryInterface $repo */
        $repo = static::getContainer()->get(IdentityRepositoryInterface::class);
        $identity = $repo->findByEmail('reset@test.local');
        self::assertNotNull($identity);
        self::assertNotNull($identity->resetTokenHash());
        self::assertNotNull($identity->resetTokenExpiresAt());
    }
}
