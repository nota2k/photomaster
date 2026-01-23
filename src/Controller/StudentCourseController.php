<?php

namespace App\Controller;

use App\Entity\Course;
use App\Repository\CourseRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[IsGranted('ROLE_STUDENT')]
#[Route('/eleve/cours')]
class StudentCourseController extends AbstractController
{
    #[Route('/', name: 'student_course_index')]
    public function index(Request $request, CourseRepository $courseRepository): Response
    {
        $user = $this->getUser();
        $level = method_exists($user, 'getLevel') ? $user->getLevel() : null;
        $search = $request->query->get('search', '');

        // Si recherche, utiliser une requête personnalisée
        if ($search) {
            $qb = $courseRepository->createQueryBuilder('c')
                ->where('c.title LIKE :search OR c.content LIKE :search')
                ->setParameter('search', '%' . $search . '%')
                ->orderBy('c.createdAt', 'DESC');

            if ($level) {
                $qb->andWhere('c.level = :level')
                   ->setParameter('level', $level);
            }

            $courses = $qb->getQuery()->getResult();
        } else {
            $criteria = $level ? ['level' => $level] : [];
            $courses = $courseRepository->findBy($criteria, ['createdAt' => 'DESC']);
        }

        return $this->render('student/course/index.html.twig', [
            'courses' => $courses,
            'search' => $search,
        ]);
    }

    #[Route('/{id}', name: 'student_course_show', requirements: ['id' => '\d+'])]
    public function show(Course $course): Response
    {
        $user = $this->getUser();

        // Vérifier que le cours correspond au niveau de l'élève
        if (method_exists($user, 'getLevel') && $user->getLevel() && $course->getLevel() !== $user->getLevel()) {
            throw $this->createAccessDeniedException('Cours indisponible pour votre niveau.');
        }

        return $this->render('student/course/show.html.twig', [
            'course' => $course,
        ]);
    }
}
