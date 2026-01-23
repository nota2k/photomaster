<?php

namespace App\Controller;

use App\Entity\User;
use App\Enum\Level;
use App\Repository\ClasseRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[IsGranted('ROLE_TEACHER')]
#[Route('/prof/eleves')]
class TeacherStudentController extends AbstractController
{
    #[Route('/', name: 'teacher_student_index')]
    public function index(Request $request, UserRepository $userRepository, ClasseRepository $classeRepository): Response
    {
        $levelFilter = $request->query->get('level');

        // Récupérer tous les étudiants du professeur
        $students = $userRepository->createQueryBuilder('u')
            ->where('u.teacher = :teacher')
            ->andWhere('u.roles LIKE :role')
            ->setParameter('teacher', $this->getUser())
            ->setParameter('role', '%ROLE_STUDENT%')
            ->orderBy('u.name', 'ASC')
            ->getQuery()
            ->getResult();

        // Récupérer tous les étudiants avant le filtre pour les statistiques
        $allStudents = $students;

        // Filtrer par niveau si nécessaire (basé sur la classe)
        if ($levelFilter && $levelFilter !== 'all') {
            $level = Level::tryFrom($levelFilter);
            if ($level) {
                $students = array_filter($students, function($student) use ($level) {
                    return $student->getClasse() && $student->getClasse()->getLevel() === $level;
                });
            }
        }

        // Statistiques (basées sur le niveau de la classe)
        $totalStudents = count($allStudents);
        $statsByLevel = [];
        foreach (Level::cases() as $level) {
            $count = count(array_filter($allStudents, function($s) use ($level) {
                return $s->getClasse() && $s->getClasse()->getLevel() === $level;
            }));
            $statsByLevel[$level->value] = $count;
        }

        // Récupérer toutes les classes du professeur
        $classes = $classeRepository->findBy(['teacher' => $this->getUser()], ['name' => 'ASC']);

        return $this->render('teacher/student/index.html.twig', [
            'students' => $students,
            'levels' => Level::cases(),
            'classes' => $classes,
            'currentLevel' => $levelFilter ?? 'all',
            'totalStudents' => $totalStudents,
            'statsByLevel' => $statsByLevel,
        ]);
    }

    #[Route('/{id}/change-classe', name: 'teacher_student_change_classe', methods: ['POST'])]
    public function changeClasse(
        Request $request,
        User $student,
        ClasseRepository $classeRepository,
        EntityManagerInterface $entityManager
    ): Response {
        // Vérifier que c'est bien un étudiant du professeur
        if ($student->getTeacher() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Accès interdit.');
        }

        $classeId = $request->request->get('classe_id');

        if ($classeId === '') {
            // Retirer de la classe
            $student->setClasse(null);
            // Retirer aussi le niveau
            $student->setLevel(null);
            $entityManager->flush();

            $this->addFlash('success', sprintf(
                '%s a été retiré de sa classe.',
                $student->getName()
            ));
        } else {
            $classe = $classeRepository->find($classeId);

            if ($classe && $classe->getTeacher() === $this->getUser()) {
                $student->setClasse($classe);
                // Synchroniser le niveau avec celui de la classe
                $student->setLevel($classe->getLevel());
                $entityManager->flush();

                $this->addFlash('success', sprintf(
                    '%s a été assigné à la classe %s (%s).',
                    $student->getName(),
                    $classe->getName(),
                    $classe->getLevel()->label()
                ));
            }
        }

        return $this->redirectToRoute('teacher_student_index');
    }

    #[Route('/{id}/remove', name: 'teacher_student_remove', methods: ['POST'])]
    public function remove(
        Request $request,
        User $student,
        EntityManagerInterface $entityManager
    ): Response {
        // Vérifier que c'est bien un étudiant du professeur
        if ($student->getTeacher() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Accès interdit.');
        }

        if ($this->isCsrfTokenValid('remove-student-' . $student->getId(), $request->request->get('_token'))) {
            $studentName = $student->getName();

            // Retirer l'association avec le professeur
            $student->setTeacher(null);
            $entityManager->flush();

            $this->addFlash('success', sprintf(
                'L\'élève %s a été retiré de votre liste.',
                $studentName
            ));
        }

        return $this->redirectToRoute('teacher_student_index');
    }
}
