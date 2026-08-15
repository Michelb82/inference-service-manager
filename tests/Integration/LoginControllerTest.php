<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Application\User\CreateUserHandler;
use App\Tests\DatabaseWebTestCase;

final class LoginControllerTest extends DatabaseWebTestCase
{
    public function testLoginRejectedForIdentityWithoutPassword(): void
    {
        $client = $this->createMigratedClient();

        /** @var CreateUserHandler $createHandler */
        $createHandler = static::getContainer()->get(CreateUserHandler::class);
        $createHandler->handle('iamuser', null, null, null, null);

        $client->request('GET', '/login');
        self::assertResponseIsSuccessful();

        $csrf = $client->getCrawler()->filter('input[name="_csrf_token"]')->attr('value');
        $client->request('POST', '/login', [
            '_username' => 'iamuser',
            '_password' => 'anything',
            '_csrf_token' => $csrf,
        ]);

        self::assertResponseRedirects('/login');
        $client->followRedirect();
        self::assertSelectorExists('.alert-danger');
    }

    public function testLoginSucceedsWithLocalCredentials(): void
    {
        $client = $this->createMigratedClient();

        /** @var CreateUserHandler $createHandler */
        $createHandler = static::getContainer()->get(CreateUserHandler::class);
        $createHandler->handle('localuser', 'secret123', 'local@test.local', 'Local', 'User', ['ROLE_ADMIN']);

        $crawler = $client->request('GET', '/login');
        $csrf = $crawler->filter('input[name="_csrf_token"]')->attr('value');

        $client->request('POST', '/login', [
            '_username' => 'localuser',
            '_password' => 'secret123',
            '_csrf_token' => $csrf,
        ]);

        self::assertResponseRedirects('/admin/users');
    }
}
