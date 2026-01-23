<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;

class LoginSuccessHandler implements AuthenticationSuccessHandlerInterface
{
    public function __construct(
        private RouterInterface $router
    ) {
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token): RedirectResponse
    {
        $user = $token->getUser();
        $roles = $user->getRoles();

        // Rediriger selon le rôle
        if (in_array('ROLE_TEACHER', $roles, true)) {
            return new RedirectResponse($this->router->generate('teacher_dashboard_index'));
        }

        if (in_array('ROLE_STUDENT', $roles, true)) {
            return new RedirectResponse($this->router->generate('student_dashboard_index'));
        }

        // Par défaut, rediriger vers la page d'accueil
        return new RedirectResponse($this->router->generate('home'));
    }
}
