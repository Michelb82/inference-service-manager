<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Domain\Identity\IdentityRepositoryInterface;

final class ListUsersQuery
{
    public const PER_PAGE = 50;

    public function __construct(private IdentityRepositoryInterface $identityRepository)
    {
    }

    /**
     * @return array{
     *     users: list<array{
     *         identity_id: string,
     *         username: string,
     *         email: ?string,
     *         roles: list<string>,
     *         first_name: ?string,
     *         last_name: ?string,
     *         customer_id: ?string
     *     }>,
     *     total: int,
     *     page: int,
     *     perPage: int,
     *     totalPages: int
     * }
     */
    public function execute(int $page): array
    {
        $page = max(1, $page);
        $total = $this->identityRepository->countAll();
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * self::PER_PAGE;

        return [
            'users' => $this->identityRepository->listWithCustomers(self::PER_PAGE, $offset),
            'total' => $total,
            'page' => $page,
            'perPage' => self::PER_PAGE,
            'totalPages' => $totalPages,
        ];
    }
}
