<?php

namespace App\Service;

use App\Entity\Plat;
use App\Repository\PlatRepository;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Panier stocké en session sous la forme [idPlat => quantité].
 * Les prix ne sont JAMAIS stockés côté client : ils sont relus en base à chaque affichage
 * et au moment de la commande, donc impossibles à falsifier.
 */
class CartService
{
    public const QUANTITE_MAX = 20;
    private const KEY = 'panier';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly PlatRepository $platRepository,
    ) {
    }

    public function add(Plat $plat, int $quantite = 1): void
    {
        $panier = $this->raw();
        $panier[$plat->getId()] = $this->borner(($panier[$plat->getId()] ?? 0) + $quantite);
        $this->save($panier);
    }

    public function update(Plat $plat, int $quantite): void
    {
        $panier = $this->raw();
        if ($quantite <= 0) {
            unset($panier[$plat->getId()]);
        } else {
            $panier[$plat->getId()] = $this->borner($quantite);
        }
        $this->save($panier);
    }

    public function remove(Plat $plat): void
    {
        $panier = $this->raw();
        unset($panier[$plat->getId()]);
        $this->save($panier);
    }

    public function clear(): void
    {
        $this->save([]);
    }

    /**
     * Lignes du panier avec les plats chargés depuis la base.
     * Les plats supprimés ou devenus indisponibles sont retirés automatiquement.
     *
     * @return array<int, array{plat: Plat, quantite: int, sousTotal: float}>
     */
    public function getItems(): array
    {
        $panier = $this->raw();
        if (!$panier) {
            return [];
        }

        $items = [];
        $plats = $this->platRepository->findBy(['id' => array_keys($panier)]);
        foreach ($plats as $plat) {
            if ($plat->isDisponible()) {
                $quantite = $panier[$plat->getId()];
                $items[] = ['plat' => $plat, 'quantite' => $quantite, 'sousTotal' => (float) $plat->getPrix() * $quantite];
            }
        }

        if (count($items) !== count($panier)) {
            $this->save(array_column(array_map(fn ($i) => [$i['plat']->getId(), $i['quantite']], $items), 1, 0));
        }

        return $items;
    }

    public function getTotal(): float
    {
        return array_sum(array_column($this->getItems(), 'sousTotal'));
    }

    public function count(): int
    {
        return array_sum($this->raw());
    }

    private function borner(int $quantite): int
    {
        return max(1, min(self::QUANTITE_MAX, $quantite));
    }

    /** @return array<int, int> */
    private function raw(): array
    {
        return $this->requestStack->getSession()->get(self::KEY, []);
    }

    private function save(array $panier): void
    {
        $this->requestStack->getSession()->set(self::KEY, $panier);
    }
}
