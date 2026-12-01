<?php

namespace App\Controller\Admin;

use App\Entity\Commande;
use App\Entity\Reservation;
use App\Repository\CommandeRepository;
use App\Repository\PlatRepository;
use App\Repository\ReservationRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
final class DashboardController extends AbstractController
{
    #[Route('', name: 'admin_dashboard')]
    public function index(
        CommandeRepository $commandes,
        ReservationRepository $reservations,
        PlatRepository $plats,
        UserRepository $users,
    ): Response {
        return $this->render('admin/dashboard.html.twig', [
            'nbPlats' => $plats->count([]),
            'nbClients' => $users->countClients(),
            'nbCommandes' => $commandes->count([]),
            'chiffreAffaires' => $commandes->chiffreAffaires(),
            'reservationsAVenir' => $reservations->countAVenir(),
            'commandesParStatut' => $commandes->countParStatut(),
            'reservationsParStatut' => $reservations->countParStatut(),
            'statsParJour' => $commandes->statsParJour(7),
            'topPlats' => $commandes->topPlats(5),
            'labelsCommande' => array_flip(Commande::STATUTS),
            'labelsReservation' => array_flip(Reservation::STATUTS),
            'dernieresCommandes' => $commandes->findBy([], ['dateCommande' => 'DESC'], 5),
        ]);
    }
}
