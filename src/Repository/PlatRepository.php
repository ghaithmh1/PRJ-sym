<?php

namespace App\Repository;

use App\Entity\Categorie;
use App\Entity\Plat;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Plat>
 */
class PlatRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Plat::class);
    }

    /**
     * Recherche de plats. Les valeurs passent toujours par des paramètres liés
     * (setParameter) : jamais de concaténation dans la requête => pas d'injection SQL.
     *
     * @return Plat[]
     */
    public function search(?string $q = null, ?Categorie $categorie = null, bool $disponiblesSeulement = false): array
    {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.categorie', 'c')->addSelect('c')
            ->orderBy('c.nom', 'ASC')
            ->addOrderBy('p.nom', 'ASC');

        if ($q) {
            $qb->andWhere('p.nom LIKE :q OR p.description LIKE :q')
               ->setParameter('q', '%'.addcslashes($q, '%_').'%');
        }
        if ($categorie) {
            $qb->andWhere('p.categorie = :cat')->setParameter('cat', $categorie);
        }
        if ($disponiblesSeulement) {
            $qb->andWhere('p.disponible = true');
        }

        return $qb->getQuery()->getResult();
    }
}
