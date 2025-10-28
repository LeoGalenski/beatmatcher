<?php
// src/Controller/DjController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

final class DjController extends AbstractController
{
    #[Route('/djs', name: 'dj_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('dj/index.html.twig');
    }

    #[Route('/djs/{slug}', name: 'dj_show', methods: ['GET'])]
    public function show(string $slug): Response
    {
        return $this->render('dj/show.html.twig', ['slug' => $slug]);
    }

    #[Route('/dj/profile', name: 'dj_profile_edit', methods: ['GET','POST'])]
    public function editProfile(): Response
    {
        return $this->render('dj/profile_edit.html.twig');
    }
}
