<?php

declare(strict_types=1);

namespace App\Infrastructure\Telemetry;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::REQUEST, priority: 1024)]
final class OpenTelemetryRequestSubscriber
{
    public function __construct(private OpenTelemetryBootstrap $bootstrap)
    {
    }

    public function __invoke(RequestEvent $event): void
    {
        if ($event->isMainRequest()) {
            $this->bootstrap->initialize();
        }
    }
}
