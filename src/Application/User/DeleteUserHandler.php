<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Domain\Customer\CustomerRepositoryInterface;
use App\Domain\Identity\IdentityId;
use App\Domain\Identity\IdentityRepositoryInterface;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;

final class DeleteUserHandler
{
    public function __construct(
        private IdentityRepositoryInterface $identityRepository,
        private CustomerRepositoryInterface $customerRepository,
        private Connection $connection,
        private LoggerInterface $logger,
    ) {
    }

    public function handle(IdentityId $identityId): void
    {
        try {
            $this->connection->beginTransaction();

            try {
                $this->customerRepository->deleteByIdentityId($identityId);
                $this->identityRepository->delete($identityId);
                $this->connection->commit();
            } catch (\Throwable $e) {
                $this->connection->rollBack();
                throw $e;
            }
        } catch (\Throwable $e) {
            $this->logger->error('Failed to delete user', ['exception' => $e, 'identityId' => $identityId->toString()]);
            throw $e;
        }
    }
}
