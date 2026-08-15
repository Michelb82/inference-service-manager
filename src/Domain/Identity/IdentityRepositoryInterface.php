<?php

declare(strict_types=1);

namespace App\Domain\Identity;

interface IdentityRepositoryInterface
{
    public function save(Identity $identity): void;

    public function findById(IdentityId $id): ?Identity;

    public function findByUsername(string $username): ?Identity;

    public function findByEmail(string $email): ?Identity;

    public function findByResetTokenHash(string $tokenHash): ?Identity;

    public function delete(IdentityId $id): void;

    /**
     * @return list<array{
     *     identity_id: string,
     *     username: string,
     *     email: ?string,
     *     roles: list<string>,
     *     first_name: ?string,
     *     last_name: ?string,
     *     customer_id: ?string
     * }>
     */
    public function listWithCustomers(int $limit, int $offset): array;

    public function countAll(): int;

    public function usernameExists(string $username, ?IdentityId $excludeId = null): bool;
}
