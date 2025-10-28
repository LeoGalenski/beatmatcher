<?php
// src/Controller/ReviewController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

final class ReviewController extends AbstractController
{
    #[Route('/events/{id<\\d+>}/review', name: 'review_new', methods: ['GET','POST'])]
    public function review(int $id): Response
    {
        return $this->render('review/new.html.twig', ['eventId' => $id]);
    }
}
