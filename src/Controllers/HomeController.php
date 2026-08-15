<?php

declare(strict_types=1);

namespace App\Controllers;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'home', methods: ['GET'])]
    public function home(): Response
    {
        if ($this->getUser() !== null) {
            return $this->redirectToRoute('admin_users_index');
        }

        return $this->redirectToRoute('login');
    }
}
