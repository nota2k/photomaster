<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\StudentInvitationType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/enseignant/eleves')]
#[IsGranted('ROLE_TEACHER')]
class StudentInvitationController extends AbstractController
{
    #[Route('/inviter', name: 'teacher_student_invite')]
    public function invite(
        Request $request,
        EntityManagerInterface $entityManager,
        MailerInterface $mailer
    ): Response {
        $teacher = $this->getUser();

        $form = $this->createForm(StudentInvitationType::class, null, [
            'teacher' => $teacher
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            // Vérifier si l'email existe déjà
            $existingUser = $entityManager->getRepository(User::class)
                ->findOneBy(['email' => $data['email']]);

            if ($existingUser) {
                $this->addFlash('error', 'Un compte existe déjà avec cet email.');
                return $this->render('teacher/student/invite.html.twig', [
                    'form' => $form->createView(),
                ]);
            }

            // Créer le compte élève inactif
            $student = new User();
            $student->setEmail($data['email']);
            $student->setFirstName($data['firstName']);
            $student->setLastName($data['lastName']);
            $student->setName($data['firstName'] . ' ' . $data['lastName']); // Garde le champ name pour compatibilité
            $student->setRoles(['ROLE_STUDENT']);
            $student->setTeacher($teacher);
            $student->setIsActive(false);

            if ($data['level']) {
                $student->setLevel($data['level']);
            }

            if ($data['classe']) {
                $student->setClasse($data['classe']);
            }

            // Générer un token d'invitation unique
            $invitationToken = bin2hex(random_bytes(32));
            $student->setInvitationToken($invitationToken);

            // Le token expire dans 7 jours
            $expiresAt = new \DateTimeImmutable('+7 days');
            $student->setInvitationExpiresAt($expiresAt);

            // Mot de passe temporaire (sera changé lors de l'activation)
            $student->setPassword(bin2hex(random_bytes(32)));

            $entityManager->persist($student);
            $entityManager->flush();

            // Générer l'URL d'activation
            $activationUrl = $this->generateUrl(
                'student_activate_account',
                ['token' => $invitationToken],
                UrlGeneratorInterface::ABSOLUTE_URL
            );

            // Envoyer l'email d'invitation
            $email = (new TemplatedEmail())
                ->from('noreply@photomaster.com')
                ->to($student->getEmail())
                ->subject('Invitation à rejoindre PhotoMaster')
                ->htmlTemplate('emails/student_invitation.html.twig')
                ->context([
                    'student' => $student,
                    'teacher' => $teacher,
                    'activationUrl' => $activationUrl,
                    'expiresAt' => $expiresAt,
                ]);

            try {
                $mailer->send($email);
                $this->addFlash('success', sprintf(
                    'Invitation envoyée à %s (%s)',
                    $student->getName(),
                    $student->getEmail()
                ));
            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur lors de l\'envoi de l\'email. Veuillez réessayer.');
            }

            return $this->redirectToRoute('teacher_student_index');
        }

        return $this->render('teacher/student/invite.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/reinviter/{id}', name: 'teacher_student_reinvite', methods: ['POST'])]
    public function reinvite(
        User $student,
        EntityManagerInterface $entityManager,
        MailerInterface $mailer
    ): Response {
        $teacher = $this->getUser();

        // Vérifier que c'est bien un élève de cet enseignant
        if ($student->getTeacher() !== $teacher) {
            throw $this->createAccessDeniedException();
        }

        // Vérifier que le compte n'est pas encore activé
        if ($student->isActive()) {
            $this->addFlash('error', 'Ce compte est déjà activé.');
            return $this->redirectToRoute('teacher_student_index');
        }

        // Générer un nouveau token
        $invitationToken = bin2hex(random_bytes(32));
        $student->setInvitationToken($invitationToken);

        $expiresAt = new \DateTimeImmutable('+7 days');
        $student->setInvitationExpiresAt($expiresAt);

        $entityManager->flush();

        // Générer l'URL d'activation
        $activationUrl = $this->generateUrl(
            'student_activate_account',
            ['token' => $invitationToken],
            UrlGeneratorInterface::ABSOLUTE_URL
        );

        // Renvoyer l'email
        $email = (new TemplatedEmail())
            ->from('noreply@photomaster.com')
            ->to($student->getEmail())
            ->subject('Nouvelle invitation à rejoindre PhotoMaster')
            ->htmlTemplate('emails/student_invitation.html.twig')
            ->context([
                'student' => $student,
                'teacher' => $teacher,
                'activationUrl' => $activationUrl,
                'expiresAt' => $expiresAt,
            ]);

        try {
            $mailer->send($email);
            $this->addFlash('success', 'Nouvelle invitation envoyée.');
        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur lors de l\'envoi de l\'email.');
        }

        return $this->redirectToRoute('teacher_student_index');
    }
}
