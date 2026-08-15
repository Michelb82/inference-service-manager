<?php

declare(strict_types=1);

namespace App\Domain\Identity\Infrastructure;

use App\Domain\Identity\Identity;
use App\Domain\Identity\IdentityId;
use App\Domain\Identity\IdentityRepositoryInterface;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;

final class PdoIdentityRepository implements IdentityRepositoryInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function save(Identity $identity): void
    {
        $existing = $this->findById($identity->id());
        $now = (new \DateTimeImmutable())->format('Y-m-d H:i:sP');

        if ($existing === null) {
            $this->connection->executeStatement(
                'INSERT INTO identity (id, username, password_hash, email, roles, reset_token, reset_token_expires_at, created_at, updated_at)
                 VALUES (:id, :username, :password_hash, :email, :roles, :reset_token, :reset_token_expires_at, :created_at, :updated_at)',
                [
                    'id' => $identity->id()->toString(),
                    'username' => $identity->username(),
                    'password_hash' => $identity->passwordHash(),
                    'email' => $identity->email(),
                    'roles' => json_encode($identity->roles(), JSON_THROW_ON_ERROR),
                    'reset_token' => $identity->resetTokenHash(),
                    'reset_token_expires_at' => $identity->resetTokenExpiresAt()?->format('Y-m-d H:i:sP'),
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );

            return;
        }

        $this->connection->executeStatement(
            'UPDATE identity SET username = :username, password_hash = :password_hash, email = :email,
             roles = :roles, reset_token = :reset_token, reset_token_expires_at = :reset_token_expires_at,
             updated_at = :updated_at WHERE id = :id',
            [
                'id' => $identity->id()->toString(),
                'username' => $identity->username(),
                'password_hash' => $identity->passwordHash(),
                'email' => $identity->email(),
                'roles' => json_encode($identity->roles(), JSON_THROW_ON_ERROR),
                'reset_token' => $identity->resetTokenHash(),
                'reset_token_expires_at' => $identity->resetTokenExpiresAt()?->format('Y-m-d H:i:sP'),
                'updated_at' => $now,
            ],
        );
    }

    public function findById(IdentityId $id): ?Identity
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM identity WHERE id = :id',
            ['id' => $id->toString()],
        );

        return $row !== false ? $this->hydrate($row) : null;
    }

    public function findByUsername(string $username): ?Identity
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM identity WHERE username = :username',
            ['username' => $username],
        );

        return $row !== false ? $this->hydrate($row) : null;
    }

    public function findByEmail(string $email): ?Identity
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM identity WHERE email = :email',
            ['email' => $email],
        );

        return $row !== false ? $this->hydrate($row) : null;
    }

    public function findByResetTokenHash(string $tokenHash): ?Identity
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM identity WHERE reset_token = :token',
            ['token' => $tokenHash],
        );

        return $row !== false ? $this->hydrate($row) : null;
    }

    public function delete(IdentityId $id): void
    {
        $this->connection->executeStatement(
            'DELETE FROM identity WHERE id = :id',
            ['id' => $id->toString()],
        );
    }

    public function listWithCustomers(int $limit, int $offset): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT i.id AS identity_id, i.username, i.email, i.roles,
                    c.id AS customer_id, c.first_name, c.last_name
             FROM identity i
             LEFT JOIN customer c ON c.identity_id = i.id
             ORDER BY COALESCE(c.last_name, i.username), COALESCE(c.first_name, \'\')
             LIMIT :limit OFFSET :offset',
            ['limit' => $limit, 'offset' => $offset],
            ['limit' => ParameterType::INTEGER, 'offset' => ParameterType::INTEGER],
        );

        return array_map(static function (array $row): array {
            /** @var list<string> $roles */
            $roles = json_decode((string) $row['roles'], true, 512, JSON_THROW_ON_ERROR);

            return [
                'identity_id' => (string) $row['identity_id'],
                'username' => (string) $row['username'],
                'email' => $row['email'] !== null ? (string) $row['email'] : null,
                'roles' => $roles,
                'first_name' => $row['first_name'] !== null ? (string) $row['first_name'] : null,
                'last_name' => $row['last_name'] !== null ? (string) $row['last_name'] : null,
                'customer_id' => $row['customer_id'] !== null ? (string) $row['customer_id'] : null,
            ];
        }, $rows);
    }

    public function countAll(): int
    {
        return (int) $this->connection->fetchOne('SELECT COUNT(*) FROM identity');
    }

    public function usernameExists(string $username, ?IdentityId $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM identity WHERE username = :username';
        $params = ['username' => $username];

        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params['exclude_id'] = $excludeId->toString();
        }

        return (int) $this->connection->fetchOne($sql, $params) > 0;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Identity
    {
        /** @var list<string> $roles */
        $roles = json_decode((string) $row['roles'], true, 512, JSON_THROW_ON_ERROR);

        return new Identity(
            IdentityId::fromString((string) $row['id']),
            (string) $row['username'],
            $row['password_hash'] !== null ? (string) $row['password_hash'] : null,
            $row['email'] !== null ? (string) $row['email'] : null,
            $roles,
            $row['reset_token'] !== null ? (string) $row['reset_token'] : null,
            $row['reset_token_expires_at'] !== null
                ? new \DateTimeImmutable((string) $row['reset_token_expires_at'])
                : null,
            $row['created_at'] !== null ? new \DateTimeImmutable((string) $row['created_at']) : null,
            $row['updated_at'] !== null ? new \DateTimeImmutable((string) $row['updated_at']) : null,
        );
    }
}
