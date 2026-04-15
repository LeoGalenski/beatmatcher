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

// Contrôleur propositions / candidatures
final class RequestController extends AbstractController
{
    // Proposer un évènement à un DJ (Organisateur -> DJ)
    #[Route('/djs/{id<\\d+>}/propose', name: 'proposal_create', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]

    public function propose(DjProfile $djProfile, Request $request, EventRepository $events, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        $proposal = new EventRequest();
        $form = $this->createForm(EventRequestType::class, $proposal);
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

                $proposal->setEvent($event);
                $proposal->setDjProfile($djProfile);
                $proposal->setType(EventRequest::TYPE_PROPOSAL);
                $proposal->setStatus(EventRequest::STATUS_PENDING);

                $em->persist($proposal);
                $em->flush();

                $this->addFlash('success', 'Proposition envoyée.');

                return $this->redirectToRoute('event_details', ['id' => $event->getId()]);
            }
        }

        return $this->render('request/proposal_form.html.twig', [
            'djId' => $djProfile->getId(),
            'events' => $events->findByOrganizer($user),
            'form' => $form->createView(),
        ]);
    }

    // Se proposer à un évènement (DJ -> Organisateur)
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

        return $this->render('request/application_form.html.twig', [
            'event' => $event,
            'form' => $form->createView(),
        ]);
    }

    // Accepter une proposition ou une candidature
    #[Route('/requests/{id<\\d+>}/accept', name: 'request_accept', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]

    public function accept(EventRequest $eventRequest, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $isAllowed = $eventRequest->getType() === EventRequest::TYPE_PROPOSAL ?
            $eventRequest->getDjProfile()->getUser() === $user
            : $eventRequest->getEvent()->getOrganizer() === $user;

        if (!$isAllowed) {
            throw $this->createAccessDeniedException();
        }

        $eventRequest->setStatus(EventRequest::STATUS_ACCEPTED);
        $em->flush();

        $this->addFlash('success', 'Demande acceptée.');

        return $this->redirectToRoute('account_dashboard');
    }


    // Refuser une proposition ou une candidature
    #[Route('/requests/{id<\\d+>}/refuse', name: 'request_refuse', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function refuse(EventRequest $eventRequest, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $isAllowed = $eventRequest->getType() === EventRequest::TYPE_PROPOSAL ?
            $eventRequest->getDjProfile()->getUser() === $user
            : $eventRequest->getEvent()->getOrganizer() === $user;

        if (!$isAllowed) {
            throw $this->createAccessDeniedException();
        }

        $eventRequest->setStatus(EventRequest::STATUS_REFUSED);
        $em->flush();

        $this->addFlash('success', 'Demande refusée.');

        return $this->redirectToRoute('account_dashboard');
    }
}
