<?php

namespace App\Repository;

use App\Entity\CarOrder;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class CarOrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CarOrder::class);
    }

    public function findForUser(User $user): array
    {
        return $this->createQueryBuilder('o')
            ->leftJoin('o.car', 'c')
            ->addSelect('c')
            ->andWhere('o.user = :user')
            ->setParameter('user', $user)
            ->orderBy('o.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findAllForAdmin(?string $status = null): array
    {
        $qb = $this->createQueryBuilder('o')
            ->leftJoin('o.car', 'c')
            ->leftJoin('o.user', 'u')
            ->addSelect('c', 'u')
            ->orderBy('o.createdAt', 'DESC');

        if ($status !== null && trim($status) !== '') {
            $qb->andWhere('o.status = :status')
                ->setParameter('status', $status);
        }

        return $qb->getQuery()->getResult();
    }
}
