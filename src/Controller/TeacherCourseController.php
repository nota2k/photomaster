<?php

namespace App\Controller;

use App\Entity\Course;
use App\Enum\Level;
use App\Form\CourseType;
use App\Repository\CourseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[IsGranted('ROLE_TEACHER')]
#[Route('/prof/cours')]
class TeacherCourseController extends AbstractController
{
    #[Route('/', name: 'teacher_course_index')]
    public function index(Request $request, CourseRepository $courseRepository): Response
    {
        $levelFilter = $request->query->get('level');
        $search = $request->query->get('search', '');

        // Si recherche, utiliser une requête personnalisée
        if ($search) {
            $qb = $courseRepository->createQueryBuilder('c')
                ->where('c.teacher = :teacher')
                ->andWhere('c.title LIKE :search OR c.content LIKE :search')
                ->setParameter('teacher', $this->getUser())
                ->setParameter('search', '%' . $search . '%')
                ->orderBy('c.createdAt', 'DESC');

            // Ajouter le filtre de niveau si présent
            if ($levelFilter && $levelFilter !== 'all') {
                $level = Level::tryFrom($levelFilter);
                if ($level) {
                    $qb->andWhere('c.level = :level')
                       ->setParameter('level', $level);
                }
            }

            $courses = $qb->getQuery()->getResult();
        } else {
            $criteria = ['teacher' => $this->getUser()];

            // Ajouter le filtre de niveau si présent
            if ($levelFilter && $levelFilter !== 'all') {
                $level = Level::tryFrom($levelFilter);
                if ($level) {
                    $criteria['level'] = $level;
                }
            }

            $courses = $courseRepository->findBy(
                $criteria,
                ['createdAt' => 'DESC']
            );
        }

        return $this->render('teacher/course/index.html.twig', [
            'courses' => $courses,
            'levels' => Level::cases(),
            'currentLevel' => $levelFilter ?? 'all',
            'search' => $search,
        ]);
    }

    #[Route('/nouveau', name: 'teacher_course_new')]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $course = new Course();
        $form = $this->createForm(CourseType::class, $course)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $course->setTeacher($this->getUser());
            $entityManager->persist($course);
            $entityManager->flush();

            return $this->redirectToRoute('teacher_course_index');
        }

        return $this->render('teacher/course/form.html.twig', [
            'course' => $course,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'teacher_course_show', requirements: ['id' => '\d+'])]
    public function show(Course $course): Response
    {
        $this->assertTeacherOwnsCourse($course);

        return $this->render('teacher/course/show.html.twig', [
            'course' => $course,
        ]);
    }

    #[Route('/{id}/modifier', name: 'teacher_course_edit', requirements: ['id' => '\d+'])]
    public function edit(
        Request $request,
        Course $course,
        EntityManagerInterface $entityManager
    ): Response {
        $this->assertTeacherOwnsCourse($course);
        $form = $this->createForm(CourseType::class, $course)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('teacher_course_index');
        }

        return $this->render('teacher/course/form.html.twig', [
            'course' => $course,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/supprimer', name: 'teacher_course_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, Course $course, EntityManagerInterface $entityManager): Response
    {
        $this->assertTeacherOwnsCourse($course);
        if ($this->isCsrfTokenValid('delete-course-' . $course->getId(), (string) $request->request->get('_token'))) {
            $entityManager->remove($course);
            $entityManager->flush();
        }

        return $this->redirectToRoute('teacher_course_index');
    }

    #[Route('/upload-image', name: 'teacher_course_upload_image', methods: ['POST'])]
    public function uploadImage(
        Request $request,
        SluggerInterface $slugger,
        string $courseImagesDir
    ): JsonResponse {
        /** @var UploadedFile|null $file */
        $file = $request->files->get('file');

        if (!$file) {
            return new JsonResponse(['error' => 'Aucun fichier fourni'], 400);
        }

        // Vérifier le type MIME
        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file->getMimeType(), $allowedMimeTypes, true)) {
            return new JsonResponse(['error' => 'Type de fichier non autorisé'], 400);
        }

        // Créer le dossier si nécessaire
        if (!is_dir($courseImagesDir)) {
            @mkdir($courseImagesDir, 0775, true);
        }

        // Générer un nom de fichier sécurisé
        $originalFilename = pathinfo((string) $file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = strtolower($slugger->slug($originalFilename));
        $newFilename = $safeFilename . '-' . uniqid('', true) . '.' . $file->guessExtension();

        // Déplacer le fichier
        try {
            $file->move($courseImagesDir, $newFilename);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Erreur lors de l\'upload'], 500);
        }

        return new JsonResponse([
            'url' => '/uploads/course_images/' . $newFilename,
        ]);
    }

    private function assertTeacherOwnsCourse(Course $course): void
    {
        if ($course->getTeacher() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Acces interdit.');
        }
    }
}
