<?php
// src/Controller/EventController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

final class EventController extends AbstractController
{
    #[Route('/events', name: 'event_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('event/index.html.twig');
    }

    #[Route('/events/{id<\\d+>}', name: 'event_show', methods: ['GET'])]
    public function show(int $id): Response
    {
        return $this->render('event/show.html.twig', ['id' => $id]);
    }

    #[Route('/events/new', name: 'event_new', methods: ['GET'])]
    public function new(): Response
    {
        return $this->render('event/new.html.twig');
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
