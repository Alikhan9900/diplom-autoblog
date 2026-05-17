<?php

namespace App\Repository;

use App\Entity\DeliveryStageHistory;
use App\Entity\DeliveryTracking;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class DeliveryStageHistoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DeliveryStageHistory::class);
    }

    public function findForTracking(DeliveryTracking $tracking): array
    {
        return $this->createQueryBuilder('h')
            ->leftJoin('h.createdBy', 'u')
            ->addSelect('u')
            ->andWhere('h.tracking = :tracking')
            ->setParameter('tracking', $tracking)
            ->orderBy('h.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
