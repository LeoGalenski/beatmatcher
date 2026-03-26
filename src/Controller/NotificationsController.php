<?php
// src/Controller/NotificationsController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\User;
use App\Repository\EventRequestRepository;

// Contrôleur des notifications
final class NotificationsController extends AbstractController
{
    // Page des notifications
    #[Route('/notifications', name: 'notifications', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]

    public function home(EventRequestRepository $requests): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $djProfile = $user->getDjProfile();

        // Candidatures DJ reçues sur mes évènements
        $pendingApplications = $requests->findPendingApplicationsForOrganizer($user);

        // Invitations reçues sur mon profil DJ
        $pendingInvitations = $djProfile ? $requests->findPendingInvitationsForDjProfile($djProfile) : [];

        return $this->render('request/notifications.twig', [
            'pendingApplications' => $pendingApplications,
            'pendingInvitations' => $pendingInvitations,
        ]);
    }

}
