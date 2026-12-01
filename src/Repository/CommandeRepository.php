<?php

namespace App\Repository;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Commande>
 */
class CommandeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Commande::class);
    }

    /** @return Commande[] */
    public function findForAdmin(?string $statut = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->join('c.client', 'u')->addSelect('u')
            ->orderBy('c.dateCommande', 'DESC');

        if ($statut && in_array($statut, Commande::STATUTS, true)) {
            $qb->andWhere('c.statut = :statut')->setParameter('statut', $statut);
        }

        return $qb->getQuery()->getResult();
    }

    /** Chiffre d'affaires (hors commandes annulées). */
    public function chiffreAffaires(): float
    {
        return (float) $this->createQueryBuilder('c')
            ->select('COALESCE(SUM(c.total), 0)')
            ->andWhere('c.statut != :annulee')
            ->setParameter('annulee', Commande::STATUT_ANNULEE)
            ->getQuery()->getSingleScalarResult();
    }

    /** @return array<string, int> statut => nombre */
    public function countParStatut(): array
    {
        $rows = $this->createQueryBuilder('c')
            ->select('c.statut AS statut, COUNT(c.id) AS nb')
            ->groupBy('c.statut')
            ->getQuery()->getArrayResult();

        $result = array_fill_keys(array_values(Commande::STATUTS), 0);
        foreach ($rows as $row) {
            $result[$row['statut']] = (int) $row['nb'];
        }

        return $result;
    }

    /**
     * Nombre de commandes et revenu par jour sur les N derniers jours.
     *
     * @return array<string, array{nb: int, revenu: float}> 'd/m' => valeurs
     */
    public function statsParJour(int $jours = 7): array
    {
        $debut = (new \DateTimeImmutable('today'))->modify('-'.($jours - 1).' days');
        $stats = [];
        for ($i = 0; $i < $jours; ++$i) {
            $stats[$debut->modify("+$i days")->format('d/m')] = ['nb' => 0, 'revenu' => 0.0];
        }

        $commandes = $this->createQueryBuilder('c')
            ->andWhere('c.dateCommande >= :debut')
            ->andWhere('c.statut != :annulee')
            ->setParameter('debut', $debut)
            ->setParameter('annulee', Commande::STATUT_ANNULEE)
            ->getQuery()->getResult();

        foreach ($commandes as $commande) {
            $jour = $commande->getDateCommande()->format('d/m');
            if (isset($stats[$jour])) {
                ++$stats[$jour]['nb'];
                $stats[$jour]['revenu'] += (float) $commande->getTotal();
            }
        }

        return $stats;
    }

    /** @return array<int, array{nom: string, quantite: int}> */
    public function topPlats(int $limit = 5): array
    {
        return $this->getEntityManager()->createQueryBuilder()
            ->select('p.nom AS nom, SUM(l.quantite) AS quantite')
            ->from(LigneCommande::class, 'l')
            ->join('l.plat', 'p')
            ->join('l.commande', 'c')
            ->andWhere('c.statut != :annulee')
            ->setParameter('annulee', Commande::STATUT_ANNULEE)
            ->groupBy('p.id')
            ->orderBy('quantite', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()->getArrayResult();
    }
}
