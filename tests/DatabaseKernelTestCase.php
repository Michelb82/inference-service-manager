<?php

declare(strict_types=1);

namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

abstract class DatabaseKernelTestCase extends KernelTestCase
{
    use DatabaseMigrationTrait;

    protected function setUp(): void
    {
        parent::setUp();
        self::bootKernel();
        $kernel = self::$kernel;
        self::assertNotNull($kernel);
        $this->migrateDatabase($kernel);
    }
}
