<?php

declare(strict_types=1);

namespace App\Domain\Customer;

use App\Domain\Identity\IdentityId;

final class Customer
{
    public function __construct(
        private CustomerId $id,
        private IdentityId $identityId,
        private ?string $firstName,
        private ?string $lastName,
        private ?\DateTimeImmutable $createdAt = null,
        private ?\DateTimeImmutable $updatedAt = null,
    ) {
    }

    public function id(): CustomerId
    {
        return $this->id;
    }

    public function identityId(): IdentityId
    {
        return $this->identityId;
    }

    public function firstName(): ?string
    {
        return $this->firstName;
    }

    public function lastName(): ?string
    {
        return $this->lastName;
    }

    public function createdAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function updatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function displayName(string $usernameFallback): string
    {
        if ($this->firstName !== null || $this->lastName !== null) {
            return trim(($this->firstName ?? '') . ' ' . ($this->lastName ?? ''));
        }

        return $usernameFallback;
    }

    public function withNames(?string $firstName, ?string $lastName): self
    {
        return new self(
            $this->id,
            $this->identityId,
            $firstName,
            $lastName,
            $this->createdAt,
            $this->updatedAt,
        );
    }
}
