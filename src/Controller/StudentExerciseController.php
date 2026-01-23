<?php

namespace App\Controller;

use App\Entity\Exercise;
use App\Entity\Submission;
use App\Repository\ExerciseRepository;
use App\Service\PhotoMetadataExtractor;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Attribute\IsGranted;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\Validator\Constraints\File;

#[IsGranted('ROLE_STUDENT')]
#[Route('/eleve/exercices')]
class StudentExerciseController extends AbstractController
{
    #[Route('/', name: 'student_exercise_index')]
    public function index(
        ExerciseRepository $exerciseRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();
        $level = method_exists($user, 'getLevel') ? $user->getLevel() : null;

        $criteria = $level ? ['level' => $level] : [];
        $allExercises = $exerciseRepository->findBy($criteria, ['createdAt' => 'DESC']);

        // Séparer les exercices terminés des exercices à faire
        $exercisesToDo = [];
        $exercisesCompleted = [];

        $submissionRepository = $entityManager->getRepository(Submission::class);
        $userSubmissions = $submissionRepository->findBy(['student' => $user]);
        $completedExerciseIds = array_map(fn($s) => $s->getExercise()?->getId(), $userSubmissions);

        foreach ($allExercises as $exercise) {
            if (in_array($exercise->getId(), $completedExerciseIds, true)) {
                $exercisesCompleted[] = $exercise;
            } else {
                $exercisesToDo[] = $exercise;
            }
        }

        return $this->render('student/exercise/index.html.twig', [
            'exercisesToDo' => $exercisesToDo,
            'exercisesCompleted' => $exercisesCompleted,
        ]);
    }

    #[Route('/{id}', name: 'student_exercise_show', requirements: ['id' => '\d+'])]
    public function show(
        Request $request,
        Exercise $exercise,
        EntityManagerInterface $entityManager,
        PhotoMetadataExtractor $metadataExtractor,
        SluggerInterface $slugger,
        string $rawUploadsDir
    ): Response {
        $user = $this->getUser();
        if (method_exists($user, 'getLevel') && $user->getLevel() && $exercise->getLevel() !== $user->getLevel()) {
            throw $this->createAccessDeniedException('Exercice indisponible pour votre niveau.');
        }

        $form = $this->createFormBuilder()
            ->add('photoFile', FileType::class, [
                'label' => 'Photo (JPEG ou PNG)',
                'mapped' => false,
                'constraints' => [
                    new File(
                        maxSize: '50M',
                        mimeTypes: [
                            'image/jpeg',
                            'image/jpg',
                            'image/png',
                        ],
                        mimeTypesMessage: 'Veuillez uploader une image JPEG ou PNG valide.'
                    ),
                ],
            ])
            ->getForm()
            ->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var \Symfony\Component\HttpFoundation\File\UploadedFile $photoFile */
            $photoFile = $form->get('photoFile')->getData();

            if ($photoFile) {
                // Créer le dossier de destination si nécessaire
                if (!is_dir($rawUploadsDir)) {
                    @mkdir($rawUploadsDir, 0775, true);
                }

                // Générer le nom du fichier
                $originalFilename = $photoFile->getClientOriginalName();
                $extension = $photoFile->guessExtension() ?: pathinfo($originalFilename, PATHINFO_EXTENSION);
                $safeName = strtolower($slugger->slug(pathinfo($originalFilename, PATHINFO_FILENAME)));
                $storedFilename = $safeName . '-' . uniqid('', true) . '.' . $extension;

                // Déplacer le fichier uploadé
                $photoFile->move($rawUploadsDir, $storedFilename);
                $finalPath = $rawUploadsDir . '/' . $storedFilename;

                // Extraire les métadonnées EXIF
                $metadata = $metadataExtractor->extract($finalPath);

                // Créer la soumission
                $submission = new Submission();
                $submission
                    ->setExercise($exercise)
                    ->setStudent($this->getUser())
                    ->setStoredFilename($storedFilename)
                    ->setOriginalFilename($originalFilename)
                    ->setMetadata($metadata);

                $entityManager->persist($submission);
                $entityManager->flush();

                $this->addFlash('success', 'Votre photo a été soumise avec succès !');

                return $this->redirectToRoute('student_exercise_show', ['id' => $exercise->getId()]);
            }
        }

        return $this->render('student/exercise/show.html.twig', [
            'exercise' => $exercise,
            'form' => $form->createView(),
        ]);
    }
}
