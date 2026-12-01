<?php

namespace App\Controller\Admin;

use App\Entity\Reservation;
use App\Form\ReservationAdminType;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/reservations')]
#[IsGranted('ROLE_ADMIN')]
final class ReservationController extends AbstractController
{
    #[Route('', name: 'admin_reservation_index', methods: ['GET'])]
    public function index(Request $request, ReservationRepository $repo): Response
    {
        $statut = $request->query->getString('statut');

        return $this->render('admin/reservation/index.html.twig', [
            'reservations' => $repo->findForAdmin($statut),
            'statutActif' => $statut,
        ]);
    }

    #[Route('/nouvelle', name: 'admin_reservation_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $reservation = new Reservation();
        $form = $this->createForm(ReservationAdminType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($reservation);
            $em->flush();
            $this->addFlash('success', 'Réservation créée.');

            return $this->redirectToRoute('admin_reservation_index');
        }

        return $this->render('admin/reservation/form.html.twig', ['form' => $form, 'titre' => 'Nouvelle réservation']);
    }

    #[Route('/{id}/modifier', name: 'admin_reservation_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Reservation $reservation, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(ReservationAdminType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Réservation modifiée.');

            return $this->redirectToRoute('admin_reservation_index');
        }

        return $this->render('admin/reservation/form.html.twig', ['form' => $form, 'titre' => 'Modifier la réservation']);
    }

    #[Route('/{id}/statut', name: 'admin_reservation_statut', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function statut(Reservation $reservation, Request $request, EntityManagerInterface $em): Response
    {
        $statut = $request->getPayload()->getString('statut');

        if ($this->isCsrfTokenValid('statut'.$reservation->getId(), $request->getPayload()->getString('_token'))
            && in_array($statut, Reservation::STATUTS, true)) {
            $reservation->setStatut($statut);
            $em->flush();
            $this->addFlash('success', 'Statut mis à jour : '.$reservation->getStatutLabel().'.');
        } else {
            $this->addFlash('danger', 'Action refusée.');
        }

        return $this->redirectToRoute('admin_reservation_index');
    }

    #[Route('/{id}/supprimer', name: 'admin_reservation_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Reservation $reservation, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$reservation->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        $em->remove($reservation);
        $em->flush();
        $this->addFlash('success', 'Réservation supprimée.');

        return $this->redirectToRoute('admin_reservation_index');
    }
}
