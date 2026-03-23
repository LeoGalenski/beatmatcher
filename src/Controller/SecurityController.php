<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\User;

class SecurityController extends AbstractController
{
    #[Route(path: '/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // Erreur de login le cas échéant
        $error = $authenticationUtils->getLastAuthenticationError();
        // Dernier email utilisé par le user
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', ['last_username' => $lastUsername, 'error' => $error]);
    }

    // Créer un compte user
    #[Route(path: '/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('account_dashboard');
        }

        $error = null;

        if ($request->isMethod('POST')) {
            $payload = $request->getPayload();
            $email = trim((string) $payload->get('email', ''));
            $plainPassword = (string) $payload->get('password', '');

            if ($email === '' || $plainPassword === '') {
                $error = 'Email et mot de passe sont requis.';
            } elseif ($em->getRepository(User::class)->findOneBy(['email' => $email])) {
                $error = 'Un compte existe déjà avec cet email.';
            } else {
                $user = new User();
                $user->setEmail($email);
                $user->setPasswordHash($passwordHasher->hashPassword($user, $plainPassword));

                $em->persist($user);
                $em->flush();

                $this->addFlash('success', 'Compte créé. Vous pouvez vous connecter.');

                return $this->redirectToRoute('app_login');
            }
        }

        return $this->render('security/register.html.twig', [
            'last_username' => $request->getPayload()->get('email', ''),
            'error' => $error,
        ]);
    }

    // Se déconnecter (Symfony)
    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }
}
