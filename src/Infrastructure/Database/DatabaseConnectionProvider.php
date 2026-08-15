<?php

declare(strict_types=1);

namespace App\Infrastructure\Database;

use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class DatabaseConnectionProvider
{
    private ?Connection $connection = null;

    public function __construct(
        #[Autowire('%env(resolve:DATABASE_URL)%')]
        private readonly string $databaseUrl,
    ) {
    }

    public function getConnection(): Connection
    {
        if ($this->connection === null) {
            $this->connection = (new ConnectionFactory($this->databaseUrl))->create();
        }

        return $this->connection;
    }
}
