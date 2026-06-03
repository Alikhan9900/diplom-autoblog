<?php

namespace App\Repository;

use App\Entity\SavedCarSearch;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SavedCarSearchRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SavedCarSearch::class);
    }

    public function findForUser(User $user): array
    {
        return $this->findBy(
            ['user' => $user],
            ['createdAt' => 'DESC']
        );
    }

    public function findWithEnabledEmailNotifications(): array
    {
        return $this->createQueryBuilder('s')
            ->leftJoin('s.user', 'u')
            ->leftJoin('s.carLot', 'l')
            ->addSelect('u', 'l')
            ->andWhere('s.emailNotificationsEnabled = true')
            ->orderBy('s.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
