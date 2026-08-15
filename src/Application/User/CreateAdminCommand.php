<?php

declare(strict_types=1);

namespace App\Application\User;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'ism:user:create-admin', description: 'Create an admin identity and customer')]
final class CreateAdminCommand extends Command
{
    public function __construct(private CreateUserHandler $createUserHandler)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('username', null, InputOption::VALUE_REQUIRED, 'Admin username')
            ->addOption('password', null, InputOption::VALUE_REQUIRED, 'Admin password')
            ->addOption('email', null, InputOption::VALUE_REQUIRED, 'Admin email')
            ->addOption('first-name', null, InputOption::VALUE_OPTIONAL, 'First name')
            ->addOption('last-name', null, InputOption::VALUE_OPTIONAL, 'Last name');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $username = $input->getOption('username');
        $password = $input->getOption('password');
        $email = $input->getOption('email');

        if (!is_string($username) || $username === '') {
            $io->error('Username is required.');

            return Command::FAILURE;
        }

        if (!is_string($password) || $password === '') {
            $io->error('Password is required.');

            return Command::FAILURE;
        }

        if (!is_string($email) || $email === '') {
            $io->error('Email is required.');

            return Command::FAILURE;
        }

        $firstName = $input->getOption('first-name');
        $lastName = $input->getOption('last-name');

        $identityId = $this->createUserHandler->handle(
            $username,
            $password,
            $email,
            is_string($firstName) ? $firstName : null,
            is_string($lastName) ? $lastName : null,
            ['ROLE_ADMIN'],
        );

        $io->success(sprintf('Admin user created with identity id: %s', $identityId->toString()));

        return Command::SUCCESS;
    }
}
