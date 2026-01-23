<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class StudentActivationController extends AbstractController
{
    #[Route('/activer-compte/{token}', name: 'student_activate_account')]
    public function activate(
        string $token,
        Request $request,
        UserRepository $userRepository,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        TokenStorageInterface $tokenStorage
    ): Response {
        // Trouver l'utilisateur avec ce token
        $student = $userRepository->findOneBy(['invitationToken' => $token]);

        if (!$student) {
            $this->addFlash('error', 'Lien d\'invitation invalide.');
            return $this->redirectToRoute('app_login');
        }

        // Vérifier que le compte n'est pas déjà activé
        if ($student->isActive()) {
            $this->addFlash('info', 'Votre compte est déjà activé. Vous pouvez vous connecter.');
            return $this->redirectToRoute('app_login');
        }

        // Vérifier que le token n'a pas expiré
        if ($student->isInvitationExpired()) {
            $this->addFlash('error', 'Ce lien d\'invitation a expiré. Contactez votre enseignant pour recevoir une nouvelle invitation.');
            return $this->redirectToRoute('app_login');
        }

        // Créer le formulaire de mot de passe
        $form = $this->createFormBuilder()
            ->add('password', RepeatedType::class, [
                'type' => PasswordType::class,
                'first_options' => [
                    'label' => 'Mot de passe',
                    'attr' => [
                        'placeholder' => 'Choisissez un mot de passe sécurisé',
                        'class' => 'form-input'
                    ],
                    'help' => 'Minimum 8 caractères, avec au moins une majuscule, une minuscule et un chiffre'
                ],
                'second_options' => [
                    'label' => 'Confirmer le mot de passe',
                    'attr' => [
                        'placeholder' => 'Confirmez votre mot de passe',
                        'class' => 'form-input'
                    ]
                ],
                'invalid_message' => 'Les mots de passe doivent correspondre',
                'constraints' => [
                    new NotBlank(message: 'Le mot de passe est obligatoire'),
                    new Length(
                        min: 8,
                        minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères'
                    ),
                    new Regex(
                        pattern: '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/',
                        message: 'Le mot de passe doit contenir au moins une majuscule, une minuscule et un chiffre'
                    ),
                ],
            ])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Définir le mot de passe
            $password = $form->get('password')->getData();
            $student->setPassword($passwordHasher->hashPassword($student, $password));

            // Activer le compte
            $student->setIsActive(true);
            $student->setInvitationToken(null);
            $student->setInvitationExpiresAt(null);

            $entityManager->flush();

            // Connecter automatiquement l'élève
            $authToken = new UsernamePasswordToken($student, 'main', $student->getRoles());
            $tokenStorage->setToken($authToken);

            $this->addFlash('success', 'Votre compte a été activé avec succès ! Bienvenue sur PhotoMaster.');

            return $this->redirectToRoute('student_dashboard');
        }

        return $this->render('student/activation/activate.html.twig', [
            'student' => $student,
            'form' => $form->createView(),
        ]);
    }
}
