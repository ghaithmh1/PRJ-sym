<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Plat;
use App\Entity\User;
use App\Service\CartService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/panier')]
final class CartController extends AbstractController
{
    public function __construct(private readonly CartService $cart)
    {
    }

    #[Route('', name: 'app_cart', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('panier/index.html.twig', [
            'items' => $this->cart->getItems(),
            'total' => $this->cart->getTotal(),
        ]);
    }

    #[Route('/ajouter/{id}', name: 'app_cart_add', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function add(Plat $plat, Request $request): Response
    {
        $this->checkToken($request, 'cart');

        if (!$plat->isDisponible()) {
            $this->addFlash('danger', 'Ce plat n\'est plus disponible.');
        } else {
            $this->cart->add($plat, max(1, $request->getPayload()->getInt('quantite', 1)));
            $this->addFlash('success', $plat->getNom().' ajouté au panier.');
        }

        // Retour sur la page d'origine uniquement si c'est une URL interne (pas de redirection ouverte)
        $retour = $request->getPayload()->getString('retour');

        return str_starts_with($retour, '/') && !str_starts_with($retour, '//')
            ? $this->redirect($retour)
            : $this->redirectToRoute('app_menu');
    }

    #[Route('/modifier/{id}', name: 'app_cart_update', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function update(Plat $plat, Request $request): Response
    {
        $this->checkToken($request, 'cart');
        $this->cart->update($plat, $request->getPayload()->getInt('quantite'));

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/retirer/{id}', name: 'app_cart_remove', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function remove(Plat $plat, Request $request): Response
    {
        $this->checkToken($request, 'cart');
        $this->cart->remove($plat);

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/vider', name: 'app_cart_clear', methods: ['POST'])]
    public function clear(Request $request): Response
    {
        $this->checkToken($request, 'cart');
        $this->cart->clear();

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/commander', name: 'app_cart_checkout', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function checkout(Request $request, EntityManagerInterface $em): Response
    {
        $this->checkToken($request, 'checkout');

        $items = $this->cart->getItems();
        if (!$items) {
            $this->addFlash('warning', 'Votre panier est vide.');

            return $this->redirectToRoute('app_cart');
        }

        $livraison = 'livraison' === $request->getPayload()->getString('mode');
        $adresse = trim($request->getPayload()->getString('adresse'));
        if ($livraison && (mb_strlen($adresse) < 5 || mb_strlen($adresse) > 255)) {
            $this->addFlash('danger', 'Indiquez une adresse de livraison valide (5 à 255 caractères).');

            return $this->redirectToRoute('app_cart');
        }

        /** @var User $user */
        $user = $this->getUser();
        $commande = (new Commande())
            ->setClient($user)
            ->setAdresseLivraison($livraison ? $adresse : null);

        foreach ($items as $item) {
            $commande->addLigne((new LigneCommande())
                ->setPlat($item['plat'])
                ->setQuantite($item['quantite'])
                ->setPrixUnitaire($item['plat']->getPrix())); // prix relu en base
        }
        $commande->recalculerTotal();

        $em->persist($commande);
        $em->flush();
        $this->cart->clear();

        $this->addFlash('success', 'Commande '.$commande->getReference().' enregistrée. Merci !');

        return $this->redirectToRoute('app_my_order_show', ['id' => $commande->getId()]);
    }

    private function checkToken(Request $request, string $id): void
    {
        if (!$this->isCsrfTokenValid($id, $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }
    }
}
