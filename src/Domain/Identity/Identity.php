<?php

declare(strict_types=1);

namespace App\Domain\Identity;

final class Identity
{
    /**
     * @param list<string> $roles
     */
    public function __construct(
        private IdentityId $id,
        private string $username,
        private ?string $passwordHash,
        private ?string $email,
        private array $roles,
        private ?string $resetTokenHash = null,
        private ?\DateTimeImmutable $resetTokenExpiresAt = null,
        private ?\DateTimeImmutable $createdAt = null,
        private ?\DateTimeImmutable $updatedAt = null,
    ) {
    }

    public function id(): IdentityId
    {
        return $this->id;
    }

    public function username(): string
    {
        return $this->username;
    }

    public function passwordHash(): ?string
    {
        return $this->passwordHash;
    }

    public function email(): ?string
    {
        return $this->email;
    }

    /**
     * @return list<string>
     */
    public function roles(): array
    {
        return $this->roles;
    }

    public function resetTokenHash(): ?string
    {
        return $this->resetTokenHash;
    }

    public function resetTokenExpiresAt(): ?\DateTimeImmutable
    {
        return $this->resetTokenExpiresAt;
    }

    public function createdAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function updatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function canLoginLocally(): bool
    {
        return $this->passwordHash !== null && $this->passwordHash !== '';
    }

    public function withPasswordHash(?string $passwordHash): self
    {
        return new self(
            $this->id,
            $this->username,
            $passwordHash,
            $this->email,
            $this->roles,
            $this->resetTokenHash,
            $this->resetTokenExpiresAt,
            $this->createdAt,
            $this->updatedAt,
        );
    }

    public function withEmail(?string $email): self
    {
        return new self(
            $this->id,
            $this->username,
            $this->passwordHash,
            $email,
            $this->roles,
            $this->resetTokenHash,
            $this->resetTokenExpiresAt,
            $this->createdAt,
            $this->updatedAt,
        );
    }

    public function withResetToken(?string $resetTokenHash, ?\DateTimeImmutable $expiresAt): self
    {
        return new self(
            $this->id,
            $this->username,
            $this->passwordHash,
            $this->email,
            $this->roles,
            $resetTokenHash,
            $expiresAt,
            $this->createdAt,
            $this->updatedAt,
        );
    }
}
