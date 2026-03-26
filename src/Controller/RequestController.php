<?php
// src/Controller/RequestController.php
namespace App\Controller;

use App\Entity\EventRequest;
use App\Entity\DjProfile;
use App\Entity\Event;
use App\Entity\User;
use App\Form\EventRequestType;
use App\Repository\EventRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// Contrôleur invitations / candidatures
final class RequestController extends AbstractController
{
    // Inviter un DJ (Organisateur -> DJ)
    #[Route('/djs/{id<\\d+>}/invite', name: 'invite', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]

    public function invite(DjProfile $djProfile, Request $request, EventRepository $events, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        $invitation = new EventRequest();
        $form = $this->createForm(EventRequestType::class, $invitation);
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

                $invitation->setEvent($event);
                $invitation->setDjProfile($djProfile);
                $invitation->setType(EventRequest::TYPE_INVITATION);
                $invitation->setStatus(EventRequest::STATUS_PENDING);

                $em->persist($invitation);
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

    // Candidater à un évènement (DJ -> Organisateur)
    #[Route('/events/{id<\\d+>}/apply', name: 'request_apply', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]

    public function apply(Event $event, Request $request, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $djProfile = $user->getDjProfile();
        
        if (!$djProfile) {
            throw $this->createAccessDeniedException();
        }
        $application = new EventRequest();
        $form = $this->createForm(EventRequestType::class, $application);
        $form->handleRequest($request);
        
        if ($form->isSubmitted() && $form->isValid()) {
            $application->setEvent($event);
            $application->setDjProfile($djProfile);
            $application->setType(EventRequest::TYPE_APPLICATION);
            $application->setStatus(EventRequest::STATUS_PENDING);
            
            $em->persist($application);
            $em->flush();

            $this->addFlash('success', 'Demande envoyée.');

            return $this->redirectToRoute('event_details', ['id' => $event->getId()]);
        }
        
        return $this->render('request/apply.html.twig', [
            'event' => $event,
            'form' => $form->createView(),
        ]);
    }

    // Accepter une invitation ou une candidature
    #[Route('/requests/{id<\\d+>}/accept', name: 'request_accept', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]

    public function accept(int $id): Response
    {
        return $this->redirectToRoute('account_dashboard');
    }

    // Refuser une invitation ou une candidature
    #[Route('/requests/{id<\\d+>}/refuse', name: 'request_refuse', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function refuse(int $id): Response
    {
        return $this->redirectToRoute('account_dashboard');
    }
}
