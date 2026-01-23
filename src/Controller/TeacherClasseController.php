<?php

namespace App\Controller;

use App\Entity\Classe;
use App\Form\ClasseType;
use App\Repository\ClasseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[IsGranted('ROLE_TEACHER')]
#[Route('/prof/classes')]
class TeacherClasseController extends AbstractController
{
    #[Route('/', name: 'teacher_classe_index')]
    public function index(ClasseRepository $classeRepository): Response
    {
        $classes = $classeRepository->findBy(
            ['teacher' => $this->getUser()],
            ['createdAt' => 'DESC']
        );

        return $this->render('teacher/classe/index.html.twig', [
            'classes' => $classes,
        ]);
    }

    #[Route('/nouvelle', name: 'teacher_classe_new')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $classe = new Classe();
        $form = $this->createForm(ClasseType::class, $classe)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $classe->setTeacher($this->getUser());
            $entityManager->persist($classe);
            $entityManager->flush();

            $this->addFlash('success', sprintf('La classe "%s" a été créée avec succès.', $classe->getName()));

            return $this->redirectToRoute('teacher_classe_index');
        }

        return $this->render('teacher/classe/form.html.twig', [
            'classe' => $classe,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/modifier', name: 'teacher_classe_edit', requirements: ['id' => '\d+'])]
    public function edit(Request $request, Classe $classe, EntityManagerInterface $entityManager): Response
    {
        $this->assertTeacherOwnsClasse($classe);

        $form = $this->createForm(ClasseType::class, $classe)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', sprintf('La classe "%s" a été modifiée avec succès.', $classe->getName()));

            return $this->redirectToRoute('teacher_classe_index');
        }

        return $this->render('teacher/classe/form.html.twig', [
            'classe' => $classe,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'teacher_classe_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, Classe $classe, EntityManagerInterface $entityManager): Response
    {
        $this->assertTeacherOwnsClasse($classe);

        if ($this->isCsrfTokenValid('delete-classe-' . $classe->getId(), $request->request->get('_token'))) {
            $classeName = $classe->getName();
            $entityManager->remove($classe);
            $entityManager->flush();

            $this->addFlash('success', sprintf('La classe "%s" a été supprimée.', $classeName));
        }

        return $this->redirectToRoute('teacher_classe_index');
    }

    private function assertTeacherOwnsClasse(Classe $classe): void
    {
        if ($classe->getTeacher() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Accès interdit.');
        }
    }
}
