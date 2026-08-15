<?php

declare(strict_types=1);

namespace App\Infrastructure\Telemetry;

use Psr\Log\LoggerInterface;

final class OpenTelemetryBootstrap
{
    private bool $initialized = false;

    public function __construct(
        private LoggerInterface $logger,
        private bool $enabled,
        private string $appEnv,
    ) {
    }

    public function initialize(): void
    {
        if ($this->initialized) {
            return;
        }

        $this->initialized = true;

        if (!$this->isEnabled()) {
            return;
        }

        $this->logger->info('OpenTelemetry bootstrap enabled', [
            'app_env' => $this->appEnv,
            'opentel' => $this->enabled,
        ]);
    }

    public function isEnabled(): bool
    {
        return $this->enabled || $this->appEnv !== 'dev';
    }
}
