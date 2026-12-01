<?php

namespace App\Controller\Admin;

use App\Entity\Plat;
use App\Form\PlatType;
use App\Repository\CategorieRepository;
use App\Repository\PlatRepository;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/plats')]
#[IsGranted('ROLE_ADMIN')]
final class PlatController extends AbstractController
{
    #[Route('', name: 'admin_plat_index', methods: ['GET'])]
    public function index(Request $request, PlatRepository $repo, CategorieRepository $categorieRepo): Response
    {
        $q = trim($request->query->getString('q'));
        $categorie = $request->query->getInt('categorie') ? $categorieRepo->find($request->query->getInt('categorie')) : null;

        return $this->render('admin/plat/index.html.twig', [
            'plats' => $repo->search($q, $categorie),
            'categories' => $categorieRepo->findBy([], ['nom' => 'ASC']),
            'q' => $q,
            'categorieActive' => $categorie,
        ]);
    }

    #[Route('/nouveau', name: 'admin_plat_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, FileUploader $uploader): Response
    {
        $plat = new Plat();
        $form = $this->createForm(PlatType::class, $plat);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handleImage($form, $plat, $uploader);
            $em->persist($plat);
            $em->flush();
            $this->addFlash('success', 'Plat ajouté.');

            return $this->redirectToRoute('admin_plat_index');
        }

        return $this->render('admin/plat/form.html.twig', ['form' => $form, 'plat' => $plat, 'titre' => 'Nouveau plat']);
    }

    #[Route('/{id}/modifier', name: 'admin_plat_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Plat $plat, Request $request, EntityManagerInterface $em, FileUploader $uploader): Response
    {
        $form = $this->createForm(PlatType::class, $plat);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handleImage($form, $plat, $uploader);
            $em->flush();
            $this->addFlash('success', 'Plat modifié.');

            return $this->redirectToRoute('admin_plat_index');
        }

        return $this->render('admin/plat/form.html.twig', ['form' => $form, 'plat' => $plat, 'titre' => 'Modifier le plat']);
    }

    #[Route('/{id}/supprimer', name: 'admin_plat_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Plat $plat, Request $request, EntityManagerInterface $em, FileUploader $uploader): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$plat->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        $uploader->remove($plat->getImage());
        $em->remove($plat);
        $em->flush();
        $this->addFlash('success', 'Plat supprimé.');

        return $this->redirectToRoute('admin_plat_index');
    }

    /** Remplace l'image si un nouveau fichier a été envoyé. */
    private function handleImage(FormInterface $form, Plat $plat, FileUploader $uploader): void
    {
        $file = $form->get('imageFile')->getData();
        if ($file) {
            $uploader->remove($plat->getImage());
            $plat->setImage($uploader->upload($file));
        }
    }
}
