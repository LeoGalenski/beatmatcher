<?php
// src/Controller/DjController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ODM\MongoDB\DocumentManager;
use App\Entity\DjProfile;
use App\Form\DjProfileType;
use App\Entity\User;
use App\Repository\DjProfileRepository;
use App\Document\DjSocials;

// Contrôleur pour DJ
final class DjController extends AbstractController
{
    // Page des DJ
    #[Route('/djs', name: 'djs', methods: ['GET'])]
    public function index(DjProfileRepository $profiles): Response
    {
        return $this->render('dj/list.html.twig', [
            'djs' => $profiles->findAllOrdered(),
        ]);
    }

    // Détails d'un DJ
    #[Route('/djs/{id<\\d+>}', name: 'dj_profile', methods: ['GET'])]
    public function show(DjProfile $djProfile, DocumentManager $dm): Response
    {
        $socials = $dm->getRepository(DjSocials::class)->findOneBy([
            'userId' => (string) $djProfile->getUser()->getId(),
        ]);

        return $this->render('dj/profile.html.twig', [
            'dj' => $djProfile,
            'socials' => $socials,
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

    public function editProfile(Request $request, EntityManagerInterface $em, DocumentManager $dm): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $profile = $user->getDjProfile() ?: (new DjProfile())->setUser($user);

        // MongoDB : Socials
        $meta = $dm->getRepository(DjSocials::class)->findOneBy([
            'userId' => (string) $user->getId(),
        ]);

        $form = $this->createForm(DjProfileType::class, $profile, [
            'links_data' => [
                'soundcloud' => $meta?->getSoundcloud(),
                'youtube' => $meta?->getYoutube(),
                'instagram' => $meta?->getInstagram(),
            ],
        ]);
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

            $soundcloud = trim((string) $form->get('soundcloud')->getData());
            $youtube = trim((string) $form->get('youtube')->getData());
            $instagram = trim((string) $form->get('instagram')->getData());

            // MongoDB : Socials
            $meta = $meta ?: (new DjSocials())->setUserId((string) $user->getId());
            $meta->setSoundcloud($soundcloud !== '' ? $soundcloud : null);
            $meta->setYoutube($youtube !== '' ? $youtube : null);
            $meta->setInstagram($instagram !== '' ? $instagram : null);

            $dm->persist($meta);
            $dm->flush();

            $this->addFlash('success', 'Profil DJ mis à jour.');

            return $this->redirectToRoute('dj_profile_edit');
        }

        return $this->render('dj/edit.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
