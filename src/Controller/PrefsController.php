<?php
// src/Controller/PrefsController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

final class PrefsController extends AbstractController
{
    #[Route('/prefs/save', name: 'prefs_save', methods: ['POST'])]
    public function save(): Response
    {
        return new Response('ok');
    }

    #[Route('/prefs/location', name: 'prefs_location', methods: ['POST'])]
    public function location(): Response
    {
        return new Response('ok');
    }
}
