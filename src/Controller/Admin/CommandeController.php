<?php

namespace App\Controller\Admin;

use App\Entity\Commande;
use App\Repository\CommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Les commandes sont créées par les clients (panier). L'admin les consulte,
 * fait évoluer leur statut et peut les supprimer.
 */
#[Route('/admin/commandes')]
#[IsGranted('ROLE_ADMIN')]
final class CommandeController extends AbstractController
{
    #[Route('', name: 'admin_commande_index', methods: ['GET'])]
    public function index(Request $request, CommandeRepository $repo): Response
    {
        $statut = $request->query->getString('statut');

        return $this->render('admin/commande/index.html.twig', [
            'commandes' => $repo->findForAdmin($statut),
            'statutActif' => $statut,
        ]);
    }

    #[Route('/{id}', name: 'admin_commande_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Commande $commande): Response
    {
        return $this->render('admin/commande/show.html.twig', ['commande' => $commande]);
    }

    #[Route('/{id}/statut', name: 'admin_commande_statut', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function statut(Commande $commande, Request $request, EntityManagerInterface $em): Response
    {
        $statut = $request->getPayload()->getString('statut');

        if ($this->isCsrfTokenValid('statut'.$commande->getId(), $request->getPayload()->getString('_token'))
            && in_array($statut, Commande::STATUTS, true)) {
            $commande->setStatut($statut);
            $em->flush();
            $this->addFlash('success', 'Commande '.$commande->getReference().' : '.$commande->getStatutLabel().'.');
        } else {
            $this->addFlash('danger', 'Action refusée.');
        }

        return $this->redirectToRoute('admin_commande_show', ['id' => $commande->getId()]);
    }

    #[Route('/{id}/supprimer', name: 'admin_commande_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Commande $commande, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$commande->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        $em->remove($commande);
        $em->flush();
        $this->addFlash('success', 'Commande supprimée.');

        return $this->redirectToRoute('admin_commande_index');
    }
}
