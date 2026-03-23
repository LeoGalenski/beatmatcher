<?php
// src/Controller/RequestController.php
namespace App\Controller;

use App\Entity\EventRequest;
use App\Entity\DjProfile;
use App\Form\EventRequestType;
use App\Repository\EventRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// Contrôleur Requêtes
final class RequestController extends AbstractController
{
    // Inviter un DJ (Organisateur -> DJ)
    #[Route('/djs/{id<\\d+>}/invite', name: 'invite', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]

    public function invite(DjProfile $djProfile, Request $request, EventRepository $events, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        $eventRequest = new EventRequest();
        $form = $this->createForm(EventRequestType::class, $eventRequest);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $eventId = $request->request->get('event_id');

            // Sélectionner un évènement à proposer
            if (!$eventId) {
                $this->addFlash('error', 'Sélectionne un évènement.');
            } else {
                $event = $events->find($eventId);
                if ($event === null || $event->getOrganizer() !== $user) {
                    throw $this->createAccessDeniedException();
                }

                $eventRequest->setEvent($event);
                $eventRequest->setDjProfile($djProfile);
                $eventRequest->setDirection('organizer_to_dj');
                $eventRequest->setStatus('pending');

                $em->persist($eventRequest);
                $em->flush();

                $this->addFlash('success', 'Invitation envoyée.');

                return $this->redirectToRoute('event_details', ['id' => $event->getId()]);
            }
        }

        return $this->render('request/invite.html.twig', [
            'djId' => $djProfile->getId(),
            'events' => $events->findByOrganizer($user),
            'form' => $form->createView(),
        ]);
    }

    // Envoyer une demande (DJ -> Organisateur)
    #[Route('/events/{id<\\d+>}/apply', name: 'request_apply', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]

    public function apply(int $id): Response
    {
        return $this->redirectToRoute('event_details', ['id' => $id]);
    }

    // Accepter une demande (DJ & Organisateur)
    #[Route('/requests/{id<\\d+>}/accept', name: 'request_accept', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]

    public function accept(int $id): Response
    {
        return $this->redirectToRoute('account_dashboard');
    }

    // Refuser une demande (DJ & Organisateur)
    #[Route('/requests/{id<\\d+>}/refuse', name: 'request_refuse', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function refuse(int $id): Response
    {
        return $this->redirectToRoute('account_dashboard');
    }
}
