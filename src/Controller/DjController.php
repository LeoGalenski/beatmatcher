<?php
// src/Controller/DjController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\DjProfile;
use App\Form\DjProfileType;
use App\Entity\User;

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
    #[IsGranted('ROLE_USER')]
    public function editProfile(Request $request, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $profile = $user->getDjProfile() ?: (new DjProfile())->setUser($user);

        $form = $this->createForm(DjProfileType::class, $profile);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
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
