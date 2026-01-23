<?php

namespace App\Controller;

use App\Entity\InspirationImage;
use App\Form\InspirationImageType;
use App\Repository\InspirationImageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/inspiration')]
class InspirationController extends AbstractController
{
    #[Route('', name: 'inspiration_index')]
    public function index(InspirationImageRepository $repository): Response
    {
        $images = $repository->findAllOrderedByDate();

        return $this->render('inspiration/index.html.twig', [
            'images' => $images,
        ]);
    }

    #[Route('/gestion', name: 'inspiration_manage')]
    #[IsGranted('ROLE_TEACHER')]
    public function manage(
        Request $request,
        InspirationImageRepository $repository,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger,
        string $inspirationImagesDir
    ): Response {
        $image = new InspirationImage();
        $form = $this->createForm(InspirationImageType::class, $image);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var \Symfony\Component\HttpFoundation\File\UploadedFile $imageFile */
            $imageFile = $form->get('imageFile')->getData();

            if ($imageFile) {
                // Créer le dossier si nécessaire
                if (!is_dir($inspirationImagesDir)) {
                    @mkdir($inspirationImagesDir, 0775, true);
                }

                // Générer un nom de fichier sécurisé
                $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = strtolower($slugger->slug($originalFilename));
                $newFilename = $safeFilename . '-' . uniqid('', true) . '.' . $imageFile->guessExtension();

                // Déplacer le fichier
                try {
                    $imageFile->move($inspirationImagesDir, $newFilename);
                    $image->setFilename($newFilename);
                    $image->setUploadedBy($this->getUser());

                    $entityManager->persist($image);
                    $entityManager->flush();

                    $this->addFlash('success', 'Image ajoutée avec succès !');

                    return $this->redirectToRoute('inspiration_manage');
                } catch (\Exception $e) {
                    $this->addFlash('error', 'Erreur lors de l\'upload de l\'image.');
                }
            }
        }

        $images = $repository->findAllOrderedByDate();

        return $this->render('inspiration/manage.html.twig', [
            'form' => $form->createView(),
            'images' => $images,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'inspiration_delete', methods: ['POST'])]
    #[IsGranted('ROLE_TEACHER')]
    public function delete(
        Request $request,
        InspirationImage $image,
        EntityManagerInterface $entityManager,
        string $inspirationImagesDir
    ): Response {
        if ($this->isCsrfTokenValid('delete-inspiration-' . $image->getId(), (string) $request->request->get('_token'))) {
            // Supprimer le fichier
            $filePath = $inspirationImagesDir . '/' . $image->getFilename();
            if (file_exists($filePath)) {
                @unlink($filePath);
            }

            $entityManager->remove($image);
            $entityManager->flush();

            $this->addFlash('success', 'Image supprimée avec succès.');
        }

        return $this->redirectToRoute('inspiration_manage');
    }
}
