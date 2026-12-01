<?php

namespace App\Repository;

use App\Entity\Reservation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reservation>
 */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /** @return Reservation[] */
    public function findForAdmin(?string $statut = null): array
    {
        $qb = $this->createQueryBuilder('r')
            ->join('r.client', 'u')->addSelect('u')
            ->orderBy('r.dateReservation', 'DESC');

        if ($statut && in_array($statut, Reservation::STATUTS, true)) {
            $qb->andWhere('r.statut = :statut')->setParameter('statut', $statut);
        }

        return $qb->getQuery()->getResult();
    }

    public function countAVenir(): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->andWhere('r.dateReservation >= :now')
            ->andWhere('r.statut != :annulee')
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('annulee', Reservation::STATUT_ANNULEE)
            ->getQuery()->getSingleScalarResult();
    }

    /** @return array<string, int> statut => nombre */
    public function countParStatut(): array
    {
        $rows = $this->createQueryBuilder('r')
            ->select('r.statut AS statut, COUNT(r.id) AS nb')
            ->groupBy('r.statut')
            ->getQuery()->getArrayResult();

        $result = array_fill_keys(array_values(Reservation::STATUTS), 0);
        foreach ($rows as $row) {
            $result[$row['statut']] = (int) $row['nb'];
        }

        return $result;
    }
}
