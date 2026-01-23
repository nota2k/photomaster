<?php

namespace App\Controller;

use App\Entity\Exercise;
use App\Entity\Submission;
use App\Enum\Level;
use App\Form\ExerciseType;
use App\Repository\ExerciseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Attribute\IsGranted;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[IsGranted('ROLE_TEACHER')]
#[Route('/prof/exercices')]
class TeacherExerciseController extends AbstractController
{
    #[Route('/', name: 'teacher_exercise_index')]
    public function index(Request $request, ExerciseRepository $exerciseRepository): Response
    {
        $levelFilter = $request->query->get('level');
        $tab = $request->query->get('tab', 'all'); // 'all' ou 'to_review'

        $criteria = ['teacher' => $this->getUser()];

        // Ajouter le filtre de niveau si présent
        if ($levelFilter && $levelFilter !== 'all') {
            $level = Level::tryFrom($levelFilter);
            if ($level) {
                $criteria['level'] = $level;
            }
        }

        $allExercises = $exerciseRepository->findBy(
            $criteria,
            ['createdAt' => 'DESC']
        );

        // Filtrer les exercices avec des soumissions à corriger
        $exercisesToReview = [];
        $toReviewCount = 0;

        foreach ($allExercises as $exercise) {
            $hasUngraded = false;
            foreach ($exercise->getSubmissions() as $submission) {
                if ($submission->getGrade() === null) {
                    $hasUngraded = true;
                    $toReviewCount++;
                }
            }
            if ($hasUngraded) {
                $exercisesToReview[] = $exercise;
            }
        }

        // Sélectionner les exercices à afficher selon l'onglet
        $exercises = $tab === 'to_review' ? $exercisesToReview : $allExercises;

        return $this->render('teacher/exercise/index.html.twig', [
            'exercises' => $exercises,
            'levels' => Level::cases(),
            'currentLevel' => $levelFilter ?? 'all',
            'currentTab' => $tab,
            'toReviewCount' => $toReviewCount,
        ]);
    }

    #[Route('/nouveau', name: 'teacher_exercise_new')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $exercise = new Exercise();
        $form = $this->createForm(ExerciseType::class, $exercise, [
            'teacher' => $this->getUser(),
        ])->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $exercise->setTeacher($this->getUser());
            $entityManager->persist($exercise);
            $entityManager->flush();

            return $this->redirectToRoute('teacher_exercise_index');
        }

        return $this->render('teacher/exercise/form.html.twig', [
            'exercise' => $exercise,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'teacher_exercise_show', requirements: ['id' => '\d+'])]
    public function show(Exercise $exercise): Response
    {
        $this->assertTeacherOwnsExercise($exercise);

        return $this->render('teacher/exercise/show.html.twig', [
            'exercise' => $exercise,
        ]);
    }

    #[Route('/{id}/modifier', name: 'teacher_exercise_edit', requirements: ['id' => '\d+'])]
    public function edit(Request $request, Exercise $exercise, EntityManagerInterface $entityManager): Response
    {
        $this->assertTeacherOwnsExercise($exercise);
        $form = $this->createForm(ExerciseType::class, $exercise, [
            'teacher' => $this->getUser(),
        ])->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('teacher_exercise_index');
        }

        return $this->render('teacher/exercise/form.html.twig', [
            'exercise' => $exercise,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/supprimer', name: 'teacher_exercise_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, Exercise $exercise, EntityManagerInterface $entityManager): Response
    {
        $this->assertTeacherOwnsExercise($exercise);
        if ($this->isCsrfTokenValid('delete-exercise-' . $exercise->getId(), (string) $request->request->get('_token'))) {
            $entityManager->remove($exercise);
            $entityManager->flush();
        }

        return $this->redirectToRoute('teacher_exercise_index');
    }

    #[Route('/soumissions/{id}/notation', name: 'teacher_exercise_review', requirements: ['id' => '\d+'])]
    public function reviewSubmission(Request $request, Submission $submission, EntityManagerInterface $entityManager): Response
    {
        $exercise = $submission->getExercise();
        if (!$exercise || $exercise->getTeacher() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Acces interdit.');
        }

        $form = $this->createFormBuilder($submission)
            ->add('grade', IntegerType::class, [
                'label' => 'Note sur 20',
                'required' => false,
                'attr' => [
                    'min' => 0,
                    'max' => 20,
                    'placeholder' => 'Note entre 0 et 20',
                ],
            ])
            ->add('comment', TextareaType::class, [
                'label' => 'Commentaire',
                'required' => false,
                'attr' => [
                    'rows' => 10,
                    'placeholder' => 'Laissez un commentaire détaillé pour l\'élève...',
                ],
            ])
            ->getForm()
            ->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $grade = $submission->getGrade();

            // Validation de la note
            if ($grade !== null && ($grade < 0 || $grade > 20)) {
                $this->addFlash('error', 'La note doit être comprise entre 0 et 20.');
                return $this->render('teacher/exercise/review_submission.html.twig', [
                    'submission' => $submission,
                    'form' => $form->createView(),
                ]);
            }

            $submission->setReviewedAt(new \DateTimeImmutable());
            $entityManager->flush();

            $this->addFlash('success', 'La correction a été enregistrée avec succès.');

            return $this->redirectToRoute('teacher_exercise_show', [
                'id' => $submission->getExercise()?->getId(),
            ]);
        }

        return $this->render('teacher/exercise/review_submission.html.twig', [
            'submission' => $submission,
            'form' => $form->createView(),
        ]);
    }

    private function assertTeacherOwnsExercise(Exercise $exercise): void
    {
        if ($exercise->getTeacher() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Acces interdit.');
        }
    }
}
