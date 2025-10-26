<?php
// src/Controller/NotificationsController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

final class NotificationsController extends AbstractController
{
    #[Route('/notifications', name: 'notifications', methods: ['GET'])]
    public function list(): Response
    {
        return $this->render('notifications/index.html.twig');
    }

    #[Route('/notifications/mark-all-read', name: 'notifications_mark_all', methods: ['POST'])]
    public function markAll(): Response
    {
        return new Response('ok');
    }
}
