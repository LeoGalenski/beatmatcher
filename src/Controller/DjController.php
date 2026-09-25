<?php
// src/Controller/DjController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\DjProfile;
use App\Form\DjProfileType;
use App\Form\SearchDjType;
use App\Entity\User;
use App\Repository\DjProfileRepository;
use App\Service\AnalyticsTracker;

// Contrôleur pour DJ
final class DjController extends AbstractController
{
    // Page des DJ
    #[Route('/djs', name: 'djs', methods: ['GET'])]
    public function index(DjProfileRepository $profiles, Request $request, AnalyticsTracker $analytics): Response
    {
        $searchDj = $this->createForm(SearchDjType::class);
        $searchDj->handleRequest($request);

        $djList = $profiles->findAllOrdered();

        if ($searchDj->isSubmitted() && $searchDj->isValid()) {
            $filters = $searchDj->getData();
            $djList = $profiles->searchDjs($filters);

            $analytics->trackSearch(
                target: 'dj',
                filters: $filters,
                resultCount: count($djList),
                userId: $this->getUser() instanceof User ? $this->getUser()->getId() : null,
            );
        }

        return $this->render('dj/list.html.twig', [
            'djs' => $djList,
            'form' => $searchDj->createView(),
            'filtersActive' => $searchDj->isSubmitted(),
        ]);
    }

    // Détails d'un DJ
    #[Route('/djs/{id<\\d+>}', name: 'dj_profile', methods: ['GET'])]
    public function show(DjProfile $djProfile): Response
    {
        return $this->render('dj/profile.html.twig', [
            'dj' => $djProfile,
        ]);
    }

    // Renvoie l'image par défaut ou stockée
    #[Route('/djs/{id<\\d+>}/photo', name: 'dj_photo', methods: ['GET'])]
    public function photo(DjProfile $djProfile): Response
    {
        $photoData = $djProfile->getPhotoData();

        if ($photoData) {
            $content = is_resource($photoData) ? stream_get_contents($photoData) : $photoData;
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($content) ?: 'image/jpeg';

            return new Response($content, 200, ['Content-Type' => $mime]);
        }

        return $this->file($this->getParameter('kernel.project_dir') . '/public/images/defaultPicture.jpg');
    }

    // Créer/modifier un profil DJ
    #[Route('/dj/profile', name: 'dj_profile_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]

    public function editProfile(Request $request, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $profile = $user->getDjProfile() ?: (new DjProfile())->setUser($user);

        $form = $this->createForm(DjProfileType::class, $profile);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            // Upload d'un nouveau fichier via le formulaire
            /** @var UploadedFile|null $photoFile */
            $photoFile = $form->get('photoFile')->getData();

            // Si nouvel upload, écrase le fichier existant
            if ($photoFile instanceof UploadedFile) {
                $profile->setPhotoData(file_get_contents($photoFile->getPathname()));
            }

            $em->persist($profile);
            $em->flush();

            $this->addFlash('success', 'Profil DJ mis à jour.');

            return $this->redirectToRoute('dj_profile_edit');
        }

        return $this->render('dj/edit.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
