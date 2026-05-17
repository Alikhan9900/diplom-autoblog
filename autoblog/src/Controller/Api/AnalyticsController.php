<?php

namespace App\Controller\Api;

use App\Entity\Car;
use App\Entity\CarOrder;
use App\Entity\User;
use App\Repository\CarOrderRepository;
use App\Repository\CarRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/admin/analytics')]
class AnalyticsController extends AbstractController
{
    #[Route('', name: 'api_admin_analytics', methods: ['GET'])]
    public function index(
        EntityManagerInterface $entityManager,
        CarRepository $carRepository,
        CarOrderRepository $orderRepository
    ): JsonResponse {
        $adminCheck = $this->checkAdminAccess();

        if ($adminCheck !== null) {
            return $adminCheck;
        }

        $cars = $carRepository->findAll();
        $orders = $orderRepository->findAll();

        return $this->json([
            'cars' => [
                'total' => count($cars),
                'byStatus' => $this->getCarsByStatus($entityManager),
                'averageDaysOnLot' => $this->calculateAverageDaysOnLot($cars),
                'averageDaysToSell' => $this->calculateAverageDaysToSell($cars),
                'popularBrands' => $this->getPopularBrands($entityManager),
                'popularModels' => $this->getPopularModels($entityManager),
            ],
            'orders' => [
                'total' => count($orders),
                'byStatus' => $this->getOrdersByStatus($entityManager),
                'latest' => $this->getLatestOrders($orderRepository),
            ],
        ]);
    }

    private function getCarsByStatus(EntityManagerInterface $entityManager): array
    {
        $result = $entityManager->createQueryBuilder()
            ->select('c.status AS status, COUNT(c.id) AS count')
            ->from(Car::class, 'c')
            ->groupBy('c.status')
            ->getQuery()
            ->getArrayResult();

        $data = [];

        foreach ($result as $row) {
            $data[] = [
                'status' => $row['status'],
                'label' => $this->getCarStatusLabel($row['status']),
                'count' => (int) $row['count'],
            ];
        }

        return $data;
    }

    private function getOrdersByStatus(EntityManagerInterface $entityManager): array
    {
        $result = $entityManager->createQueryBuilder()
            ->select('o.status AS status, COUNT(o.id) AS count')
            ->from(CarOrder::class, 'o')
            ->groupBy('o.status')
            ->getQuery()
            ->getArrayResult();

        $data = [];

        foreach ($result as $row) {
            $data[] = [
                'status' => $row['status'],
                'label' => $this->getOrderStatusLabel($row['status']),
                'count' => (int) $row['count'],
            ];
        }

        return $data;
    }

    private function getPopularBrands(EntityManagerInterface $entityManager): array
    {
        $result = $entityManager->createQueryBuilder()
            ->select('c.brand AS brand, COUNT(c.id) AS count')
            ->from(Car::class, 'c')
            ->groupBy('c.brand')
            ->orderBy('count', 'DESC')
            ->setMaxResults(5)
            ->getQuery()
            ->getArrayResult();

        return array_map(fn (array $row) => [
            'name' => $row['brand'],
            'count' => (int) $row['count'],
        ], $result);
    }

    private function getPopularModels(EntityManagerInterface $entityManager): array
    {
        $result = $entityManager->createQueryBuilder()
            ->select('c.brand AS brand, c.model AS model, COUNT(c.id) AS count')
            ->from(Car::class, 'c')
            ->groupBy('c.brand')
            ->addGroupBy('c.model')
            ->orderBy('count', 'DESC')
            ->setMaxResults(5)
            ->getQuery()
            ->getArrayResult();

        return array_map(fn (array $row) => [
            'name' => $row['brand'] . ' ' . $row['model'],
            'count' => (int) $row['count'],
        ], $result);
    }

    private function getLatestOrders(CarOrderRepository $orderRepository): array
    {
        $orders = $orderRepository->findBy([], ['createdAt' => 'DESC'], 5);

        return array_map(fn (CarOrder $order) => [
            'id' => $order->getId(),
            'status' => $order->getStatus(),
            'statusLabel' => $this->getOrderStatusLabel($order->getStatus()),
            'createdAt' => $order->getCreatedAt()?->format('Y-m-d H:i:s'),
            'user' => $order->getUser() ? [
                'id' => $order->getUser()->getId(),
                'name' => $order->getUser()->getName(),
                'email' => $order->getUser()->getEmail(),
            ] : null,
            'car' => $order->getCar() ? [
                'id' => $order->getCar()->getId(),
                'brand' => $order->getCar()->getBrand(),
                'model' => $order->getCar()->getModel(),
                'year' => $order->getCar()->getYear(),
            ] : null,
        ], $orders);
    }

    private function calculateAverageDaysOnLot(array $cars): float
    {
        if (count($cars) === 0) {
            return 0;
        }

        $today = new \DateTimeImmutable('today');
        $totalDays = 0;

        foreach ($cars as $car) {
            if (!$car instanceof Car || !$car->getArrivalDate()) {
                continue;
            }

            $totalDays += (int) $car->getArrivalDate()->diff($today)->format('%a');
        }

        return round($totalDays / count($cars), 1);
    }

    private function calculateAverageDaysToSell(array $cars): float
    {
        $soldCars = array_filter($cars, fn ($car) => $car instanceof Car && $car->getStatus() === Car::STATUS_SOLD);

        if (count($soldCars) === 0) {
            return 0;
        }

        $totalDays = 0;

        foreach ($soldCars as $car) {
            $startDate = $car->getArrivalDate();
            $endDate = $car->getUpdatedAt() ?? new \DateTimeImmutable('today');

            if (!$startDate) {
                continue;
            }

            $totalDays += (int) $startDate->diff($endDate)->format('%a');
        }

        return round($totalDays / count($soldCars), 1);
    }

    private function getCarStatusLabel(?string $status): string
    {
        return match ($status) {
            Car::STATUS_AVAILABLE => 'В наявності',
            Car::STATUS_UNDER_ORDER => 'Під замовлення',
            Car::STATUS_SOLD => 'Продано',
            Car::STATUS_IN_TRANSIT => 'В дорозі',
            Car::STATUS_RESERVED => 'Заброньовано',
            default => 'Невідомо',
        };
    }

    private function getOrderStatusLabel(?string $status): string
    {
        return match ($status) {
            CarOrder::STATUS_NEW => 'Нова заявка',
            CarOrder::STATUS_PROCESSING => 'В обробці',
            CarOrder::STATUS_APPROVED => 'Підтверджено',
            CarOrder::STATUS_CANCELLED => 'Скасовано',
            CarOrder::STATUS_COMPLETED => 'Завершено',
            default => 'Невідомо',
        };
    }

    private function checkAdminAccess(): ?JsonResponse
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json([
                'message' => 'Користувач не авторизований.'
            ], 401);
        }

        if (!in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return $this->json([
                'message' => 'Доступ дозволений тільки адміністратору.'
            ], 403);
        }

        return null;
    }
}
