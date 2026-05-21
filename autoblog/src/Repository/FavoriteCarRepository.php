<?php

namespace App\Repository;

use App\Entity\Car;
use App\Entity\FavoriteCar;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class FavoriteCarRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FavoriteCar::class);
    }

    public function findUserFavorite(User $user, Car $car): ?FavoriteCar
    {
        return $this->findOneBy([
            'user' => $user,
            'car' => $car,
        ]);
    }

    public function findForUser(User $user): array
    {
        return $this->createQueryBuilder('f')
            ->leftJoin('f.car', 'c')
            ->addSelect('c')
            ->andWhere('f.user = :user')
            ->setParameter('user', $user)
            ->orderBy('f.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
