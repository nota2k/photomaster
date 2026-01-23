<?php

namespace App\Controller;

use App\Entity\Course;
use App\Form\CourseType;
use App\Repository\CourseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[IsGranted('ROLE_TEACHER')]
#[Route('/prof/cours')]
class TeacherCourseController extends AbstractController
{
    #[Route('/', name: 'teacher_course_index')]
    public function index(CourseRepository $courseRepository): Response
    {
        $courses = $courseRepository->findBy(
            ['teacher' => $this->getUser()],
            ['createdAt' => 'DESC']
        );

        return $this->render('teacher/course/index.html.twig', [
            'courses' => $courses,
        ]);
    }

    #[Route('/nouveau', name: 'teacher_course_new')]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger,
        string $courseImagesDir
    ): Response {
        $course = new Course();
        $form = $this->createForm(CourseType::class, $course)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $course->setTeacher($this->getUser());
            $this->appendUploadedImages($course, $form->get('images')->getData(), $courseImagesDir, $slugger);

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
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger,
        string $courseImagesDir
    ): Response {
        $this->assertTeacherOwnsCourse($course);
        $form = $this->createForm(CourseType::class, $course)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->appendUploadedImages($course, $form->get('images')->getData(), $courseImagesDir, $slugger);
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

    private function appendUploadedImages(
        Course $course,
        ?array $images,
        string $courseImagesDir,
        SluggerInterface $slugger
    ): void {
        if (!$images) {
            return;
        }

        if (!is_dir($courseImagesDir)) {
            @mkdir($courseImagesDir, 0775, true);
        }

        $content = $course->getContent() ?? '';

        foreach ($images as $image) {
            $original = pathinfo((string) $image->getClientOriginalName(), PATHINFO_FILENAME);
            $safeName = strtolower($slugger->slug($original));
            $newFilename = $safeName . '-' . uniqid('', true) . '.' . $image->guessExtension();

            $image->move($courseImagesDir, $newFilename);

            $content = rtrim($content) . "\n\n" . sprintf(
                '<img src="/uploads/course_images/%s" alt="">',
                $newFilename
            );
        }

        $course->setContent($content);
    }

    private function assertTeacherOwnsCourse(Course $course): void
    {
        if ($course->getTeacher() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Acces interdit.');
        }
    }
}
