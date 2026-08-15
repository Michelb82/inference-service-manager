<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use Symfony\Component\Uid\Uuid;

final readonly class IdentityId
{
    private function __construct(private string $value)
    {
    }

    public static function generate(): self
    {
        return new self(Uuid::v4()->toRfc4122());
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function toString(): string
    {
        return $this->value;
    }
}
