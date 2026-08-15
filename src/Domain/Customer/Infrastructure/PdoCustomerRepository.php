<?php

declare(strict_types=1);

namespace App\Domain\Customer\Infrastructure;

use App\Domain\Customer\Customer;
use App\Domain\Customer\CustomerId;
use App\Domain\Customer\CustomerRepositoryInterface;
use App\Domain\Identity\IdentityId;
use Doctrine\DBAL\Connection;

final class PdoCustomerRepository implements CustomerRepositoryInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function save(Customer $customer): void
    {
        $existing = $this->findById($customer->id());
        $now = (new \DateTimeImmutable())->format('Y-m-d H:i:sP');

        if ($existing === null) {
            $this->connection->executeStatement(
                'INSERT INTO customer (id, identity_id, first_name, last_name, created_at, updated_at)
                 VALUES (:id, :identity_id, :first_name, :last_name, :created_at, :updated_at)',
                [
                    'id' => $customer->id()->toString(),
                    'identity_id' => $customer->identityId()->toString(),
                    'first_name' => $customer->firstName(),
                    'last_name' => $customer->lastName(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            return;
        }

        $this->connection->executeStatement(
            'UPDATE customer SET first_name = :first_name, last_name = :last_name, updated_at = :updated_at
             WHERE id = :id',
            [
                'id' => $customer->id()->toString(),
                'first_name' => $customer->firstName(),
                'last_name' => $customer->lastName(),
                'updated_at' => $now,
            ],
        );
    }

    public function findById(CustomerId $id): ?Customer
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM customer WHERE id = :id',
            ['id' => $id->toString()],
        );

        return $row !== false ? $this->hydrate($row) : null;
    }

    public function findByIdentityId(IdentityId $identityId): ?Customer
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM customer WHERE identity_id = :identity_id',
            ['identity_id' => $identityId->toString()],
        );

        return $row !== false ? $this->hydrate($row) : null;
    }

    public function deleteByIdentityId(IdentityId $identityId): void
    {
        $this->connection->executeStatement(
            'DELETE FROM customer WHERE identity_id = :identity_id',
            ['identity_id' => $identityId->toString()],
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Customer
    {
        return new Customer(
            CustomerId::fromString((string) $row['id']),
            IdentityId::fromString((string) $row['identity_id']),
            $row['first_name'] !== null ? (string) $row['first_name'] : null,
            $row['last_name'] !== null ? (string) $row['last_name'] : null,
            $row['created_at'] !== null ? new \DateTimeImmutable((string) $row['created_at']) : null,
            $row['updated_at'] !== null ? new \DateTimeImmutable((string) $row['updated_at']) : null,
        );
    }
}
