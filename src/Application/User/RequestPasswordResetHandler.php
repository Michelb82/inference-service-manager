<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Domain\Identity\IdentityId;
use App\Domain\Identity\IdentityRepositoryInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

final class RequestPasswordResetHandler
{
    public function __construct(
        private IdentityRepositoryInterface $identityRepository,
        private MailerInterface $mailer,
        private Environment $twig,
        private UrlGeneratorInterface $urlGenerator,
        private LoggerInterface $logger,
    ) {
    }

    public function handle(string $email): void
    {
        try {
            $identity = $this->identityRepository->findByEmail($email);
            if ($identity === null || !$identity->canLoginLocally()) {
                return;
            }

            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $expiresAt = new \DateTimeImmutable('+1 hour');

            $updated = $identity->withResetToken($tokenHash, $expiresAt);
            $this->identityRepository->save($updated);

            $resetUrl = $this->urlGenerator->generate(
                'password_reset_confirm',
                ['token' => $token],
                UrlGeneratorInterface::ABSOLUTE_URL,
            );

            $html = $this->twig->render('email/reset_password.html.twig', [
                'resetUrl' => $resetUrl,
                'username' => $identity->username(),
            ]);

            $message = (new Email())
                ->from('noreply@ism.local')
                ->to($email)
                ->subject('Password reset request')
                ->html($html);

            $this->mailer->send($message);
        } catch (\Throwable $e) {
            $this->logger->error('Failed to request password reset', ['exception' => $e, 'email' => $email]);
            throw $e;
        }
    }
}
