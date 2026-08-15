<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Application\User\AdminResetPasswordHandler;
use App\Application\User\CreateUserHandler;
use App\Application\User\DeleteUserHandler;
use App\Application\User\ListUsersQuery;
use App\Application\User\UpdateUserHandler;
use App\Domain\Identity\IdentityId;
use App\Domain\Identity\IdentityRepositoryInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/users')]
final class UserAdminController extends AbstractController
{
    #[Route('', name: 'admin_users_index', methods: ['GET'])]
    public function index(Request $request, ListUsersQuery $query): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $result = $query->execute($page);

        return $this->render('admin/users/index.html.twig', $result);
    }

    #[Route('/new', name: 'admin_users_new', methods: ['GET', 'POST'])]
    public function create(Request $request, CreateUserHandler $handler): Response
    {
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('user_form', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $username = trim((string) $request->request->get('username'));
            $password = (string) $request->request->get('password');
            $passwordRepeat = (string) $request->request->get('password_repeat');

            if ($username === '') {
                $this->addFlash('error', 'Username is required.');

                return $this->redirectToRoute('admin_users_new');
            }

            if ($password !== '' && $password !== $passwordRepeat) {
                $this->addFlash('error', 'Passwords do not match.');

                return $this->redirectToRoute('admin_users_new');
            }

            try {
                $handler->handle(
                    $username,
                    $password !== '' ? $password : null,
                    $this->nullableString($request, 'email'),
                    $this->nullableString($request, 'first_name'),
                    $this->nullableString($request, 'last_name'),
                );
            } catch (\InvalidArgumentException $e) {
                $this->addFlash('error', $e->getMessage());

                return $this->redirectToRoute('admin_users_new');
            }

            $this->addFlash('success', 'User created.');

            return $this->redirectToRoute('admin_users_index');
        }

        return $this->render('admin/users/form.html.twig', ['user' => null, 'isCreate' => true]);
    }

    #[Route('/{id}/edit', name: 'admin_users_edit', methods: ['GET', 'POST'])]
    public function edit(
        string $id,
        Request $request,
        IdentityRepositoryInterface $identityRepository,
        UpdateUserHandler $updateHandler,
        AdminResetPasswordHandler $resetHandler,
    ): Response {
        $identityId = IdentityId::fromString($id);
        $identity = $identityRepository->findById($identityId);

        if ($identity === null) {
            throw $this->createNotFoundException('User not found.');
        }

        $userRow = null;
        foreach ($identityRepository->listWithCustomers(1000, 0) as $row) {
            if ($row['identity_id'] === $id) {
                $userRow = $row;
                break;
            }
        }

        if ($request->isMethod('POST')) {
            $action = (string) $request->request->get('action', 'update');

            if ($action === 'reset_password') {
                if (!$this->isCsrfTokenValid('admin_reset_password', (string) $request->request->get('_token'))) {
                    throw $this->createAccessDeniedException('Invalid CSRF token.');
                }

                $password = (string) $request->request->get('new_password');
                $passwordRepeat = (string) $request->request->get('new_password_repeat');

                if ($password === '' || $password !== $passwordRepeat) {
                    $this->addFlash('error', 'Passwords must match and not be empty.');

                    return $this->redirectToRoute('admin_users_edit', ['id' => $id]);
                }

                $resetHandler->handle($identityId, $password);
                $this->addFlash('success', 'Password reset.');

                return $this->redirectToRoute('admin_users_edit', ['id' => $id]);
            }

            if (!$this->isCsrfTokenValid('user_form', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Invalid CSRF token.');
            }

            $password = (string) $request->request->get('password');

            try {
                $updateHandler->handle(
                    $identityId,
                    $this->nullableString($request, 'email'),
                    $this->nullableString($request, 'first_name'),
                    $this->nullableString($request, 'last_name'),
                    $password !== '' ? $password : null,
                );
            } catch (\InvalidArgumentException $e) {
                $this->addFlash('error', $e->getMessage());

                return $this->redirectToRoute('admin_users_edit', ['id' => $id]);
            }

            $this->addFlash('success', 'User updated.');

            return $this->redirectToRoute('admin_users_index');
        }

        return $this->render('admin/users/form.html.twig', [
            'user' => $userRow ?? [
                'identity_id' => $identity->id()->toString(),
                'username' => $identity->username(),
                'email' => $identity->email(),
                'first_name' => null,
                'last_name' => null,
            ],
            'isCreate' => false,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_users_delete', methods: ['POST'])]
    public function delete(string $id, Request $request, DeleteUserHandler $handler): Response
    {
        if (!$this->isCsrfTokenValid('delete_user_' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $handler->handle(IdentityId::fromString($id));
        $this->addFlash('success', 'User deleted.');

        return $this->redirectToRoute('admin_users_index');
    }

    private function nullableString(Request $request, string $key): ?string
    {
        $value = trim((string) $request->request->get($key));

        return $value === '' ? null : $value;
    }
}
