<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application;

use App\Application\User\CreateUserHandler;
use App\Application\User\ListUsersQuery;
use App\Tests\DatabaseKernelTestCase;

final class ListUsersQueryTest extends DatabaseKernelTestCase
{
    public function testPaginationReturnsFiftyPerPage(): void
    {
        /** @var CreateUserHandler $createHandler */
        $createHandler = static::getContainer()->get(CreateUserHandler::class);

        for ($i = 1; $i <= 55; ++$i) {
            $createHandler->handle(
                sprintf('user%02d', $i),
                'password',
                sprintf('user%02d@test.local', $i),
                'First',
                'Last',
            );
        }

        /** @var ListUsersQuery $query */
        $query = static::getContainer()->get(ListUsersQuery::class);
        $page1 = $query->execute(1);
        $page2 = $query->execute(2);

        self::assertCount(50, $page1['users']);
        self::assertSame(55, $page1['total']);
        self::assertSame(2, $page1['totalPages']);
        self::assertCount(5, $page2['users']);
    }
}
