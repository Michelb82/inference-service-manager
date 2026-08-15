<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Tests\DatabaseWebTestCase;

final class HealthControllerTest extends DatabaseWebTestCase
{
    public function testHealthReturnsOkWhenDatabaseAvailable(): void
    {
        $client = $this->createMigratedClient();
        $client->request('GET', '/health.json');

        self::assertResponseIsSuccessful();
        $content = $client->getResponse()->getContent();
        self::assertIsString($content);
        $data = json_decode($content, true);
        self::assertSame('ok', $data['status']);
        self::assertSame('available', $data['database']);
    }
}
