<?php
// src/Controller/AccountController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Doctrine\ORM\EntityManagerInterface;
use App\Form\UserType;
use App\Repository\EventRepository;
use App\Entity\User;

// Contrôleur du compte utilisateur
final class AccountController extends AbstractController
{
    // Afficher le compte de l'utilisateur
    #[Route('/account', name: 'account_dashboard', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function dashboard(EventRepository $events): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        return $this->render('account/dashboard.html.twig', [
            'user' => $user,
            'events' => $events->findByOrganizer($user),
            'djProfile' => $user->getDjProfile(),
        ]);
    }

    // Modifier les informations du compte
    #[Route('/account/edit', name: 'account_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function edit(Request $request, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $form = $this->createForm(UserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Profil mis à jour.');
            return $this->redirectToRoute('account_dashboard');
        }

        return $this->render('account/edit.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
