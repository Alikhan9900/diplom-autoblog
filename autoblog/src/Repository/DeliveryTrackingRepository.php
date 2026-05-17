<?php

namespace App\Repository;

use App\Entity\CarOrder;
use App\Entity\DeliveryTracking;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class DeliveryTrackingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DeliveryTracking::class);
    }

    public function findOneByOrder(CarOrder $order): ?DeliveryTracking
    {
        return $this->findOneBy(['carOrder' => $order]);
    }
}
