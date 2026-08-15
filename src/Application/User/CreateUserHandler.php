<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Domain\Customer\Customer;
use App\Domain\Customer\CustomerId;
use App\Domain\Customer\CustomerRepositoryInterface;
use App\Domain\Identity\Identity;
use App\Domain\Identity\IdentityId;
use App\Domain\Identity\IdentityRepositoryInterface;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class CreateUserHandler
{
    public function __construct(
        private IdentityRepositoryInterface $identityRepository,
        private CustomerRepositoryInterface $customerRepository,
        private Connection $connection,
        private UserPasswordHasherInterface $passwordHasher,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @param list<string> $roles
     */
    public function handle(
        string $username,
        ?string $plainPassword,
        ?string $email,
        ?string $firstName,
        ?string $lastName,
        array $roles = ['ROLE_USER'],
    ): IdentityId {
        try {
            if ($this->identityRepository->usernameExists($username)) {
                throw new \InvalidArgumentException('Username already exists.');
            }

            $identityId = IdentityId::generate();
            $passwordHash = null;

            if ($plainPassword !== null && $plainPassword !== '') {
                $passwordHash = $this->passwordHasher->hashPassword(
                    new SecurityUser($username, null, $roles),
                    $plainPassword,
                );
            }

            $identity = new Identity(
                $identityId,
                $username,
                $passwordHash,
                $email,
                $roles,
            );

            $customer = new Customer(
                CustomerId::generate(),
                $identityId,
                $firstName,
                $lastName,
            );

            $this->connection->beginTransaction();

            try {
                $this->identityRepository->save($identity);
                $this->customerRepository->save($customer);
                $this->connection->commit();
            } catch (\Throwable $e) {
                $this->connection->rollBack();
                throw $e;
            }

            return $identityId;
        } catch (\Throwable $e) {
            $this->logger->error('Failed to create user', ['exception' => $e, 'username' => $username]);
            throw $e;
        }
    }
}
