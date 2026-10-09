<?php
// src/Controller/EventController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Event;
use App\Entity\EventRequest;
use App\Entity\User;
use App\Form\EventType;
use App\Form\SearchEventType;
use App\Repository\EventRepository;
use App\Repository\EventRequestRepository;
use App\Service\AnalyticsTracker;

// Contrôleur pour Events
final class EventController extends AbstractController
{
    // Page des events
    #[Route('/events', name: 'events', methods: ['GET'])]

    public function index(EventRepository $events, Request $request, AnalyticsTracker $analytics): Response
    {
        $searchEvent = $this->createForm(SearchEventType::class);
        $searchEvent->handleRequest($request);

        $eventList = $events->findPubliclyAvailable();

        if ($searchEvent->isSubmitted() && $searchEvent->isValid()) {
            $filters = $searchEvent->getData();
            $eventList = $events->searchEvents($filters);

            $analytics->trackSearch(
                target: 'event',
                filters: $filters,
                resultCount: count($eventList),
                userId: $this->getUser() instanceof User ? $this->getUser()->getId() : null,
            );
        }

        return $this->render('event/list.html.twig', [
            'events' => $eventList,
            'form' => $searchEvent->createView(),
            'filtersActive' => $searchEvent->isSubmitted(),
        ]);
    }


    // Détails d'un Event
    #[Route('/events/{id<\\d+>}', name: 'event_details', methods: ['GET'])]

    public function show(Event $event, EventRequestRepository $eventRequests): Response
    {
        if (!$event->isPubliclyAvailable() && !$this->canViewPrivateEvent($event)) {
            throw $this->createNotFoundException();
        }

        $existingRequest = null;
        $user = $this->getUser();

        if ($user instanceof User && $user->getDjProfile() !== null) {
            $existingRequest = $eventRequests->findBlockingRequest(
                $event,
                $user->getDjProfile(),
                EventRequest::TYPE_APPLICATION
            );
        }

        return $this->render('event/details.html.twig', [
            'event' => $event,
            'existingRequest' => $existingRequest,
        ]);
    }

    // Créer un event
    #[Route('/events/new', name: 'event_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]

    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $event = new Event();
        $event->setOrganizer($this->getUser());
        $form = $this->createForm(EventType::class, $event);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($event);
            $em->flush();
            $this->addFlash('success', 'Évènement créé');
            return $this->redirectToRoute('event_details', ['id' => $event->getId()]);
        }

        return $this->render('event/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    // Modifier un event
    #[Route('/events/{id<\\d+>}/edit', name: 'event_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]

    public function edit(Event $event, Request $request, EntityManagerInterface $em): Response
    {
        // Vérifier que user est l'organisateur
        if ($event->getOrganizer() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if ($event->isOver() || $event->isBooked()) {
            throw $this->createAccessDeniedException('Un évènement réservé ou terminé est uniquement consultable.');
        }

        $form = $this->createForm(EventType::class, $event);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Évènement mis à jour');
            return $this->redirectToRoute('event_details', ['id' => $event->getId()]);
        }

        return $this->render('event/edit.html.twig', [
            'form' => $form->createView(),
            'event' => $event,
        ]);
    }

    #[Route('/events/{id<\\d+>}/visibility', name: 'event_toggle_visibility', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function toggleVisibility(Event $event, Request $request, EntityManagerInterface $em): Response
    {
        if ($event->getOrganizer() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        $submittedToken = $request->request->getString('_token');
        if (!$this->isCsrfTokenValid('visibility_event_' . $event->getId(), $submittedToken)) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        if ($event->isOver() || $event->isBooked()) {
            throw $this->createAccessDeniedException('La visibilité de cet évènement ne peut plus être modifiée.');
        }

        if ($event->isHidden()) {
            $event->publish();
            $message = 'L’évènement est maintenant visible.';
        } else {
            $event->hide();
            $message = 'L’évènement est maintenant masqué.';
        }

        $em->flush();
        $this->addFlash('success', $message);

        return $this->redirectToRoute('my_events');
    }

    // Supprimer un event
    #[Route('/events/{id<\\d+>}/delete', name: 'event_delete', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]

    public function delete(Event $event, Request $request, EntityManagerInterface $em): Response
    {
        // Vérifier que user est l'organisateur
        if ($event->getOrganizer() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        // Vérifier le token CSRF avant suppression
        $submittedToken = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('delete_event_' . $event->getId(), $submittedToken)) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $em->remove($event);
        $em->flush();
        $this->addFlash('success', 'Évènement supprimé.');
        return $this->redirectToRoute('my_events');
    }

    private function canViewPrivateEvent(Event $event): bool
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return false;
        }

        return $event->getOrganizer() === $user
            || $event->getDjProfile()?->getUser() === $user;
    }
}
