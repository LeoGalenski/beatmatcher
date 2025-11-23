<?php
// src/Controller/AccountController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

final class AccountController extends AbstractController
{
    #[Route('/account', name: 'account_dashboard', methods: ['GET'])]
    public function dashboard(): Response
    {
        return $this->render('account/dashboard.html.twig');
    }

    #[Route('/account/edit', name: 'account_edit', methods: ['GET','POST'])]
    public function edit(): Response
    {
        return $this->render('account/edit.html.twig');
    }
}
