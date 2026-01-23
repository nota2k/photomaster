<?php

namespace App\Controller;

use App\Repository\ExerciseRepository;
use App\Repository\SubmissionRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[IsGranted('ROLE_TEACHER')]
#[Route('/prof')]
class TeacherDashboardController extends AbstractController
{
    #[Route('/tableau-de-bord', name: 'teacher_dashboard_index')]
    public function index(
        ExerciseRepository $exerciseRepository,
        SubmissionRepository $submissionRepository,
        UserRepository $userRepository
    ): Response {
        $teacher = $this->getUser();

        // Récupérer tous les exercices du professeur
        $allExercises = $exerciseRepository->findBy(
            ['teacher' => $teacher],
            ['createdAt' => 'DESC']
        );

        // Exercices à corriger (avec des soumissions non notées)
        $exercisesToReview = [];
        foreach ($allExercises as $exercise) {
            $ungraded = $submissionRepository->count([
                'exercise' => $exercise,
                'grade' => null
            ]);

            if ($ungraded > 0) {
                $exercisesToReview[] = [
                    'exercise' => $exercise,
                    'ungradedCount' => $ungraded
                ];
            }
        }

        // Exercices avec date butoir dépassée
        $overdueExercises = [];
        $now = new \DateTimeImmutable();

        foreach ($allExercises as $exercise) {
            if ($exercise->getDueDate() && $exercise->isOverdue()) {
                // Compter les élèves qui n'ont pas rendu
                $studentsForExercise = $this->getStudentsForExercise($exercise, $userRepository);
                $submittedCount = $submissionRepository->count(['exercise' => $exercise]);
                $missingCount = count($studentsForExercise) - $submittedCount;

                $overdueExercises[] = [
                    'exercise' => $exercise,
                    'missingCount' => $missingCount,
                    'totalStudents' => count($studentsForExercise)
                ];
            }
        }

        // Exercices avec des élèves n'ayant pas rendu (même non échues)
        $exercisesWithMissingSubmissions = [];

        foreach ($allExercises as $exercise) {
            $studentsForExercise = $this->getStudentsForExercise($exercise, $userRepository);
            $submissions = $submissionRepository->findBy(['exercise' => $exercise]);

            $submittedStudentIds = array_map(fn($s) => $s->getStudent()->getId(), $submissions);
            $missingStudents = array_filter(
                $studentsForExercise,
                fn($student) => !in_array($student->getId(), $submittedStudentIds)
            );

            if (count($missingStudents) > 0) {
                $exercisesWithMissingSubmissions[] = [
                    'exercise' => $exercise,
                    'missingStudents' => $missingStudents,
                    'missingCount' => count($missingStudents),
                    'totalStudents' => count($studentsForExercise)
                ];
            }
        }

        // Statistiques générales
        $totalExercises = count($allExercises);

        // Compter les élèves correctement (ceux qui ont ce professeur assigné)
        $totalStudents = $userRepository->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.teacher = :teacher')
            ->setParameter('teacher', $teacher)
            ->getQuery()
            ->getSingleScalarResult();

        $totalSubmissions = $submissionRepository->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->join('s.exercise', 'e')
            ->where('e.teacher = :teacher')
            ->setParameter('teacher', $teacher)
            ->getQuery()
            ->getSingleScalarResult();

        $totalToReview = array_sum(array_column($exercisesToReview, 'ungradedCount'));

        return $this->render('teacher/dashboard/index.html.twig', [
            'exercisesToReview' => $exercisesToReview,
            'overdueExercises' => $overdueExercises,
            'exercisesWithMissingSubmissions' => $exercisesWithMissingSubmissions,
            'stats' => [
                'totalExercises' => $totalExercises,
                'totalStudents' => $totalStudents,
                'totalSubmissions' => $totalSubmissions,
                'totalToReview' => $totalToReview,
                'overdueCount' => count($overdueExercises),
            ]
        ]);
    }

    private function getStudentsForExercise($exercise, UserRepository $userRepository): array
    {
        $teacher = $this->getUser();

        // Si l'exercice est assigné à une classe spécifique
        if ($exercise->getClasse()) {
            return $userRepository->findBy(['classe' => $exercise->getClasse()]);
        }

        // Sinon, tous les élèves du niveau
        return $userRepository->findBy([
            'teacher' => $teacher,
            'level' => $exercise->getLevel()
        ]);
    }
}
