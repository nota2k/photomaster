<?php

namespace App\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use KnpU\OAuth2ClientBundle\Security\Authenticator\OAuth2Authenticator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

class GoogleAuthenticator extends OAuth2Authenticator implements AuthenticationEntryPointInterface
{
    public function __construct(
        private ClientRegistry $clientRegistry,
        private EntityManagerInterface $entityManager,
        private RouterInterface $router
    ) {
    }

    public function supports(Request $request): ?bool
    {
        return $request->attributes->get('_route') === 'connect_google_check';
    }

    public function authenticate(Request $request): Passport
    {
        $client = $this->clientRegistry->getClient('google');
        $accessToken = $this->fetchAccessToken($client);

        return new SelfValidatingPassport(
            new UserBadge($accessToken->getToken(), function() use ($accessToken, $client) {
                /** @var \League\OAuth2\Client\Provider\GoogleUser $googleUser */
                $googleUser = $client->fetchUserFromToken($accessToken);

                $email = $googleUser->toArray()['email'] ?? null;

                if (!$email) {
                    throw new AuthenticationException('Email non fourni par Google');
                }

                // Chercher l'utilisateur existant
                $existingUser = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);

                if ($existingUser) {
                    // Mettre à jour les informations si elles sont manquantes
                    $googleData = $googleUser->toArray();
                    $needsUpdate = false;

                    if (empty($existingUser->getFirstName()) || empty($existingUser->getLastName())) {
                        $firstName = $googleData['given_name'] ?? $googleData['first_name'] ?? '';
                        $lastName = $googleData['family_name'] ?? $googleData['last_name'] ?? '';
                        $fullName = $googleData['name'] ?? '';

                        if (empty($firstName) && empty($lastName) && !empty($fullName)) {
                            $nameParts = explode(' ', $fullName, 2);
                            $firstName = $nameParts[0] ?? '';
                            $lastName = $nameParts[1] ?? '';
                        }

                        if (!empty($firstName)) {
                            $existingUser->setFirstName($firstName);
                            $needsUpdate = true;
                        }
                        if (!empty($lastName)) {
                            $existingUser->setLastName($lastName);
                            $needsUpdate = true;
                        }
                        if (!empty($fullName) && empty($existingUser->getName())) {
                            $existingUser->setName($fullName);
                            $needsUpdate = true;
                        }
                    }

                    if ($needsUpdate) {
                        $this->entityManager->flush();
                    }

                    return $existingUser;
                }

                // Créer un nouvel utilisateur
                $user = new User();
                $user->setEmail($email);

                // Extraire le prénom et nom depuis les données Google
                $googleData = $googleUser->toArray();
                $firstName = $googleData['given_name'] ?? $googleData['first_name'] ?? '';
                $lastName = $googleData['family_name'] ?? $googleData['last_name'] ?? '';
                $fullName = $googleData['name'] ?? $email;

                // Si on n'a pas de prénom/nom séparés, essayer de les extraire du nom complet
                if (empty($firstName) && empty($lastName) && !empty($fullName)) {
                    $nameParts = explode(' ', $fullName, 2);
                    $firstName = $nameParts[0] ?? '';
                    $lastName = $nameParts[1] ?? '';
                }

                $user->setFirstName($firstName ?: 'Utilisateur');
                $user->setLastName($lastName ?: 'Google');
                $user->setName($fullName);
                $user->setRoles(['ROLE_TEACHER']); // Par défaut enseignant
                $user->setPassword(''); // Pas de mot de passe pour OAuth
                $user->setIsActive(true);

                $this->entityManager->persist($user);
                $this->entityManager->flush();

                return $user;
            })
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        /** @var User $user */
        $user = $token->getUser();

        // Rediriger selon le rôle
        if (in_array('ROLE_TEACHER', $user->getRoles(), true)) {
            return new RedirectResponse($this->router->generate('teacher_dashboard_index'));
        }

        return new RedirectResponse($this->router->generate('student_dashboard'));
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        $message = strtr($exception->getMessageKey(), $exception->getMessageData());

        return new RedirectResponse($this->router->generate('app_login'));
    }

    public function start(Request $request, AuthenticationException $authException = null): Response
    {
        return new RedirectResponse(
            $this->router->generate('app_login'),
            Response::HTTP_TEMPORARY_REDIRECT
        );
    }
}
