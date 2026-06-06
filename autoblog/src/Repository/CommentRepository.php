<?php

namespace App\Repository;

use App\Entity\Comment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class CommentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Comment::class);
    }

    public function findByPostOrderedByNewest(int $postId): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.post = :postId')
            ->setParameter('postId', $postId)
            ->orderBy('c.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findForAdmin(
        ?string $search = null,
        int $page = 1,
        int $limit = 10
    ): array {
        $qb = $this->createQueryBuilder('c')
            ->leftJoin('c.author', 'a')
            ->leftJoin('c.post', 'p')
            ->addSelect('a', 'p')
            ->orderBy('c.createdAt', 'DESC');

        $countQb = $this->createQueryBuilder('c')
            ->select('COUNT(c.id)');

        if ($search !== null && trim($search) !== '') {
            $qb->andWhere('c.content LIKE :search OR p.title LIKE :search OR a.email LIKE :search')
                ->setParameter('search', '%' . trim($search) . '%');

            $countQb
                ->leftJoin('c.author', 'a')
                ->leftJoin('c.post', 'p')
                ->andWhere('c.content LIKE :search OR p.title LIKE :search OR a.email LIKE :search')
                ->setParameter('search', '%' . trim($search) . '%');
        }

        $total = (int) $countQb->getQuery()->getSingleScalarResult();

        $items = $qb
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return [
            'items' => $items,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'pages' => (int) ceil($total / $limit),
            ],
        ];
    }
}
