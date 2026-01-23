<?php

namespace App\Controller;

use App\Repository\CourseRepository;
use App\Repository\ExerciseRepository;
use App\Repository\SubmissionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[IsGranted('ROLE_STUDENT')]
class StudentDashboardController extends AbstractController
{
    #[Route('/eleve/tableau-de-bord', name: 'student_dashboard')]
    public function index(
        CourseRepository $courseRepository,
        ExerciseRepository $exerciseRepository,
        SubmissionRepository $submissionRepository
    ): Response {
        $user = $this->getUser();
        $level = method_exists($user, 'getLevel') ? $user->getLevel() : null;
        $classe = method_exists($user, 'getClasse') ? $user->getClasse() : null;

        // Récupérer le dernier cours
        $latestCourse = null;
        if ($level) {
            $courses = $courseRepository->findBy(['level' => $level], ['createdAt' => 'DESC'], 1);
            $latestCourse = !empty($courses) ? $courses[0] : null;
        }

        // Récupérer les exercices à faire (non soumis ou en attente de note)
        $criteria = [];
        if ($level) {
            $criteria['level'] = $level;
        }

        $allExercises = $exerciseRepository->findBy($criteria, ['dueDate' => 'ASC', 'createdAt' => 'DESC']);

        // Filtrer les exercices selon la classe
        $exercisesToDo = [];
        $mySubmissions = $submissionRepository->findBy(['student' => $user]);
        $submittedExerciseIds = array_map(fn($s) => $s->getExercise()?->getId(), $mySubmissions);

        foreach ($allExercises as $exercise) {
            // Vérifier si l'exercice est pour la classe de l'élève ou pour tous
            $isForMyClass = !$exercise->getClasse() || ($classe && $exercise->getClasse()->getId() === $classe->getId());

            if ($isForMyClass && !in_array($exercise->getId(), $submittedExerciseIds)) {
                $exercisesToDo[] = $exercise;
                if (count($exercisesToDo) >= 5) { // Limiter à 5 exercices
                    break;
                }
            }
        }

        // Récupérer toutes les soumissions de l'élève pour la galerie
        $allSubmissions = $submissionRepository->findBy(
            ['student' => $user],
            ['submittedAt' => 'DESC']
        );

        // Statistiques
        $totalSubmissions = count($allSubmissions);
        $gradedSubmissions = array_filter($allSubmissions, fn($s) => $s->getGrade() !== null);
        $averageGrade = 0;

        if (!empty($gradedSubmissions)) {
            $totalGrade = array_sum(array_map(fn($s) => $s->getGrade(), $gradedSubmissions));
            $averageGrade = round($totalGrade / count($gradedSubmissions), 1);
        }

        return $this->render('student/dashboard/index.html.twig', [
            'latestCourse' => $latestCourse,
            'exercisesToDo' => $exercisesToDo,
            'allSubmissions' => $allSubmissions,
            'totalSubmissions' => $totalSubmissions,
            'gradedCount' => count($gradedSubmissions),
            'averageGrade' => $averageGrade,
        ]);
    }
}
