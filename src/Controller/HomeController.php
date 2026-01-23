<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'home')]
    public function index(): Response
    {
        return $this->render('home/index.html.twig');
    }

    #[Route('/contact', name: 'contact', methods: ['POST'])]
    public function contact(Request $request): Response
    {
        $name = $request->request->get('name');
        $email = $request->request->get('email');
        $message = $request->request->get('message');

        // TODO: Envoyer l'email ou sauvegarder dans la base de données
        // Pour l'instant, on affiche juste un message de succès

        $this->addFlash('success', 'Merci pour votre message ! Nous vous répondrons dans les plus brefs délais.');

        return $this->redirectToRoute('home');
    }
}
