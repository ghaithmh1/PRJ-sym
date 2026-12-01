<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\Reservation;
use App\Entity\User;
use App\Form\ReservationType;
use App\Repository\CommandeRepository;
use App\Repository\ReservationRepository;
use App\Security\Voter\OwnerVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Réservations et commandes du client connecté. */
#[IsGranted('ROLE_USER')]
final class ClientSpaceController extends AbstractController
{
    #[Route('/reserver', name: 'app_reservation_new', methods: ['GET', 'POST'])]
    public function reserver(Request $request, EntityManagerInterface $em): Response
    {
        $reservation = new Reservation();
        $form = $this->createForm(ReservationType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var User $user */
            $user = $this->getUser();
            $reservation->setClient($user)->setStatut(Reservation::STATUT_EN_ATTENTE);
            $em->persist($reservation);
            $em->flush();

            $this->addFlash('success', sprintf(
                'Réservation enregistrée pour le %s (%d pers.). Elle sera confirmée par le restaurant.',
                $reservation->getDateReservation()->format('d/m/Y à H:i'),
                $reservation->getNbPersonnes(),
            ));

            return $this->redirectToRoute('app_my_reservations');
        }

        return $this->render('reservation/new.html.twig', ['form' => $form]);
    }

    #[Route('/mon-compte/reservations', name: 'app_my_reservations', methods: ['GET'])]
    public function mesReservations(ReservationRepository $repo): Response
    {
        return $this->render('reservation/mine.html.twig', [
            'reservations' => $repo->findBy(['client' => $this->getUser()], ['dateReservation' => 'DESC']),
        ]);
    }

    #[Route('/mon-compte/reservations/{id}/annuler', name: 'app_my_reservation_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function annulerReservation(Reservation $reservation, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted(OwnerVoter::VIEW, $reservation);

        if ($this->isCsrfTokenValid('cancel'.$reservation->getId(), $request->getPayload()->getString('_token'))
            && Reservation::STATUT_ANNULEE !== $reservation->getStatut()
            && $reservation->getDateReservation() > new \DateTimeImmutable()) {
            $reservation->setStatut(Reservation::STATUT_ANNULEE);
            $em->flush();
            $this->addFlash('success', 'Réservation annulée.');
        } else {
            $this->addFlash('danger', 'Cette réservation ne peut pas être annulée.');
        }

        return $this->redirectToRoute('app_my_reservations');
    }

    #[Route('/mon-compte/commandes', name: 'app_my_orders', methods: ['GET'])]
    public function mesCommandes(CommandeRepository $repo): Response
    {
        return $this->render('commande/mine.html.twig', [
            'commandes' => $repo->findBy(['client' => $this->getUser()], ['dateCommande' => 'DESC']),
        ]);
    }

    #[Route('/mon-compte/commandes/{id}', name: 'app_my_order_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function maCommande(Commande $commande): Response
    {
        $this->denyAccessUnlessGranted(OwnerVoter::VIEW, $commande);

        return $this->render('commande/show.html.twig', ['commande' => $commande]);
    }

    #[Route('/mon-compte/commandes/{id}/annuler', name: 'app_my_order_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function annulerCommande(Commande $commande, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted(OwnerVoter::VIEW, $commande);

        // Une commande ne peut être annulée que tant qu'elle n'est pas en préparation
        if ($this->isCsrfTokenValid('cancel'.$commande->getId(), $request->getPayload()->getString('_token'))
            && Commande::STATUT_EN_ATTENTE === $commande->getStatut()) {
            $commande->setStatut(Commande::STATUT_ANNULEE);
            $em->flush();
            $this->addFlash('success', 'Commande annulée.');
        } else {
            $this->addFlash('danger', 'Cette commande ne peut plus être annulée.');
        }

        return $this->redirectToRoute('app_my_order_show', ['id' => $commande->getId()]);
    }
}
