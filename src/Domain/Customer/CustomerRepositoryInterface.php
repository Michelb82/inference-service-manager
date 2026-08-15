<?php

declare(strict_types=1);

namespace App\Domain\Customer;

use App\Domain\Identity\IdentityId;

interface CustomerRepositoryInterface
{
    public function save(Customer $customer): void;

    public function findById(CustomerId $id): ?Customer;

    public function findByIdentityId(IdentityId $identityId): ?Customer;

    public function deleteByIdentityId(IdentityId $identityId): void;
}
