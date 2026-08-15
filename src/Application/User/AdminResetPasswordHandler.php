<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Domain\Identity\IdentityId;
use App\Domain\Identity\IdentityRepositoryInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AdminResetPasswordHandler
{
    public function __construct(
        private IdentityRepositoryInterface $identityRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private LoggerInterface $logger,
    ) {
    }

    public function handle(IdentityId $identityId, string $plainPassword): void
    {
        try {
            $identity = $this->identityRepository->findById($identityId);
            if ($identity === null) {
                throw new \InvalidArgumentException('User not found.');
            }

            $passwordHash = $this->passwordHasher->hashPassword(
                new SecurityUser($identity->username(), $identity->passwordHash(), $identity->roles()),
                $plainPassword,
            );

            $this->identityRepository->save($identity->withPasswordHash($passwordHash));
        } catch (\Throwable $e) {
            $this->logger->error('Failed to admin reset password', [
                'exception' => $e,
                'identityId' => $identityId->toString(),
            ]);
            throw $e;
        }
    }
}
