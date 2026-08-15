<?php

declare(strict_types=1);

namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class DatabaseWebTestCase extends WebTestCase
{
    use DatabaseMigrationTrait;

    protected function createMigratedClient(): KernelBrowser
    {
        $client = static::createClient();
        $kernel = static::$kernel;
        self::assertNotNull($kernel);
        $this->migrateDatabase($kernel);

        return $client;
    }
}
