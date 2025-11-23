<?php
// src/Controller/EventController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Event;
use App\Form\EventType;
use App\Repository\EventRepository;

final class EventController extends AbstractController
{
    #[Route('/events', name: 'event_index', methods: ['GET'])]
    public function index(EventRepository $events): Response
    {
        return $this->render('event/list.html.twig', [
            'events' => $events->findUpcoming(),
        ]);
    }

    #[Route('/events/{id<\\d+>}', name: 'event_show', methods: ['GET'])]
    public function show(Event $event): Response
    {
        return $this->render('event/show.html.twig', [
            'event' => $event,
        ]);
    }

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

            return $this->redirectToRoute('event_show', ['id' => $event->getId()]);
        }

        return $this->render('event/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/events', name: 'event_create', methods: ['POST'])]
    public function create(): Response
    {
        // … persist puis PRG
        return $this->redirectToRoute('event_index');
    }

    #[Route('/events/{id<\\d+>}/edit', name: 'event_edit', methods: ['GET','POST'])]
    public function edit(int $id): Response
    {
        return $this->render('event/edit.html.twig', ['id' => $id]);
    }

    #[Route('/events/{id<\\d+>}/cancel', name: 'event_cancel', methods: ['POST'])]
    public function cancel(int $id): Response
    {
        // … annuler puis PRG
        return $this->redirectToRoute('event_show', ['id' => $id]);
    }
}
