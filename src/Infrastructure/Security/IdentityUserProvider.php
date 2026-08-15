<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Application\User\SecurityUser;
use App\Domain\Identity\IdentityRepositoryInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/** @implements UserProviderInterface<SecurityUser> */
final class IdentityUserProvider implements UserProviderInterface
{
    public function __construct(private IdentityRepositoryInterface $identityRepository)
    {
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $identity = $this->identityRepository->findByUsername($identifier);

        if ($identity === null) {
            throw new UserNotFoundException(sprintf('User "%s" not found.', $identifier));
        }

        if (!$identity->canLoginLocally()) {
            throw new CustomUserMessageAuthenticationException(
                'This account cannot authenticate locally. Use IaM or contact an administrator.',
            );
        }

        return new SecurityUser(
            $identity->username(),
            $identity->passwordHash(),
            $identity->roles(),
        );
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof SecurityUser) {
            throw new \InvalidArgumentException(sprintf('Invalid user class "%s".', $user::class));
        }

        return $this->loadUserByIdentifier($user->getUserIdentifier());
    }

    public function supportsClass(string $class): bool
    {
        return $class === SecurityUser::class || is_subclass_of($class, SecurityUser::class);
    }
}
