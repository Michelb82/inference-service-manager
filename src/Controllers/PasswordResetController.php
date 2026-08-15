<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Application\User\CompletePasswordResetHandler;
use App\Application\User\RequestPasswordResetHandler;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PasswordResetController extends AbstractController
{
    #[Route('/reset-password', name: 'password_reset_request', methods: ['GET', 'POST'])]
    public function request(
        Request $request,
        RequestPasswordResetHandler $handler,
    ): Response {
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('password_reset_request', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $email = trim((string) $request->request->get('email'));
            if ($email !== '') {
                $handler->handle($email);
            }

            $this->addFlash('success', 'If an account exists for that email, a reset link has been sent.');

            return $this->redirectToRoute('password_reset_request');
        }

        return $this->render('security/reset_password_request.html.twig');
    }

    #[Route('/reset-password/confirm/{token}', name: 'password_reset_confirm', methods: ['GET', 'POST'])]
    public function confirm(
        string $token,
        Request $request,
        CompletePasswordResetHandler $handler,
    ): Response {
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('password_reset_confirm', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $password = (string) $request->request->get('password');
            $passwordRepeat = (string) $request->request->get('password_repeat');

            if ($password === '' || $password !== $passwordRepeat) {
                $this->addFlash('error', 'Passwords must match and not be empty.');

                return $this->redirectToRoute('password_reset_confirm', ['token' => $token]);
            }

            try {
                $handler->handle($token, $password);
            } catch (\InvalidArgumentException) {
                $this->addFlash('error', 'Invalid or expired reset token.');

                return $this->redirectToRoute('password_reset_request');
            }

            $this->addFlash('success', 'Password updated. You can now log in.');

            return $this->redirectToRoute('login');
        }

        return $this->render('security/reset_password_confirm.html.twig', ['token' => $token]);
    }
}
