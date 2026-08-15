<?php

declare(strict_types=1);

namespace App\Tests;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\HttpKernel\KernelInterface;

trait DatabaseMigrationTrait
{
    private static bool $migrated = false;

    protected function migrateDatabase(KernelInterface $kernel): void
    {
        if (!self::$migrated) {
            $application = new Application($kernel);
            $application->setAutoExit(false);
            $application->run(new ArrayInput([
                'command' => 'doctrine:migrations:migrate',
                '--no-interaction' => true,
            ]), new NullOutput());

            self::$migrated = true;
        }

        /** @var Connection $connection */
        $connection = $kernel->getContainer()->get(Connection::class);
        $connection->executeStatement('TRUNCATE TABLE customer, identity CASCADE');
    }
}
