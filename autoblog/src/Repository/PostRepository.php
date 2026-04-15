<?php

namespace App\Repository;

use App\Entity\Category;
use App\Entity\Post;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class PostRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Post::class);
    }

    public function findByFilters(
        ?string $search = null,
        ?Category $category = null,
        string $sort = 'newest',
        int $page = 1,
        int $limit = 6
    ): array {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.author', 'a')
            ->leftJoin('p.category', 'c')
            ->addSelect('a', 'c');

        if ($search !== null && trim($search) !== '') {
            $qb->andWhere('LOWER(p.title) LIKE :search OR LOWER(p.content) LIKE :search')
                ->setParameter('search', '%' . mb_strtolower(trim($search)) . '%');
        }

        if ($category !== null) {
            $qb->andWhere('p.category = :category')
                ->setParameter('category', $category);
        }

        switch ($sort) {
            case 'oldest':
                $qb->orderBy('p.createdAt', 'ASC');
                break;
            case 'title_asc':
                $qb->orderBy('p.title', 'ASC');
                break;
            case 'title_desc':
                $qb->orderBy('p.title', 'DESC');
                break;
            case 'newest':
            default:
                $qb->orderBy('p.createdAt', 'DESC');
                break;
        }

        $offset = ($page - 1) * $limit;

        $items = $qb
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        $countQb = $this->createQueryBuilder('p')
            ->select('COUNT(p.id)');

        if ($search !== null && trim($search) !== '') {
            $countQb->andWhere('LOWER(p.title) LIKE :search OR LOWER(p.content) LIKE :search')
                ->setParameter('search', '%' . mb_strtolower(trim($search)) . '%');
        }

        if ($category !== null) {
            $countQb->andWhere('p.category = :category')
                ->setParameter('category', $category);
        }

        $total = (int) $countQb->getQuery()->getSingleScalarResult();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => (int) ceil($total / $limit),
        ];
    }
}
