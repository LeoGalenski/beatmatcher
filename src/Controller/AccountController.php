<?php
// src/Controller/AccountController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Doctrine\ORM\EntityManagerInterface;
use App\Form\UserType;
use App\Repository\EventRepository;
use App\Entity\User;
use App\Entity\EventRequest;
use App\Repository\EventRequestRepository;

// Contrôleur de l'espace utilisateur
final class AccountController extends AbstractController
{
    // Afficher le dashboard
    #[Route('/dashboard', name: 'account_dashboard', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function dashboard(EventRepository $events, EventRequestRepository $requests): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('account/dashboard.html.twig', [
            'events' => $events->findUpcomingByOrganizer($user),
            'proposals' => $requests->findActiveForOrganizer($user, EventRequest::TYPE_PROPOSAL),
            'applications' => $requests->findActiveForOrganizer($user, EventRequest::TYPE_APPLICATION),
        ]);
    }

    #[Route('/dashboard/dj', name: 'dj_dashboard', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function djDashboard(EventRequestRepository $requests): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $profile = $user->getDjProfile();

        return $this->render('account/dj/dashboard.html.twig', [
            'djProfile' => $profile,
            'applications' => $profile ? $requests->findActiveForDj($profile, EventRequest::TYPE_APPLICATION) : [],
            'proposals' => $profile ? $requests->findActiveForDj($profile, EventRequest::TYPE_PROPOSAL) : [],
        ]);
    }

    // Afficher le profil de l'organisateur
    #[Route('/dashboard/account', name: 'account', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function accountDetails(): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        return $this->render('account/profile.html.twig', [
            'user' => $user
        ]);
    }


    // Modifier le profil de l'organisateur
    #[Route('/dashboard/account/edit', name: 'account_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function accountEdit(Request $request, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $form = $this->createForm(UserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Profil mis à jour.');
            return $this->redirectToRoute('account');
        }

        return $this->render('account/edit.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    // Afficher le profil DJ de l'utilisateur
    #[Route('/account/dj/profile', name: 'my_dj_profile', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function djProfile(EventRepository $events): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $djProfile = $user->getDjProfile();

        return $this->render('account/dj/my-dj.html.twig', [
            'djProfile' => $djProfile,
            'events' => $djProfile ? $events->findByDjProfile($djProfile) : [],
        ]);
    }

    // Afficher les events de l'utilisateur
    #[Route('/account/my-events', name: 'my_events', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function myEvents(EventRepository $events): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        return $this->render('account/my-events.html.twig', [
            'events' => $events->findByOrganizer($user),
        ]);
    }

    // Afficher les propositions envoyées à un DJ par un organisateur
    #[Route('/account/my-proposals', name: 'sent_proposals', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function proposals(EventRequestRepository $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        return $this->render('account/my-proposals.html.twig', [
            'proposals' => $request->findProposalsForOrganizer($user),
        ]);
    }

    #[Route('/account/my-applications', name: 'received_applications', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function applications(EventRequestRepository $requests): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('account/my-applications.html.twig', [
            'applications' => $requests->findApplicationsForOrganizer($user),
        ]);
    }

    // Afficher les candidatures envoyées par un DJ pour un évènement
    #[Route('/account/dj/my-applications', name: 'sent_applications', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function djApplications(EventRequestRepository $requests): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $djProfile = $user->getDjProfile();
        return $this->render('account/dj/my-dj-applications.html.twig', [
            'applications' => $djProfile ? $requests->findApplicationsForDjProfile($djProfile) : [],
        ]);
    }

    // Afficher les propositions d'évènements pour un DJ
    #[Route('/account/dj/my-dj-proposals', name: 'dj_proposals', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function djProposals(EventRequestRepository $requests): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $djProfile = $user->getDjProfile();
        return $this->render('account/dj/my-dj-proposals.html.twig', [
            'proposals' => $djProfile ? $requests->findProposalsForDjProfile($djProfile) : [],
        ]);
    }


}
