<?php
// src/Controller/RequestController.php
namespace App\Controller;

use App\Entity\EventRequest;
use App\Entity\DjProfile;
use App\Entity\Event;
use App\Entity\User;
use App\Form\EventRequestType;
use App\Repository\EventRepository;
use App\Repository\EventRequestRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Security\EventRequestVoter;

// Controller for Invitations / Applications
final class RequestController extends AbstractController
{
    // Inviting a DJ to an event (Organizer -> DJ)
    #[Route('/djs/{id<\\d+>}/propose', name: 'proposal_create', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]

    public function propose(
        DjProfile $djProfile,
        Request $request,
        EventRepository $events,
        EntityManagerInterface $em,
        EventRequestRepository $eventRequests
    ): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $proposal = new EventRequest();
        $form = $this->createForm(EventRequestType::class, $proposal);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $eventId = $request->request->get('event_id');

            // Selecting an event to propose
            if (!$eventId) {
                $this->addFlash('error', 'Sélectionne un évènement.');
            } else {
                $event = $events->find($eventId);
                if ($event === null || $event->getOrganizer() !== $user || !$event->isPubliclyAvailable()) {
                    throw $this->createAccessDeniedException();
                }

                $existingRequest = $eventRequests->findBlockingRequest(
                    $event,
                    $djProfile,
                    EventRequest::TYPE_PROPOSAL
                );

                if ($existingRequest !== null) {
                    $this->addFlash('info', 'Une demande existe déjà avec ce DJ pour cet événement.');

                    return $this->redirectToRoute('request_details', [
                        'id' => $existingRequest->getId(),
                    ]);
                }

                $proposal->setEvent($event);
                $proposal->setDjProfile($djProfile);
                $proposal->setType(EventRequest::TYPE_PROPOSAL);
                $proposal->setStatus(EventRequest::STATUS_PENDING);

                $em->persist($proposal);
                $em->flush();

                $this->addFlash('success', 'Invitation envoyée.');

                return $this->redirectToRoute('request_details', ['id' => $proposal->getId()]);
            }
        }

        $availableEvents = $events->findAvailableByOrganizer($user);
        $requestsByEvent = [];
        $hasSelectableEvent = false;

        foreach ($availableEvents as $event) {
            $existingRequest = $eventRequests->findBlockingRequest(
                $event,
                $djProfile,
                EventRequest::TYPE_PROPOSAL
            );

            $requestsByEvent[$event->getId()] = $existingRequest;

            if ($existingRequest === null) {
                $hasSelectableEvent = true;
            }
        }

        return $this->render('request/invite_form.html.twig', [
            'djId' => $djProfile->getId(),
            'events' => $availableEvents,
            'requestsByEvent' => $requestsByEvent,
            'hasSelectableEvent' => $hasSelectableEvent,
            'form' => $form->createView(),
        ]);
    }

    // Propose an event (DJ -> Organizer)
    #[Route('/events/{id<\\d+>}/apply', name: 'request_apply', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]

    public function apply(
        Event $event,
        Request $request,
        EntityManagerInterface $em,
        EventRequestRepository $eventRequests
    ): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $djProfile = $user->getDjProfile();

        if (!$djProfile || $event->getOrganizer() === $user) {
            throw $this->createAccessDeniedException();
        }

        if (!$event->isPubliclyAvailable()) {
            throw $this->createNotFoundException();
        }

        $existingRequest = $eventRequests->findBlockingRequest(
            $event,
            $djProfile,
            EventRequest::TYPE_APPLICATION
        );

        if ($existingRequest !== null) {
            $this->addFlash('info', 'Une demande existe déjà pour cet événement.');

            return $this->redirectToRoute('request_details', [
                'id' => $existingRequest->getId(),
            ]);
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

            return $this->redirectToRoute('request_details', ['id' => $application->getId()]);
        }

        return $this->render('request/application_form.html.twig', [
            'event' => $event,
            'form' => $form->createView(),
        ]);
    }

    // Show request details
    #[Route('/request/{id<\\d+>}', name : 'request_details', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]

    public function showRequest(EventRequest $request): Response
    {        
        // Security check
        $this->denyAccessUnlessGranted(EventRequestVoter::VIEW, $request);


        return $this->render('request/request_details.twig', [
            'request' => $request,
        ]);
            
    }


    // Annuler sa propre demande en attente, sans supprimer son historique.
    #[Route('/requests/{id<\\d+>}/cancel', name: 'request_cancel', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function cancel(EventRequest $eventRequest, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted(EventRequestVoter::CANCEL, $eventRequest);

        if (!$this->isCsrfTokenValid('cancel_request_' . $eventRequest->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $eventRequest->setStatus(EventRequest::STATUS_CANCELLED);
        $em->flush();
        $this->addFlash('success', 'Demande annulée.');

        return $this->redirectToRoute('request_details', ['id' => $eventRequest->getId()]);
    }

    // Accept an invite/application
    #[Route('/requests/{id<\\d+>}/accept', name: 'request_accept', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]

    public function accept(
        EventRequest $eventRequest,
        Request $request,
        EntityManagerInterface $em,
        EventRequestRepository $eventRequests
    ): Response
    {
        // Security check
        $this->denyAccessUnlessGranted(EventRequestVoter::RESPOND, $eventRequest);

        if (!$this->isCsrfTokenValid('respond_request_' . $eventRequest->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $event = $eventRequest->getEvent();
        if (!$event->isPubliclyAvailable()) {
            throw $this->createAccessDeniedException('Cet évènement n’est plus disponible.');
        }

        $event->book($eventRequest->getDjProfile());

        $eventRequest->setStatus(EventRequest::STATUS_ACCEPTED);

        foreach ($eventRequests->findBy(['event' => $event, 'status' => EventRequest::STATUS_PENDING]) as $pendingRequest) {
            if ($pendingRequest !== $eventRequest) {
                $pendingRequest->setStatus(EventRequest::STATUS_REFUSED);
            }
        }

        $em->flush();

        $this->addFlash('success', 'Demande acceptée.');

        return $this->redirectToRoute('account_dashboard');
    }


    // Refuse an invite/application
    #[Route('/requests/{id<\\d+>}/refuse', name: 'request_refuse', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function refuse(EventRequest $eventRequest, Request $request, EntityManagerInterface $em): Response
    {
        // Security check
        $this->denyAccessUnlessGranted(EventRequestVoter::RESPOND, $eventRequest);

        if (!$this->isCsrfTokenValid('respond_request_' . $eventRequest->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $eventRequest->setStatus(EventRequest::STATUS_REFUSED);
        $em->flush();

        $this->addFlash('success', 'Demande refusée.');

        return $this->redirectToRoute('account_dashboard');
    }
}
