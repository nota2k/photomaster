<?php

namespace App\Controller;

use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Attribute\Route;

class GoogleController extends AbstractController
{
    #[Route('/connect/google', name: 'connect_google_start')]
    public function connectAction(ClientRegistry $clientRegistry): RedirectResponse
    {
        // Rediriger vers Google pour l'authentification
        // Demander les scopes nécessaires pour obtenir email, prénom et nom
        return $clientRegistry
            ->getClient('google')
            ->redirect([
                'email',
                'profile',
                'https://www.googleapis.com/auth/userinfo.email',
                'https://www.googleapis.com/auth/userinfo.profile'
            ], []);
    }

    #[Route('/connect/google/check', name: 'connect_google_check')]
    public function connectCheckAction(): never
    {
        // Ce contrôleur ne sera jamais exécuté
        // L'authenticator intercepte la requête avant
        throw new \LogicException('This method can be blank - it will be intercepted by the GoogleAuthenticator.');
    }
}
