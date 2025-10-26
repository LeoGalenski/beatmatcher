<?php
// src/Controller/RequestController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

final class RequestController extends AbstractController
{
    #[Route('/events/{id<\\d+>}/invite', name: 'request_invite', methods: ['POST'])]
    public function invite(int $id): Response
    {
        // orga -> DJ (param dj_profile_id)
        return $this->redirectToRoute('event_show', ['id' => $id]);
    }

    #[Route('/events/{id<\\d+>}/apply', name: 'request_apply', methods: ['POST'])]
    public function apply(int $id): Response
    {
        // DJ -> orga
        return $this->redirectToRoute('event_show', ['id' => $id]);
    }

    #[Route('/requests/{id<\\d+>}/accept', name: 'request_accept', methods: ['POST'])]
    public function accept(int $id): Response
    {
        // … bilatéral -> event confirmed
        return $this->redirectToRoute('account_dashboard');
    }

    #[Route('/requests/{id<\\d+>}/refuse', name: 'request_refuse', methods: ['POST'])]
    public function refuse(int $id): Response
    {
        return $this->redirectToRoute('account_dashboard');
    }
}
