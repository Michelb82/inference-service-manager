<?php

declare(strict_types=1);

namespace App\Controllers;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class HealthController extends AbstractController
{
    #[Route('/health.json', name: 'health', methods: ['GET'])]
    public function health(Connection $connection): JsonResponse
    {
        try {
            $connection->executeQuery('SELECT 1');

            return new JsonResponse(['status' => 'ok', 'database' => 'available']);
        } catch (\Throwable) {
            return new JsonResponse(['status' => 'error', 'database' => 'unavailable'], 503);
        }
    }
}
