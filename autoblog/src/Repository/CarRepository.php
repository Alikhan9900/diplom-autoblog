<?php

namespace App\Repository;

use App\Entity\Car;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class CarRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Car::class);
    }

    public function findByFilters(
        ?string $search = null,
        ?string $brand = null,
        ?string $model = null,
        ?string $status = null,
        ?string $fuelType = null,
        ?string $transmission = null,
        ?string $bodyType = null,
        ?int $yearFrom = null,
        ?int $yearTo = null,
        ?float $priceFrom = null,
        ?float $priceTo = null,
        ?int $carLotId = null,
        ?string $driveType = null,
        ?string $color = null,
        ?int $mileageFrom = null,
        ?int $mileageTo = null,
        ?float $engineVolumeFrom = null,
        ?float $engineVolumeTo = null,
        ?int $powerHpFrom = null,
        ?int $powerHpTo = null,
        string $sort = 'newest',
        int $page = 1,
        int $limit = 9
    ): array {
        $qb = $this->createQueryBuilder('c');

        if ($search !== null && trim($search) !== '') {
            $qb->andWhere('LOWER(c.brand) LIKE :search OR LOWER(c.model) LIKE :search OR LOWER(c.vin) LIKE :search')
                ->setParameter('search', '%' . mb_strtolower(trim($search)) . '%');
        }

        if ($brand !== null && trim($brand) !== '') {
            $qb->andWhere('LOWER(c.brand) = :brand')
                ->setParameter('brand', mb_strtolower(trim($brand)));
        }

        if ($model !== null && trim($model) !== '') {
            $qb->andWhere('LOWER(c.model) LIKE :model')
                ->setParameter('model', '%' . mb_strtolower(trim($model)) . '%');
        }

        if ($status !== null && trim($status) !== '') {
            $qb->andWhere('c.status = :status')
                ->setParameter('status', $status);
        }

        if ($fuelType !== null && trim($fuelType) !== '') {
            $qb->andWhere('LOWER(c.fuelType) = :fuelType')
                ->setParameter('fuelType', mb_strtolower(trim($fuelType)));
        }

        if ($transmission !== null && trim($transmission) !== '') {
            $qb->andWhere('LOWER(c.transmission) = :transmission')
                ->setParameter('transmission', mb_strtolower(trim($transmission)));
        }

        if ($bodyType !== null && trim($bodyType) !== '') {
            $qb->andWhere('LOWER(c.bodyType) = :bodyType')
                ->setParameter('bodyType', mb_strtolower(trim($bodyType)));
        }

        if ($yearFrom !== null) {
            $qb->andWhere('c.year >= :yearFrom')
                ->setParameter('yearFrom', $yearFrom);
        }

        if ($yearTo !== null) {
            $qb->andWhere('c.year <= :yearTo')
                ->setParameter('yearTo', $yearTo);
        }

        if ($priceFrom !== null) {
            $qb->andWhere('c.price >= :priceFrom')
                ->setParameter('priceFrom', $priceFrom);
        }

        if ($priceTo !== null) {
            $qb->andWhere('c.price <= :priceTo')
                ->setParameter('priceTo', $priceTo);
        }

        if ($carLotId !== null) {
            $qb->andWhere('c.carLot = :carLotId')
                ->setParameter('carLotId', $carLotId);
        }

        if ($driveType !== null && trim($driveType) !== '') {
            $qb->andWhere('LOWER(c.driveType) = :driveType')
                ->setParameter('driveType', mb_strtolower(trim($driveType)));
        }

        if ($color !== null && trim($color) !== '') {
            $qb->andWhere('LOWER(c.color) LIKE :color')
                ->setParameter('color', '%' . mb_strtolower(trim($color)) . '%');
        }

        if ($mileageFrom !== null) {
            $qb->andWhere('c.mileage >= :mileageFrom')
                ->setParameter('mileageFrom', $mileageFrom);
        }

        if ($mileageTo !== null) {
            $qb->andWhere('c.mileage <= :mileageTo')
                ->setParameter('mileageTo', $mileageTo);
        }

        if ($engineVolumeFrom !== null) {
            $qb->andWhere('c.engineVolume >= :engineVolumeFrom')
                ->setParameter('engineVolumeFrom', $engineVolumeFrom);
        }

        if ($engineVolumeTo !== null) {
            $qb->andWhere('c.engineVolume <= :engineVolumeTo')
                ->setParameter('engineVolumeTo', $engineVolumeTo);
        }

        if ($powerHpFrom !== null) {
            $qb->andWhere('c.powerHp >= :powerHpFrom')
                ->setParameter('powerHpFrom', $powerHpFrom);
        }

        if ($powerHpTo !== null) {
            $qb->andWhere('c.powerHp <= :powerHpTo')
                ->setParameter('powerHpTo', $powerHpTo);
        }

        switch ($sort) {
            case 'oldest':
                $qb->orderBy('c.createdAt', 'ASC');
                break;
            case 'price_asc':
                $qb->orderBy('c.price', 'ASC');
                break;
            case 'price_desc':
                $qb->orderBy('c.price', 'DESC');
                break;
            case 'year_desc':
                $qb->orderBy('c.year', 'DESC');
                break;
            case 'days_on_lot_desc':
                $qb->orderBy('c.arrivalDate', 'ASC');
                break;

            case 'days_on_lot_asc':
                $qb->orderBy('c.arrivalDate', 'DESC');
                break;
            case 'year_asc':
                $qb->orderBy('c.year', 'ASC');
                break;
            case 'newest':
            default:
                $qb->orderBy('c.createdAt', 'DESC');
                break;
        }

        $offset = ($page - 1) * $limit;

        $items = $qb
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        $countQb = $this->createQueryBuilder('c')
            ->select('COUNT(c.id)');

        if ($search !== null && trim($search) !== '') {
            $countQb->andWhere('LOWER(c.brand) LIKE :search OR LOWER(c.model) LIKE :search OR LOWER(c.vin) LIKE :search')
                ->setParameter('search', '%' . mb_strtolower(trim($search)) . '%');
        }

        if ($brand !== null && trim($brand) !== '') {
            $countQb->andWhere('LOWER(c.brand) = :brand')
                ->setParameter('brand', mb_strtolower(trim($brand)));
        }

        if ($model !== null && trim($model) !== '') {
            $countQb->andWhere('LOWER(c.model) LIKE :model')
                ->setParameter('model', '%' . mb_strtolower(trim($model)) . '%');
        }

        if ($status !== null && trim($status) !== '') {
            $countQb->andWhere('c.status = :status')
                ->setParameter('status', $status);
        }

        if ($fuelType !== null && trim($fuelType) !== '') {
            $countQb->andWhere('LOWER(c.fuelType) = :fuelType')
                ->setParameter('fuelType', mb_strtolower(trim($fuelType)));
        }

        if ($transmission !== null && trim($transmission) !== '') {
            $countQb->andWhere('LOWER(c.transmission) = :transmission')
                ->setParameter('transmission', mb_strtolower(trim($transmission)));
        }

        if ($bodyType !== null && trim($bodyType) !== '') {
            $countQb->andWhere('LOWER(c.bodyType) = :bodyType')
                ->setParameter('bodyType', mb_strtolower(trim($bodyType)));
        }

        if ($yearFrom !== null) {
            $countQb->andWhere('c.year >= :yearFrom')
                ->setParameter('yearFrom', $yearFrom);
        }

        if ($yearTo !== null) {
            $countQb->andWhere('c.year <= :yearTo')
                ->setParameter('yearTo', $yearTo);
        }

        if ($priceFrom !== null) {
            $countQb->andWhere('c.price >= :priceFrom')
                ->setParameter('priceFrom', $priceFrom);
        }

        if ($priceTo !== null) {
            $countQb->andWhere('c.price <= :priceTo')
                ->setParameter('priceTo', $priceTo);
        }

        if ($driveType !== null && trim($driveType) !== '') {
            $countQb->andWhere('LOWER(c.driveType) = :driveType')
                ->setParameter('driveType', mb_strtolower(trim($driveType)));
        }

        if ($color !== null && trim($color) !== '') {
            $countQb->andWhere('LOWER(c.color) LIKE :color')
                ->setParameter('color', '%' . mb_strtolower(trim($color)) . '%');
        }

        if ($mileageFrom !== null) {
            $countQb->andWhere('c.mileage >= :mileageFrom')
                ->setParameter('mileageFrom', $mileageFrom);
        }

        if ($mileageTo !== null) {
            $countQb->andWhere('c.mileage <= :mileageTo')
                ->setParameter('mileageTo', $mileageTo);
        }

        if ($engineVolumeFrom !== null) {
            $countQb->andWhere('c.engineVolume >= :engineVolumeFrom')
                ->setParameter('engineVolumeFrom', $engineVolumeFrom);
        }

        if ($engineVolumeTo !== null) {
            $countQb->andWhere('c.engineVolume <= :engineVolumeTo')
                ->setParameter('engineVolumeTo', $engineVolumeTo);
        }

        if ($powerHpFrom !== null) {
            $countQb->andWhere('c.powerHp >= :powerHpFrom')
                ->setParameter('powerHpFrom', $powerHpFrom);
        }

        if ($powerHpTo !== null) {
            $countQb->andWhere('c.powerHp <= :powerHpTo')
                ->setParameter('powerHpTo', $powerHpTo);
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

    public function findSimilarCars(Car $car, int $limit = 3): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.id != :currentCarId')
            ->andWhere('c.status != :soldStatus')
            ->andWhere(
                'LOWER(c.brand) = LOWER(:brand) OR LOWER(c.bodyType) = LOWER(:bodyType)'
            )
            ->setParameter('currentCarId', $car->getId())
            ->setParameter('soldStatus', Car::STATUS_SOLD)
            ->setParameter('brand', $car->getBrand())
            ->setParameter('bodyType', $car->getBodyType() ?? '')
            ->orderBy(
                'CASE
                WHEN LOWER(c.brand) = LOWER(:brand) THEN 0
                ELSE 1
            END',
                'ASC'
            )
            ->addOrderBy('c.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
