<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Domain\Identity\IdentityRepositoryInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class CompletePasswordResetHandler
{
    public function __construct(
        private IdentityRepositoryInterface $identityRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private LoggerInterface $logger,
    ) {
    }

    public function handle(string $token, string $plainPassword): void
    {
        try {
            $tokenHash = hash('sha256', $token);
            $identity = $this->identityRepository->findByResetTokenHash($tokenHash);

            if ($identity === null) {
                throw new \InvalidArgumentException('Invalid or expired reset token.');
            }

            $expiresAt = $identity->resetTokenExpiresAt();
            if ($expiresAt === null || $expiresAt < new \DateTimeImmutable()) {
                throw new \InvalidArgumentException('Invalid or expired reset token.');
            }

            $passwordHash = $this->passwordHasher->hashPassword(
                new SecurityUser($identity->username(), $identity->passwordHash(), $identity->roles()),
                $plainPassword,
            );

            $updated = $identity
                ->withPasswordHash($passwordHash)
                ->withResetToken(null, null);

            $this->identityRepository->save($updated);
        } catch (\Throwable $e) {
            $this->logger->error('Failed to complete password reset', ['exception' => $e]);
            throw $e;
        }
    }
}
