<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Domain\Customer\CustomerRepositoryInterface;
use App\Domain\Identity\IdentityId;
use App\Domain\Identity\IdentityRepositoryInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class UpdateUserHandler
{
    public function __construct(
        private IdentityRepositoryInterface $identityRepository,
        private CustomerRepositoryInterface $customerRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private LoggerInterface $logger,
    ) {
    }

    public function handle(
        IdentityId $identityId,
        ?string $email,
        ?string $firstName,
        ?string $lastName,
        ?string $plainPassword = null,
    ): void {
        try {
            $identity = $this->identityRepository->findById($identityId);
            if ($identity === null) {
                throw new \InvalidArgumentException('User not found.');
            }

            $identity = $identity->withEmail($email);

            if ($plainPassword !== null && $plainPassword !== '') {
                $passwordHash = $this->passwordHasher->hashPassword(
                    new SecurityUser($identity->username(), $identity->passwordHash(), $identity->roles()),
                    $plainPassword,
                );
                $identity = $identity->withPasswordHash($passwordHash);
            }

            $this->identityRepository->save($identity);

            $customer = $this->customerRepository->findByIdentityId($identityId);
            if ($customer !== null) {
                $this->customerRepository->save($customer->withNames($firstName, $lastName));
            }
        } catch (\Throwable $e) {
            $this->logger->error('Failed to update user', ['exception' => $e, 'identityId' => $identityId->toString()]);
            throw $e;
        }
    }
}
