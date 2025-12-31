<?php
// src/Controller/RequestController.php
namespace App\Controller;

use App\Repository\EventRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractControluse Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class RequestController extends AbstractController
{
    #[Route('/djs/{id<\\d+>}/invite', name: 'invite', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function inviteForm(int $id, EventRepository $events): Response
    {
        $user = $this->getUser();

        return $this->render('request/invite.html.twig', [
            'djId' => $id,
            'events' => $events->findByOrganizer($user),
        ]);
    }

    #[Route('/djs/{id<\\d+>}/invite', name: 'invite_submit', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function inviteSubmit(int $id, Request $request, EventRepository $events): Response
    {
        $eventId = $request->request->get('event_id');
        if (!$eventId) {
            $this->addFlash('error', 'Sélectionne un évènement.');
            return $this->redirectToRoute('invite', ['id' => $id]);
        }

        $event = $events->find($eventId);
        if ($event === null || $event->getOrganizer() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        // TODO: créer la demande (EventRequest) pour ce DJ.
        $this->addFlash('success', 'Invitation envoyée.');

             return $this->redirectToRoute('event_details', ['id' => $event->getId()]);
    }

    #[Route('/events/{id<\\d+>}/invite', name: 'request_invite', methods: ['POST'])]
    public function invite(int $id): Response
    {
        // orga -> DJ (param dj_profile_id)
        return $this->redirectToRoute('event_details', ['id' => $id]);
    }

    #[Route('/events/{id<\\d+>}/apply', name: 'request_apply', methods: ['POST'])]
    public function apply(int $id): Response
    {
        // DJ -> orga
        return $this->redirectToRoute('event_details', ['id' => $id]);
'id' => $id]);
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
