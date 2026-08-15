<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Tests\DatabaseKernelTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class CreateAdminCommandTest extends DatabaseKernelTestCase
{
    public function testCreateAdminCommandCreatesUser(): void
    {
        $kernel = self::$kernel;
        self::assertNotNull($kernel);

        $application = new Application($kernel);
        $command = $application->find('ism:user:create-admin');
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([
            '--username' => 'admin',
            '--password' => 'secret123',
            '--email' => 'admin@test.local',
            '--first-name' => 'Admin',
            '--last-name' => 'User',
        ]);

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('Admin user created', $tester->getDisplay());
    }
}
